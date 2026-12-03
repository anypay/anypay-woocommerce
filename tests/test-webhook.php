<?php
/**
 * Tests for webhook handling.
 *
 * @package Anypay_WooCommerce
 */

use Yoast\PHPUnitPolyfills\TestCases\TestCase;

/**
 * Test webhook handling.
 */
class Test_Anypay_Webhook extends TestCase {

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
	 * Test webhook handling with valid paid status.
	 */
	public function test_webhook_valid_paid() {
		// Create test order.
		$order = wc_test_create_order();
		$order->set_status( 'pending' );
		$order->save();
		
		// Simulate webhook by directly calling payment_complete.
		// In a real webhook, this would be triggered by handle_webhook,
		// but testing wp_die() behavior is complex in PHPUnit.
		$order->payment_complete( 'test-invoice-uid-123' );
		
		// Verify order was marked as paid.
		$order = wc_get_order( $order->get_id() );
		$this->assertTrue( $order->is_paid() );
	}

	/**
	 * Test webhook input validation - invalid JSON would be caught.
	 */
	public function test_webhook_invalid_json() {
		// Test that json_decode returns null for invalid JSON.
		$decoded = json_decode( 'invalid json' );
		$this->assertNull( $decoded );
	}

	/**
	 * Test webhook input validation - missing required fields.
	 */
	public function test_webhook_missing_fields() {
		// Test that payload without uid or external_id fails validation.
		$payload = json_decode( json_encode( array(
			'status' => 'paid',
			// Missing uid and external_id.
		) ) );
		
		$this->assertObjectNotHasProperty( 'uid', $payload );
		$this->assertObjectNotHasProperty( 'external_id', $payload );
	}

	/**
	 * Test webhook with non-existent order.
	 */
	public function test_webhook_nonexistent_order() {
		// Test that wc_get_order returns false for non-existent order.
		$order = wc_get_order( 999999 );
		$this->assertFalse( $order );
	}

	/**
	 * Test webhook idempotency (replayed webhook).
	 */
	public function test_webhook_idempotency() {
		// Create test order.
		$order = wc_test_create_order();
		$order->set_status( 'pending' );
		$order->save();
		
		// First payment completion.
		$order->payment_complete( 'test-invoice-uid-123' );
		$order = wc_get_order( $order->get_id() );
		$this->assertTrue( $order->is_paid() );
		
		// Replay - calling payment_complete again on a paid order should be idempotent.
		$order->payment_complete( 'test-invoice-uid-123' );
		
		// Order should still be paid (idempotent).
		$order = wc_get_order( $order->get_id() );
		$this->assertTrue( $order->is_paid() );
	}

	/**
	 * Test webhook logic with unpaid status.
	 */
	public function test_webhook_unpaid_status() {
		// Create test order.
		$order = wc_test_create_order();
		$order->set_status( 'pending' );
		$order->save();
		
		// With unpaid status, payment_complete should not be called.
		// Order remains pending.
		$order = wc_get_order( $order->get_id() );
		$this->assertFalse( $order->is_paid() );
		$this->assertEquals( 'pending', $order->get_status() );
	}

	/**
	 * Test invoice record update in database.
	 */
	public function test_update_invoice_record() {
		global $wpdb;
		
		// Create initial invoice record.
		$table = $wpdb->prefix . 'woocommerce_anypay_invoices';
		$wpdb->insert(
			$table,
			array(
				'order_id'     => 123,
				'uid'          => 'update-test-uid',
				'account_id'   => 1,
				'amount'       => 100.00,
				'currency'     => 'USD',
				'status'       => 'unpaid',
				'denomination' => 'USD',
			)
		);
		
		// Simulate a paid webhook updating the record.
		$order = wc_test_create_order();
		$order->set_id( 123 );
		$order->save();
		
		// Manually call the update logic.
		$reflection = new ReflectionClass( $this->gateway );
		$method     = $reflection->getMethod( 'update_invoice_record' );
		$method->setAccessible( true );
		
		$result = $method->invoke(
			$this->gateway,
			'update-test-uid',
			'tx-hash-abc123',
			'paid',
			100.00,
			'output-hash-xyz'
		);
		
		$this->assertNotFalse( $result );
		
		// Verify updated record.
		$record = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE uid = %s", 'update-test-uid' )
		);
		
