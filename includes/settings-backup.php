<?php
/**
 * Keeps a copy of the settings under other option names.
 *
 * The earlier release "SW Admin Theme Maker" (folder sw-admin-theme-maker) uses the same option names
 * and deletes them when it is uninstalled. The copy lets this plugin bring the settings back after
 * the earlier release has been deleted.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Option names and the names of their copies.
 *
 * @return array
 */
function sw_atm_settings_backup_names() {
    return array(
        'sw_atm_schemes' => 'sw_atm_schemes_backup',
        'sw_atm_options' => 'sw_atm_options_backup',
    );
}

/**
 * Copy the current settings (copies are not autoloaded).
 */
function sw_atm_settings_backup_sync() {
    foreach ( sw_atm_settings_backup_names() as $name => $backup ) {
        $value = get_option( $name, null );
        if ( null === $value ) { continue; }
        if ( get_option( $backup, null ) !== $value ) {
            update_option( $backup, $value, false );
        }
    }
}

/**
 * Put back settings that were deleted, from their copies.
 */
function sw_atm_settings_backup_restore() {
    foreach ( sw_atm_settings_backup_names() as $name => $backup ) {
        if ( null !== get_option( $name, null ) ) { continue; }
        $copy = get_option( $backup, null );
        if ( null !== $copy ) {
            add_option( $name, $copy );
        }
    }
}

// Refresh the copies on the Plugins screen, where the earlier release is deleted from.
add_action( 'admin_init', function () {
    global $pagenow;
    if ( 'plugins.php' === $pagenow ) {
        sw_atm_settings_backup_sync();
    }
} );
