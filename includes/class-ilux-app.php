<?php
/**
 * Serves the web app page (app/app.html, unchanged design) at /ilux-invoice/,
 * the file download endpoint and the [ilux_invoice] shortcode.
 */

defined( 'ABSPATH' ) || exit;

final class ILUX_App {

	const QV   = 'ilux_invoice';
	const SLUG = 'ilux-invoice';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rewrite' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve' ), 0 );
		add_action( 'admin_post_ilux_inv_download', array( __CLASS__, 'download' ) );
		add_action( 'admin_post_nopriv_ilux_inv_download', array( __CLASS__, 'download' ) );
		add_shortcode( 'ilux_invoice', array( __CLASS__, 'shortcode' ) );
	}

	public static function register_rewrite() {
		add_rewrite_rule( '^' . self::SLUG . '/?$', 'index.php?' . self::QV . '=1', 'top' );
	}

	public static function maybe_flush() {
		if ( get_option( 'ilux_inv_rewrite_ver' ) !== ILUX_INV_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'ilux_inv_rewrite_ver', ILUX_INV_VERSION, false );
		}
	}

	public static function query_vars( $vars ) {
		$vars[] = self::QV;
		return $vars;
	}

	/** Address of the app page (pretty URL when permalinks are on). */
	public static function url() {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( '/' . self::SLUG . '/' );
		}
		return add_query_arg( self::QV, '1', home_url( '/' ) );
	}

	public static function maybe_serve() {
		if ( ! get_query_var( self::QV ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			auth_redirect(); // sends to wp-login.php and back here
			exit;
		}
		if ( ! ILUX_Invoice_Plugin::user_can() ) {
			wp_die( esc_html__( 'شما به فاکتور iLUX دسترسی ندارید. از مدیر سایت بخواهید دسترسی نقش کاربری شما را فعال کند.', 'ilux-invoice' ), esc_html__( 'دسترسی ندارید', 'ilux-invoice' ), array( 'response' => 403 ) );
		}
		self::render();
	}

	private static function post_limit() {
		$max = wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) );
		return $max > 0 ? max( 262144, $max - 262144 ) : null;
	}

	public static function config() {
		$u = wp_get_current_user();
		return array(
			'rest'    => esc_url_raw( rest_url( ILUX_Rest::NS . '/' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'echo'    => esc_url_raw( admin_url( 'admin-post.php?action=ilux_inv_download' ) ),
			'echoMax' => self::post_limit(),
			'user'    => array(
				'id'   => (int) $u->ID,
				'name' => $u->display_name,
			),
			'admin'   => esc_url_raw( admin_url() ),
			'version' => ILUX_INV_VERSION,
		);
	}

	private static function render() {
		$file = ILUX_INV_DIR . 'app/app.html';
		$html = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
		if ( '' === $html ) {
			wp_die( 'app/app.html is missing.' );
		}
		// The bundled page is served as-is except for the current release's changes
		// (the page carries the embedded fonts and logo; see class-ilux-page.php).
		$html    = ILUX_Page::apply( $html );
		$inject  = '<script>window.ILUX_WP=' . wp_json_encode( self::config() ) . ';</script>';
		$pos     = strpos( $html, '<body>' );
		$html    = false === $pos ? $inject . $html : substr_replace( $html, '<body>' . $inject, $pos, 6 );

		// Keep page caches / optimizers from rewriting or caching this page.
		foreach ( array( 'DONOTCACHEPAGE', 'DONOTMINIFY', 'DONOTCDN', 'DONOTCACHEOBJECT', 'DONOTROCKETOPTIMIZE' ) as $c ) {
			if ( ! defined( $c ) ) {
				define( $c, true );
			}
		}
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		nocache_headers();
		status_header( 200 );
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: same-origin' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted bundled page
		exit;
	}

	/** Sends a file built in the browser (PDF / Excel / backup JSON) back with a proper UTF-8 filename. */
	public static function download() {
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) || ! ILUX_Invoice_Plugin::user_can() ) {
			status_header( 403 );
			exit( 'forbidden' );
		}
		$raw  = isset( $_POST['data'] ) ? (string) wp_unslash( $_POST['data'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- base64, decoded strictly below
		$data = base64_decode( $raw, true );
		if ( false === $data || '' === $data ) {
			status_header( 400 );
			exit( 'bad data' );
		}
		$name = isset( $_POST['filename'] ) ? (string) wp_unslash( $_POST['filename'] ) : 'file'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below
		$name = preg_replace( '/[\x00-\x1F\x7F\\\\\/:*?"<>|]+/u', ' ', $name );
		$name = trim( preg_replace( '/\s+/u', ' ', (string) $name ) );
		if ( function_exists( 'mb_substr' ) ) {
			$name = mb_substr( $name, 0, 150 );
		}
		if ( '' === $name ) {
			$name = 'file';
		}
		$ext   = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
		$types = array(
			'pdf'  => 'application/pdf',
			'json' => 'application/json',
			'csv'  => 'text/csv',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		);
		$type  = isset( $types[ $ext ] ) ? $types[ $ext ] : 'application/octet-stream';
		$ascii = trim( (string) preg_replace( '/[^A-Za-z0-9._-]+/', '_', $name ), '_' );
		if ( '' === $ascii || 0 === strpos( $ascii, '.' ) ) {
			$ascii = 'file' . ( $ext ? '.' . $ext : '' );
		}
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: ' . $type );
		header( 'Content-Length: ' . strlen( $data ) );
		header( 'Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
		header( 'X-Content-Type-Options: nosniff' );
		echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary file download
		exit;
	}

	/** [ilux_invoice height="900"] — shows the app inside a page for users who have access. */
	public static function shortcode( $atts ) {
		$a = shortcode_atts( array( 'height' => '900' ), $atts, 'ilux_invoice' );
		$h = trim( (string) $a['height'] );
		$h = preg_match( '/^\d+$/', $h ) ? $h . 'px' : ( preg_match( '/^\d+(px|vh|%)$/', $h ) ? $h : '900px' );
		if ( ! is_user_logged_in() ) {
			return '<p dir="rtl">' . sprintf(
				/* translators: %s: login URL */
				wp_kses_post( __( 'برای استفاده از فاکتور iLUX <a href="%s">وارد حساب کاربری شوید</a>.', 'ilux-invoice' ) ),
				esc_url( wp_login_url( get_permalink() ) )
			) . '</p>';
		}
		if ( ! ILUX_Invoice_Plugin::user_can() ) {
			return '<p dir="rtl">' . esc_html__( 'شما به فاکتور iLUX دسترسی ندارید.', 'ilux-invoice' ) . '</p>';
		}
		$url = self::url();
		return '<div class="ilux-invoice-embed" dir="rtl"><iframe src="' . esc_url( $url ) . '" title="' . esc_attr__( 'فاکتور iLUX', 'ilux-invoice' ) . '" style="display:block;width:100%;height:' . esc_attr( $h ) . ';border:0;border-radius:10px" allow="clipboard-write"></iframe>'
			. '<p style="margin-top:8px"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'باز کردن در صفحه کامل', 'ilux-invoice' ) . '</a></p></div>';
	}
}
