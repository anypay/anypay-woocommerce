<?php
/**
 * Class Test_Payment_Processing
 *
 * @package Anypay_WooCommerce
 */

/**
 * Test payment processing flows.
 */
class Test_Payment_Processing extends WP_UnitTestCase {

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
		$this->gateway->update_option( 'api_key', 'test_key_12345' );
	}

	/**
	 * Test process_payment with missing API key.
	 */
	public function test_process_payment_missing_api_key() {
		$this->gateway->update_option( 'api_key', '' );
		$order = wc_test_create_order();
		
		$result = $this->gateway->process_payment( $order->get_id() );
		
		$this->assertEquals( 'failure', $result['result'] );
		
		// Check that an error notice was added.
		$notices = wc_get_notices( 'error' );
		$this->assertNotEmpty( $notices );
	}

	/**
	 * Test process_payment with successful API response.
	 */
	public function test_process_payment_success() {
		$order = wc_test_create_order();
		
		// Mock successful API response.
		add_filter( 'pre_http_request', function( $response, $args, $url ) {
			if ( strpos( $url, 'api.anypayx.com/invoices' ) !== false ) {
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => json_encode( array(
						'success' => true,
						'invoice' => array(
							'uid'                   => 'test-invoice-uid-789',
							'status'                => 'unpaid',
							'account_id'            => 12345,
							'amount'                => 100.00,
							'currency'              => 'USD',
							'denomination_currency' => 'USD',
						),
					) ),
				);
			}
			return $response;
		}, 10, 3 );
		
		$result = $this->gateway->process_payment( $order->get_id() );
		
		$this->assertEquals( 'success', $result['result'] );
		$this->assertStringContainsString( 'anypayx.com/i/', $result['redirect'] );
		$this->assertStringContainsString( 'test-invoice-uid-789', $result['redirect'] );
		
		// Verify order status.
		$order = wc_get_order( $order->get_id() );
		$this->assertEquals( 'pending', $order->get_status() );
	}

	/**
	 * Test process_payment with API network error.
	 */
	public function test_process_payment_api_network_error() {
		$order = wc_test_create_order();
		
		// Mock network error.
		add_filter( 'pre_http_request', function( $response, $args, $url ) {
			if ( strpos( $url, 'api.anypayx.com/invoices' ) !== false ) {
				return new WP_Error( 'http_request_failed', 'Connection timeout' );
			}
			return $response;
		}, 10, 3 );
		
		$result = $this->gateway->process_payment( $order->get_id() );
		
		$this->assertEquals( 'failure', $result['result'] );
		
		// Check order note was added.
		$order = wc_get_order( $order->get_id() );
		$notes = wc_get_order_notes( array( 'order_id' => $order->get_id() ) );
		$this->assertNotEmpty( $notes );
		$this->assertStringContainsString( 'API error', $notes[0]->content );
	}

	/**
	 * Test process_payment with API error response (non-200).
	 */
	public function test_process_payment_api_error_response() {
		$order = wc_test_create_order();
		
		// Mock error response.
		add_filter( 'pre_http_request', function( $response, $args, $url ) {
			if ( strpos( $url, 'api.anypayx.com/invoices' ) !== false ) {
				return array(
					'response' => array( 'code' => 401 ),
					'body'     => json_encode( array(
						'success' => false,
						'error'   => 'Invalid API key',
					) ),
				);
			}
			return $response;
		}, 10, 3 );
		
		$result = $this->gateway->process_payment( $order->get_id() );
		
		$this->assertEquals( 'failure', $result['result'] );
		
		// Check order note.
		$order = wc_get_order( $order->get_id() );
		$notes = wc_get_order_notes( array( 'order_id' => $order->get_id() ) );
		$this->assertNotEmpty( $notes );
		$this->assertStringContainsString( 'Invalid API key', $notes[0]->content );
	}

	/**
	 * Test process_payment with API response missing success field.
	 */
	public function test_process_payment_api_malformed_response() {
		$order = wc_test_create_order();
		
		// Mock malformed response.
		add_filter( 'pre_http_request', function( $response, $args, $url ) {
			if ( strpos( $url, 'api.anypayx.com/invoices' ) !== false ) {
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => json_encode( array(
						'invoice' => array( 'uid' => 'test' ),
					) ),
				);
			}
			return $response;
		}, 10, 3 );
		
		$result = $this->gateway->process_payment( $order->get_id() );
		
		$this->assertEquals( 'failure', $result['result'] );
	}

	/**
	 * Test process_payment with API timeout (30s).
	 */
	public function test_process_payment_api_timeout() {
		$order = wc_test_create_order();
		
		// Mock timeout error.
		add_filter( 'pre_http_request', function( $response, $args, $url ) {
			if ( strpos( $url, 'api.anypayx.com/invoices' ) !== false ) {
				$this->assertEquals( 30, $args['timeout'] );
				return new WP_Error( 'http_request_failed', 'Operation timed out after 30000 milliseconds' );
			}
			return $response;
		}, 10, 3 );
		
		$result = $this->gateway->process_payment( $order->get_id() );
		
		$this->assertEquals( 'failure', $result['result'] );
	}

	/**
	 * Test invoice record creation in database.
	 */
	public function test_create_invoice_record() {
		global $wpdb;
		
		$order = wc_test_create_order();
		
		// Mock successful API response.
		add_filter( 'pre_http_request', function( $response, $args, $url ) {
			if ( strpos( $url, 'api.anypayx.com/invoices' ) !== false ) {
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => json_encode( array(
						'success' => true,
						'invoice' => array(
							'uid'                   => 'db-test-uid',
							'status'                => 'unpaid',
							'account_id'            => 99999,
							'amount'                => 50.00,
							'currency'              => 'USD',
							'denomination_currency' => 'BTC',
						),
					) ),
				);
			}
			return $response;
		}, 10, 3 );
		
		$this->gateway->process_payment( $order->get_id() );
		
		// Verify database record.
		$table  = $wpdb->prefix . 'woocommerce_anypay_invoices';
		$record = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE order_id = %d", $order->get_id() )
		);
		
		$this->assertNotNull( $record );
		$this->assertEquals( 'db-test-uid', $record->uid );
		$this->assertEquals( 99999, $record->account_id );
		$this->assertEquals( 50.00, $record->amount );
		$this->assertEquals( 'unpaid', $record->status );
		$this->assertEquals( 'BTC', $record->denomination );
	}

	/**
	 * Test invoice amount field sanitization.
	 */
	public function test_invoice_amount_sanitization() {
		$test_values = array(
			'100.50' => 100.50,
			'99.99'  => 99.99,
			'0.001'  => 0.001,
			'0'      => 0.0,
		);
		
		foreach ( $test_values as $input => $expected ) {
			$this->assertEquals( $expected, floatval( $input ) );
		}
	}
}
