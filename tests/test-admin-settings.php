<?php
/**
 * Class Test_Admin_Settings
 *
 * @package Anypay_WooCommerce
 */

/**
 * Test admin settings and configuration.
 */
class Test_Admin_Settings extends WP_UnitTestCase {

	/**
	 * Gateway instance.
	 *
	 * @var WC_Gateway_Anypay
	 */
	private $gateway;

	/**
	 * Set up test.
	 */
	public function setUp(): void {
		parent::setUp();
		$this->gateway = new WC_Gateway_Anypay();
	}

	/**
	 * Test init_form_fields creates all required fields.
	 */
	public function test_init_form_fields() {
		$this->gateway->init_form_fields();
		$fields = $this->gateway->form_fields;
		
		$this->assertArrayHasKey( 'enabled', $fields );
		$this->assertArrayHasKey( 'title', $fields );
		$this->assertArrayHasKey( 'description', $fields );
		$this->assertArrayHasKey( 'api_key', $fields );
		
		// Verify field types.
		$this->assertEquals( 'checkbox', $fields['enabled']['type'] );
		$this->assertEquals( 'text', $fields['title']['type'] );
		$this->assertEquals( 'textarea', $fields['description']['type'] );
		$this->assertEquals( 'password', $fields['api_key']['type'] );
	}

	/**
	 * Test default settings values.
	 */
	public function test_default_settings() {
		$this->assertEquals( 'Cryptocurrency (Anypay)', $this->gateway->title );
		$this->assertStringContainsString( 'Bitcoin', $this->gateway->description );
		$this->assertEquals( 'Pay with Anypay', $this->gateway->order_button_text );
	}

	/**
	 * Test payment_fields output with description.
	 */
	public function test_payment_fields_with_description() {
		$this->gateway->description = 'Test payment description';
		
		ob_start();
		$this->gateway->payment_fields();
		$output = ob_get_clean();
		
		$this->assertStringContainsString( 'Test payment description', $output );
		$this->assertStringContainsString( '<p>', $output );
	}

	/**
	 * Test payment_fields with no description.
	 */
	public function test_payment_fields_without_description() {
		$this->gateway->description = '';
		
		ob_start();
		$this->gateway->payment_fields();
		$output = ob_get_clean();
		
		$this->assertEmpty( $output );
	}

	/**
	 * Test admin_options output.
	 */
	public function test_admin_options_output() {
		ob_start();
		$this->gateway->admin_options();
		$output = ob_get_clean();
		
		$this->assertStringContainsString( '<h2>', $output );
		$this->assertStringContainsString( 'Anypay', $output );
		$this->assertStringContainsString( '<table class="form-table">', $output );
	}

	/**
	 * Test API key setting update.
	 */
	public function test_api_key_setting_update() {
		$this->gateway->update_option( 'api_key', 'new_test_key_xyz' );
		$stored_key = $this->gateway->get_option( 'api_key' );
		
		$this->assertEquals( 'new_test_key_xyz', $stored_key );
	}

	/**
	 * Test enabled setting.
	 */
	public function test_enabled_setting() {
		$this->gateway->update_option( 'enabled', 'yes' );
		$this->assertEquals( 'yes', $this->gateway->get_option( 'enabled' ) );
		
		$this->gateway->update_option( 'enabled', 'no' );
		$this->assertEquals( 'no', $this->gateway->get_option( 'enabled' ) );
	}

	/**
	 * Test title setting can be updated.
	 */
	public function test_title_setting_update() {
		$this->gateway->update_option( 'title', 'Custom Crypto Payment' );
		$title = $this->gateway->get_option( 'title' );
		
		$this->assertEquals( 'Custom Crypto Payment', $title );
	}

	/**
	 * Test description setting with HTML.
	 */
	public function test_description_setting_with_html() {
		$safe_html = '<strong>Pay with crypto</strong> - Fast and secure';
		$this->gateway->update_option( 'description', $safe_html );
		$description = $this->gateway->get_option( 'description' );
		
		$this->assertStringContainsString( 'Pay with crypto', $description );
	}

	/**
	 * Test gateway icon URL.
	 */
	public function test_gateway_icon_url() {
		$this->assertStringContainsString( 'anypay_logo.png', $this->gateway->icon );
		$this->assertStringContainsString( 'http', $this->gateway->icon );
	}

	/**
	 * Test gateway supports products.
	 */
	public function test_gateway_supports_products() {
		$this->assertTrue( $this->gateway->supports( 'products' ) );
		$this->assertFalse( $this->gateway->supports( 'refunds' ) );
	}

	/**
	 * Test gateway ID and method title.
	 */
	public function test_gateway_identity() {
		$this->assertEquals( 'wc_gateway_anypay', $this->gateway->id );
		$this->assertEquals( 'Anypay', $this->gateway->method_title );
		$this->assertStringContainsString( 'Bitcoin', $this->gateway->method_description );
	}

	/**
	 * Test form field defaults.
	 */
	public function test_form_field_defaults() {
		$this->gateway->init_form_fields();
		$fields = $this->gateway->form_fields;
		
		$this->assertEquals( 'no', $fields['enabled']['default'] );
		$this->assertEquals( 'Cryptocurrency (Anypay)', $fields['title']['default'] );
		$this->assertStringContainsString( 'Bitcoin', $fields['description']['default'] );
		$this->assertEmpty( $fields['api_key']['default'] );
	}

	/**
	 * Test API key field has registration link.
	 */
	public function test_api_key_field_description() {
		$this->gateway->init_form_fields();
		$api_key_field = $this->gateway->form_fields['api_key'];
		
		$this->assertStringContainsString( 'anypayx.com/auth/register', $api_key_field['description'] );
		$this->assertStringContainsString( '<a', $api_key_field['description'] );
	}
}
