<?php
/**
 * Static-analysis stubs for the WordPress PHPUnit test library.
 *
 * The real WP_UnitTestCase is loaded by tests/bootstrap.php from
 * the external WordPress test library. This file is not loaded by PHPUnit.
 *
 * @package Localized_Payment_Switcher_For_Woo
 */

if ( ! class_exists( 'WP_UnitTestCase', false ) ) {
	class WP_UnitTestCase extends \PHPUnit\Framework\TestCase {
	}
}
