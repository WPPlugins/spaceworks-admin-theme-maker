<?php
/**
 * Plugin Name:       SpaceWorks Admin Theme Maker
 * Description:       Create your own admin color schemes that cover the whole admin (block editor and WooCommerce screens included), brand the login screen and toolbar, and export everything as code for functions.php.
 * Version:           1.3.1
 * Author:            SpaceWorks - ariafirm Corp.
 * Author URI:        https://space-works.net/
 * Text Domain:       spaceworks-admin-theme-maker
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// The earlier release "SW Admin Theme Maker" (folder sw-admin-theme-maker) uses the same code and settings.
// While it is active, this plugin does nothing except keep a copy of the settings (the earlier release
// deletes them when it is uninstalled), and asks on the Plugins screen to deactivate and delete it.
require_once __DIR__ . '/includes/settings-backup.php';
if ( defined( 'SW_ATM_VER' ) || in_array( 'sw-admin-theme-maker/sw-admin-theme-maker.php', (array) get_option( 'active_plugins', array() ), true ) || ( is_multisite() && isset( get_site_option( 'active_sitewide_plugins', array() )['sw-admin-theme-maker/sw-admin-theme-maker.php'] ) ) ) {
    add_action( 'admin_notices', function () {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) || ! current_user_can( 'activate_plugins' ) ) { return; }
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'SpaceWorks Admin Theme Maker is the new name of SW Admin Theme Maker. Please deactivate and delete "SW Admin Theme Maker". Keep this plugin installed while you do so: it has saved a copy of your themes and settings and puts them back after the old plugin is deleted.', 'spaceworks-admin-theme-maker' ) . '</p></div>';
    } );
    return;
}

require_once __DIR__ . '/includes/bootstrap.php';
