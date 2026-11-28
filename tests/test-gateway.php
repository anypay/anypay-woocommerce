<?php
/**
 * Tests for WC_Gateway_Anypay class.
 *
 * @package Anypay_WooCommerce
 */

use Yoast\PHPUnitPolyfills\TestCases\TestCase;

/**
 * Test the Anypay gateway.
 */
class Test_WC_Gateway_Anypay extends TestCase {

	/**
	 * Gateway instance.
	 *
	 * @var WC_Gateway_Anypay
	 */
	private $gateway;

	/**
	 * Set up before each test.
	 */
	public function set_up() {
		parent::set_up();
		$this->gateway = new WC_Gateway_Anypay();
	}

	/**
	 * Test gateway registration.
	 */
	public function test_gateway_registration() {
		$gateways = WC()->payment_gateways->payment_gateways();
		$this->assertArrayHasKey( 'wc_gateway_anypay', $gateways );
		$this->assertInstanceOf( 'WC_Gateway_Anypay', $gateways['wc_gateway_anypay'] );
	}

	/**
	 * Test gateway properties.
	 */
	public function test_gateway_properties() {
		$this->assertEquals( 'wc_gateway_anypay', $this->gateway->id );
		$this->assertEquals( 'Anypay', $this->gateway->method_title );
		$this->assertFalse( $this->gateway->has_fields );
		$this->assertContains( 'products', $this->gateway->supports );
	}

	/**
	 * Test form fields initialization.
	 */
	public function test_form_fields() {
		$fields = $this->gateway->form_fields;
		
		$this->assertArrayHasKey( 'enabled', $fields );
		$this->assertArrayHasKey( 'title', $fields );
		$this->assertArrayHasKey( 'description', $fields );
		$this->assertArrayHasKey( 'api_key', $fields );
		
		$this->assertEquals( 'password', $fields['api_key']['type'] );
	}

	/**
	 * Test settings sanitization.
	 */
	public function test_settings_sanitization() {
		$_POST['woocommerce_wc_gateway_anypay_title'] = '<script>alert("xss")</script>Test Title';
		$_POST['woocommerce_wc_gateway_anypay_api_key'] = '  test-api-key-123  ';
		
		$this->gateway->process_admin_options();
		
		$settings = get_option( 'woocommerce_wc_gateway_anypay_settings' );
		$this->assertStringNotContainsString( '<script>', $settings['title'] );
		$this->assertNotEmpty( $settings['api_key'] );
	}

	/**
	 * Test payment processing with mocked HTTP request.
	 */
	public function test_process_payment_success() {
		// Set up gateway with API key.
		update_option( 'woocommerce_wc_gateway_anypay_settings', array(
			'enabled' => 'yes',
			'api_key' => 'test-api-key',
		) );
		$this->gateway = new WC_Gateway_Anypay();
		
		// Create test order.
		$order = wc_test_create_order();
		
		// Mock HTTP response.
		add_filter( 'pre_http_request', array( $this, 'mock_invoice_creation_success' ), 10, 3 );
		
		// Process payment.
		$result = $this->gateway->process_payment( $order->get_id() );
		
		remove_filter( 'pre_http_request', array( $this, 'mock_invoice_creation_success' ) );
		
		$this->assertEquals( 'success', $result['result'] );
		$this->assertStringContainsString( 'anypayx.com/i/', $result['redirect'] );
	}

	/**
	 * Mock successful invoice creation.
	 *
	 * @param bool|array $preempt Pre-empt value.
	 * @param array      $args Request arguments.
	 * @param string     $url Request URL.
	 * @return array
	 */
	public function mock_invoice_creation_success( $preempt, $args, $url ) {
		if ( false !== strpos( $url, 'api.anypayx.com/invoices' ) ) {
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => json_encode( array(
					'success' => true,
					'invoice' => array(
						'uid'                     => 'test-invoice-uid-123',
						'status'                  => 'unpaid',
						'account_id'              => 12345,
						'amount'                  => 100.00,
						'currency'                => 'USD',
						'denomination_currency'   => 'BTC',
					),
				) ),
			);
		}
		return $preempt;
	}

	/**
	 * Test payment processing failure.
	 */
	public function test_process_payment_failure() {
		// Set up gateway with API key.
		update_option( 'woocommerce_wc_gateway_anypay_settings', array(
			'enabled' => 'yes',
			'api_key' => 'test-api-key',
		) );
		$this->gateway = new WC_Gateway_Anypay();
		
		// Create test order.
		$order = wc_test_create_order();
		
		// Mock HTTP response.
		add_filter( 'pre_http_request', array( $this, 'mock_invoice_creation_failure' ), 10, 3 );
		
		// Process payment.
		$result = $this->gateway->process_payment( $order->get_id() );
		
		remove_filter( 'pre_http_request', array( $this, 'mock_invoice_creation_failure' ) );
		
		$this->assertEquals( 'failure', $result['result'] );
	}

	/**
	 * Mock failed invoice creation.
	 *
	 * @param bool|array $preempt Pre-empt value.
	 * @param array      $args Request arguments.
	 * @param string     $url Request URL.
	 * @return array
	 */
	public function mock_invoice_creation_failure( $preempt, $args, $url ) {
		if ( false !== strpos( $url, 'api.anypayx.com/invoices' ) ) {
			return array(
				'response' => array( 'code' => 400 ),
				'body'     => json_encode( array(
					'success' => false,
					'error'   => 'Invalid API key',
				) ),
			);
		}
		return $preempt;
	}

	/**
	 * Test payment processing without API key.
	 */
	public function test_process_payment_no_api_key() {
		// Set up gateway without API key.
		update_option( 'woocommerce_wc_gateway_anypay_settings', array(
			'enabled' => 'yes',
			'api_key' => '',
		) );
		$this->gateway = new WC_Gateway_Anypay();
		
		// Create test order.
		$order = wc_test_create_order();
		
		// Process payment.
		$result = $this->gateway->process_payment( $order->get_id() );
		
		$this->assertEquals( 'failure', $result['result'] );
	}
}
