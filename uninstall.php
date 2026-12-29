<?php
/**
 * Remove the plugin's settings when it is deleted from the Plugins screen.
 * Each user's choice in Users → Profile → Admin Color Scheme is left as is, so code exported to
 * functions.php keeps working with the same theme IDs.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

delete_option( 'sw_atm_schemes' );
delete_option( 'sw_atm_options' );
delete_option( 'sw_atm_custom_css' );
delete_option( 'sw_atm_schemes_backup' );
delete_option( 'sw_atm_options_backup' );
