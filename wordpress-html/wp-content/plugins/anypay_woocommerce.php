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
//
//
//

if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) return;

function debug_to_console( $data ) {
    if ( is_array( $data ) )
     $output = "<script>console.log( 'Debug Objects: " . implode( ',', $data) . "' );</script>";
     else
     $output = "<script>console.log( 'Debug Objects: " . $data . "' );</script>";
    echo $output;
}


add_filter( 'woocommerce_payment_gateways', 'add_anypay_gateway_class' );


function add_anypay_gateway_class() {
    $methods[] = 'WC_Gateway_Anypay';
    return $methods;
} 



 function write_log ( $log )  {
      if ( is_array( $log ) || is_object( $log ) ) {
         error_log( print_r( $log, true ) );
      } else {
         error_log( $log );
      }
   }

add_action( 'plugins_loaded', 'init_anypay_gateway_class' );
function init_anypay_gateway_class() {
  class WC_Gateway_Anypay extends WC_Payment_Gateway {
    public function __construct() {


      $this->id = 'wc_gateway_anypay';
      $this->has_fields = false;
      $this->description = 'Pay with Bitcoin via Anypay';
      $this->title = 'Anypay';
      $this->icon = 'https://i1.wp.com/anypayinc.com/wp-content/uploads/2019/02/anypayMark_256.png';
      $this->order_button_text = __('Proceed to Anypay', 'woocommerce');
      $this->method_title = 'Anypay Gateway';
      $this->method_description = __( 'Pay with Bitcoin', 'woocommerce' );
      $this->supports = array('products');

     	// Load the settings.
	  $this->init_form_fields();
      $this->init_settings();

		// Define user set variables.
      $this->address        = $this->get_option( 'address' );
      
      add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
      add_action('woocommerce_api_'.strtolower(get_class($this)), array(&$this, 'handle_callback'));
    }


    function admin_options() {

     ?>
       <h2><?php _e('Anypay Payment Gateway Settings','woocommerce'); ?></h2>
       <table class="form-table">
       <?php $this->generate_settings_html(); ?>
       </table> <?php

    }


    function handle_callback() {
          
      $raw_post = file_get_contents( 'php://input' );
	  $decoded  = json_decode( $raw_post );
      write_log( $decoded );;
      if($decoded->status === 'paid'){

        $order = wc_get_order( $decoded->external_id  );
        $order->payment_complete();
	   # $order->wc_reduce_stock_levels();

      }

      exit(); 

	}

     /**
	 * Processes and saves options.
	 * If there is an error thrown, will continue to save and validate fields, but will leave the erroring field out.
	 *
	 * @return bool was anything saved?
	 */
	public function process_admin_options() {
		$saved = parent::process_admin_options();

      if( !$this->get_option('access_token') ){

        write_log('Adding option access_token');

        $url = 'https://api.anypay.global/anonymous-accounts';
        $result = wp_remote_post( $url );
        $token  = json_decode($result['body'])->access_token->uid;
        $this->add_option('access_token', $token, 'yes');

      }else{

        write_log('access_token option exists');
        write_log($this->get_option('access_token'));

      }

       //Sets Anypay Address
        $args = array(
          'method' => 'PUT',
          'body' => array(
            'address'    => $_POST['woocommerce_wc_gateway_anypay_address'],
            'currency' => 'BSV' 
          ),
          'headers' => array(
            'Authorization' => 'Basic ' . base64_encode( $this->get_option('access_token') . ':')
          )
        );
        $url = 'https://api.anypay.global/addresses/BSV';
        $result = wp_remote_request( $url, $args );

/*
        //Sets Anypay denominaiton
        $denomination = $this->get_option('woocommerce_currency');

        write_log("denon");
         write_log($denomination);

        $args1 = array(
          'method' => 'PUT',
          'body' => array(
            'denomination'    => $denomination,
          ),
          'headers' => array(
            'Authorization' => 'Basic ' . base64_encode( $this->get_option('access_token') . ':')
          )
        );
        $result1 = wp_remote_request( `https://api.anypay.global/settings/denomination`, $args1 );

		return $saved;
	}


    /**
	 * Initialise Gateway Settings Form Fields.
     */
	public function init_form_fields() {

     $this->form_fields = array(
		'address' => array(
			'title'       => 'Enter BSV Address or HandCash handle',
            'description' => 'bitcoins are sent here',
            'type'        => 'text',
            'default'     => '',
		),
	  );
     }

    public function process_payment( $order_id ) {

        global $woocommerce;

       $order = new WC_Order( $order_id );
       // debug_to_console($this->get_home_url())
        $args = array(
          'body' => array(
            'amount' =>(float) $order->get_total(),
            'currency' => 'BSV',
            'redirect_url' => $this->get_return_url( $order ),
            'webhook_url' =>  home_url('/?wc-api=wc_gateway_anypay'),
            'address'    => $this->address,
            'external_id' => $order->id,
          ),
          'headers' => array(
            'Authorization' => 'Basic ' . base64_encode( $this->get_option('access_token') . ':')
          )
        );
        $url = 'https://api.anypay.global/invoices';
        $result = wp_remote_post( $url, $args );
        debug_to_console('result body');
        debug_to_console($result['body']);
        // Mark as on-hold (we're awaiting the cheque)t
        $order->update_status('pending-payment', __( 'Awaiting bitcoin payment', 'woocommerce' ));
        $order->uid = json_decode($result['body']->uid);
        
        // Remove cart
        $woocommerce->cart->empty_cart();



      return array(
        'result'   => 'success',
        'redirect' => 'https://pos.anypay.global/invoices/' . json_decode($result['body'])->uid
      );
    }
  
  }
}

