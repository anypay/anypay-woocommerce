<?php
/**
 * PHPUnit bootstrap file for Anypay WooCommerce tests.
 *
 * @package Anypay_WooCommerce
 */

// Require composer autoloader.
require dirname( dirname( __FILE__ ) ) . '/vendor/autoload.php';

// Define test constants.
if ( ! defined( 'ANYPAY_WC_TESTS' ) ) {
	define( 'ANYPAY_WC_TESTS', true );
}

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find $_tests_dir/includes/functions.php\n";
	exit( 1 );
}

// Give access to tests_add_filter() function.
require_once $_tests_dir . '/includes/functions.php';

/**
 * Manually load the plugin being tested.
 */
function _manually_load_plugin() {
	// Load WooCommerce first.
	$wc_path = getenv( 'WP_CORE_DIR' ) ? getenv( 'WP_CORE_DIR' ) . '/wp-content/plugins/woocommerce/woocommerce.php' : '/tmp/wordpress/wp-content/plugins/woocommerce/woocommerce.php';
	if ( file_exists( $wc_path ) ) {
		require $wc_path;
	}
	// Load our plugin.
	require dirname( dirname( __FILE__ ) ) . '/trunk/anypay-woocommerce.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Ensure WooCommerce is active.
tests_add_filter( 'active_plugins', function( $plugins ) {
	$plugins[] = 'woocommerce/woocommerce.php';
	return $plugins;
} );

// Start up the WP testing environment.
require $_tests_dir . '/includes/bootstrap.php';

// Install WooCommerce tables.
if ( function_exists( 'WC_Install::install' ) ) {
	\WC_Install::install();
	\WC_Install::create_tables();
}

/**
 * Helper function to create a test order.
 *
 * @return WC_Order
 */
function wc_test_create_order() {
	$order = new WC_Order();
	$order->set_billing_first_name( 'Test' );
	$order->set_billing_last_name( 'Customer' );
	$order->set_billing_email( 'test@example.com' );
	$order->set_total( 100.00 );
	$order->set_currency( 'USD' );
	$order->save();
	
	return $order;
}
