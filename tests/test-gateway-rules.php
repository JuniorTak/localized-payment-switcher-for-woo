<?php
/**
 * Class Test_Gateway_Rules
 *
 * @package Localized_Payment_Switcher_For_Woo
 */

/** @noinspection PhpUndefinedClassInspection */
class Test_Gateway_Rules extends WP_UnitTestCase {

    /**
     * Test that gateway localization rules sanitize, save, and persist correctly.
     */
    public function test_gateway_rules_persistence_and_sanitization() {
        // Simulate raw user input from the settings form (with untidy spacing and trailing commas).
        $raw_input = array(
            'stripe' => ' fr_FR, fr_CA , de_DE ',
            'paypal' => 'en_US,',
        );

        // Pass through the plugin's custom sanitization function.
        $sanitized = wlps_sanitize_rules( $raw_input );

        // Verify that sanitization strips trailing commas and trims extra spaces.
        $this->assertEquals( 'fr_FR, fr_CA, de_DE', $sanitized['stripe'], 'Stripe locales were not sanitized correctly.' );
        $this->assertEquals( 'en_US', $sanitized['paypal'], 'PayPal trailing comma was not removed.' );

        // Save the sanitized rules to the database option table.
        update_option( 'wlps_gateway_rules', $sanitized );

        // Retrieve the rules back from the database.
        $stored_rules = get_option( 'wlps_gateway_rules', array() );

        // Assert that the stored rules match what was saved.
        $this->assertNotEmpty( $stored_rules, 'Stored rules option is empty.' );
        $this->assertEquals( $sanitized, $stored_rules, 'Retrieved rules do not match saved rules.' );
        $this->assertEquals( 'fr_FR, fr_CA, de_DE', $stored_rules['stripe'], 'Persisted Stripe rules failed verification.' );
    }
}
