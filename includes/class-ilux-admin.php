<?php
/**
 * wp-admin integration: a "فاکتور iLUX" menu that opens the app full-height,
 * an access page to choose which roles may use it, and a report of the page
 * patches that could not be applied (the app page is pre-built).
 */

defined( 'ABSPATH' ) || exit;

final class ILUX_Admin {

	const PAGE        = 'ilux-invoice';
	const ACCESS_PAGE = 'ilux-invoice-access';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ILUX_INV_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		$cap  = current_user_can( 'manage_options' ) ? 'manage_options' : ILUX_INV_CAP;
		$hook = add_menu_page(
			__( 'فاکتور iLUX', 'ilux-invoice' ),
			__( 'فاکتور iLUX', 'ilux-invoice' ),
			$cap,
			self::PAGE,
			array( __CLASS__, 'render_app' ),
			'dashicons-media-spreadsheet',
			26
		);
		add_submenu_page( self::PAGE, __( 'فاکتور iLUX', 'ilux-invoice' ), __( 'صدور فاکتور', 'ilux-invoice' ), $cap, self::PAGE, array( __CLASS__, 'render_app' ) );
		add_submenu_page( self::PAGE, __( 'دسترسی‌ها', 'ilux-invoice' ), __( 'دسترسی‌ها', 'ilux-invoice' ), 'manage_options', self::ACCESS_PAGE, array( __CLASS__, 'render_access' ) );
		add_action( 'load-' . $hook, array( __CLASS__, 'quiet_screen' ) );
	}

	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'باز کردن', 'ilux-invoice' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::ACCESS_PAGE ) ) . '">' . esc_html__( 'دسترسی‌ها', 'ilux-invoice' ) . '</a>'
		);
		return $links;
	}

	/** The app page needs the whole screen: no notices, no footer. */
	public static function quiet_screen() {
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		add_filter( 'admin_footer_text', '__return_empty_string', 99 );
		add_filter( 'update_footer', '__return_empty_string', 99 );
	}

	public static function render_app() {
		if ( ! ILUX_Invoice_Plugin::user_can() ) {
			wp_die( esc_html__( 'شما به فاکتور iLUX دسترسی ندارید.', 'ilux-invoice' ) );
		}
		$url = ILUX_App::url();
		?>
		<style>
			#wpcontent{padding-left:0!important;padding-right:0!important}
			#wpbody-content{padding-bottom:0!important}
			#wpfooter{display:none!important}
			.ilux-app-frame{display:block;width:100%;height:calc(100vh - 32px);border:0;background:#F5F6FA}
			@media screen and (max-width:782px){.ilux-app-frame{height:calc(100vh - 46px)}}
		</style>
		<iframe class="ilux-app-frame" src="<?php echo esc_url( $url ); ?>" title="<?php esc_attr_e( 'فاکتور iLUX', 'ilux-invoice' ); ?>" allow="clipboard-write"></iframe>
		<?php
	}

	public static function render_access() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'ilux-invoice' ) );
		}
		$roles = wp_roles()->roles;
		$saved = false;
		if ( isset( $_POST['ilux_inv_access'] ) ) {
			check_admin_referer( 'ilux_inv_access' );
			$allowed = isset( $_POST['ilux_roles'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['ilux_roles'] ) ) : array();
			foreach ( array_keys( $roles ) as $slug ) {
				$role = get_role( $slug );
				if ( ! $role ) {
					continue;
				}
				if ( 'administrator' === $slug || ILUX_INV_ROLE === $slug || in_array( $slug, $allowed, true ) ) {
					$role->add_cap( ILUX_INV_CAP );
				} else {
					$role->remove_cap( ILUX_INV_CAP );
				}
			}
			update_option( 'ilux_inv_delete_on_uninstall', empty( $_POST['ilux_delete'] ) ? 0 : 1, false );
			$saved = true;
			$roles = wp_roles()->roles;
		}
		$fin_msg = self::handle_finance();
		$counts  = ILUX_Store::counts();
		$seed    = get_option( 'ilux_inv_seeded' );
		$url     = ILUX_App::url();
		?>
		<div class="wrap" dir="rtl">
			<h1><?php esc_html_e( 'فاکتور iLUX — دسترسی‌ها', 'ilux-invoice' ); ?></h1>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'ذخیره شد.', 'ilux-invoice' ); ?></p></div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'نشانی برنامه', 'ilux-invoice' ); ?></h2>
			<p><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><code><?php echo esc_html( $url ); ?></code></a></p>
			<p class="description"><?php esc_html_e( 'این نشانی برنامه را در صفحه کامل (بدون پیشخوان) باز می‌کند و برای موبایل هم مناسب است. برای نمایش داخل یک برگه از این کد کوتاه استفاده کنید:', 'ilux-invoice' ); ?> <code dir="ltr">[ilux_invoice height="900"]</code></p>

			<?php self::render_patch_report(); ?>

			<h2><?php esc_html_e( 'داده‌ها', 'ilux-invoice' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: price lists, 2: invoices */
					esc_html__( '%1$s لیست قیمت و %2$s فاکتور در دیتابیس وردپرس ذخیره است.', 'ilux-invoice' ),
					'<b>' . esc_html( number_format_i18n( $counts['catalog'] ) ) . '</b>',
					'<b>' . esc_html( number_format_i18n( $counts['invoices'] ) ) . '</b>'
				);
				?>
				<?php if ( is_array( $seed ) ) : ?>
					<br><span class="description">
					<?php
					printf(
						/* translators: 1: lists, 2: invoices */
						esc_html__( 'هنگام فعال‌سازی، داده‌های نسخه Claude منتقل شد (%1$s لیست قیمت، %2$s فاکتور).', 'ilux-invoice' ),
						esc_html( number_format_i18n( (int) $seed['catalog'] ) ),
						esc_html( number_format_i18n( (int) $seed['invoices'] ) )
					);
					?>
					</span>
				<?php endif; ?>
			</p>

			<?php self::render_finance( $fin_msg ); ?>

			<form method="post">
				<?php wp_nonce_field( 'ilux_inv_access' ); ?>
				<h2><?php esc_html_e( 'چه نقش‌هایی به برنامه دسترسی داشته باشند؟', 'ilux-invoice' ); ?></h2>
				<p class="description"><?php esc_html_e( 'کاربران این نقش‌ها می‌توانند فاکتور صادر کنند، لیست‌های قیمت و تنظیمات را ویرایش کنند و فاکتورها را حذف کنند.', 'ilux-invoice' ); ?></p>
				<p class="description"><?php esc_html_e( 'نقش «امورمالی» همیشه دسترسی کامل دارد: هر کاربری (مثلاً کسی که با شماره موبایل و کد تأیید ثبت‌نام کرده) را در «کاربران ← ویرایش ← نقش» به «امورمالی» تغییر دهید تا به همه بخش‌های صدور فاکتور دسترسی پیدا کند. برای گرفتن دسترسی، نقش او را برگردانید.', 'ilux-invoice' ); ?></p>
				<fieldset style="margin:10px 0 20px">
					<?php foreach ( $roles as $slug => $r ) : ?>
						<?php $fixed = in_array( $slug, array( 'administrator', ILUX_INV_ROLE ), true ); $has = ! empty( $r['capabilities'][ ILUX_INV_CAP ] ) || $fixed; ?>
						<label style="display:block;margin:6px 0">
							<input type="checkbox" name="ilux_roles[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $has ); ?> <?php disabled( $fixed ); ?>>
							<?php echo esc_html( translate_user_role( $r['name'] ) ); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>

				<h2><?php esc_html_e( 'حذف افزونه', 'ilux-invoice' ); ?></h2>
				<label>
					<input type="checkbox" name="ilux_delete" value="1" <?php checked( (bool) get_option( 'ilux_inv_delete_on_uninstall' ) ); ?>>
					<?php esc_html_e( 'با حذف افزونه، فاکتورها و لیست‌های قیمت هم از دیتابیس پاک شوند', 'ilux-invoice' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'اگر تیک نخورد، داده‌ها بعد از حذف افزونه در دیتابیس می‌مانند و با نصب دوباره برمی‌گردند.', 'ilux-invoice' ); ?></p>

				<p class="submit"><button type="submit" name="ilux_inv_access" value="1" class="button button-primary"><?php esc_html_e( 'ذخیره', 'ilux-invoice' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Shows which page patches could not be applied. The app is served from a
	 * pre-built page, so a missed anchor is the usual cause of a broken screen.
	 */
	private static function render_patch_report() {
		$r = get_option( 'ilux_inv_patch_report' );
		echo '<h2>' . esc_html__( 'وضعیت تغییرات صفحه', 'ilux-invoice' ) . '</h2>';
		if ( ! is_array( $r ) ) {
			echo '<p class="description">' . esc_html__( 'هنوز گزارش ساخته نشده است. یک بار «فاکتور iLUX ← صدور فاکتور» را باز کنید و به این صفحه برگردید.', 'ilux-invoice' ) . '</p>';
			return;
		}
		$missing = isset( $r['missing'] ) && is_array( $r['missing'] ) ? $r['missing'] : array();
		$when    = isset( $r['at'] ) ? human_time_diff( (int) $r['at'], time() ) : '—';
		$ver     = isset( $r['version'] ) ? (string) $r['version'] : '—';
		$applied = isset( $r['applied'] ) ? (int) $r['applied'] : 0;
		if ( empty( $missing ) ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html(
				sprintf(
					/* translators: 1: version, 2: number of applied patches, 3: age */
					__( 'همهٔ %2$s تغییر صفحه در نسخهٔ %1$s اعمال شد (آخرین بازشدن صفحه: %3$s پیش).', 'ilux-invoice' ),
					$ver,
					$applied,
					$when
				)
			) . '</p></div>';
			return;
		}
		echo '<div class="notice notice-error inline"><p><b>' . esc_html(
			sprintf(
				/* translators: 1: version, 2: count, 3: age */
				__( 'در نسخهٔ %1$s، %2$s تغییر صفحه اعمال نشد (آخرین بازشدن صفحه: %3$s پیش). این فهرست را برای پشتیبانی بفرستید:', 'ilux-invoice' ),
				$ver,
				count( $missing ),
				$when
			)
		) . '</b></p><ol dir="ltr" style="margin:6px 0 6px 24px;font-size:12px">';
		foreach ( $missing as $m ) {
			echo '<li><code>' . esc_html( $m ) . '</code></li>';
		}
		echo '</ol></div>';
	}

	/** Persian/Arabic digits to Latin, +98/0098 to 0. */
	private static function norm_phone( $s ) {
		$s = strtr( (string) $s, array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) );
		$s = preg_replace( '/[\s\-()]+/', '', $s );
		$s = preg_replace( '/^(\+98|0098)/', '0', $s );
		if ( preg_match( '/^9\d{9}$/', $s ) ) {
			$s = '0' . $s;
		}
		return $s;
	}

	/** Finds a user by username, email, or the mobile number saved by common SMS/OTP login plugins. */
	private static function find_user( $q ) {
		$q = trim( (string) $q );
		if ( '' === $q ) {
			return null;
		}
		$u = get_user_by( 'login', $q );
		if ( ! $u && is_email( $q ) ) {
			$u = get_user_by( 'email', $q );
		}
		if ( $u ) {
			return $u;
		}
		$p = self::norm_phone( $q );
		if ( ! preg_match( '/^0?9\d{9}$/', $p ) ) {
			return null;
		}
		$u = get_user_by( 'login', $p );
		if ( $u ) {
			return $u;
		}
		$variants = array_unique( array( $p, substr( $p, 1 ), '+98' . substr( $p, 1 ), '98' . substr( $p, 1 ) ) );
		$keys     = array( 'billing_phone', 'digits_phone', 'digits_phone_no', 'digt_phone', 'phone', 'phone_number', 'mobile', 'mobile_number', 'user_phone', 'user_mobile', 'mobileNo' );
		$meta     = array( 'relation' => 'OR' );
		foreach ( $keys as $k ) {
			$meta[] = array(
				'key'     => $k,
				'value'   => $variants,
				'compare' => 'IN',
			);
		}
		$found = get_users(
			array(
				'meta_query' => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
				'number'     => 2,
			)
		);
		return 1 === count( $found ) ? $found[0] : null;
	}

	/** Add / remove the «امورمالی» role from this page; returns [type, message] or null. */
	private static function handle_finance() {
		if ( empty( $_POST['ilux_fin_action'] ) ) {
			return null;
		}
		check_admin_referer( 'ilux_inv_finance' );
		$action = sanitize_key( wp_unslash( $_POST['ilux_fin_action'] ) );
		if ( 'add' === $action ) {
			$q = isset( $_POST['ilux_fin_user'] ) ? sanitize_text_field( wp_unslash( $_POST['ilux_fin_user'] ) ) : '';
			$u = self::find_user( $q );
			if ( ! $u ) {
				return array( 'error', 'کاربری با این شماره موبایل یا نام کاربری پیدا نشد. کاربر باید یک بار با شماره موبایل وارد سایت شده باشد.' );
			}
			if ( in_array( 'administrator', (array) $u->roles, true ) ) {
				return array( 'error', 'مدیر کل همیشه دسترسی کامل دارد؛ نقش او تغییر داده نشد.' );
			}
			if ( in_array( ILUX_INV_ROLE, (array) $u->roles, true ) ) {
				return array( 'success', sprintf( '«%s» از قبل نقش امورمالی دارد.', $u->display_name ) );
			}
			update_user_meta( $u->ID, 'ilux_inv_prev_roles', array_values( (array) $u->roles ) );
			$u->set_role( ILUX_INV_ROLE );
			return array( 'success', sprintf( 'نقش «%s» به امورمالی تغییر کرد؛ اکنون به همه بخش‌های صدور فاکتور دسترسی دارد.', $u->display_name ) );
		}
		if ( 'remove' === $action ) {
			$id = isset( $_POST['ilux_fin_id'] ) ? absint( $_POST['ilux_fin_id'] ) : 0;
			$u  = $id ? get_userdata( $id ) : null;
			if ( ! $u || ! in_array( ILUX_INV_ROLE, (array) $u->roles, true ) ) {
				return null;
			}
			$prev = array_filter( (array) get_user_meta( $u->ID, 'ilux_inv_prev_roles', true ), 'get_role' );
			$prev = array_values( array_diff( $prev, array( ILUX_INV_ROLE, 'administrator' ) ) );
			$u->set_role( $prev ? $prev[0] : get_option( 'default_role', 'subscriber' ) );
			foreach ( array_slice( $prev, 1 ) as $r ) {
				$u->add_role( $r );
			}
			delete_user_meta( $u->ID, 'ilux_inv_prev_roles' );
			return array( 'success', sprintf( 'دسترسی «%s» گرفته شد و نقش قبلی او برگشت.', $u->display_name ) );
		}
		return null;
	}

	private static function render_finance( $msg ) {
		$users = get_users( array( 'role' => ILUX_INV_ROLE ) );
		?>
		<h2><?php esc_html_e( 'کاربران امورمالی', 'ilux-invoice' ); ?></h2>
		<p class="description"><?php esc_html_e( 'کاربران نقش «امورمالی» به همه بخش‌های صدور فاکتور دسترسی کامل دارند: صدور فاکتور، فاکتورهای گذشته، لیست‌های قیمت، ضریب‌ها، تنظیمات و اکسل. کاربری که با شماره موبایل و کد تأیید وارد سایت شده را با شماره موبایلش اضافه کنید، یا در «کاربران» نقش او را به «امورمالی» تغییر دهید.', 'ilux-invoice' ); ?></p>
		<?php if ( $msg ) : ?>
			<div class="notice notice-<?php echo 'error' === $msg[0] ? 'error' : 'success'; ?>"><p><?php echo esc_html( $msg[1] ); ?></p></div>
		<?php endif; ?>
		<form method="post" style="margin:10px 0">
			<?php wp_nonce_field( 'ilux_inv_finance' ); ?>
			<input type="text" name="ilux_fin_user" class="regular-text" placeholder="<?php esc_attr_e( 'شماره موبایل یا نام کاربری، مثلاً 09121234567', 'ilux-invoice' ); ?>" dir="ltr" required>
			<button type="submit" name="ilux_fin_action" value="add" class="button button-primary"><?php esc_html_e( 'دادن نقش امورمالی', 'ilux-invoice' ); ?></button>
		</form>
		<?php if ( $users ) : ?>
			<table class="widefat striped" style="max-width:720px"><thead><tr><th><?php esc_html_e( 'نام', 'ilux-invoice' ); ?></th><th><?php esc_html_e( 'نام کاربری', 'ilux-invoice' ); ?></th><th></th></tr></thead><tbody>
			<?php foreach ( $users as $u ) : ?>
				<tr><td><?php echo esc_html( $u->display_name ); ?></td><td dir="ltr" style="text-align:right"><?php echo esc_html( $u->user_login ); ?></td>
				<td><form method="post" style="margin:0"><?php wp_nonce_field( 'ilux_inv_finance' ); ?><input type="hidden" name="ilux_fin_id" value="<?php echo esc_attr( $u->ID ); ?>"><button type="submit" name="ilux_fin_action" value="remove" class="button button-link-delete"><?php esc_html_e( 'گرفتن دسترسی', 'ilux-invoice' ); ?></button></form></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php else : ?>
			<p><em><?php esc_html_e( 'هنوز کاربری نقش امورمالی ندارد.', 'ilux-invoice' ); ?></em></p>
		<?php endif; ?>
		<?php
	}
}
