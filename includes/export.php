<?php
/**
 * Export the current settings as PHP code for functions.php, so the plugin can be removed.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Build the code. Every value is written with var_export(), so it is a plain PHP literal.
 *
 * @return string
 */
function sw_atm_export_code() {
    $schemes = array();
    foreach ( sw_atm_get_schemes() as $s ) {
        if ( empty( $s['enabled'] ) ) { continue; }
        $c  = sw_atm_scheme_colors( $s );
        $id = sanitize_key( $s['id'] );
        $schemes[ $id ] = array(
            'name'    => ! empty( $s['name'] ) ? sanitize_text_field( $s['name'] ) : 'Custom Admin Theme',
            'colors'  => array( $c['color1'], $c['color2'], $c['color3'], $c['color4'] ),
            'icons'   => array( 'base' => $c['text1'], 'focus' => $c['color3'], 'current' => $c['text1'] ),
            'vars'    => sw_atm_css_vars( $s ),
            'toolbar' => sw_atm_css_vars( $s, '#wpadminbar', false ),
        );
    }

    $login_css = '';
    if ( sw_atm_get_option( 'login_enabled' ) ) {
        $scheme = sw_atm_find_scheme( (string) sw_atm_get_option( 'login_scheme' ) );
        if ( $scheme ) {
            $login_css .= sw_atm_css_vars( $scheme, 'body.login', false ) . sw_atm_css_login( 'base' === sw_atm_get_option( 'login_bg' ) );
        }
    }
    $logo = sw_atm_logo_url();
    if ( $logo && sw_atm_get_option( 'login_enabled' ) ) {
        $login_css .= '.login h1 a{background-image:url("' . esc_url_raw( $logo ) . '");background-size:contain;background-position:center;width:100%;max-width:320px;height:84px;}';
    }
    $toolbar_logo = sw_atm_get_option( 'toolbar_logo' );
    if ( 'logo' === $toolbar_logo && ! $logo ) {
        $toolbar_logo = 'wordpress';
    }

    $e = 'sw_atm_export_value';

    $lines   = array();
    $lines[] = '/**';
    $lines[] = ' * Admin color schemes' . ( $login_css ? ', login screen' : '' ) . ( 'wordpress' !== $toolbar_logo ? ', toolbar logo' : '' ) . '.';
    $lines[] = ' * Exported from SpaceWorks Admin Theme Maker ' . SW_ATM_VER . ' on ' . gmdate( 'Y-m-d' ) . ' (https://space-works.net/).';
    $lines[] = ' * Paste into the functions.php of a child theme or into a code snippets plugin.';
    $lines[] = ' * While the plugin is active this code does nothing, so you can paste it first and then delete the plugin.';
    $lines[] = ' */';
    $lines[] = "add_action( 'after_setup_theme', function () {";
    $lines[] = "\tif ( defined( 'SW_ATM_VER' ) ) {";
    $lines[] = "\t\treturn; // SpaceWorks Admin Theme Maker is active.";
    $lines[] = "\t}";
    $lines[] = "\t\$schemes   = " . $e( $schemes, 1 ) . ';';
    $lines[] = "\t\$admin_css = " . $e( sw_atm_minify( sw_atm_css_admin() . sw_atm_css_toolbar() ) ) . ';';
    $lines[] = "\t\$current   = function () use ( \$schemes ) {";
    $lines[] = "\t\t\$id = is_user_logged_in() ? get_user_option( 'admin_color' ) : '';";
    $lines[] = "\t\treturn ( \$id && isset( \$schemes[ \$id ] ) ) ? \$schemes[ \$id ] : null;";
    $lines[] = "\t};";
    $lines[] = "\tadd_action( 'admin_init', function () use ( \$schemes ) {";
    $lines[] = "\t\tforeach ( \$schemes as \$id => \$s ) {";
    $lines[] = "\t\t\twp_admin_css_color( \$id, \$s['name'], false, \$s['colors'], \$s['icons'] );";
    $lines[] = "\t\t}";
    $lines[] = "\t}, 1 );";
    $lines[] = "\t\$add_css   = function ( \$handle, \$deps, \$css ) {";
    $lines[] = "\t\twp_register_style( \$handle, false, \$deps );";
    $lines[] = "\t\twp_enqueue_style( \$handle );";
    $lines[] = "\t\twp_add_inline_style( \$handle, \$css );";
    $lines[] = "\t};";
    $lines[] = "\tadd_action( 'admin_enqueue_scripts', function () use ( \$current, \$add_css, \$admin_css ) {";
    $lines[] = "\t\t\$s = \$current();";
    $lines[] = "\t\tif ( \$s ) {";
    $lines[] = "\t\t\t\$add_css( 'sw-atm-scheme', array( 'colors' ), \$s['vars'] . \$admin_css );";
    $lines[] = "\t\t}";
    $lines[] = "\t}, 99 );";
    $lines[] = "\tadd_action( 'customize_controls_enqueue_scripts', function () use ( \$current, \$add_css, \$admin_css ) {";
    $lines[] = "\t\t\$s = \$current();";
    $lines[] = "\t\tif ( \$s ) {";
    $lines[] = "\t\t\t\$add_css( 'sw-atm-scheme', array( 'customize-controls' ), \$s['vars'] . \$admin_css );";
    $lines[] = "\t\t}";
    $lines[] = "\t}, 99 );";
    if ( sw_atm_get_option( 'front_toolbar' ) ) {
        $lines[] = "\t\$toolbar_css = " . $e( sw_atm_minify( sw_atm_css_toolbar() ) ) . ';';
        $lines[] = "\tadd_action( 'wp_enqueue_scripts', function () use ( \$current, \$add_css, \$toolbar_css ) {";
        $lines[] = "\t\t\$s = \$current();";
        $lines[] = "\t\tif ( \$s && is_admin_bar_showing() ) {";
        $lines[] = "\t\t\t\$add_css( 'sw-atm-toolbar', array( 'admin-bar' ), \$s['toolbar'] . \$toolbar_css );";
        $lines[] = "\t\t}";
        $lines[] = "\t}, 99 );";
    }
    if ( $login_css ) {
        $lines[] = "\tadd_action( 'login_enqueue_scripts', function () use ( \$add_css ) {";
        $lines[] = "\t\t\$add_css( 'sw-atm-login', array( 'login' ), " . $e( $login_css ) . " );";
        $lines[] = "\t}, 99 );";
        if ( $logo ) {
            $lines[] = "\tadd_filter( 'login_headerurl', function () { return home_url( '/' ); } );";
            $lines[] = "\tadd_filter( 'login_headertext', function () { return get_bloginfo( 'name', 'display' ); } );";
        }
    }
    if ( 'hide' === $toolbar_logo ) {
        $lines[] = "\tadd_action( 'admin_bar_menu', function ( \$bar ) { \$bar->remove_node( 'wp-logo' ); }, 11 );";
    } elseif ( 'logo' === $toolbar_logo ) {
        $lines[] = "\tadd_action( 'admin_bar_menu', function ( \$bar ) {";
        $lines[] = "\t\t\$bar->remove_node( 'wp-logo' );";
        $lines[] = "\t\t\$bar->add_node( array(";
        $lines[] = "\t\t\t'id'    => 'sw-atm-logo',";
        $lines[] = "\t\t\t'title' => '<img src=\"' . esc_url( " . $e( $logo ) . " ) . '\" alt=\"' . esc_attr( get_bloginfo( 'name', 'display' ) ) . '\" style=\"height:20px;width:auto;max-width:120px;vertical-align:middle;margin-top:-3px;\" />',";
        $lines[] = "\t\t\t'href'  => is_admin() ? home_url( '/' ) : admin_url(),";
        $lines[] = "\t\t) );";
        $lines[] = "\t}, 11 );";
    }
    $lines[] = '}, 1 );';

    return implode( "\n", $lines ) . "\n";
}

/**
 * Write a value as a PHP literal (strings, integers and arrays only), indented with tabs.
 *
 * @param mixed $v     Value.
 * @param int   $depth Indent level of the line the value starts on.
 * @return string
 */
function sw_atm_export_value( $v, $depth = 1 ) {
    if ( is_array( $v ) ) {
        if ( ! $v ) {
            return 'array()';
        }
        $pad   = str_repeat( "\t", $depth + 1 );
        $list  = array_keys( $v ) === range( 0, count( $v ) - 1 );
        $items = array();
        foreach ( $v as $k => $item ) {
            $items[] = $pad . ( $list ? '' : sw_atm_export_value( (string) $k ) . ' => ' ) . sw_atm_export_value( $item, $depth + 1 ) . ',';
        }
        return "array(\n" . implode( "\n", $items ) . "\n" . str_repeat( "\t", $depth ) . ')';
    }
    if ( is_int( $v ) ) {
        return (string) $v;
    }
    return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), (string) $v ) . "'";
}
