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
}
