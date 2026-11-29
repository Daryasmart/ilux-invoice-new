<?php
/**
 * Document store: the same collection/document model the web app used in Claude,
 * kept in one table ({prefix}ilux_docs). Each row holds one JSON document.
 */

defined( 'ABSPATH' ) || exit;

final class ILUX_Store {

	const COLLECTIONS = array( 'catalog', 'meta', 'invoices' );
	const JSON_FLAGS  = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
	const LAYOUT_VERSION = '3';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ilux_docs';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$collate = $wpdb->get_charset_collate();
		// collection + doc_id stay under 767 bytes so the unique key works on older MySQL too.
		$sql = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  collection varchar(40) NOT NULL,
  doc_id varchar(150) NOT NULL,
  data longtext NOT NULL,
  updated_at datetime NULL DEFAULT NULL,
  updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY coll_doc (collection,doc_id),
  KEY collection (collection)
) {$collate};";
		dbDelta( $sql );
		update_option( 'ilux_inv_db_version', ILUX_INV_DB_VERSION );
	}

	/** Validates "collection/docId" and returns [collection, docId] or WP_Error. */
	public static function parse_path( $path ) {
		$parts = explode( '/', (string) $path );
		if ( 2 !== count( $parts ) ) {
			return new WP_Error( 'ilux_bad_path', 'Invalid document path.', array( 'status' => 400 ) );
		}
		list( $c, $id ) = $parts;
		if ( ! self::valid_collection( $c ) || ! self::valid_id( $id ) ) {
			return new WP_Error( 'ilux_bad_path', 'Invalid document path.', array( 'status' => 400 ) );
		}
		return array( $c, $id );
	}

	public static function valid_collection( $c ) {
		return in_array( $c, self::COLLECTIONS, true );
	}

	public static function valid_id( $id ) {
		return is_string( $id ) && '.' !== $id && '..' !== $id && (bool) preg_match( '/^[A-Za-z0-9_\-.~:@+]{1,150}$/', $id );
	}

	/** Raw JSON text of a document, or null. */
	public static function get_raw( $c, $id ) {
		global $wpdb;
		$t = self::table();
		return $wpdb->get_var( $wpdb->prepare( "SELECT data FROM {$t} WHERE collection = %s AND doc_id = %s", $c, $id ) );
	}

	/** Decoded document (objects stay objects so {} round-trips as {}), or null. */
	public static function get( $c, $id ) {
		$raw = self::get_raw( $c, $id );
		if ( null === $raw ) {
			return null;
		}
		$d = json_decode( $raw );
		return is_object( $d ) ? $d : null;
	}

	public static function exists( $c, $id ) {
		global $wpdb;
		$t = self::table();
		return null !== $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE collection = %s AND doc_id = %s", $c, $id ) );
	}

	/** Stores a document given as a decoded object. */
	public static function put( $c, $id, $obj ) {
		$json = wp_json_encode( $obj, self::JSON_FLAGS );
		if ( false === $json ) {
			return new WP_Error( 'ilux_bad_json', 'Document could not be encoded.', array( 'status' => 400 ) );
		}
		return self::put_raw( $c, $id, $json );
	}

	public static function put_raw( $c, $id, $json ) {
		global $wpdb;
		$t   = self::table();
		$row = array(
			'data'       => $json,
			'updated_at' => current_time( 'mysql', true ),
			'updated_by' => get_current_user_id(),
		);
		if ( self::exists( $c, $id ) ) {
			$ok = $wpdb->update( $t, $row, array( 'collection' => $c, 'doc_id' => $id ) );
		} else {
			$ok = $wpdb->insert( $t, array_merge( $row, array( 'collection' => $c, 'doc_id' => $id ) ) );
			if ( false === $ok ) { // created by someone else in between
				$ok = $wpdb->update( $t, $row, array( 'collection' => $c, 'doc_id' => $id ) );
			}
		}
		if ( false === $ok ) {
			return new WP_Error( 'ilux_db', 'Database write failed.', array( 'status' => 500 ) );
		}
		return true;
	}

	public static function delete( $c, $id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'collection' => $c, 'doc_id' => $id ) );
		return true;
	}

	/** All documents of a collection: [ [id, data], ... ]. */
	public static function all( $c ) {
		global $wpdb;
		$t    = self::table();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT doc_id, data FROM {$t} WHERE collection = %s ORDER BY id ASC", $c ) );
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$d = json_decode( $r->data );
			if ( is_object( $d ) ) {
				$out[] = array( 'id' => $r->doc_id, 'data' => $d );
			}
		}
		return $out;
	}

	public static function counts() {
		global $wpdb;
		$t    = self::table();
		$rows = $wpdb->get_results( "SELECT collection, COUNT(*) AS n FROM {$t} GROUP BY collection" );
		$out  = array_fill_keys( self::COLLECTIONS, 0 );
		foreach ( (array) $rows as $r ) {
			$out[ $r->collection ] = (int) $r->n;
		}
		return $out;
	}

	/**
	 * Hands out the next invoice number, skipping numbers already used,
	 * under a MySQL named lock so two people never get the same number.
	 */
	public static function take_number() {
		global $wpdb;
		$prev   = $wpdb->suppress_errors( true );
		$locked = (int) $wpdb->get_var( "SELECT GET_LOCK('ilux_inv_counter', 10)" ) === 1;
		$wpdb->suppress_errors( $prev );
		try {
			$counter = self::get( 'meta', 'counter' );
			$n       = ( $counter && isset( $counter->next ) && (int) $counter->next > 0 ) ? (int) $counter->next : ILUX_INV_START_NUMBER;
			for ( $k = 0; $k < 1000 && self::exists( 'invoices', (string) $n ); $k++ ) {
				$n++;
			}
			$res = self::put( 'meta', 'counter', (object) array( 'next' => $n + 1 ) );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			return $n;
		} finally {
			if ( $locked ) {
				$wpdb->query( "SELECT RELEASE_LOCK('ilux_inv_counter')" );
			}
		}
	}

	/**
	 * 1.4.0: the price lists get their new names and display order once.
	 * 1.4.1: every foreign list becomes a five-level list; the current price
	 * is stored as the customer price and the other levels stay empty.
	 * Lists are matched by their stable id, so a renamed list keeps its products.
	 */
	public static function migrate_layout() {
		if ( get_option( 'ilux_inv_layout' ) === self::LAYOUT_VERSION ) {
			return;
		}
		$map = array(
			'ilux'      => array( 'iLUX (IRT)', 1 ),
			'akuvox'    => array( 'Akuvox ($)', 3 ),
			'gvs'       => array( 'GVS ($)', 4 ),
			'abb'       => array( 'ABB (€)', 5 ),
			'schneider' => array( 'Schneider (€)', 6 ),
			'astrum'    => array( 'Astrum (€)', 7 ),
			'eelectron' => array( 'Eelectron (€)', 8 ),
			'berker'    => array( 'Berker & Hager (€)', 9 ),
		);
		foreach ( self::all( 'catalog' ) as $row ) {
			$id      = (string) $row['id'];
			$doc     = $row['data'];
			$changed = false;
			if ( isset( $map[ $id ] ) ) {
				$doc->name  = $map[ $id ][0];
				$doc->order = $map[ $id ][1];
				$changed    = true;
			}
			$currency = isset( $doc->currency ) ? (string) $doc->currency : '';
			if ( '' !== $currency && 'IRT' !== $currency && isset( $doc->items ) && is_array( $doc->items ) ) {
				foreach ( $doc->items as $it ) {
					if ( ! is_object( $it ) ) {
						continue;
					}
					if ( ! isset( $it->prices ) || ! is_object( $it->prices ) ) {
						$it->prices = new stdClass();
					}
					if ( ( ! isset( $it->prices->customer ) || '' === $it->prices->customer ) && isset( $it->price ) && '' !== $it->price ) {
						$it->prices->customer = $it->price;
					}
					if ( isset( $it->price ) ) {
						unset( $it->price );
					}
				}
				$changed = true;
			}
			if ( $changed ) {
				self::put( 'catalog', $id, $doc );
			}
		}
		update_option( 'ilux_inv_layout', self::LAYOUT_VERSION, false );
	}

	/** One-time import of the data exported from the Claude web app (data/seed.php). */
	public static function import_seed() {
		if ( get_option( 'ilux_inv_seeded' ) ) {
			return;
		}
		$counts = self::counts();
		if ( array_sum( $counts ) > 0 ) { // table already has data: never overwrite it
			update_option( 'ilux_inv_seeded', 'existing-data', false );
			return;
		}
		$file = ILUX_INV_DIR . 'data/seed.php';
		if ( ! is_readable( $file ) ) {
			return;
		}
		$d = json_decode( (string) include $file );
		if ( ! is_object( $d ) || ! isset( $d->app ) || 'ilux-invoice' !== $d->app ) {
			return;
		}
		$n = array( 'catalog' => 0, 'invoices' => 0 );
		foreach ( (array) ( $d->catalog ?? array() ) as $list ) {
			if ( is_object( $list ) && isset( $list->id ) && self::valid_id( (string) $list->id ) ) {
				self::put( 'catalog', (string) $list->id, $list );
				$n['catalog']++;
			}
		}
		if ( isset( $d->settings ) && is_object( $d->settings ) ) {
			self::put( 'meta', 'settings', $d->settings );
		}
		$next = ILUX_INV_START_NUMBER;
		foreach ( (array) ( $d->invoices ?? array() ) as $inv ) {
			if ( is_object( $inv ) && isset( $inv->number ) ) {
				self::put( 'invoices', (string) $inv->number, $inv );
				$next = max( $next, (int) $inv->number + 1 );
				$n['invoices']++;
			}
		}
		if ( isset( $d->counter->next ) ) {
			$next = max( $next, (int) $d->counter->next );
		}
		self::put( 'meta', 'counter', (object) array( 'next' => $next ) );
		update_option(
			'ilux_inv_seeded',
			array(
				'at'       => time(),
				'catalog'  => $n['catalog'],
				'invoices' => $n['invoices'],
				'next'     => $next,
			),
			false
		);
	}
}
