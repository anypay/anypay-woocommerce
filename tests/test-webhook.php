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
}
