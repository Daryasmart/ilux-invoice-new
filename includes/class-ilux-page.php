<?php
/**
 * Page update layer.
 *
 * app/app.html carries the embedded IRANSans fonts, the logo and the whole
 * interface; it is shipped as-is. The changes of each release are applied to
 * that page when it is served, so the bundled page (fonts included) never has
 * to be rebuilt and can always be restored by removing this layer.
 *
 * Every patch is an exact find/replace pair. When the exact text is not found
 * (different whitespace, ZWNJ/space, line wrapping) the same pair is tried as
 * a whitespace-tolerant pattern. A patch that cannot be applied is recorded
 * and shown on the Access page (admins only) instead of breaking the page.
 */

defined( 'ABSPATH' ) || exit;

final class ILUX_Page {

	const PATCH_FILES = array(
		'includes/patches/ilux-app-1.4.0-a.php',
		'includes/patches/ilux-app-1.4.0-b.php',
		'includes/patches/ilux-app-1.4.0-c.php',
		'includes/patches/ilux-app-1.4.0-d.php',
		'includes/patches/ilux-app-1.4.2-a.php',
	);

	/** @var string[]|null keys of the patches that did not match (null = not run yet) */
	private static $missing = null;

	/** @var array|null last run summary */
	private static $report = null;

	public static function apply( $html ) {
		if ( null !== self::$missing ) {
			return self::finish( $html );
		}
		$missing = array();
		$applied = 0;
		foreach ( self::PATCH_FILES as $rel ) {
			$file = ILUX_INV_DIR . $rel;
			if ( ! is_readable( $file ) ) {
				$missing[] = basename( $rel ) . ' (missing file)';
				continue;
			}
			$pairs = include $file;
			if ( ! is_array( $pairs ) ) {
				continue;
			}
			foreach ( $pairs as $key => $pair ) {
				if ( ! is_array( $pair ) || 2 !== count( $pair ) ) {
					continue;
				}
				$n    = 0;
				$html = self::replace( $html, (string) $pair[0], (string) $pair[1], $n );
				if ( 0 === $n ) {
					$missing[] = basename( $rel ) . ' / ' . $key;
				} else {
					$applied++;
				}
			}
		}
		self::$missing = $missing;
		self::$report  = array(
			'version' => ILUX_INV_VERSION,
			'at'      => time(),
			'applied' => $applied,
			'missing' => $missing,
		);
		if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			update_option( 'ilux_inv_patch_report', self::$report, false );
		}
		if ( $missing && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'iLUX invoice ' . ILUX_INV_VERSION . ': page patches not applied: ' . implode( ', ', $missing ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		return self::finish( $html );
	}

	/**
	 * Exact replace first; if the anchor is not there, retry with every run of
	 * spaces / tabs / ZWNJ / NBSP matching any such run.
	 */
	private static function replace( $html, $find, $replace, &$n ) {
		$n = 0;
		$html = str_replace( $find, $replace, $html, $n );
		if ( $n > 0 ) {
			return $html;
		}
		$parts = preg_split( '/([\s\x{200c}\x{00a0}]+)/u', $find, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $parts ) ) {
			return $html;
		}
		$re = '';
		foreach ( $parts as $i => $part ) {
			$re .= ( $i % 2 ) ? '[\s\x{200c}\x{00a0}]+' : preg_quote( $part, '#' );
		}
		$rep  = str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $replace );
		$out  = preg_replace( '#' . $re . '#u', $rep, $html, 1, $cnt );
		if ( is_string( $out ) && $cnt > 0 ) {
			$n = 1;
			return $out;
		}
		return $html;
	}

	/** Marks the served page so the version can be checked from the page source. */
	private static function finish( $html ) {
		return str_replace( '<body>', '<body>' . "\n" . '<!-- ilux-page ' . ILUX_INV_VERSION . ' -->', $html );
	}

	public static function missing() {
		return self::$missing;
	}

	public static function report() {
		return self::$report;
	}
}
