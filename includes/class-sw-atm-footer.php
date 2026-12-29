<?php
/**
 * SpaceWorks common admin footer (design C, 2026-12-12).
 *
 * Copy this file into a plugin as includes/class-{prefix}-footer.php and replace:
 *   SW_ATM_Footer                      -> {PREFIX}_Footer (e.g. SWAPD_Footer)
 *   spaceworks-admin-theme-maker       -> the plugin's text domain (= slug)
 * Copy sw-footer.css to assets/sw-footer.css. Then call, after the plugin is loaded:
 *
 *   SW_ATM_Footer::register(
 *       array(
 *           'screens'     => array( 'woocommerce_page_xxx' ), // get_current_screen()->id of the plugin's own screens only.
 *           'name'        => __( 'Short plugin name', 'text-domain' ),
 *           'version'     => XXX_VERSION,
 *           'report_url'  => xxx_report_url(),
 *           'support_url' => xxx_support_url(),
 *           'css_url'     => XXX_URL . 'assets/sw-footer.css',
 *       )
 *   );
 *
 * Rules: /mnt/project-files/space-works-plugins/プラグイン共通ルール_署名とフッター.md (section 2).
 *
 * @package SpaceWorks
 */

defined( 'ABSPATH' ) || exit;

/**
 * Common footer.
 */
class SW_ATM_Footer {

	/**
	 * Settings.
	 *
	 * @var array
	 */
	private static $args = array();

	/**
	 * Register the footer for the plugin's own screens.
	 *
	 * @param array $args See the file comment.
	 * @return void
	 */
	public static function register( array $args ) {
		self::$args = wp_parse_args(
			$args,
			array(
				'screens'     => array(),
				'name'        => '',
				'version'     => '',
				'report_url'  => '',
				'support_url' => '',
				'css_url'     => '',
			)
		);
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer' ), 999 );
	}

	/**
	 * Whether the current screen is one of the plugin's own screens.
	 *
	 * @return bool
	 */
	private static function is_own_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->id, (array) self::$args['screens'], true );
	}

	/**
	 * Load the footer CSS on the plugin's own screens only.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( self::is_own_screen() && self::$args['css_url'] ) {
			wp_enqueue_style( 'sw-plugin-footer', self::$args['css_url'], array(), '1.0.0' );
		}
	}

	/**
	 * Replace the admin footer text on the plugin's own screens.
	 *
	 * @param string $text Default footer text.
	 * @return string
	 */
	public static function footer( $text ) {
		if ( ! self::is_own_screen() ) {
			return $text;
		}
		$a    = self::$args;
		$link = static function ( $url, $label, $class, $icon = '' ) {
			return sprintf(
				'<a class="%1$s" href="%2$s" target="_blank" rel="noopener">%3$s%4$s</a>',
				esc_attr( $class ),
				esc_url( $url ),
				$icon,
				esc_html( $label )
			);
		};
		$svg  = static function ( $path, $fill = false ) {
			return '<svg class="sw-plugin-footer__icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . esc_attr( $path ) . '"' . ( $fill ? '' : ' fill="none"' ) . '/></svg>';
		};

		// The visible " | " separators of the old footer are replaced by layout; screen readers get a list-like order.
		return '<span class="sw-plugin-footer">'
			. '<span class="sw-plugin-footer__brand">'
			. '<span class="sw-plugin-footer__mark" aria-hidden="true">SW</span>'
			. '<span class="sw-plugin-footer__who">'
			. '<span class="sw-plugin-footer__name">' . esc_html( $a['name'] ) . ' <span class="sw-plugin-footer__ver">' . esc_html( $a['version'] ) . '</span></span>'
			. '<span class="sw-plugin-footer__dev">' . esc_html__( 'Developer:', 'spaceworks-admin-theme-maker' ) . ' '
			. $link( 'https://space-works.net/', 'SpaceWorks - ariafirm Corp.', 'sw-plugin-footer__devlink' )
			. '</span></span></span>'
			. '<span class="sw-plugin-footer__links">'
			. $link( $a['report_url'], __( 'Report a bug', 'spaceworks-admin-theme-maker' ), 'sw-plugin-footer__link', $svg( 'M8 9h8v7a4 4 0 0 1-8 0zM9 9V7a3 3 0 0 1 6 0v2M4 13h4M16 13h4M5 8l3 2M19 8l-3 2' ) )
			. $link( $a['support_url'], __( 'Support / Feedback', 'spaceworks-admin-theme-maker' ), 'sw-plugin-footer__link', $svg( 'M4 5h16v11H9l-5 4z' ) )
			. '<span class="sw-plugin-footer__donate">'
			. '<span class="sw-plugin-footer__donate-label">' . $svg( 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z', true ) . esc_html__( 'Support development', 'spaceworks-admin-theme-maker' ) . '</span>'
			. $link( 'https://paypal.me/spaceworksnet', __( 'Donate via PayPal', 'spaceworks-admin-theme-maker' ), 'sw-plugin-footer__donate-link' )
			. $link( 'https://buymeacoffee.com/spaceworks', __( 'Buy Me a Coffee', 'spaceworks-admin-theme-maker' ), 'sw-plugin-footer__donate-link' )
			. '</span></span></span>';
	}
}
