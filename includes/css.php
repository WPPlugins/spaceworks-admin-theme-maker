<?php
/**
 * Builds the admin color scheme stylesheet for one saved theme.
 *
 * Roles (same keys as earlier versions, so saved themes keep working):
 *   color1 = Base: left menu and toolbar background.
 *   color2 = Submenu & hover: submenus, toolbar dropdowns, hovered and current menu items.
 *   color3 = Highlight: text and icons of hovered / current items on the menu and toolbar.
 *   color4 = Notification: update and comment counters, recovery mode.
 *   text1  = Text on Base, text2 = Text on Submenu.
 *   color5 = Buttons & links (optional, new in 1.3.0): buttons, links, form controls and the
 *            block editor / WooCommerce accent. Uses color1 when empty. Text on it is chosen automatically.
 *
 * The selectors follow the stylesheets of the core admin color schemes (wp-admin/css/colors/),
 * so the same screens are covered as with the built-in schemes.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Convert a validated "#rrggbb" or "#rgb" color to array( r, g, b ).
 */
function sw_atm_hex_to_rgb( $hex ) {
    $hex = ltrim( (string) $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
        return array( 0, 0, 0 );
    }
    return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

/**
 * Readable text color (white or near black) on the given background.
 */
function sw_atm_text_on( $hex ) {
    $lin = function ( $v ) {
        $v /= 255;
        return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
    };
    list( $r, $g, $b ) = sw_atm_hex_to_rgb( $hex );
    $l = 0.2126 * $lin( $r ) + 0.7152 * $lin( $g ) + 0.0722 * $lin( $b );
    // Contrast with white vs. with #1d2327 (luminance about 0.016).
    return ( 1.05 / ( $l + 0.05 ) ) >= ( ( $l + 0.05 ) / 0.066 ) ? '#ffffff' : '#1d2327';
}

/**
 * Darken (negative $amount) or lighten (positive) a color by a fraction of 1 in HSL lightness.
 */
function sw_atm_shade( $hex, $amount ) {
    list( $r, $g, $b ) = array_map( function ( $v ) { return $v / 255; }, sw_atm_hex_to_rgb( $hex ) );
    $max = max( $r, $g, $b );
    $min = min( $r, $g, $b );
    $l   = ( $max + $min ) / 2;
    $h   = 0;
    $s   = 0;
    if ( $max !== $min ) {
        $d = $max - $min;
        $s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
        if ( $max === $r ) {
            $h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
        } elseif ( $max === $g ) {
            $h = ( $b - $r ) / $d + 2;
        } else {
            $h = ( $r - $g ) / $d + 4;
        }
        $h /= 6;
    }
    $l = max( 0, min( 1, $l + $amount ) );
    if ( 0 == $s ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- float.
        $r = $g = $b = $l;
    } else {
        $q   = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
        $p   = 2 * $l - $q;
        $hue = function ( $t ) use ( $p, $q ) {
            if ( $t < 0 ) { $t += 1; }
            if ( $t > 1 ) { $t -= 1; }
            if ( $t < 1 / 6 ) { return $p + ( $q - $p ) * 6 * $t; }
            if ( $t < 1 / 2 ) { return $q; }
            if ( $t < 2 / 3 ) { return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6; }
            return $p;
        };
        $r = $hue( $h + 1 / 3 );
        $g = $hue( $h );
        $b = $hue( $h - 1 / 3 );
    }
    return sprintf( '#%02x%02x%02x', round( $r * 255 ), round( $g * 255 ), round( $b * 255 ) );
}

/**
 * Validated colors of a scheme, with defaults.
 *
 * @param array $scheme Saved theme.
 * @return array
 */
function sw_atm_scheme_colors( $scheme ) {
    $defaults = array(
        'color1' => '#2271b1',
        'color2' => '#135e96',
        'color3' => '#72aee6',
        'color4' => '#d63638',
        'text1'  => '#ffffff',
        'text2'  => '#ffffff',
    );
    $out = array();
    foreach ( $defaults as $k => $v ) {
        $c         = isset( $scheme[ $k ] ) ? sanitize_hex_color( $scheme[ $k ] ) : '';
        $out[ $k ] = $c ? $c : $v;
    }
    // Buttons & links color: optional, the Base color when empty.
    $a             = isset( $scheme['color5'] ) ? sanitize_hex_color( $scheme['color5'] ) : '';
    $out['accent'] = $a ? $a : $out['color1'];
    return $out;
}

/**
 * CSS custom properties for a scheme. Every value is a color validated by sanitize_hex_color().
 *
 * @param array  $scheme   Saved theme.
 * @param string $selector Where to set the properties.
 * @param bool   $wp_vars  Also set --wp-admin-theme-color (admin screens only).
 * @return string
 */
function sw_atm_css_vars( $scheme, $selector = ':root, body', $wp_vars = true ) {
    $c    = sw_atm_scheme_colors( $scheme );
    $vars = array(
        '--sw-atm-c1'      => $c['color1'],
        '--sw-atm-c2'      => $c['color2'],
        '--sw-atm-c3'      => $c['color3'],
        '--sw-atm-c4'      => $c['color4'],
        '--sw-atm-t1'      => $c['text1'],
        '--sw-atm-t2'      => $c['text2'],
        '--sw-atm-c1-dark' => sw_atm_shade( $c['color1'], -0.08 ),
        '--sw-atm-a'       => $c['accent'],
        '--sw-atm-a-dark'  => sw_atm_shade( $c['accent'], -0.08 ),
        '--sw-atm-ta'      => sw_atm_text_on( $c['accent'] ),
        '--sw-atm-c4-dark' => sw_atm_shade( $c['color4'], -0.08 ),
    );
    $d10 = sw_atm_shade( $c['accent'], -0.05 );
    $d20 = sw_atm_shade( $c['accent'], -0.1 );
    if ( $wp_vars ) {
        // Block editor, WooCommerce admin (React) screens, command palette and other @wordpress/components UI.
        $vars = array_merge(
            $vars,
            array(
                '--wp-admin-theme-color'                => $c['accent'],
                '--wp-admin-theme-color--rgb'           => implode( ', ', sw_atm_hex_to_rgb( $c['accent'] ) ),
                '--wp-admin-theme-color-darker-10'      => $d10,
                '--wp-admin-theme-color-darker-10--rgb' => implode( ', ', sw_atm_hex_to_rgb( $d10 ) ),
                '--wp-admin-theme-color-darker-20'      => $d20,
                '--wp-admin-theme-color-darker-20--rgb' => implode( ', ', sw_atm_hex_to_rgb( $d20 ) ),
            )
        );
    }
    $decl = '';
    foreach ( $vars as $k => $v ) {
        $decl .= $k . ':' . $v . ';';
    }
    $out = $selector . '{' . $decl . '}';
    if ( $wp_vars ) {
        // WordPress 7.x editors set these on a wrapper element (inline style) from a fixed list of the core
        // schemes, so a custom scheme falls back to the default blue. Override them there.
        $a     = $c['accent'];
        $ta    = sw_atm_text_on( $a );
        $ad    = sw_atm_shade( $a, -0.08 );
        $theme = array(
            '--wp-admin-theme-color'                => $a,
            '--wp-admin-theme-color--rgb'           => implode( ', ', sw_atm_hex_to_rgb( $a ) ),
            '--wp-admin-theme-color-darker-10'      => $d10,
            '--wp-admin-theme-color-darker-10--rgb' => implode( ', ', sw_atm_hex_to_rgb( $d10 ) ),
            '--wp-admin-theme-color-darker-20'      => $d20,
            '--wp-admin-theme-color-darker-20--rgb' => implode( ', ', sw_atm_hex_to_rgb( $d20 ) ),
            '--wpds-color-background-interactive-brand-strong'        => $a,
            '--wpds-color-background-interactive-brand-strong-active' => $ad,
            '--wpds-color-foreground-interactive-brand-strong'        => $ta,
            '--wpds-color-foreground-interactive-brand-strong-active' => $ta,
            '--wpds-color-background-interactive-brand-weak-active'   => 'color-mix(in srgb, ' . $a . ' 12%, #fff)',
            '--wpds-color-foreground-interactive-brand'               => $a,
            '--wpds-color-foreground-interactive-brand-active'        => $ad,
            '--wpds-color-background-thumb-brand'                     => $a,
            '--wpds-color-background-thumb-brand-active'              => $a,
            '--wpds-color-stroke-focus'                               => $a,
            '--wpds-color-stroke-interactive-brand'                   => $a,
            '--wpds-color-stroke-interactive-brand-active'            => $ad,
            '--wpds-color-stroke-surface-brand-strong'                => $a,
            '--wpds-color-stroke-surface-brand'                       => 'color-mix(in srgb, ' . $a . ' 35%, #fff)',
            '--wpds-color-background-surface-brand'                   => 'color-mix(in srgb, ' . $a . ' 8%, #fff)',
        );
        $decl = '';
        foreach ( $theme as $k => $v ) {
            $decl .= $k . ':' . $v . ' !important;';
        }
        $out .= '[style*="--wp-admin-theme-color"],[style*="--wpds-color"]{' . $decl . '}';
    }
    return $out;
}

/**
 * Full stylesheet of a scheme for the admin screens.
 *
 * @param array $scheme Saved theme.
 * @return string
 */
function sw_atm_build_css( $scheme ) {
    return sw_atm_css_vars( $scheme ) . sw_atm_minify( sw_atm_css_admin() . sw_atm_css_toolbar() );
}

/**
 * Remove comments and extra white space.
 *
 * @param string $css CSS.
 * @return string
 */
function sw_atm_minify( $css ) {
    $css = preg_replace( '#/\*.*?\*/#s', '', $css );
    $css = preg_replace( '/\s+/', ' ', $css );
    $css = preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
    return trim( $css );
}

/**
 * Login screen rules. Uses the same custom properties.
 *
 * @param bool $base_background Use the Base color as the page background.
 * @return string
 */
function sw_atm_css_login( $base_background ) {
    $css = <<<'CSS'
.login .button-primary, .wp-core-ui.login .button-primary { background: var(--sw-atm-a); border-color: var(--sw-atm-a); color: var(--sw-atm-ta); }
.login .button-primary:hover, .login .button-primary:focus { background: var(--sw-atm-a-dark); border-color: var(--sw-atm-a-dark); color: var(--sw-atm-ta); }
.login .button-primary:focus { box-shadow: 0 0 0 1px #fff, 0 0 0 3px var(--sw-atm-a); }
.login .button.wp-hide-pw { color: var(--sw-atm-a); }
.login input[type=text]:focus, .login input[type=password]:focus, .login input[type=email]:focus, .login input[type=checkbox]:focus { border-color: var(--sw-atm-a); box-shadow: 0 0 0 1px var(--sw-atm-a); }
.login input[type=checkbox]:checked { background-color: var(--sw-atm-a); border-color: var(--sw-atm-a); }
.login .message, .login .notice-info { border-left-color: var(--sw-atm-a); }
.login #nav a, .login #backtoblog a, .login .privacy-policy-link { color: var(--sw-atm-a); }
.login #nav a:hover, .login #backtoblog a:hover, .login .privacy-policy-link:hover { color: var(--sw-atm-a-dark); }
CSS;
    if ( $base_background ) {
        $css .= <<<'CSS'
body.login { background: var(--sw-atm-c1); }
.login #nav a, .login #backtoblog a, .login .privacy-policy-link, .login #nav, .login .language-switcher label { color: var(--sw-atm-t1); }
.login #nav a:hover, .login #backtoblog a:hover, .login .privacy-policy-link:hover { color: var(--sw-atm-c3); }
.login form { border: 0; }
.login .language-switcher .button { color: var(--sw-atm-t1); border-color: var(--sw-atm-t1); background: transparent; }
.login .language-switcher .button:hover, .login .language-switcher .button:focus { color: var(--sw-atm-c3); border-color: var(--sw-atm-c3); }
CSS;
    }
    return sw_atm_minify( $css );
}

/**
 * Admin screen rules (everything but the toolbar). Uses only the custom properties.
 */
function sw_atm_css_admin() {
    return <<<'CSS'
/* Links */
a { color: var(--sw-atm-a); }
a:hover, a:active, a:focus { color: var(--sw-atm-a-dark); }
#post-body .misc-pub-post-status:before, #post-body #visibility:before, .curtime #timestamp:before, #post-body .misc-pub-revisions:before, span.wp-media-buttons-icon:before { color: currentColor; }
.wp-core-ui .button-link, .wp-core-ui .button.button-link { color: var(--sw-atm-a); }
.wp-core-ui .button-link:hover, .wp-core-ui .button-link:active, .wp-core-ui .button.button-link:hover, .wp-core-ui .button.button-link:active { color: var(--sw-atm-a-dark); }
.wp-core-ui .button-link:focus, .wp-core-ui .button.button-link:focus { color: var(--sw-atm-a); box-shadow: 0 0 0 2px var(--sw-atm-a); }
.view-switch a.current:before { color: var(--sw-atm-a); }
.view-switch a:hover:before { color: var(--sw-atm-c4); }

/* Forms */
input[type=checkbox]:checked, input[type=radio]:checked { background-color: var(--sw-atm-a); border-color: var(--sw-atm-a); }
input[type=radio]:checked::before { background-color: #fff; }
input[type=text]:focus, input[type=password]:focus, input[type=color]:focus, input[type=date]:focus, input[type=datetime]:focus, input[type=datetime-local]:focus, input[type=email]:focus, input[type=month]:focus, input[type=number]:focus, input[type=search]:focus, input[type=tel]:focus, input[type=time]:focus, input[type=url]:focus, input[type=week]:focus, input[type=checkbox]:focus, input[type=radio]:focus, select:focus, textarea:focus, .wp-core-ui select:focus { border-color: var(--sw-atm-a); box-shadow: 0 0 0 1px var(--sw-atm-a); }
.wp-tags-autocomplete .ui-state-focus, .wp-tags-autocomplete [aria-selected=true] { background-color: var(--sw-atm-a); color: var(--sw-atm-ta); }
#pass1:focus, #pass1-text:focus, .mailserver-pass-wrap .button.wp-hide-pw:focus { border-color: var(--sw-atm-a); box-shadow: 0 0 0 1px var(--sw-atm-a); }

/* Buttons */
.wp-core-ui .button:where(:not(.button-link)), .wp-core-ui .button-secondary, .wrap .page-title-action, .wrap .add-new-h2 { color: var(--sw-atm-a); border-color: var(--sw-atm-a); }
.wp-core-ui .button:where(:not(.button-link)):hover, .wp-core-ui .button-secondary:hover, .wrap .page-title-action:hover, .wrap .add-new-h2:hover { color: var(--sw-atm-a-dark); border-color: var(--sw-atm-a-dark); background-color: color-mix(in srgb, var(--sw-atm-a) 8%, #fff); }
.wp-core-ui .button:where(:not(.button-link)):focus, .wp-core-ui .button-secondary:focus, .wrap .page-title-action:focus, .wrap .add-new-h2:focus { color: var(--sw-atm-a-dark); border-color: var(--sw-atm-a); box-shadow: 0 0 0 1px var(--sw-atm-a); }
.wp-core-ui .button:where(:not(.button-link)):active, .wp-core-ui .button-secondary:active, .wrap .page-title-action:active { color: var(--sw-atm-a-dark); border-color: var(--sw-atm-a-dark); background-color: color-mix(in srgb, var(--sw-atm-a) 14%, #fff); }
.wp-core-ui .button-primary, .wp-core-ui .button-primary.button, .components-button.is-primary, .components-button.is-primary:enabled { background: var(--sw-atm-a); border-color: var(--sw-atm-a); color: var(--sw-atm-ta); }
.wp-core-ui .button-primary:hover, .wp-core-ui .button-primary:active, .wp-core-ui .button-primary.active, .wp-core-ui .button-primary.active:hover, .components-button.is-primary:hover:not(:disabled) { background: var(--sw-atm-a-dark); border-color: var(--sw-atm-a-dark); color: var(--sw-atm-ta); }
.wp-core-ui .button-primary:focus, .wp-core-ui .button-primary.active:focus { background: var(--sw-atm-a); border-color: var(--sw-atm-a); color: var(--sw-atm-ta); box-shadow: 0 0 0 1px #fff, 0 0 0 3px var(--sw-atm-a); }
.wp-core-ui .button-group > .button.active { border-color: var(--sw-atm-a); }
.wp-core-ui .button-primary[disabled], .wp-core-ui .button-primary:disabled, .wp-core-ui .button-primary.disabled { background: #f6f7f7 !important; border-color: #dcdcde !important; color: #a7aaad !important; }

/* Tabs */
.nav-tab-active, .nav-tab-active:hover, .nav-tab-active:focus, .about-wrap .nav-tab-active { border-bottom-color: var(--sw-atm-a); }
.theme-section.current, .theme-filter.current { border-bottom-color: var(--sw-atm-a); }

/* Notices: keep the meaning colors (success, warning, error) and only theme the info notice. */
.notice-info { border-left-color: var(--sw-atm-a); }

/* Helper classes used by core and plugins */
.wp-ui-primary { color: var(--sw-atm-t1); background-color: var(--sw-atm-c1); }
.wp-ui-text-primary { color: var(--sw-atm-c1); }
.wp-ui-highlight { color: var(--sw-atm-t1); background-color: var(--sw-atm-c2); }
.wp-ui-text-highlight { color: var(--sw-atm-c3); }
.wp-ui-notification { color: #fff; background-color: var(--sw-atm-c4); }
.wp-ui-text-notification { color: var(--sw-atm-c4); }
.wp-ui-text-icon { color: var(--sw-atm-t1); }

/* Left menu */
#adminmenuback, #adminmenuwrap, #adminmenu { background: var(--sw-atm-c1); }
#adminmenu a { color: var(--sw-atm-t1); }
#adminmenu div.wp-menu-image:before, #adminmenu div.wp-menu-image svg { color: var(--sw-atm-t1); opacity: .75; }
#adminmenu a:hover, #adminmenu li.menu-top:hover, #adminmenu li.opensub > a.menu-top, #adminmenu li > a.menu-top:focus { color: var(--sw-atm-c3); background-color: var(--sw-atm-c2); }
#adminmenu li.menu-top:hover div.wp-menu-image:before, #adminmenu li.opensub > a.menu-top div.wp-menu-image:before, #adminmenu li > a.menu-top:focus div.wp-menu-image:before, #adminmenu li.menu-top:hover div.wp-menu-image svg, #adminmenu li.opensub > a.menu-top div.wp-menu-image svg { color: var(--sw-atm-c3); opacity: 1; }
#adminmenu .wp-submenu, #adminmenu .wp-has-current-submenu .wp-submenu, #adminmenu .wp-has-current-submenu.opensub .wp-submenu, #adminmenu a.wp-has-current-submenu:focus + .wp-submenu, .folded #adminmenu .wp-has-current-submenu .wp-submenu { background: var(--sw-atm-c2); }
#adminmenu li.wp-has-submenu.wp-not-current-submenu.opensub:hover:after, #adminmenu li.wp-has-submenu.wp-not-current-submenu:focus-within:after { border-right-color: var(--sw-atm-c2); }
#adminmenu .wp-submenu .wp-submenu-head { color: var(--sw-atm-t2); }
#adminmenu .wp-submenu a, #adminmenu .wp-has-current-submenu .wp-submenu a, .folded #adminmenu .wp-has-current-submenu .wp-submenu a, #adminmenu a.wp-has-current-submenu:focus + .wp-submenu a, #adminmenu .wp-has-current-submenu.opensub .wp-submenu a { color: var(--sw-atm-t2); opacity: .85; }
#adminmenu .wp-submenu a:focus, #adminmenu .wp-submenu a:hover, #adminmenu .wp-has-current-submenu .wp-submenu a:focus, #adminmenu .wp-has-current-submenu .wp-submenu a:hover, .folded #adminmenu .wp-has-current-submenu .wp-submenu a:focus, .folded #adminmenu .wp-has-current-submenu .wp-submenu a:hover, #adminmenu a.wp-has-current-submenu:focus + .wp-submenu a:focus, #adminmenu a.wp-has-current-submenu:focus + .wp-submenu a:hover, #adminmenu .wp-has-current-submenu.opensub .wp-submenu a:focus, #adminmenu .wp-has-current-submenu.opensub .wp-submenu a:hover { color: var(--sw-atm-c3); opacity: 1; }
#adminmenu .wp-submenu li.current a, #adminmenu a.wp-has-current-submenu:focus + .wp-submenu li.current a, #adminmenu .wp-has-current-submenu.opensub .wp-submenu li.current a { color: var(--sw-atm-t2); opacity: 1; font-weight: 600; box-shadow: inset 3px 0 0 var(--sw-atm-c3); }
#adminmenu .wp-submenu li.current a:hover, #adminmenu .wp-submenu li.current a:focus { color: var(--sw-atm-c3); }
ul#adminmenu a.wp-has-current-submenu:after, ul#adminmenu > li.current > a.current:after { border-right-color: #f0f0f1; }
#adminmenu li.current a.menu-top, #adminmenu li.wp-has-current-submenu a.wp-has-current-submenu, #adminmenu li.wp-has-current-submenu .wp-submenu .wp-submenu-head, .folded #adminmenu li.current.menu-top { color: var(--sw-atm-t1); background: var(--sw-atm-c2); }
#adminmenu li.wp-has-current-submenu div.wp-menu-image:before, #adminmenu a.current:hover div.wp-menu-image:before, #adminmenu li.current div.wp-menu-image:before, #adminmenu li.wp-has-current-submenu a:focus div.wp-menu-image:before, #adminmenu li.wp-has-current-submenu.opensub div.wp-menu-image:before, #adminmenu li:hover div.wp-menu-image:before, #adminmenu li a:focus div.wp-menu-image:before, #adminmenu li.opensub div.wp-menu-image:before, #adminmenu li.wp-has-current-submenu div.wp-menu-image svg, #adminmenu li.current div.wp-menu-image svg { color: var(--sw-atm-c3); opacity: 1; }
#adminmenu .awaiting-mod, #adminmenu .update-plugins, #adminmenu .menu-counter { color: #fff; background: var(--sw-atm-c4); }
#adminmenu li.current a .awaiting-mod, #adminmenu li a.wp-has-current-submenu .update-plugins, #adminmenu li:hover a .awaiting-mod, #adminmenu li.menu-top:hover > a .update-plugins { color: #fff; background: var(--sw-atm-c4-dark); }
#collapse-button { color: var(--sw-atm-t1); opacity: .75; }
#collapse-button:hover, #collapse-button:focus { color: var(--sw-atm-c3); opacity: 1; }

/* Pointers */
.wp-pointer .wp-pointer-content h3 { background-color: var(--sw-atm-a); border-color: var(--sw-atm-a-dark); color: var(--sw-atm-ta); }
.wp-pointer .wp-pointer-content h3:before { color: var(--sw-atm-a); }
.wp-pointer.wp-pointer-top .wp-pointer-arrow, .wp-pointer.wp-pointer-top .wp-pointer-arrow-inner, .wp-pointer.wp-pointer-undefined .wp-pointer-arrow, .wp-pointer.wp-pointer-undefined .wp-pointer-arrow-inner { border-bottom-color: var(--sw-atm-a); }

/* Media */
.media-item .bar, .media-progress-bar div { background-color: var(--sw-atm-a); }
.details.attachment { box-shadow: inset 0 0 0 3px #fff, inset 0 0 0 7px var(--sw-atm-a); }
.attachment.details .check { background-color: var(--sw-atm-a); box-shadow: 0 0 0 1px #fff, 0 0 0 2px var(--sw-atm-a); }
.media-selection .attachment.selection.details .thumbnail { box-shadow: 0 0 0 1px #fff, 0 0 0 3px var(--sw-atm-a); }
.media-frame-router .media-menu-item.active, .media-frame-router .media-menu-item.active:focus { box-shadow: inset 0 -4px 0 0 var(--sw-atm-a); }

/* Themes */
.theme-browser .theme.active .theme-name, .theme-browser .theme.add-new-theme a:hover:after, .theme-browser .theme.add-new-theme a:focus:after { background: var(--sw-atm-a); color: var(--sw-atm-ta); }
.theme-browser .theme.add-new-theme a:hover span:after, .theme-browser .theme.add-new-theme a:focus span:after { color: var(--sw-atm-a); }
body.more-filters-opened .more-filters { color: var(--sw-atm-ta); background-color: var(--sw-atm-a); }
body.more-filters-opened .more-filters:before { color: var(--sw-atm-ta); }
body.more-filters-opened .more-filters:hover, body.more-filters-opened .more-filters:focus { background-color: var(--sw-atm-a-dark); color: var(--sw-atm-ta); }

/* Widgets, menus, classic editor */
.widgets-chooser li.widgets-chooser-selected { background-color: var(--sw-atm-a); color: var(--sw-atm-ta); }
.widgets-chooser li.widgets-chooser-selected:before, .widgets-chooser li.widgets-chooser-selected:focus:before { color: var(--sw-atm-ta); }
.nav-menus-php .item-edit:focus:before { box-shadow: 0 0 0 1px var(--sw-atm-a), 0 0 2px 1px var(--sw-atm-a); }
.mce-container.mce-menu .mce-menu-item:hover, .mce-container.mce-menu .mce-menu-item.mce-selected, .mce-container.mce-menu .mce-menu-item:focus, .mce-container.mce-menu .mce-menu-item-normal.mce-active, .mce-container.mce-menu .mce-menu-item-preview.mce-active { background: var(--sw-atm-a); }

/* Small screens */
div#wp-responsive-toggle a:before { color: var(--sw-atm-ta); }
.wp-responsive-open div#wp-responsive-toggle a { border-color: transparent; background: var(--sw-atm-c2); }
.wp-responsive-open #wpadminbar #wp-admin-bar-menu-toggle a { background: var(--sw-atm-c2); }
.wp-responsive-open #wpadminbar #wp-admin-bar-menu-toggle .ab-icon:before { color: var(--sw-atm-ta); }

/* Customizer */
#customize-controls .control-section:hover > .accordion-section-title, #customize-controls .control-section .accordion-section-title:hover, #customize-controls .control-section.open .accordion-section-title, #customize-controls .control-section .accordion-section-title:focus { color: var(--sw-atm-a); border-left-color: var(--sw-atm-a); }
.customize-controls-close:focus, .customize-controls-close:hover, .customize-controls-preview-toggle:focus, .customize-controls-preview-toggle:hover { color: var(--sw-atm-a); border-top-color: var(--sw-atm-a); }
.customize-panel-back:hover, .customize-panel-back:focus, .customize-section-back:hover, .customize-section-back:focus { color: var(--sw-atm-a); border-left-color: var(--sw-atm-a); }
.customize-screen-options-toggle:hover, .customize-screen-options-toggle:active, .customize-screen-options-toggle:focus, .active-menu-screen-options .customize-screen-options-toggle, #customize-controls .customize-info.open.active-menu-screen-options .customize-help-toggle:hover, #customize-controls .customize-info.open.active-menu-screen-options .customize-help-toggle:active, #customize-controls .customize-info.open.active-menu-screen-options .customize-help-toggle:focus, #customize-controls .customize-info .customize-help-toggle:hover, #customize-controls .customize-info .customize-help-toggle:active, #customize-controls .customize-info .customize-help-toggle:focus, #customize-controls .customize-info.open .customize-help-toggle { color: var(--sw-atm-a); }
.wp-full-overlay-footer .devices button:focus, .wp-full-overlay-footer .devices .active:hover { border-bottom-color: var(--sw-atm-a); }
.wp-full-overlay-footer .devices button:hover:before, .wp-full-overlay-footer .devices button:focus:before, .wp-full-overlay .collapse-sidebar:hover, .wp-full-overlay .collapse-sidebar:focus { color: var(--sw-atm-a); }
.wp-full-overlay .collapse-sidebar:hover .collapse-sidebar-arrow, .wp-full-overlay .collapse-sidebar:focus .collapse-sidebar-arrow { box-shadow: 0 0 0 1px var(--sw-atm-a), 0 0 2px 1px var(--sw-atm-a); }
.control-panel-themes .customize-themes-section-title:focus, .control-panel-themes .customize-themes-section-title:hover { border-left-color: var(--sw-atm-a); color: var(--sw-atm-a); }
.control-panel-themes .theme-section .customize-themes-section-title.selected:after { background: var(--sw-atm-a); }
.control-panel-themes .customize-themes-section-title.selected { color: var(--sw-atm-a); }
#customize-theme-controls .control-section:hover > .accordion-section-title:after, #customize-theme-controls .control-section .accordion-section-title:hover:after, #customize-theme-controls .control-section.open .accordion-section-title:after, #customize-theme-controls .control-section .accordion-section-title:focus:after, #customize-outer-theme-controls .control-section:hover > .accordion-section-title:after, #customize-outer-theme-controls .control-section .accordion-section-title:hover:after, #customize-outer-theme-controls .control-section.open .accordion-section-title:after, #customize-outer-theme-controls .control-section .accordion-section-title:focus:after { color: var(--sw-atm-a); }
.customize-control .attachment-media-view .button-add-media:focus { border-color: var(--sw-atm-a); box-shadow: 0 0 0 1px var(--sw-atm-a); }
CSS;
}

/**
 * Toolbar rules (admin screens and, when enabled, the front end).
 */
function sw_atm_css_toolbar() {
    return <<<'CSS'
/* Toolbar */
#wpadminbar { color: var(--sw-atm-t1); background: var(--sw-atm-c1); }
#wpadminbar .ab-item, #wpadminbar a.ab-item, #wpadminbar > #wp-toolbar span.ab-label, #wpadminbar > #wp-toolbar span.noticon { color: var(--sw-atm-t1); }
#wpadminbar .ab-icon, #wpadminbar .ab-icon:before, #wpadminbar .ab-item:before, #wpadminbar .ab-item:after, #wpadminbar .ab-icon svg, #wpadminbar #adminbarsearch:before { color: var(--sw-atm-t1); }
#wpadminbar:not(.mobile) .ab-top-menu > li:hover > .ab-item, #wpadminbar:not(.mobile) .ab-top-menu > li > .ab-item:focus, #wpadminbar.nojq .quicklinks .ab-top-menu > li > .ab-item:focus, #wpadminbar.nojs .ab-top-menu > li.menupop:hover > .ab-item, #wpadminbar .ab-top-menu > li.menupop.hover > .ab-item { color: var(--sw-atm-c3); background: var(--sw-atm-c2); }
#wpadminbar:not(.mobile) > #wp-toolbar li:hover span.ab-label, #wpadminbar:not(.mobile) > #wp-toolbar li.hover span.ab-label, #wpadminbar:not(.mobile) > #wp-toolbar a:focus span.ab-label { color: var(--sw-atm-c3); }
#wpadminbar:not(.mobile) li:hover .ab-icon:before, #wpadminbar:not(.mobile) li:hover .ab-item:before, #wpadminbar:not(.mobile) li:hover .ab-item:after, #wpadminbar:not(.mobile) li:hover #adminbarsearch:before, #wpadminbar:not(.mobile) li:hover .ab-icon svg { color: var(--sw-atm-c3); }
#wpadminbar .menupop .ab-sub-wrapper { background: var(--sw-atm-c2); }
#wpadminbar .quicklinks .menupop ul.ab-sub-secondary, #wpadminbar .quicklinks .menupop ul.ab-sub-secondary .ab-submenu { background: color-mix(in srgb, var(--sw-atm-c2) 88%, #fff); }
#wpadminbar .ab-submenu .ab-item, #wpadminbar .quicklinks .menupop ul li a, #wpadminbar .quicklinks .menupop.hover ul li a, #wpadminbar.nojs .quicklinks .menupop:hover ul li a, #wpadminbar .quicklinks li .blavatar, #wpadminbar .menupop .menupop > .ab-item:before { color: var(--sw-atm-t2); }
#wpadminbar .quicklinks .menupop ul li a:hover, #wpadminbar .quicklinks .menupop ul li a:focus, #wpadminbar .quicklinks .menupop ul li a:hover strong, #wpadminbar .quicklinks .menupop ul li a:focus strong, #wpadminbar .quicklinks .ab-sub-wrapper .menupop.hover > a, #wpadminbar .quicklinks .menupop.hover ul li a:hover, #wpadminbar .quicklinks .menupop.hover ul li a:focus, #wpadminbar.nojs .quicklinks .menupop:hover ul li a:hover, #wpadminbar.nojs .quicklinks .menupop:hover ul li a:focus, #wpadminbar li:hover .ab-icon:before, #wpadminbar li:hover .ab-item:before, #wpadminbar li a:focus .ab-icon:before, #wpadminbar li .ab-item:focus:before, #wpadminbar li .ab-item:focus .ab-icon:before, #wpadminbar li.hover .ab-icon:before, #wpadminbar li.hover .ab-item:before, #wpadminbar li:hover #adminbarsearch:before, #wpadminbar li #adminbarsearch.adminbar-focused:before, #wpadminbar .quicklinks li a:hover .blavatar, #wpadminbar .quicklinks li a:focus .blavatar, #wpadminbar .quicklinks .ab-sub-wrapper .menupop.hover > a .blavatar, #wpadminbar .menupop .menupop > .ab-item:hover:before, #wpadminbar.mobile .quicklinks .ab-icon:before, #wpadminbar.mobile .quicklinks .ab-item:before { color: var(--sw-atm-c3); }
#wpadminbar.mobile .quicklinks .hover .ab-icon:before, #wpadminbar.mobile .quicklinks .hover .ab-item:before { color: var(--sw-atm-c3); }
#wpadminbar > #wp-toolbar > #wp-admin-bar-top-secondary > #wp-admin-bar-search #adminbarsearch input.adminbar-input:focus { color: var(--sw-atm-t1); background: var(--sw-atm-c2); }
#wpadminbar #wp-admin-bar-recovery-mode, #wpadminbar #wp-admin-bar-recovery-mode .ab-item, #wpadminbar #wp-admin-bar-recovery-mode a { color: #fff; background-color: var(--sw-atm-c4); }
#wpadminbar .ab-top-menu > #wp-admin-bar-recovery-mode.hover > .ab-item, #wpadminbar.nojq .quicklinks .ab-top-menu > #wp-admin-bar-recovery-mode > .ab-item:focus, #wpadminbar:not(.mobile) .ab-top-menu > #wp-admin-bar-recovery-mode:hover > .ab-item, #wpadminbar:not(.mobile) .ab-top-menu > #wp-admin-bar-recovery-mode > .ab-item:focus { color: #fff; background-color: var(--sw-atm-c4-dark); }
#wpadminbar .quicklinks li#wp-admin-bar-my-account.with-avatar > a img { border-color: var(--sw-atm-c2); background-color: var(--sw-atm-c2); }
#wpadminbar #wp-admin-bar-user-info .display-name, #wpadminbar #wp-admin-bar-user-info .username { color: var(--sw-atm-t2); }
#wpadminbar #wp-admin-bar-user-info a:hover .display-name { color: var(--sw-atm-c3); }
CSS;
}
