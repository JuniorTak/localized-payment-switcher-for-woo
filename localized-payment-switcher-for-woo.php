<?php
/**
 * Plugin Name:       Localized Payment Switcher for WooCommerce
 * Plugin URI:        https://github.com/JuniorTak/localized-payment-switcher-for-woo
 * Description:       Dynamically filter WooCommerce payment gateways based on any WordPress language/locale.
 * Version:           0.1.0
 * Author:            Hyppolite T.
 * Author URI:        https://github.com/JuniorTak/
 * Text Domain:       localized-payment-switcher-for-woo
 * Domain Path:       /languages
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   9.x
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Localized_Payment_Switcher_For_Woo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Check if WooCommerce is active upon plugin initialization.
 */
add_action( 'admin_init', function() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            ?>
            <div class="error">
                <p><?php esc_html_e( '<strong>Localized Payment Switcher for WooCommerce</strong> requires WooCommerce to be installed and active.', 'localized-payment-switcher-for-woo' ); ?></p>
            </div>
            <?php
        } );

        // Deactivate the plugin automatically
        deactivate_plugins( plugin_basename( __FILE__ ) );
    }
} );

/**
 * Declare compatibility with WooCommerce features (e.g., HPOS).
 */
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

/**
 * Register Plugin Settings
 */
function wlps_register_settings() {
    register_setting( 'wlps_options_group', 'wlps_gateway_rules', 'wlps_sanitize_rules' );

    add_settings_section(
        'wlps_main_section',
        __( 'Payment Gateway Localization Rules', 'localized-payment-switcher-for-woo' ),
        'wlps_section_intro',
        'wlps-settings'
    );

    // Dynamically create a settings field for each active WooCommerce payment gateway.
    if ( class_exists( 'WC_Payment_Gateways' ) ) {
        $gateways = WC()->payment_gateways->payment_gateways();
        $options  = get_option( 'wlps_gateway_rules', array() );

        foreach ( $gateways as $gateway_id => $gateway ) {
            $gateway_title = $gateway->get_title();

            // Fallback: If the title is empty or returns the raw ID string, format a clean readable label.
            if ( empty( $gateway_title ) || $gateway_title === $gateway_id ) {
                $gateway_title = ucwords( str_replace( array( '_', '-' ), ' ', $gateway_id ) );
            }

            add_settings_field(
                'wlps_rule_' . $gateway_id,
                esc_html( $gateway_title ) . ' <br><small><code>' . esc_html( $gateway_id ) . '</code></small>',
                'wlps_gateway_field_callback',
                'wlps-settings',
                'wlps_main_section',
                array(
                    'gateway_id' => $gateway_id,
                    'options'    => $options,
                )
            );
        }
    }
}
add_action( 'admin_init', 'wlps_register_settings' );

/**
 * Section Introduction
 */
function wlps_section_intro() {
    esc_html_e( 'Enter comma-separated WordPress locale codes (e.g., fr_FR, es_ES, de_DE) where each payment gateway should be HIDDEN. Leave blank to show everywhere.', 'localized-payment-switcher-for-woo' );
}

/**
 * Field Callback to render text inputs
 *
 * @param array $args Arguments passed to the settings field callback.
 */
function wlps_gateway_field_callback( $args ) {
    $gateway_id = $args['gateway_id'];
    $options    = $args['options'];
    $value      = isset( $options[ $gateway_id ] ) ? $options[ $gateway_id ] : '';

    printf(
        '<input type="text" name="wlps_gateway_rules[%1$s]" value="%2$s" placeholder="e.g., fr_FR, fr_CA" style="width: 100%%; max-width: 400px;" />',
        esc_attr( $gateway_id ),
        esc_attr( $value )
    );
}

/**
 * Sanitize input data
 *
 * @param array $input Untrusted gateway locale rules.
 * @return array Sanitized gateway locale rules.
 */
