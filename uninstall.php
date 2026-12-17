<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Localized_Payment_Switcher_For_Woo
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete the plugin options from the database to keep things clean.
delete_option( 'wlps_gateway_rules' );
