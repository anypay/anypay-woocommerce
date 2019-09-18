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
add_action( 'plugins_loaded', 'init_anypay_gateway_class' );
function debug_to_console( $data ) {
    if ( is_array( $data ) )
     $output = "<script>console.log( 'Debug Objects: " . implode( ',', $data) . "' );</script>";
     else
     $output = "<script>console.log( 'Debug Objects: " . $data . "' );</script>";
    echo $output;
}



 function write_log ( $log )  {
      if ( is_array( $log ) || is_object( $log ) ) {
         error_log( print_r( $log, true ) );
      } else {
         error_log( $log );
      }
   }

function init_anypay_gateway_class() {
  class WC_Gateway_Anypay extends WC_Payment_Gateway {
    public function __construct() {


      $this->id = 'Anypay';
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
      $this->enabled        = $this->get_option( 'enabled' );
      $this->access_token   = $this->get_option( 'access_token' );

      add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
      add_action('woocommerce_api_'.strtolower(get_class($this)), array(&$this, 'handle_callback'));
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
	 * Initialise Gateway Settings Form Fields.
     */
	public function init_form_fields() {


     $this->form_fields = array(
        'enabled' => array(
			'title'       => 'Enable/Disable',
			'label'       => 'Enable Anypay Gateway',
			'type'        => 'checkbox',
			'description' => '',
			'default'     => 'yes'
		),
		'access_token' => array(
			'title'       => 'Anypay Merchant Access Token',
            'type'        => 'text',
            'default'     => 'ab563200-357f-4be0-8fa9-65da0df91792',
		),

	  );

     }



    /**
	 * Processes and saves options.
	 * If there is an error thrown, will continue to save and validate fields, but will leave the erroring field out.
	 *
	 * @return bool was anything saved?
	 */
	public function process_admin_options() {

		$saved = parent::process_admin_options();

		// Maybe clear logs.
		if ( 'yes' !== $this->get_option( 'debug', 'no' ) ) {
			if ( empty( self::$log ) ) {
				self::$log = wc_get_logger();
			}
			self::$log->clear( 'anypay' );
		}
		return $saved;
	}




    public function is_available() {
        return true;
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
         //    'webhook_url' =>  'https://b869ffcf.ngrok.io/?wc-api=wc_gateway_anypay',
             'external_id' => $order->id,
          ),
          'headers' => array(
            'Authorization' => 'Basic ' . base64_encode( $this->access_token . ':')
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
function add_anypay_gateway_class() {
    $methods[] = 'WC_Gateway_Anypay';
    return $methods;
} 
add_filter( 'woocommerce_payment_gateways', 'add_anypay_gateway_class' );