function wlps_sanitize_rules( $input ) {
    $sanitized = array();
    if ( ! is_array( $input ) ) {
        return $sanitized;
    }

    foreach ( $input as $key => $value ) {
        if ( ! is_string( $key ) || ! is_string( $value ) ) {
            continue;
        }

        // Clean up comma-separated locales by removing spaces and sanitizing text.
        $locales                         = array_map( 'sanitize_text_field', explode( ',', $value ) );
        $locales                         = array_filter( array_map( 'trim', $locales ) );
        $sanitized[ sanitize_key( $key ) ] = implode( ', ', $locales );
    }

    return $sanitized;
}

/**
 * Add Submenu Page under WooCommerce
 */
function wlps_add_admin_menu() {
    // WooCommerce registers this capability for managing its settings.
    // phpcs:ignore WordPress.WP.Capabilities.Unknown
    add_submenu_page(
        'woocommerce',
        __( 'Localized Payments', 'localized-payment-switcher-for-woo' ),
        __( 'Localized Payments', 'localized-payment-switcher-for-woo' ),
        'manage_woocommerce', // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce registers this capability.
        'wlps-settings',
        'wlps_options_page_html'
    );
}
add_action( 'admin_menu', 'wlps_add_admin_menu' );

/**
 * Display a success notice when settings are saved.
 */
function wlps_settings_saved_notice() {
    // Ensure we are on our plugin's settings page and settings were updated.
    if ( isset( $_GET['page'] ) && 'wlps-settings' === $_GET['page'] && isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Localization rules saved successfully!', 'localized-payment-switcher-for-woo' ); ?></p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'wlps_settings_saved_notice' );

/**
 * Add a Settings action link on the Plugins management screen.
 *
 * @param array $links Existing action links.
 * @return array Modified action links.
 */
function wlps_add_plugin_action_links( $links ) {
    // Build the settings URL (points to WooCommerce -> Localized Payments)
    $settings_url = admin_url( 'admin.php?page=wlps-settings' );

    // Create the custom link HTML
    $settings_link = sprintf(
        '<a href="%s">%s</a>',
        esc_url( $settings_url ),
        esc_html__( 'Settings', 'localized-payment-switcher-for-woo' )
    );

    // Add the link to the beginning of the actions array
    array_unshift( $links, $settings_link );

    return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wlps_add_plugin_action_links' );

/**
 * Render Admin Settings Page
 */
function wlps_options_page_html() {
    // WooCommerce registers this capability for managing its settings.
    // phpcs:ignore WordPress.WP.Capabilities.Unknown
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <form action="options.php" method="post">
            <?php
            settings_fields( 'wlps_options_group' );
            do_settings_sections( 'wlps-settings' );
            submit_button( __( 'Save Localization Rules', 'localized-payment-switcher-for-woo' ) );
            ?>
        </form>
    </div>
    <?php
}

/**
 * Core Filtering Logic: Filter Gateways by Locale
 *
 * @param array $available_gateways Available payment gateways.
 * @return array Filtered payment gateways.
 */
function wlps_filter_gateways_by_language( $available_gateways ) {
    if ( is_admin() && ! wp_doing_ajax() ) {
        return $available_gateways;
    }

    $current_locale = determine_locale(); // Gets the active WordPress locale (e.g., 'fr_FR', 'en_US', 'es_ES').
    $rules          = get_option( 'wlps_gateway_rules', array() );

    if ( ! is_array( $rules ) ) {
        return $available_gateways;
    }

    foreach ( $rules as $gateway_id => $restricted_locales_str ) {
        if ( ! is_string( $restricted_locales_str ) || empty( $restricted_locales_str ) ) {
            continue;
        }

        // Convert the stored string back into an array of locales.
        $restricted_locales = array_map( 'trim', explode( ',', $restricted_locales_str ) );

        // If the current site locale matches a restricted locale, unset the gateway.
        if ( in_array( $current_locale, $restricted_locales, true ) && isset( $available_gateways[ $gateway_id ] ) ) {
            unset( $available_gateways[ $gateway_id ] );
        }
    }

    return $available_gateways;
}
add_filter( 'woocommerce_available_payment_gateways', 'wlps_filter_gateways_by_language', 999 );
