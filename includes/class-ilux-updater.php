<?php
/**
 * Optional update channel.
 *
 * By default the plugin checks the latest public release of its GitHub
 * repository (const DEFAULT_MANIFEST). The same code also accepts a plain
 * JSON manifest, which can be set through wp-config.php:
 *
 *     define( 'ILUX_INV_UPDATE_URL', 'https://example.com/ilux-invoice.json' );
 *
 * or through the `ilux_inv_update_url` filter / the `ilux_inv_update_url`
 * option. A plain manifest looks like:
 *
 *     {
 *       "version": "1.4.2",
 *       "download_url": "https://example.com/ilux-invoice-1.4.2.zip",
 *       "details_url": "https://example.com/ilux-invoice",
 *       "requires": "5.8",
 *       "tested": "6.7",
 *       "last_updated": "2026-12-01",
 *       "changelog": "<p>...</p>"
 *     }
 */

defined( 'ABSPATH' ) || exit;

final class ILUX_Updater {

	const SLUG = 'ilux-invoice';
	// Public releases of the plugin build the update package automatically.
	const DEFAULT_MANIFEST = 'https://api.github.com/repos/Daryasmart/ilux-invoice-new/releases/latest';

	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 10, 3 );
	}

	private static function url() {
		if ( defined( 'ILUX_INV_UPDATE_URL' ) && ILUX_INV_UPDATE_URL ) {
			return (string) ILUX_INV_UPDATE_URL;
		}
		$opt = (string) apply_filters( 'ilux_inv_update_url', get_option( 'ilux_inv_update_url', '' ) );
		return '' !== $opt ? $opt : self::DEFAULT_MANIFEST;
	}

	/** Reads and caches the manifest; null when there is no update channel. */
	private static function manifest() {
		$url = self::url();
		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
			return null;
		}
		$key    = 'ilux_inv_upd_' . md5( $url );
		$cached = get_site_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$res = wp_remote_get(
			$url,
			array(
				'timeout' => 12,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'iLUX-Invoice/' . ILUX_INV_VERSION,
				),
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			set_site_transient( $key, array( 'error' => 1 ), HOUR_IN_SECONDS );
			return null;
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		// A GitHub release (…/releases/latest) is accepted as well as a plain manifest.
		if ( is_array( $data ) && isset( $data['tag_name'] ) ) {
			$zip = '';
			if ( ! empty( $data['assets'] ) && is_array( $data['assets'] ) ) {
				foreach ( $data['assets'] as $asset ) {
					if ( ! empty( $asset['browser_download_url'] ) && preg_match( '/\.zip(\?|$)/i', $asset['browser_download_url'] ) ) {
						$zip = (string) $asset['browser_download_url'];
						break;
					}
				}
				if ( '' === $zip ) {
					foreach ( $data['assets'] as $asset ) {
						if ( ! empty( $asset['browser_download_url'] ) ) {
							$zip = (string) $asset['browser_download_url'];
							break;
						}
					}
				}
			}
			if ( '' !== $zip ) {
				$data = array(
					'version'      => ltrim( (string) $data['tag_name'], 'vV' ),
					'download_url' => $zip,
					'details_url'  => isset( $data['html_url'] ) ? (string) $data['html_url'] : '',
					'changelog'    => isset( $data['body'] ) ? (string) $data['body'] : '',
					'last_updated' => isset( $data['published_at'] ) ? (string) $data['published_at'] : '',
				);
			}
		}
		if ( ! is_array( $data ) || empty( $data['version'] ) || empty( $data['download_url'] ) ) {
			set_site_transient( $key, array( 'error' => 1 ), HOUR_IN_SECONDS );
			return null;
		}
		set_site_transient( $key, $data, 6 * HOUR_IN_SECONDS );
		return $data;
	}

	public static function check( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}
		$m = self::manifest();
		if ( ! $m ) {
			return $transient;
		}
		$file = plugin_basename( ILUX_INV_FILE );
		if ( version_compare( (string) $m['version'], ILUX_INV_VERSION, '>' ) ) {
			$transient->response[ $file ] = (object) array(
				'slug'        => self::SLUG,
				'plugin'      => $file,
				'new_version' => (string) $m['version'],
				'url'         => isset( $m['details_url'] ) ? (string) $m['details_url'] : '',
				'package'     => (string) $m['download_url'],
				'requires'    => isset( $m['requires'] ) ? (string) $m['requires'] : '',
				'tested'      => isset( $m['tested'] ) ? (string) $m['tested'] : '',
				'icons'       => array(),
				'banners'     => array(),
			);
		} else {
			unset( $transient->response[ $file ] );
		}
		return $transient;
	}

	public static function info( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::SLUG !== $args->slug ) {
			return $res;
		}
		$m = self::manifest();
		if ( ! $m ) {
			return $res;
		}
		$o               = new stdClass();
		$o->name         = 'فاکتور iLUX';
		$o->slug         = self::SLUG;
		$o->version      = (string) $m['version'];
		$o->author       = 'iLUX';
		$o->homepage     = 'https://ilux.ir/';
		$o->requires     = isset( $m['requires'] ) ? (string) $m['requires'] : '';
		$o->tested       = isset( $m['tested'] ) ? (string) $m['tested'] : '';
		$o->last_updated = isset( $m['last_updated'] ) ? (string) $m['last_updated'] : '';
		$o->sections     = array(
			'description' => isset( $m['description'] ) ? (string) $m['description'] : '',
			'changelog'   => isset( $m['changelog'] ) ? (string) $m['changelog'] : '',
		);
		$o->download_link = (string) $m['download_url'];
		return $o;
	}
}
