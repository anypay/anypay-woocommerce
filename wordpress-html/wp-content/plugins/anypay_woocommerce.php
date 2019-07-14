<?php
/**
 * @package Anypay_WooCommerce
 * @version 1.7.2
 */
/*
Plugin Name: Anypay WooCommerce
Plugin URI: http://wordpress.org/plugins/anypay-woocommerce/
Description: Bitcoin Checkout for WooCommerce Stores
Author: Anypay
Version: 1.7.2
Author URI: http://anypay.global
*/

// This just echoes the chosen line, we'll position it later.
function hello_dolly() {
	$chosen = "Hello Bitcoiner";
	$lang   = '';
	if ( 'en_' !== substr( get_user_locale(), 0, 3 ) ) {
		$lang = ' lang="en"';
	}

	printf(
		'<p id="dolly"><span class="screen-reader-text">%s </span><span dir="ltr"%s>%s</span></p>',
		__( 'Message from Anypay:' ),
		$lang,
		$chosen
	);
}

// Now we set that function up to execute when the admin_notices action is called.
add_action( 'admin_notices', 'hello_dolly' );

add_action( 'plugins_loaded', 'init_anypay_gateway_class' );

function debug_to_console( $data ) {
    if ( is_array( $data ) )
     $output = "<script>console.log( 'Debug Objects: " . implode( ',', $data) . "' );</script>";
     else
     $output = "<script>console.log( 'Debug Objects: " . $data . "' );</script>";
    echo $output;
}

function init_anypay_gateway_class() {

  class WC_Gateway_Anypay extends WC_Payment_Gateway {
    public function __construct() {

      $this->id = 'Anypay';
      $this->title = 'Anypay';
      $this->description = 'Pay With Your Bitcoin Cash or Dash Wallet';

    }
    public function is_available() {

        return true;
    }

    public function process_payment( $order_id ) {
        global $woocommerce;
        $order = new WC_Order( $order_id );

        $args = array(
          'body' => array(
            'amount' => 0.79,
            'currency' => 'BCH',
            'redirect_url' => $this->get_return_url( $order )
          ),
          'headers' => array(
            'Authorization' => 'Basic ' . base64_encode( '1fc38af9-11b9-462f-a6bc-85d7f3e2ee46' . ':')
          )
        );
        $url = 'https://api.anypay.global/invoices';
        $result = wp_remote_post( $url, $args );

        debug_to_console('result body');
        debug_to_console($result['body']);

        // Mark as on-hold (we're awaiting the cheque)t
        $order->update_status('on-hold', __( 'Awaiting bitcoin payment', 'woocommerce' ));

      return array(
        'result'   => 'success',
        'redirect' => 'https://pos.anypay.global/invoices/' . json_decode($result['body'])->uid
        //'redirect' => $this->get_return_url( $order )
      );
    }

  
  }
}

function add_anypay_gateway_class() {

    $methods[] = 'WC_Gateway_Anypay';

    return $methods;
} 

add_filter( 'woocommerce_payment_gateways', 'add_anypay_gateway_class' );

