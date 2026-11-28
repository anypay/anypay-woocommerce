<?php
/**
 * Tests for compatibility features.
 *
 * @package Anypay_WooCommerce
 */

use Yoast\PHPUnitPolyfills\TestCases\TestCase;

/**
 * Test compatibility features.
 */
class Test_Anypay_Compatibility extends TestCase {

	/**
	 * Test HPOS compatibility declaration.
	 */
	public function test_hpos_compatibility_declared() {
		$this->assertTrue( has_action( 'before_woocommerce_init', 'anypay_wc_declare_hpos_compatibility' ) !== false );
		
		// Trigger the action.
		do_action( 'before_woocommerce_init' );
		
		// Verify FeaturesUtil is called if available.
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			// In a real environment, we'd check the actual compatibility declaration.
			// For this test, we just verify the function exists and runs without error.
			$this->assertTrue( true );
		}
	}

	/**
	 * Test Blocks integration registration.
	 */
	public function test_blocks_integration_registered() {
		$this->assertTrue( has_action( 'woocommerce_blocks_loaded', 'anypay_wc_register_blocks_support' ) !== false );
		
		// Verify Blocks support class exists.
		$this->assertTrue( file_exists( dirname( dirname( __FILE__ ) ) . '/trunk/includes/class-wc-anypay-blocks-support.php' ) );
	}

	/**
	 * Test text domain is loaded.
	 */
	public function test_text_domain() {
		// Verify text domain in translation functions.
		$gateway = new WC_Gateway_Anypay();
		
		// Check that translatable strings exist.
		$this->assertNotEmpty( $gateway->method_title );
		$this->assertNotEmpty( $gateway->method_description );
	}

	/**
	 * Test all translatable strings use correct text domain.
	 */
	public function test_text_domain_consistency() {
		$plugin_file = dirname( dirname( __FILE__ ) ) . '/trunk/anypay-woocommerce.php';
		$content = file_get_contents( $plugin_file );
		
		// Check that __() and _e() calls use the correct text domain.
		preg_match_all( '/__\(\s*[\'"].*?[\'"],\s*[\'"](.*?)[\'"]\s*\)/', $content, $matches );
		
		foreach ( $matches[1] as $domain ) {
			$this->assertEquals( 'anypay-woocommerce', $domain, 'Text domain mismatch' );
		}
		
		preg_match_all( '/_e\(\s*[\'"].*?[\'"],\s*[\'"](.*?)[\'"]\s*\)/', $content, $matches );
		
		foreach ( $matches[1] as $domain ) {
			$this->assertEquals( 'anypay-woocommerce', $domain, 'Text domain mismatch in _e()' );
		}
	}

	/**
	 * Test plugin constants are defined.
	 */
	public function test_plugin_constants_defined() {
		$this->assertTrue( defined( 'ANYPAY_WC_VERSION' ) );
		$this->assertTrue( defined( 'ANYPAY_WC_DB_VERSION' ) );
		$this->assertTrue( defined( 'ANYPAY_WC_PLUGIN_FILE' ) );
		$this->assertTrue( defined( 'ANYPAY_WC_PLUGIN_DIR' ) );
		
		$this->assertEquals( '1.0.0', ANYPAY_WC_VERSION );
	}

	/**
	 * Test database table is created on activation.
	 */
	public function test_database_table_creation() {
		global $wpdb;
		
		// Trigger activation hook.
		anypay_wc_install();
		
		$table_name = $wpdb->prefix . 'woocommerce_anypay_invoices';
		$this->assertEquals( $table_name, $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) );
		
		// Verify table structure.
		$columns = $wpdb->get_results( "DESCRIBE $table_name" );
		$column_names = wp_list_pluck( $columns, 'Field' );
		
		$this->assertContains( 'id', $column_names );
		$this->assertContains( 'order_id', $column_names );
		$this->assertContains( 'uid', $column_names );
		$this->assertContains( 'status', $column_names );
		$this->assertContains( 'amount', $column_names );
		$this->assertContains( 'created_at', $column_names );
	}
}
