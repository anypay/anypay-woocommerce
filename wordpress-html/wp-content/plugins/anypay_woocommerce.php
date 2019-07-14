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

