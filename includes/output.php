<?php
/**
 * Applies the saved themes: admin screens, toolbar on the front end, login screen and logos.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Register every enabled theme as an admin color scheme.
 * No stylesheet URL is given (like the core "Default" scheme); the CSS is printed in the page head.
 */
add_action( 'admin_init', function () {
    foreach ( sw_atm_get_schemes() as $s ) {
        if ( empty( $s['enabled'] ) ) { continue; }
        $c    = sw_atm_scheme_colors( $s );
        $name = ! empty( $s['name'] ) ? $s['name'] : __( 'Custom Admin Theme', 'spaceworks-admin-theme-maker' );
        wp_admin_css_color( sanitize_key( $s['id'] ), $name, false, array( $c['color1'], $c['color2'], $c['color3'], $c['color4'] ), array( 'base' => $c['text1'], 'focus' => $c['color3'], 'current' => $c['text1'] ) );
    }
}, 1 );

/**
 * The enabled theme the current user picked in their profile, or null.
 *
 * @return array|null
 */
function sw_atm_current_user_scheme() {
    if ( ! is_user_logged_in() ) { return null; }
    $color = get_user_option( 'admin_color' );
    if ( ! $color ) { return null; }
    foreach ( sw_atm_get_schemes() as $s ) {
        if ( ! empty( $s['enabled'] ) && isset( $s['id'] ) && sanitize_key( $s['id'] ) === $color ) {
            return $s;
        }
    }
    return null;
}

/**
 * Add CSS as an inline style on an empty, registered stylesheet handle.
 * The CSS is built only from validated colors and fixed rules.
 *
 * @param string $handle Style handle.
 * @param array  $deps   Stylesheets this one must come after.
 * @param string $css    CSS.
 */
function sw_atm_add_style( $handle, $deps, $css ) {
    wp_register_style( $handle, false, $deps, SW_ATM_VER );
    wp_enqueue_style( $handle );
    wp_add_inline_style( $handle, wp_strip_all_tags( $css ) );
}

// Admin screens (block editor included). After the core admin colors stylesheet.
add_action( 'admin_enqueue_scripts', function () {
    $s = sw_atm_current_user_scheme();
    if ( $s ) {
        sw_atm_add_style( 'sw-atm-scheme', array( 'colors' ), sw_atm_build_css( $s ) );
    }
}, 99 );

// Customizer controls.
add_action( 'customize_controls_enqueue_scripts', function () {
    $s = sw_atm_current_user_scheme();
    if ( $s ) {
        sw_atm_add_style( 'sw-atm-scheme', array( 'customize-controls' ), sw_atm_build_css( $s ) );
    }
}, 99 );

// Toolbar while viewing the site.
add_action( 'wp_enqueue_scripts', function () {
    if ( ! sw_atm_get_option( 'front_toolbar' ) || ! is_admin_bar_showing() ) { return; }
    $s = sw_atm_current_user_scheme();
    if ( $s ) {
        sw_atm_add_style( 'sw-atm-toolbar', array( 'admin-bar' ), sw_atm_css_vars( $s, '#wpadminbar', false ) . sw_atm_minify( sw_atm_css_toolbar() ) );
    }
}, 99 );

/**
 * URL of the logo image, or ''.
 *
 * @return string
 */
function sw_atm_logo_url() {
    $id = (int) sw_atm_get_option( 'logo_id' );
    if ( ! $id ) { return ''; }
    $url = wp_get_attachment_image_url( $id, 'medium' );
    return $url ? $url : '';
}

// Login screen. Printed after login.css.
add_action( 'login_enqueue_scripts', function () {
    if ( ! sw_atm_get_option( 'login_enabled' ) ) { return; }
    $css    = '';
    $scheme = sw_atm_find_scheme( (string) sw_atm_get_option( 'login_scheme' ) );
    if ( $scheme ) {
        $css .= sw_atm_css_vars( $scheme, 'body.login', false ) . sw_atm_css_login( 'base' === sw_atm_get_option( 'login_bg' ) );
    }
    $logo = sw_atm_logo_url();
    if ( $logo ) {
        $css .= '.login h1 a{background-image:url("' . esc_url_raw( $logo ) . '");background-size:contain;background-position:center;width:100%;max-width:320px;height:84px;}';
    }
    if ( $css ) {
        sw_atm_add_style( 'sw-atm-login', array( 'login' ), $css );
    }
}, 99 );

add_filter( 'login_headerurl', function ( $url ) {
    return ( sw_atm_get_option( 'login_enabled' ) && sw_atm_logo_url() ) ? home_url( '/' ) : $url;
} );

add_filter( 'login_headertext', function ( $text ) {
    return ( sw_atm_get_option( 'login_enabled' ) && sw_atm_logo_url() ) ? get_bloginfo( 'name', 'display' ) : $text;
} );

// Toolbar logo (top left): WordPress (default), the uploaded logo, or nothing.
add_action( 'admin_bar_menu', function ( $bar ) {
    $mode = sw_atm_get_option( 'toolbar_logo' );
    if ( 'hide' === $mode ) {
        $bar->remove_node( 'wp-logo' );
        return;
    }
    if ( 'logo' === $mode && sw_atm_logo_url() ) {
        $bar->remove_node( 'wp-logo' );
        $bar->add_node(
            array(
                'id'    => 'sw-atm-logo',
                'title' => '<img src="' . esc_url( sw_atm_logo_url() ) . '" alt="' . esc_attr( get_bloginfo( 'name', 'display' ) ) . '" style="height:20px;width:auto;max-width:120px;vertical-align:middle;margin-top:-3px;" />',
                'href'  => is_admin() ? home_url( '/' ) : admin_url(),
                'meta'  => array( 'class' => 'sw-atm-logo' ),
            )
        );
    }
}, 11 );
