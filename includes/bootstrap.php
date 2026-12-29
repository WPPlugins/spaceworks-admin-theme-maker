<?php
/**
 * Loads the plugin. Kept apart from the main file so that nothing is defined while the earlier "SW Admin Theme Maker" is active.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'SW_ATM_FILE', dirname( __DIR__ ) . '/spaceworks-admin-theme-maker.php' );
define( 'SW_ATM_VER', '1.3.1' );
define( 'SW_ATM_PATH', plugin_dir_path( SW_ATM_FILE ) );
define( 'SW_ATM_URL', plugin_dir_url( SW_ATM_FILE ) );
define( 'SW_ATM_NAME', 'SpaceWorks Admin Theme Maker' );
define( 'SW_ATM_SLUG', 'spaceworks-admin-theme-maker' );

// Bring back settings deleted by uninstalling the earlier release, and keep the copies current.
sw_atm_settings_backup_restore();
add_action( 'add_option_sw_atm_schemes', 'sw_atm_settings_backup_sync' );
add_action( 'add_option_sw_atm_options', 'sw_atm_settings_backup_sync' );
add_action( 'update_option_sw_atm_schemes', 'sw_atm_settings_backup_sync' );
add_action( 'update_option_sw_atm_options', 'sw_atm_settings_backup_sync' );

// The custom CSS field was removed in 1.3.0 (WordPress.org guidelines); drop any value saved by earlier versions.
add_action( 'admin_init', function () {
    if ( false !== get_option( 'sw_atm_custom_css', false ) ) {
        delete_option( 'sw_atm_custom_css' );
    }
} );

/**
 * Build the "Report a bug" URL for space-works.net.
 * Data is passed in the URL fragment (#...) so it is not sent to the server log or analytics.
 * No license keys, e-mail addresses or full error messages are included.
 */
function sw_atm_report_url( $error_code = '' ) {
    $args = array(
        'plugin'  => SW_ATM_SLUG,
        'version' => SW_ATM_VER,
        'wp'      => get_bloginfo( 'version' ),
        'php'     => PHP_VERSION,
        'site'    => home_url( '/' ),
    );
    $error_code = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $error_code );
    if ( '' !== $error_code ) {
        $args['error_code'] = substr( $error_code, 0, 32 );
    }
    $args = apply_filters( 'sw_atm_report_args', $args );
    $args = array_intersect_key( (array) $args, array_flip( array( 'plugin', 'version', 'wp', 'php', 'site', 'error_code' ) ) );
    return 'https://space-works.net/report-issues/#' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
}

/**
 * Support / Feedback page on space-works.net.
 */
function sw_atm_support_url() {
    return add_query_arg( 'plugin', SW_ATM_SLUG, 'https://space-works.net/support/' );
}

function sw_atm_can_manage() { return current_user_can( 'manage_options' ); }

function sw_atm_get_schemes() {
    $schemes = get_option( 'sw_atm_schemes', array() );
    if ( empty( $schemes ) || ! is_array( $schemes ) ) {
        $schemes = array(
            array(
                'id'      => 'sw_atm_default',
                'name'    => 'SpaceWorks',
                'enabled' => 1,
                'color1'  => '#2271b1',
                'color2'  => '#135e96',
                'color3'  => '#72aee6',
                'color4'  => '#d63638',
                'text1'   => '#ffffff',
                'text2'   => '#ffffff',
            ),
        );
    }
    return $schemes;
}

function sw_atm_find_scheme( $id ) {
    $list = sw_atm_get_schemes();
    foreach ( $list as $s ) { if ( isset( $s['id'] ) && $s['id'] === $id ) { return $s; } }
    return $list[0];
}

/**
 * Login, toolbar and export options.
 *
 * @return array
 */
function sw_atm_option_defaults() {
    return array(
        'login_enabled' => 0,
        'login_scheme'  => '',
        'login_bg'      => 'light',
        'logo_id'       => 0,
        'toolbar_logo'  => 'wordpress',
        'front_toolbar' => 0,
    );
}

function sw_atm_get_option( $key ) {
    $opts = wp_parse_args( (array) get_option( 'sw_atm_options', array() ), sw_atm_option_defaults() );
    return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
}

require_once SW_ATM_PATH . 'includes/css.php';
require_once SW_ATM_PATH . 'includes/output.php';
require_once SW_ATM_PATH . 'includes/export.php';
require_once SW_ATM_PATH . 'includes/class-settings-page.php';
require_once SW_ATM_PATH . 'includes/class-sw-atm-footer.php';

add_action( 'init', function () {
    if ( ! is_admin() ) { return; }
    SW_ATM_Footer::register(
        array(
            'screens'     => array( 'settings_page_sw-atm' ),
            'name'        => __( 'Admin Theme Maker', 'spaceworks-admin-theme-maker' ),
            'version'     => SW_ATM_VER,
            'report_url'  => sw_atm_report_url(),
            'support_url' => sw_atm_support_url(),
            'css_url'     => SW_ATM_URL . 'assets/css/sw-footer.css',
        )
    );
} );

add_filter( 'plugin_action_links_' . plugin_basename( SW_ATM_FILE ), function ( $links ) {
    $settings = '<a href="' . esc_url( admin_url( 'options-general.php?page=sw-atm' ) ) . '">' . esc_html__( 'Settings', 'spaceworks-admin-theme-maker' ) . '</a>';
    array_unshift( $links, $settings );
    return $links;
} );

add_action( 'admin_enqueue_scripts', function( $hook ){
    if ( in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) ) {
        wp_enqueue_script( 'jquery' );
        $href = esc_url( admin_url( 'options-general.php?page=sw-atm' ) );
        $text = __( 'Configure Admin Themes', 'spaceworks-admin-theme-maker' );
        $js = 'jQuery(function($){var $row=$("#your-profile #color-picker").closest("tr, .user-admin-color-wrap"); if($row.length){ var $p=$("<p class=\"sw-atm-prof-link\"></p>").append($("<a>",{href:' . wp_json_encode( $href ) . ', text:' . wp_json_encode( $text ) . ', class:"button-link"})); if($row.is("tr")){$row.find("td").append($p);} else {$row.append($p);} } });';
        wp_add_inline_script( 'jquery', $js );
    }
} );

/**
 * Plugin row meta (Plugins screen): Report a bug / Support / Feedback / Donate via PayPal.
 */
add_filter( 'plugin_row_meta', function ( $links, $file ) {
    if ( plugin_basename( SW_ATM_FILE ) !== $file ) {
        return $links;
    }
    $links[] = '<a href="' . esc_url( sw_atm_report_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Report a bug', 'spaceworks-admin-theme-maker' ) . '</a>';
    $links[] = '<a href="' . esc_url( sw_atm_support_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Support / Feedback', 'spaceworks-admin-theme-maker' ) . '</a>';
    $links[] = '<a href="' . esc_url( 'https://paypal.me/spaceworksnet' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Donate via PayPal', 'spaceworks-admin-theme-maker' ) . '</a>';
    return $links;
}, 10, 2 );