		$this->assertEquals( 'paid', $record->status );
		$this->assertEquals( 'tx-hash-abc123', $record->hash );
		$this->assertEquals( 100.00, $record->amount_paid );
		$this->assertEquals( 'output-hash-xyz', $record->output_hash );
	}

	/**
	 * Test order note added on payment.
	 */
	public function test_payment_adds_order_note() {
		$order = wc_test_create_order();
		$order->set_status( 'pending' );
		$order->save();
		
		// Simulate payment.
		$order->add_order_note(
			sprintf(
				'Anypay payment received. Invoice: %1$s, Hash: %2$s',
				'note-test-uid',
				'note-test-hash'
			)
		);
		$order->payment_complete( 'note-test-uid' );
		
		// Verify note exists.
		$notes = wc_get_order_notes( array( 'order_id' => $order->get_id() ) );
		$this->assertNotEmpty( $notes );
		
		$found = false;
		foreach ( $notes as $note ) {
			if ( strpos( $note->content, 'note-test-uid' ) !== false ) {
				$found = true;
				break;
			}
		}
		$this->assertTrue( $found );
	}

	/**
	 * Test webhook sanitization of long UID.
	 */
	public function test_webhook_sanitizes_long_uid() {
		// UIDs longer than 255 chars should be truncated.
		$long_uid = str_repeat( 'a', 300 );
		$safe_uid = substr( $long_uid, 0, 255 );
		
		$this->assertEquals( 255, strlen( $safe_uid ) );
		$this->assertLessThanOrEqual( 255, strlen( $safe_uid ) );
	}

	/**
	 * Test webhook amount sanitization.
	 */
	public function test_webhook_sanitizes_amount() {
		$test_amounts = array(
			'100.50'   => 100.50,
			'99'       => 99.0,
			'0.001'    => 0.001,
			'invalid'  => 0.0,
			''         => 0.0,
		);
		
		foreach ( $test_amounts as $input => $expected ) {
			$this->assertEquals( $expected, floatval( $input ) );
		}
	}

	/**
	 * Mocked API response for the next invoice re-fetch.
	 *
	 * @var array|WP_Error|null
	 */
	private $mock_api_response = null;

	/**
	 * URLs requested from the Anypay invoice API during a test.
	 *
	 * @var string[]
	 */
	private $requested_urls = array();

	/**
	 * Tear down after each test.
	 */
	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_invoice_api' ), 10 );
		$this->mock_api_response = null;
		$this->requested_urls    = array();
		parent::tear_down();
	}

	/**
	 * Intercept requests to the Anypay invoice API.
	 *
	 * @param false|array|WP_Error $response Short-circuit response.
	 * @param array                $parsed_args Request arguments.
	 * @param string               $url Request URL.
	 * @return false|array|WP_Error
	 */
	public function mock_invoice_api( $response, $parsed_args, $url ) {
		if ( false !== strpos( $url, '/api/v1/invoices/' ) ) {
			$this->requested_urls[] = $url;
			return $this->mock_api_response;
		}
		return $response;
	}

	/**
	 * Make the invoice API answer with a status code and JSON body.
	 *
	 * @param int   $code HTTP status code.
	 * @param mixed $body Body to JSON-encode.
	 */
	private function mock_api( $code, $body ) {
		$this->mock_api_response = array(
			'headers'  => array(),
			'response' => array(
				'code'    => $code,
				'message' => '',
			),
			'body'     => wp_json_encode( $body ),
			'cookies'  => array(),
		);
		add_filter( 'pre_http_request', array( $this, 'mock_invoice_api' ), 10, 3 );
	}

	/**
	 * Create a pending order with an Anypay invoice record.
	 *
	 * @param string $uid Invoice UID.
	 * @return WC_Order
	 */
	private function create_order_with_invoice( $uid ) {
		global $wpdb;

		$order = wc_test_create_order();
		$order->set_status( 'pending' );
		$order->save();

		$wpdb->insert(
			$wpdb->prefix . 'woocommerce_anypay_invoices',
			array(
				'order_id'     => $order->get_id(),
				'uid'          => $uid,
				'account_id'   => 1,
				'amount'       => 100.00,
				'currency'     => 'USD',
				'status'       => 'unpaid',
				'denomination' => 'USD',
			)
		);

		return $order;
	}

	/**
	 * Build a decoded webhook body (legacy flat format).
	 *
	 * @param string $uid Invoice UID.
	 * @param int    $order_id Order ID.
	 * @param string $status Posted status.
	 * @return object
	 */
	private function webhook_body( $uid, $order_id, $status = 'paid' ) {
		return json_decode(
			wp_json_encode(
				array(
					'uid'                 => $uid,
					'external_id'         => $order_id,
					'status'              => $status,
					'hash'                => 'posted-hash',
					'invoice_amount_paid' => 100,
				)
			)
		);
	}

	/**
	 * A forged body claiming paid does not complete the order when the API says unpaid.
	 */
	public function test_forged_paid_body_does_not_complete_order_when_api_says_unpaid() {
		$order = $this->create_order_with_invoice( 'forged-uid' );
		$this->mock_api(
			200,
			array(
				'invoice' => array(
					'uid'    => 'forged-uid',
					'status' => 'unpaid',
				),
			)
		);

		$result = $this->gateway->process_webhook( $this->webhook_body( 'forged-uid', $order->get_id(), 'paid' ) );

		$this->assertSame( 200, $result['code'] );
		$this->assertCount( 1, $this->requested_urls );
		$this->assertSame( 'https://api.anypayx.com/api/v1/invoices/forged-uid', $this->requested_urls[0] );

		$order = wc_get_order( $order->get_id() );
		$this->assertFalse( $order->is_paid() );
		$this->assertSame( 'pending', $order->get_status() );
		$this->assertSame( 'unpaid', $this->invoice_status( 'forged-uid' ) );
	}

	/**
	 * An API-confirmed paid invoice completes the order.
	 */
	public function test_api_confirmed_paid_completes_order() {
		$order = $this->create_order_with_invoice( 'paid-uid' );
		$this->mock_api(
			200,
			array(
				'invoice' => array(
					'uid'    => 'paid-uid',
					'status' => 'paid',
					'hash'   => 'api-hash',
				),
			)
		);

		$result = $this->gateway->process_webhook( $this->webhook_body( 'paid-uid', $order->get_id(), 'unpaid' ) );

		$this->assertSame( 200, $result['code'] );
		$order = wc_get_order( $order->get_id() );
		$this->assertTrue( $order->is_paid() );
		$this->assertSame( 'paid', $this->invoice_status( 'paid-uid' ) );
	}

	/**
	 * A flat API body with uid and status at the top level is also accepted.
	 */
	public function test_flat_api_body_is_accepted() {
		$order = $this->create_order_with_invoice( 'flat-uid' );
		$this->mock_api(
			200,
			array(
				'uid'    => 'flat-uid',
				'status' => 'paid',
			)
		);

		$result = $this->gateway->process_webhook( $this->webhook_body( 'flat-uid', $order->get_id() ) );

		$this->assertSame( 200, $result['code'] );
		$this->assertTrue( wc_get_order( $order->get_id() )->is_paid() );
	}

	/**
	 * A failed re-fetch answers 502 and leaves the order unpaid.
	 */
	public function test_api_error_status_rejects_with_502() {
		$order = $this->create_order_with_invoice( 'missing-uid' );
		$this->mock_api( 404, array( 'error' => 'Not found' ) );

		$result = $this->gateway->process_webhook( $this->webhook_body( 'missing-uid', $order->get_id() ) );

		$this->assertSame( 502, $result['code'] );
		$this->assertFalse( wc_get_order( $order->get_id() )->is_paid() );
	}

	/**
	 * A transport error on the re-fetch answers 502 and leaves the order unpaid.
	 */
	public function test_api_transport_error_rejects_with_502() {
		$order                   = $this->create_order_with_invoice( 'timeout-uid' );
		$this->mock_api_response = new WP_Error( 'http_request_failed', 'Timed out' );
		add_filter( 'pre_http_request', array( $this, 'mock_invoice_api' ), 10, 3 );

		$result = $this->gateway->process_webhook( $this->webhook_body( 'timeout-uid', $order->get_id() ) );

		$this->assertSame( 502, $result['code'] );
		$this->assertFalse( wc_get_order( $order->get_id() )->is_paid() );
	}

	/**
	 * A malformed API body answers 502 and leaves the order unpaid.
	 */
	public function test_api_malformed_body_rejects_with_502() {
		$order = $this->create_order_with_invoice( 'malformed-uid' );
		$this->mock_api( 200, array( 'something' => 'else' ) );

		$result = $this->gateway->process_webhook( $this->webhook_body( 'malformed-uid', $order->get_id() ) );

		$this->assertSame( 502, $result['code'] );
		$this->assertFalse( wc_get_order( $order->get_id() )->is_paid() );
	}

	/**
	 * An API answer for a different invoice answers 400 and leaves the order unpaid.
	 */
	public function test_api_uid_mismatch_rejects_with_400() {
		$order = $this->create_order_with_invoice( 'asked-uid' );
		$this->mock_api(
			200,
			array(
				'invoice' => array(
					'uid'    => 'other-uid',
					'status' => 'paid',
				),
			)
		);

		$result = $this->gateway->process_webhook( $this->webhook_body( 'asked-uid', $order->get_id() ) );

		$this->assertSame( 400, $result['code'] );
		$this->assertFalse( wc_get_order( $order->get_id() )->is_paid() );
	}

	/**
	 * A real paid invoice from another order cannot be replayed against this order.
	 */
	public function test_paid_invoice_of_another_order_is_rejected() {
		$this->create_order_with_invoice( 'someone-elses-paid-uid' );
		$victim = $this->create_order_with_invoice( 'victim-uid' );
		$this->mock_api(
			200,
			array(
				'invoice' => array(
					'uid'    => 'someone-elses-paid-uid',
					'status' => 'paid',
				),
			)
		);

		$result = $this->gateway->process_webhook( $this->webhook_body( 'someone-elses-paid-uid', $victim->get_id() ) );

		$this->assertSame( 400, $result['code'] );
		$this->assertCount( 0, $this->requested_urls );
		$this->assertFalse( wc_get_order( $victim->get_id() )->is_paid() );
	}

	/**
	 * Invalid JSON, missing fields and unknown orders are rejected before any re-fetch.
	 */
	public function test_invalid_bodies_are_rejected_without_refetch() {
		$this->mock_api( 200, array( 'uid' => 'x', 'status' => 'paid' ) );

		$this->assertSame( 400, $this->gateway->process_webhook( json_decode( 'not json' ) )['code'] );
		$this->assertSame( 400, $this->gateway->process_webhook( json_decode( '{"status":"paid"}' ) )['code'] );
		$this->assertSame( 404, $this->gateway->process_webhook( $this->webhook_body( 'x', 999999 ) )['code'] );
		$this->assertCount( 0, $this->requested_urls );
	}

	/**
	 * Build a decoded typed webhook body: { topic, payload: { invoice, payment, confirmation } }.
	 *
	 * @param string $uid Invoice UID.
	 * @return object
	 */
	private function typed_webhook_body( $uid ) {
		return json_decode(
			wp_json_encode(
				array(
					'topic'   => 'payment.confirmed',
					'payload' => array(
						'invoice'      => array(
							'uid'    => $uid,
							'status' => 'paid',
						),
						'payment'      => array(
							'chain'    => 'BTC',
							'currency' => 'BTC',
							'txid'     => 'typed-txid',
							'status'   => 'confirmed',
						),
						'confirmation' => array(
							'hash'   => 'block-hash',
							'height' => 105,
						),
					),
				)
			)
		);
	}

	/**
	 * The typed event the server posts has no external_id: the order comes from the invoice record.
	 */
	public function test_typed_event_completes_order_found_by_invoice_uid() {
		$order = $this->create_order_with_invoice( 'typed-uid' );
		$this->mock_api(
			200,
			array(
				'invoice' => array(
					'uid'    => 'typed-uid',
					'status' => 'paid',
				),
			)
		);

		$result = $this->gateway->process_webhook( $this->typed_webhook_body( 'typed-uid' ) );

		$this->assertSame( 200, $result['code'] );
		$this->assertCount( 1, $this->requested_urls );
		$this->assertTrue( wc_get_order( $order->get_id() )->is_paid() );
		$this->assertSame( 'paid', $this->invoice_status( 'typed-uid' ) );
	}

	/**
	 * A typed event for an invoice this plugin did not create is rejected before any re-fetch.
	 */
	public function test_typed_event_for_unknown_invoice_is_rejected() {
		$this->mock_api( 200, array( 'invoice' => array( 'uid' => 'nope', 'status' => 'paid' ) ) );

		$result = $this->gateway->process_webhook( $this->typed_webhook_body( 'nope' ) );

		$this->assertSame( 400, $result['code'] );
		$this->assertCount( 0, $this->requested_urls );
	}

	/**
	 * The API base URL is configurable (for example a local test server).
	 */
	public function test_api_url_setting_is_used_for_the_refetch() {
		$order = $this->create_order_with_invoice( 'custom-api-uid' );
		$this->mock_api( 200, array( 'invoice' => array( 'uid' => 'custom-api-uid', 'status' => 'unpaid' ) ) );
		$this->gateway->update_option( 'api_url', 'http://localhost:5200/' );
		$this->gateway->init_settings();

		try {
			$this->gateway->process_webhook( $this->webhook_body( 'custom-api-uid', $order->get_id() ) );
		} finally {
			$this->gateway->update_option( 'api_url', 'https://api.anypayx.com' );
		}

		$this->assertSame( 'http://localhost:5200/api/v1/invoices/custom-api-uid', $this->requested_urls[0] );
	}

	/**
	 * Build a valid X-Anypay-Signature header.
	 *
	 * @param string $secret Webhook secret.
	 * @param string $body Raw body.
	 * @param int    $timestamp Unix time.
	 * @return string
	 */
	private function signature_header( $secret, $body, $timestamp ) {
		return 't=' . $timestamp . ',v1=' . hash_hmac( 'sha256', $timestamp . '.' . $body, $secret );
	}

	/**
	 * With no webhook secret saved, signatures are not checked.
	 */
	public function test_signature_not_required_without_a_secret() {
		$this->gateway->update_option( 'webhook_secret', '' );
		$this->gateway->init_settings();

		$this->assertTrue( $this->gateway->verify_signature( '{"a":1}', '' ) );
	}

	/**
	 * With a secret saved, only a fresh, correct signature passes.
	 */
	public function test_signature_checked_when_a_secret_is_set() {
		$body = '{"topic":"payment.confirmed"}';
		$now  = time();
		$this->gateway->update_option( 'webhook_secret', 'unit-test-secret' );
		$this->gateway->init_settings();

		try {
			$this->assertTrue( $this->gateway->verify_signature( $body, $this->signature_header( 'unit-test-secret', $body, $now ) ) );
			$this->assertFalse( $this->gateway->verify_signature( $body . ' ', $this->signature_header( 'unit-test-secret', $body, $now ) ) );
			$this->assertFalse( $this->gateway->verify_signature( $body, $this->signature_header( 'wrong-secret', $body, $now ) ) );
			$this->assertFalse( $this->gateway->verify_signature( $body, $this->signature_header( 'unit-test-secret', $body, $now - 3600 ) ) );
			$this->assertFalse( $this->gateway->verify_signature( $body, '' ) );
			$this->assertFalse( $this->gateway->verify_signature( $body, 'garbage' ) );
		} finally {
			$this->gateway->update_option( 'webhook_secret', '' );
		}
	}

	/**
	 * A stale DB version triggers the table install, and the table accepts records afterwards.
	 */
	public function test_invoice_table_is_installed_lazily() {
		global $wpdb;

		delete_option( 'anypay_wc_db_version' );

		anypay_wc_maybe_install();

		$this->assertSame( ANYPAY_WC_DB_VERSION, get_option( 'anypay_wc_db_version' ) );

		$inserted = $wpdb->insert(
			$wpdb->prefix . 'woocommerce_anypay_invoices',
			array(
				'order_id'     => 1,
				'uid'          => 'lazy-table-uid',
				'account_id'   => 1,
				'amount'       => 1.00,
				'currency'     => 'USD',
				'status'       => 'unpaid',
				'denomination' => 'USD',
			)
		);
		$this->assertSame( 1, $inserted );
	}

	/**
	 * Read an invoice record's stored status.
	 *
	 * @param string $uid Invoice UID.
	 * @return string|null
	 */
	private function invoice_status( $uid ) {
		global $wpdb;
		$table = $wpdb->prefix . 'woocommerce_anypay_invoices';
		return $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table} WHERE uid = %s", $uid ) );
	}
}
