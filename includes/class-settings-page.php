<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SW_ATM_Settings_Page {

    const SCREEN = 'settings_page_sw-atm';

    private $color_keys = array( 'color1', 'color2', 'color3', 'color4', 'text1', 'text2', 'color5' );

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
    }

    public function add_menu() {
        add_options_page(
            __( 'Admin Theme', 'spaceworks-admin-theme-maker' ),
            __( 'Admin Theme', 'spaceworks-admin-theme-maker' ),
            'manage_options',
            'sw-atm',
            array( $this, 'render' )
        );
    }

    public function register_settings() {
        register_setting( 'sw_atm_group', 'sw_atm_schemes', array( 'sanitize_callback' => array( $this, 'sanitize' ) ) );
        register_setting( 'sw_atm_opts_group', 'sw_atm_options', array( 'sanitize_callback' => array( $this, 'sanitize_options' ) ) );
    }

    /**
     * Field labels (shared by the list, the template and the presets).
     */
    private function labels() {
        return array(
            'color1' => __( 'Base (menu & toolbar)', 'spaceworks-admin-theme-maker' ),
            'color2' => __( 'Submenu & hover', 'spaceworks-admin-theme-maker' ),
            'color3' => __( 'Highlight (current & hover text)', 'spaceworks-admin-theme-maker' ),
            'color4' => __( 'Notification (counters)', 'spaceworks-admin-theme-maker' ),
            'text1'  => __( 'Text on base', 'spaceworks-admin-theme-maker' ),
            'text2'  => __( 'Text on submenu', 'spaceworks-admin-theme-maker' ),
            'color5' => __( 'Buttons & links (empty = base)', 'spaceworks-admin-theme-maker' ),
        );
    }

    /**
     * Ready-made color sets for "Add theme".
     */
    public static function presets() {
        return array(
            'wordpress' => array( 'name' => 'Blue', 'color1' => '#2271b1', 'color2' => '#135e96', 'color3' => '#72aee6', 'color4' => '#d63638', 'text1' => '#ffffff', 'text2' => '#ffffff', 'color5' => '' ),
            'midnight'  => array( 'name' => 'Ink', 'color1' => '#050b10', 'color2' => '#16212b', 'color3' => '#00acc1', 'color4' => '#e0475b', 'text1' => '#ffffff', 'text2' => '#e6edf2', 'color5' => '#00838f' ),
            'navy'      => array( 'name' => 'Navy', 'color1' => '#1e2a4a', 'color2' => '#2d3d66', 'color3' => '#8fb3ff', 'color4' => '#e0475b', 'text1' => '#ffffff', 'text2' => '#e8edff', 'color5' => '#2d5bd7' ),
            'forest'    => array( 'name' => 'Forest', 'color1' => '#1f3d2b', 'color2' => '#2d5a3f', 'color3' => '#a8e0b3', 'color4' => '#e07a2f', 'text1' => '#ffffff', 'text2' => '#eef7f0', 'color5' => '#2e7d4f' ),
            'wine'      => array( 'name' => 'Wine', 'color1' => '#4a1d2c', 'color2' => '#6b2a40', 'color3' => '#f6c1cf', 'color4' => '#f0a202', 'text1' => '#ffffff', 'text2' => '#fbeef2', 'color5' => '#9c2f52' ),
            'charcoal'  => array( 'name' => 'Charcoal', 'color1' => '#2b2b2b', 'color2' => '#3d3d3d', 'color3' => '#ffcf5c', 'color4' => '#e0475b', 'text1' => '#ffffff', 'text2' => '#f0f0f0', 'color5' => '#a36b00' ),
            'light'     => array( 'name' => 'Light', 'color1' => '#e5e5e5', 'color2' => '#ffffff', 'color3' => '#04a4cc', 'color4' => '#d64e07', 'text1' => '#333333', 'text2' => '#333333', 'color5' => '#0479a8' ),
        );
    }

    private function defaults() {
        $p = self::presets()['wordpress'];
        $p['id']      = 'sw_atm_' . strtolower( wp_generate_password( 6, false, false ) );
        $p['name']    = 'SpaceWorks';
        $p['enabled'] = 1;
        return $p;
    }

    public function sanitize( $input ) {
        $out  = array();
        $seen = array();
        if ( isset( $input ) && is_array( $input ) ) {
            foreach ( $input as $item ) {
                if ( ! is_array( $item ) ) { continue; }
                $s  = $this->defaults();
                $id = sanitize_key( $item['id'] ?? '' );
                // Duplicated themes must not share an id.
                if ( '' === $id || isset( $seen[ $id ] ) ) { $id = $s['id']; }
                $seen[ $id ] = true;
                $s['id']      = $id;
                $s['name']    = mb_substr( sanitize_text_field( $item['name'] ?? '' ), 0, 60 );
                $s['enabled'] = empty( $item['enabled'] ) ? 0 : 1;
                foreach ( $this->color_keys as $k ) {
                    $val = isset( $item[ $k ] ) ? sanitize_hex_color( $item[ $k ] ) : '';
                    if ( 'color5' === $k ) {
                        $s[ $k ] = $val ? $val : '';
                    } else {
                        $s[ $k ] = $val ? $val : $this->defaults()[ $k ];
                    }
                }
                $out[] = $s;
            }
        }
        if ( empty( $out ) ) { $out[] = $this->defaults(); }
        return $out;
    }

    public function sanitize_options( $input ) {
        $d   = sw_atm_option_defaults();
        $in  = is_array( $input ) ? $input : array();
        $ids = wp_list_pluck( sw_atm_get_schemes(), 'id' );
        $out = array(
            'login_enabled' => empty( $in['login_enabled'] ) ? 0 : 1,
            'login_scheme'  => in_array( $in['login_scheme'] ?? '', $ids, true ) ? sanitize_key( $in['login_scheme'] ) : '',
            'login_bg'      => ( isset( $in['login_bg'] ) && 'base' === $in['login_bg'] ) ? 'base' : 'light',
            'logo_id'       => 0,
            'toolbar_logo'  => ( isset( $in['toolbar_logo'] ) && in_array( $in['toolbar_logo'], array( 'wordpress', 'logo', 'hide' ), true ) ) ? $in['toolbar_logo'] : $d['toolbar_logo'],
            'front_toolbar' => empty( $in['front_toolbar'] ) ? 0 : 1,
        );
        $logo = isset( $in['logo_id'] ) ? absint( $in['logo_id'] ) : 0;
        if ( $logo && wp_attachment_is_image( $logo ) ) {
            $out['logo_id'] = $logo;
        }
        return $out;
    }

    private function tab() {
        $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'themes'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects which tab to show.
        return in_array( $tab, array( 'themes', 'branding', 'export' ), true ) ? $tab : 'themes';
    }

    public function assets( $hook ) {
        if ( self::SCREEN !== $hook ) { return; }
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
        wp_enqueue_script( 'jquery-ui-sortable' );
        if ( 'branding' === $this->tab() ) {
            wp_enqueue_media();
        }
        wp_enqueue_style( 'sw-atm-settings', SW_ATM_URL . 'assets/css/settings.css', array(), SW_ATM_VER );
        wp_enqueue_script( 'sw-atm-settings', SW_ATM_URL . 'assets/js/settings.js', array( 'jquery', 'wp-color-picker', 'jquery-ui-sortable' ), SW_ATM_VER, true );
        wp_localize_script( 'sw-atm-settings', 'SW_ATM', array(
            'presets' => self::presets(),
            'i18n'    => array(
                'chooseLogo' => __( 'Choose a logo', 'spaceworks-admin-theme-maker' ),
                'useLogo'    => __( 'Use this image', 'spaceworks-admin-theme-maker' ),
                'copied'     => __( 'Copied.', 'spaceworks-admin-theme-maker' ),
                'keepOne'    => __( 'At least one theme is needed.', 'spaceworks-admin-theme-maker' ),
            ),
        ) );
    }

    /**
     * One theme row. $idx is a number, or "__i__" for the template.
     */
    private function item( $idx, $s ) {
        $labels = $this->labels();
        $n      = 'sw_atm_schemes[' . $idx . ']';
        ?>
        <li class="sw-item">
            <div class="sw-head">
                <span class="dashicons dashicons-move sw-handle" title="<?php esc_attr_e( 'Drag to reorder', 'spaceworks-admin-theme-maker' ); ?>"></span>
                <label class="sw-enabled-label"><input type="checkbox" class="sw-enabled" name="<?php echo esc_attr( $n ); ?>[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?> /> <?php esc_html_e( 'Enabled', 'spaceworks-admin-theme-maker' ); ?></label>
                <input type="text" class="regular-text sw-name" maxlength="60" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( $s['name'] ); ?>" placeholder="<?php esc_attr_e( 'Theme name', 'spaceworks-admin-theme-maker' ); ?>" aria-label="<?php esc_attr_e( 'Theme name', 'spaceworks-admin-theme-maker' ); ?>" />
                <button type="button" class="button sw-dup"><?php esc_html_e( 'Duplicate', 'spaceworks-admin-theme-maker' ); ?></button>
                <button type="button" class="button button-link-delete sw-del"><?php esc_html_e( 'Delete', 'spaceworks-admin-theme-maker' ); ?></button>
            </div>
            <input type="hidden" class="sw-id" name="<?php echo esc_attr( $n ); ?>[id]" value="<?php echo esc_attr( $s['id'] ); ?>" />
            <div class="sw-body<?php echo empty( $s['enabled'] ) ? ' is-disabled' : ''; ?>">
                <div class="sw-grid">
                    <?php foreach ( $labels as $k => $label ) : ?>
                        <div class="sw-field"><span class="sw-field-label"><?php echo esc_html( $label ); ?></span><input type="text" class="sw-color" data-key="<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $n . '[' . $k . ']' ); ?>" value="<?php echo esc_attr( $s[ $k ] ?? '' ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"></div>
                    <?php endforeach; ?>
                </div>
                <?php $this->mini_preview(); ?>
            </div>
        </li>
        <?php
    }

    /**
     * A small admin screen drawn with the theme's colors (filled in by settings.js).
     */
    private function mini_preview() {
        ?>
        <div class="sw-mini" aria-hidden="true">
            <div class="sw-mini-bar"><span class="sw-mini-logo">W</span><span><?php esc_html_e( 'My Site', 'spaceworks-admin-theme-maker' ); ?></span><span class="sw-mini-bar-hover">+ <?php esc_html_e( 'New', 'spaceworks-admin-theme-maker' ); ?></span><span class="sw-mini-badge">3</span></div>
            <div class="sw-mini-main">
                <div class="sw-mini-menu">
                    <div class="sw-mini-item"><?php esc_html_e( 'Dashboard', 'spaceworks-admin-theme-maker' ); ?></div>
                    <div class="sw-mini-item is-hover"><?php esc_html_e( 'Posts', 'spaceworks-admin-theme-maker' ); ?></div>
                    <div class="sw-mini-item is-current"><?php esc_html_e( 'Pages', 'spaceworks-admin-theme-maker' ); ?></div>
                    <div class="sw-mini-sub">
                        <div class="is-current"><?php esc_html_e( 'All Pages', 'spaceworks-admin-theme-maker' ); ?></div>
                        <div class="is-hover"><?php esc_html_e( 'Add New', 'spaceworks-admin-theme-maker' ); ?></div>
                    </div>
                    <div class="sw-mini-item"><?php esc_html_e( 'Plugins', 'spaceworks-admin-theme-maker' ); ?> <span class="sw-mini-badge">2</span></div>
                </div>
                <div class="sw-mini-content">
                    <div class="sw-mini-notice"><?php esc_html_e( 'Settings saved.', 'spaceworks-admin-theme-maker' ); ?></div>
                    <p><?php esc_html_e( 'Text with a', 'spaceworks-admin-theme-maker' ); ?> <span class="sw-mini-link"><?php esc_html_e( 'link', 'spaceworks-admin-theme-maker' ); ?></span>.</p>
                    <p class="sw-mini-controls"><span class="sw-mini-check"></span><span class="sw-mini-toggle"><i></i></span><span class="sw-mini-input"></span></p>
                    <p><span class="sw-mini-btn is-primary"><?php esc_html_e( 'Save', 'spaceworks-admin-theme-maker' ); ?></span><span class="sw-mini-btn"><?php esc_html_e( 'Add New', 'spaceworks-admin-theme-maker' ); ?></span></p>
                </div>
            </div>
        </div>
        <?php
    }

    private function tab_themes() {
        $schemes = sw_atm_get_schemes();
        ?>
        <p><?php esc_html_e( 'Each enabled theme appears in Users → Profile → Admin Color Scheme. Drag to reorder, duplicate or delete. The colors cover the whole admin, including the block editor and WooCommerce screens.', 'spaceworks-admin-theme-maker' ); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields( 'sw_atm_group' ); ?>
            <ul id="sw-atm-list">
                <?php foreach ( $schemes as $idx => $s ) { $this->item( (int) $idx, $s ); } ?>
            </ul>
            <p class="sw-add-row">
                <label for="sw-preset"><?php esc_html_e( 'Start from', 'spaceworks-admin-theme-maker' ); ?></label>
                <select id="sw-preset">
                    <?php foreach ( self::presets() as $key => $p ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $p['name'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="button" id="sw-add"><?php esc_html_e( 'Add Theme', 'spaceworks-admin-theme-maker' ); ?></button>
            </p>
            <?php submit_button( __( 'Save Changes', 'spaceworks-admin-theme-maker' ) ); ?>
        </form>
        <script type="text/html" id="tmpl-sw-atm-item"><?php $this->item( '__i__', array_merge( $this->defaults(), array( 'id' => '' ) ) ); ?></script>
        <?php
    }

    private function tab_branding() {
        $o       = wp_parse_args( (array) get_option( 'sw_atm_options', array() ), sw_atm_option_defaults() );
        $logo    = sw_atm_logo_url();
        $schemes = sw_atm_get_schemes();
        ?>
        <form method="post" action="options.php">
            <?php settings_fields( 'sw_atm_opts_group' ); ?>
            <h2><?php esc_html_e( 'Logo', 'spaceworks-admin-theme-maker' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Logo image', 'spaceworks-admin-theme-maker' ); ?></th>
                    <td>
                        <div class="sw-logo-preview"><?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="" /><?php endif; ?></div>
                        <input type="hidden" id="sw-logo-id" name="sw_atm_options[logo_id]" value="<?php echo esc_attr( (int) $o['logo_id'] ); ?>" />
                        <button type="button" class="button" id="sw-logo-choose"><?php esc_html_e( 'Choose image', 'spaceworks-admin-theme-maker' ); ?></button>
                        <button type="button" class="button-link button-link-delete" id="sw-logo-remove"<?php echo $logo ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'spaceworks-admin-theme-maker' ); ?></button>
                        <p class="description"><?php esc_html_e( 'Used on the login screen and, if you choose so, at the top left of the toolbar. A wide image up to 320 × 84 px works best.', 'spaceworks-admin-theme-maker' ); ?></p>
                    </td>
                </tr>
            </table>
            <h2><?php esc_html_e( 'Login screen', 'spaceworks-admin-theme-maker' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Customize the login screen', 'spaceworks-admin-theme-maker' ); ?></th>
                    <td><label><input type="checkbox" name="sw_atm_options[login_enabled]" value="1" <?php checked( $o['login_enabled'] ); ?> /> <?php esc_html_e( 'Use the logo and the colors below on the login screen', 'spaceworks-admin-theme-maker' ); ?></label></td>
                </tr>
                <tr>
                    <th scope="row"><label for="sw-login-scheme"><?php esc_html_e( 'Colors', 'spaceworks-admin-theme-maker' ); ?></label></th>
                    <td><select id="sw-login-scheme" name="sw_atm_options[login_scheme]">
                        <?php foreach ( $schemes as $s ) : ?>
                            <option value="<?php echo esc_attr( $s['id'] ); ?>" <?php selected( $o['login_scheme'], $s['id'] ); ?>><?php echo esc_html( $s['name'] ? $s['name'] : $s['id'] ); ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Background', 'spaceworks-admin-theme-maker' ); ?></th>
                    <td>
                        <label><input type="radio" name="sw_atm_options[login_bg]" value="light" <?php checked( $o['login_bg'], 'light' ); ?> /> <?php esc_html_e( 'Light gray (WordPress default)', 'spaceworks-admin-theme-maker' ); ?></label><br />
                        <label><input type="radio" name="sw_atm_options[login_bg]" value="base" <?php checked( $o['login_bg'], 'base' ); ?> /> <?php esc_html_e( 'Base color of the theme', 'spaceworks-admin-theme-maker' ); ?></label>
                    </td>
                </tr>
            </table>
            <h2><?php esc_html_e( 'Toolbar', 'spaceworks-admin-theme-maker' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Top left icon', 'spaceworks-admin-theme-maker' ); ?></th>
                    <td>
                        <label><input type="radio" name="sw_atm_options[toolbar_logo]" value="wordpress" <?php checked( $o['toolbar_logo'], 'wordpress' ); ?> /> <?php esc_html_e( 'WordPress logo (default)', 'spaceworks-admin-theme-maker' ); ?></label><br />
                        <label><input type="radio" name="sw_atm_options[toolbar_logo]" value="logo" <?php checked( $o['toolbar_logo'], 'logo' ); ?> /> <?php esc_html_e( 'My logo image', 'spaceworks-admin-theme-maker' ); ?></label><br />
                        <label><input type="radio" name="sw_atm_options[toolbar_logo]" value="hide" <?php checked( $o['toolbar_logo'], 'hide' ); ?> /> <?php esc_html_e( 'Hide', 'spaceworks-admin-theme-maker' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'While viewing the site', 'spaceworks-admin-theme-maker' ); ?></th>
                    <td><label><input type="checkbox" name="sw_atm_options[front_toolbar]" value="1" <?php checked( $o['front_toolbar'] ); ?> /> <?php esc_html_e( 'Use each user\'s admin theme colors on the toolbar at the top of the site', 'spaceworks-admin-theme-maker' ); ?></label></td>
                </tr>
            </table>
            <?php submit_button( __( 'Save Changes', 'spaceworks-admin-theme-maker' ) ); ?>
        </form>
        <?php
    }

    private function tab_export() {
        ?>
        <p><?php esc_html_e( 'This code reproduces your enabled themes, the login screen and the toolbar settings without the plugin.', 'spaceworks-admin-theme-maker' ); ?></p>
        <ol>
            <li><?php esc_html_e( 'Save your settings on the other tabs first.', 'spaceworks-admin-theme-maker' ); ?></li>
            <li><?php esc_html_e( 'Copy the code and paste it at the end of the functions.php of a child theme, or into a code snippets plugin. Do not paste it into a parent theme: a theme update would remove it.', 'spaceworks-admin-theme-maker' ); ?></li>
            <li><?php esc_html_e( 'Deactivate and delete this plugin. While the plugin is active the code does nothing, so the colors do not change in between. Users keep the theme they picked in their profile.', 'spaceworks-admin-theme-maker' ); ?></li>
        </ol>
        <p><?php esc_html_e( 'If you change the logo image later, keep the old image in the Media Library or export again.', 'spaceworks-admin-theme-maker' ); ?></p>
        <p><button type="button" class="button button-primary" id="sw-copy"><?php esc_html_e( 'Copy code', 'spaceworks-admin-theme-maker' ); ?></button> <span class="sw-copy-status" aria-live="polite"></span></p>
        <textarea id="sw-export" class="large-text code" rows="18" readonly><?php echo esc_textarea( sw_atm_export_code() ); ?></textarea>
        <?php
    }

    public function render() {
        if ( ! sw_atm_can_manage() ) { wp_die( esc_html__( 'Only administrators can access this page.', 'spaceworks-admin-theme-maker' ) ); }
        $tab  = $this->tab();
        $tabs = array(
            'themes'   => __( 'Color themes', 'spaceworks-admin-theme-maker' ),
            'branding' => __( 'Login & toolbar', 'spaceworks-admin-theme-maker' ),
            'export'   => __( 'Export to functions.php', 'spaceworks-admin-theme-maker' ),
        );
        ?>
        <div class="wrap sw-atm-wrap">
            <h1><?php esc_html_e( 'Admin Theme', 'spaceworks-admin-theme-maker' ); ?></h1>
            <nav class="nav-tab-wrapper">
                <?php foreach ( $tabs as $key => $label ) : ?>
                    <a href="<?php echo esc_url( add_query_arg( array( 'page' => 'sw-atm', 'tab' => $key ), admin_url( 'options-general.php' ) ) ); ?>" class="nav-tab<?php echo $tab === $key ? ' nav-tab-active' : ''; ?>"<?php echo $tab === $key ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
                <?php endforeach; ?>
            </nav>
            <?php
            if ( 'branding' === $tab ) {
                $this->tab_branding();
            } elseif ( 'export' === $tab ) {
                $this->tab_export();
            } else {
                $this->tab_themes();
            }
            ?>
        </div>
        <?php
    }
}

new SW_ATM_Settings_Page();
