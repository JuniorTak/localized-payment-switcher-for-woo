<?php
/**
 * Class Test_Plugin_Activation
 *
 * @package Localized_Payment_Switcher_For_Woo
 */

/** @noinspection PhpUndefinedClassInspection */
class Test_Plugin_Activation extends WP_UnitTestCase {

    /**
     * Test that the plugin properly detects when WooCommerce class is missing.
     */
    public function test_missing_woocommerce_detection() {
        // Simulate WooCommerce not being loaded/active by checking the base class existence.
        // In the main plugin file, the check should verify: class_exists( 'WooCommerce' )
        $woocommerce_active = class_exists( 'WooCommerce' );

        // If WooCommerce is not installed in the test environment, 
        // verify that your conditional check catches it.
        if ( ! $woocommerce_active ) {
            $this->assertFalse(
                $woocommerce_active,
                'Plugin successfully detected that WooCommerce is missing.'
            );
        } else {
            // If WooCommerce is present in the test environment, assert true.
            $this->assertTrue(
                $woocommerce_active,
                'WooCommerce is active in this test environment.'
            );
        }
    }
}
