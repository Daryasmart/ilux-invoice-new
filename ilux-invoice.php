<?php
/**
 * Plugin Name:       فاکتور iLUX
 * Plugin URI:        https://ilux.ir/
 * Description:       صدور پیش‌فاکتور و فاکتور فروش با لیست‌های قیمت، همان وب‌اپ فاکتور iLUX با همان قالب، فونت و خروجی PDF؛ داده‌ها در دیتابیس وردپرس ذخیره می‌شوند.
 * Version:           1.4.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            iLUX
 * License:           GPL-2.0-or-later
 * Text Domain:       ilux-invoice
 */

defined( 'ABSPATH' ) || exit;

define( 'ILUX_INV_VERSION', '1.4.1' );
define( 'ILUX_INV_DB_VERSION', '2' );
define( 'ILUX_INV_FILE', __FILE__ );
define( 'ILUX_INV_DIR', plugin_dir_path( __FILE__ ) );
define( 'ILUX_INV_CAP', 'ilux_invoice_manage' );
define( 'ILUX_INV_ROLE', 'ilux_finance' ); // «امورمالی»: full access to the invoice app
define( 'ILUX_INV_START_NUMBER', 2048 );

require_once ILUX_INV_DIR . 'includes/class-ilux-store.php';
require_once ILUX_INV_DIR . 'includes/class-ilux-rest.php';
require_once ILUX_INV_DIR . 'includes/class-ilux-page.php';
require_once ILUX_INV_DIR . 'includes/class-ilux-app.php';
require_once ILUX_INV_DIR . 'includes/class-ilux-admin.php';
require_once ILUX_INV_DIR . 'includes/class-ilux-updater.php';

final class ILUX_Invoice_Plugin {

	public static function boot() {
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( 'init', array( __CLASS__, 'maybe_add_role' ) );
		// WooCommerce keeps non-staff roles out of wp-admin and hides their admin bar; let invoice users in.
		add_filter( 'woocommerce_prevent_admin_access', array( __CLASS__, 'wc_allow_admin' ) );
		add_filter( 'woocommerce_disable_admin_bar', array( __CLASS__, 'wc_allow_admin' ) );
		// A "صدور فاکتور" link in WooCommerce My Account for invoice users.
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'wc_account_menu' ), 40 );
		add_filter( 'woocommerce_get_endpoint_url', array( __CLASS__, 'wc_account_link' ), 10, 2 );
		ILUX_Rest::init();
		ILUX_App::init();
		ILUX_Admin::init();
		ILUX_Updater::init();
	}

	/** Who may open the app and read/write its data. */
	public static function user_can() {
		return is_user_logged_in() && ( current_user_can( ILUX_INV_CAP ) || current_user_can( 'manage_options' ) );
	}

	/** The «امورمالی» role: can log in and use everything in the invoice app (but nothing else in wp-admin). */
	public static function add_role() {
		$role = get_role( ILUX_INV_ROLE );
		if ( ! $role ) {
			$role = add_role( ILUX_INV_ROLE, 'امورمالی', array( 'read' => true, ILUX_INV_CAP => true ) );
		}
		if ( $role && ! $role->has_cap( ILUX_INV_CAP ) ) {
			$role->add_cap( ILUX_INV_CAP );
		}
		if ( $role && ! $role->has_cap( 'read' ) ) {
			$role->add_cap( 'read' );
		}
		update_option( 'ilux_inv_role_ver', ILUX_INV_VERSION, false );
	}

	public static function maybe_add_role() {
		if ( get_option( 'ilux_inv_role_ver' ) !== ILUX_INV_VERSION || ! get_role( ILUX_INV_ROLE ) ) {
			self::add_role();
		}
	}

	public static function wc_allow_admin( $prevent ) {
		return self::user_can() ? false : $prevent;
	}

	public static function wc_account_menu( $items ) {
		if ( ! self::user_can() ) {
			return $items;
		}
		$out = array();
		foreach ( $items as $k => $v ) {
			if ( 'customer-logout' === $k ) {
				$out['ilux-invoice'] = 'صدور فاکتور';
			}
			$out[ $k ] = $v;
		}
		if ( ! isset( $out['ilux-invoice'] ) ) {
			$out['ilux-invoice'] = 'صدور فاکتور';
		}
		return $out;
	}

	public static function wc_account_link( $url, $endpoint ) {
		return 'ilux-invoice' === $endpoint ? ILUX_App::url() : $url;
	}

	public static function activate() {
		ILUX_Store::install();
		self::add_role();
		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( ILUX_INV_CAP ) ) {
			$admin->add_cap( ILUX_INV_CAP );
		}
		ILUX_Store::import_seed();
		ILUX_Store::migrate_layout();
		ILUX_App::register_rewrite();
		flush_rewrite_rules();
		update_option( 'ilux_inv_rewrite_ver', ILUX_INV_VERSION, false );
	}

	public static function deactivate() {
		flush_rewrite_rules();
		delete_option( 'ilux_inv_rewrite_ver' );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'ilux_inv_db_version' ) !== ILUX_INV_DB_VERSION ) {
			ILUX_Store::install();
			ILUX_Store::import_seed();
		}
		// One-time renames / order of the price lists (1.4.0).
		ILUX_Store::migrate_layout();
	}
}

register_activation_hook( __FILE__, array( 'ILUX_Invoice_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ILUX_Invoice_Plugin', 'deactivate' ) );
ILUX_Invoice_Plugin::boot();
