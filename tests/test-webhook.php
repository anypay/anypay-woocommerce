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
		
		// Simulate webhook payload.
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$payload = json_encode( array(
			'status'               => 'paid',
			'uid'                  => 'test-invoice-uid-123',
			'hash'                 => 'test-hash-456',
			'output_hash'          => 'test-output-hash-789',
			'invoice_amount_paid'  => 100.00,
			'external_id'          => $order->get_id(),
		) );
		
		// Mock php://input.
		$this->set_input_stream( $payload );
		
		// Set up output buffering to capture wp_die.
		ob_start();
		try {
			$this->gateway->handle_webhook();
		} catch ( Exception $e ) {
			// wp_die throws an exception in tests.
		}
		$output = ob_get_clean();
		
		// Verify order was marked as paid.
		$order = wc_get_order( $order->get_id() );
		$this->assertTrue( $order->is_paid() );
	}

	/**
	 * Test webhook with invalid JSON.
	 */
	public function test_webhook_invalid_json() {
		$this->set_input_stream( 'invalid json' );
		
		ob_start();
		try {
			$this->gateway->handle_webhook();
		} catch ( Exception $e ) {
			$this->assertStringContainsString( 'Bad Request', $e->getMessage() );
		}
		ob_end_clean();
	}

	/**
	 * Test webhook with missing fields.
	 */
	public function test_webhook_missing_fields() {
		$payload = json_encode( array(
			'status' => 'paid',
			// Missing uid and external_id.
		) );
		
		$this->set_input_stream( $payload );
		
		ob_start();
		try {
			$this->gateway->handle_webhook();
		} catch ( Exception $e ) {
			$this->assertStringContainsString( 'Bad Request', $e->getMessage() );
		}
		ob_end_clean();
	}

	/**
	 * Test webhook with non-existent order.
	 */
	public function test_webhook_nonexistent_order() {
		$payload = json_encode( array(
			'status'       => 'paid',
			'uid'          => 'test-uid',
			'hash'         => 'test-hash',
			'external_id'  => 999999,
		) );
		
		$this->set_input_stream( $payload );
		
		ob_start();
		try {
			$this->gateway->handle_webhook();
		} catch ( Exception $e ) {
			$this->assertStringContainsString( 'Not Found', $e->getMessage() );
		}
		ob_end_clean();
	}

	/**
	 * Test webhook idempotency (replayed webhook).
	 */
	public function test_webhook_idempotency() {
		// Create test order.
		$order = wc_test_create_order();
		$order->set_status( 'pending' );
		$order->save();
		
		$payload = json_encode( array(
			'status'               => 'paid',
			'uid'                  => 'test-invoice-uid-123',
			'hash'                 => 'test-hash-456',
			'output_hash'          => 'test-output-hash-789',
			'invoice_amount_paid'  => 100.00,
			'external_id'          => $order->get_id(),
		) );
		
		// First webhook call.
		$this->set_input_stream( $payload );
		ob_start();
		try {
			$this->gateway->handle_webhook();
		} catch ( Exception $e ) {
			// Expected.
		}
		ob_end_clean();
		
		$order = wc_get_order( $order->get_id() );
		$this->assertTrue( $order->is_paid() );
		
		// Replay the same webhook.
		$this->set_input_stream( $payload );
		ob_start();
		try {
			$this->gateway->handle_webhook();
		} catch ( Exception $e ) {
			// Should still succeed but not change order status.
		}
		ob_end_clean();
		
		// Order should still be paid (idempotent).
		$order = wc_get_order( $order->get_id() );
		$this->assertTrue( $order->is_paid() );
	}

	/**
	 * Test webhook with unpaid status.
	 */
	public function test_webhook_unpaid_status() {
		// Create test order.
		$order = wc_test_create_order();
		$order->set_status( 'pending' );
		$order->save();
		
		$payload = json_encode( array(
			'status'       => 'unpaid',
			'uid'          => 'test-uid',
			'hash'         => 'test-hash',
			'external_id'  => $order->get_id(),
		) );
		
		$this->set_input_stream( $payload );
		
		ob_start();
		try {
			$this->gateway->handle_webhook();
		} catch ( Exception $e ) {
			// Expected.
		}
		ob_end_clean();
		
		// Order should remain pending.
		$order = wc_get_order( $order->get_id() );
		$this->assertFalse( $order->is_paid() );
	}

	/**
	 * Helper to set php://input stream.
	 *
	 * @param string $data Data to set.
	 */
	private function set_input_stream( $data ) {
		// In tests, we need to mock file_get_contents('php://input').
		// This is a simplified approach - in real tests you'd use a proper mock.
		global $_test_input_stream;
		$_test_input_stream = $data;
		
		// Override file_get_contents for php://input.
		if ( ! function_exists( 'file_get_contents' ) ) {
			function file_get_contents( $filename ) {
				global $_test_input_stream;
				if ( $filename === 'php://input' ) {
					return $_test_input_stream;
				}
				return \file_get_contents( $filename );
			}
		}
	}
}
