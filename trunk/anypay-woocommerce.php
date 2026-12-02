<?php
/**
 * Plugin Name: Anypay for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/anypay-woocommerce/
 * Description: Accept Bitcoin, Ethereum, and stablecoins (USDC, USDT) on your WooCommerce store via Anypay.
 * Version: 1.0.1
 * Author: Anypay
 * Author URI: https://anypayx.com
 * Text Domain: anypay-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Tested up to: 6.7
 * WC requires at least: 8.0
 * WC tested up to: 9.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Anypay_WooCommerce
 */

// phpcs:disable WordPress.Files.FileName.InvalidClassFileName -- This is the main plugin file, not a separate class file.

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if WooCommerce is active.
if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
	return;
}

define( 'ANYPAY_WC_VERSION', '1.0.1' );
define( 'ANYPAY_WC_DB_VERSION', '1.0.0' );
define( 'ANYPAY_WC_PLUGIN_FILE', __FILE__ );
define( 'ANYPAY_WC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Add Anypay gateway to WooCommerce.
 *
 * @param array $methods Payment gateway methods.
 * @return array
 */
function anypay_wc_add_gateway_class( $methods ) {
	$methods[] = 'WC_Gateway_Anypay';
	return $methods;
}
add_filter( 'woocommerce_payment_gateways', 'anypay_wc_add_gateway_class' );

/**
 * Declare HPOS compatibility.
 */
function anypay_wc_declare_hpos_compatibility() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'anypay_wc_declare_hpos_compatibility' );

/**
 * Install database table on activation.
 */
function anypay_wc_install() {
	global $wpdb;

	$invoice_table   = $wpdb->prefix . 'woocommerce_anypay_invoices';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE $invoice_table (
		id mediumint(9) NOT NULL AUTO_INCREMENT,
		order_id bigint(20) NOT NULL,
		uid varchar(255) NOT NULL,
		account_id bigint(20) NOT NULL,
		amount decimal(20,8) NOT NULL,
		currency varchar(10) NOT NULL,
		status varchar(50) NOT NULL,
		hash varchar(255) DEFAULT NULL,
		output_hash varchar(255) DEFAULT NULL,
		amount_paid decimal(20,8) DEFAULT NULL,
		denomination varchar(10) NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY order_id (order_id),
		KEY uid (uid(191))
	) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	add_option( 'anypay_wc_db_version', ANYPAY_WC_DB_VERSION );
	add_option( 'anypay_wc_version', ANYPAY_WC_VERSION );
}
register_activation_hook( __FILE__, 'anypay_wc_install' );

/**
 * Initialize Anypay payment gateway.
 */
function anypay_wc_init_gateway_class() {
	/**
	 * Anypay Payment Gateway class.
	 */
	class WC_Gateway_Anypay extends WC_Payment_Gateway {

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->id                 = 'wc_gateway_anypay';
			$this->icon               = esc_url( plugins_url( 'anypay_logo.png', __FILE__ ) );
			$this->has_fields         = false;
			$this->method_title       = __( 'Anypay', 'anypay-woocommerce' );
			$this->method_description = __( 'Accept Bitcoin, Ethereum, and stablecoins via Anypay. Direct wallet-to-wallet payments with instant settlement.', 'anypay-woocommerce' );
			$this->supports           = array(
				'products',
			);

			$this->init_form_fields();
			$this->init_settings();

			$this->title             = $this->get_option( 'title', __( 'Cryptocurrency (Anypay)', 'anypay-woocommerce' ) );
			$this->description       = $this->get_option( 'description', __( 'Pay with Bitcoin, Ethereum, or stablecoins (USDC, USDT)', 'anypay-woocommerce' ) );
			$this->order_button_text = __( 'Pay with Anypay', 'anypay-woocommerce' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_action( 'woocommerce_api_wc_gateway_anypay', array( $this, 'handle_webhook' ) );
		}

		/**
		 * Admin options output.
		 */
		public function admin_options() {
			?>
			<h2><?php echo esc_html( $this->get_method_title() ); ?></h2>
			<p><?php echo esc_html( $this->get_method_description() ); ?></p>
			<table class="form-table">
				<?php $this->generate_settings_html(); ?>
			</table>
			<?php
		}

		/**
		 * Handle webhook callback from Anypay.
		 */
		public function handle_webhook() {
			$raw_post = file_get_contents( 'php://input' );
			$decoded  = json_decode( $raw_post );

			if ( ! $decoded ) {
				status_header( 400 );
				wp_die( 'Invalid JSON', 'Bad Request', array( 'response' => 400 ) );
			}

			$safe_uid         = isset( $decoded->uid ) ? sanitize_text_field( wp_unslash( $decoded->uid ) ) : '';
			$safe_external_id = isset( $decoded->external_id ) ? absint( $decoded->external_id ) : 0;

			if ( strlen( $safe_uid ) > 255 ) {
				$safe_uid = substr( $safe_uid, 0, 255 );
			}

			if ( ! $safe_external_id || ! $safe_uid ) {
				status_header( 400 );
				wp_die( 'Missing required fields', 'Bad Request', array( 'response' => 400 ) );
			}

			$order = wc_get_order( $safe_external_id );

			if ( ! $order ) {
				status_header( 404 );
				wp_die( 'Order not found', 'Not Found', array( 'response' => 404 ) );
			}

			// Security: Re-fetch invoice from API to verify status.
			// Do not trust the posted body - webhooks are unsigned.
			// See client spec P9 (webhooks.verify).
			$verified_invoice = $this->fetch_invoice_from_api( $safe_uid );

			if ( ! $verified_invoice ) {
				status_header( 502 );
				wp_die( 'Failed to verify invoice with API', 'Bad Gateway', array( 'response' => 502 ) );
			}

			if ( $verified_invoice['uid'] !== $safe_uid ) {
				status_header( 400 );
				wp_die( 'Invoice UID mismatch', 'Bad Request', array( 'response' => 400 ) );
			}

			// Use verified status from API, not from webhook body.
			$verified_status = $verified_invoice['status'];
			$safe_hash       = isset( $decoded->hash ) ? sanitize_text_field( wp_unslash( $decoded->hash ) ) : '';
			$safe_output_hash = isset( $decoded->output_hash ) ? sanitize_text_field( wp_unslash( $decoded->output_hash ) ) : '';
			$safe_amount_paid = isset( $decoded->invoice_amount_paid ) ? floatval( $decoded->invoice_amount_paid ) : 0;

			if ( 'paid' === $verified_status && ! $order->is_paid() ) {
				$order->add_order_note(
					sprintf(
						/* translators: 1: Invoice UID, 2: Transaction hash */
						__( 'Anypay payment received. Invoice: %1$s, Hash: %2$s', 'anypay-woocommerce' ),
						$safe_uid,
						$safe_hash
					)
				);
				$order->payment_complete( $safe_uid );
			}

			$this->update_invoice_record( $safe_uid, $safe_hash, $verified_status, $safe_amount_paid, $safe_output_hash );

			status_header( 200 );
			wp_die( 'OK', 'OK', array( 'response' => 200 ) );
		}

		/**
		 * Fetch invoice from Anypay API for verification.
		 *
		 * @param string $uid Invoice UID.
		 * @return array|false Invoice data or false on failure.
		 */
		private function fetch_invoice_from_api( $uid ) {
			$api_url = 'https://api.anypayx.com/api/v1/invoices/' . rawurlencode( $uid );

			$response = wp_remote_get( $api_url );

			if ( is_wp_error( $response ) ) {
				return false;
			}

			$status_code = wp_remote_retrieve_response_code( $response );
			if ( 200 !== $status_code ) {
				return false;
			}

			$body = wp_remote_retrieve_body( $response );
			$data = json_decode( $body, true );

			if ( ! $data || ! isset( $data['uid'], $data['status'] ) ) {
				return false;
			}

			return $data;
		}

		/**
		 * Initialize form fields.
		 */
		public function init_form_fields() {
			$this->form_fields = array(
				'enabled'     => array(
					'title'   => __( 'Enable/Disable', 'anypay-woocommerce' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable Anypay payment gateway', 'anypay-woocommerce' ),
					'default' => 'no',
				),
				'title'       => array(
					'title'       => __( 'Title', 'anypay-woocommerce' ),
					'type'        => 'text',
					'description' => __( 'Payment method title shown to customers at checkout.', 'anypay-woocommerce' ),
					'default'     => __( 'Cryptocurrency (Anypay)', 'anypay-woocommerce' ),
					'desc_tip'    => true,
				),
				'description' => array(
					'title'       => __( 'Description', 'anypay-woocommerce' ),
					'type'        => 'textarea',
					'description' => __( 'Payment method description shown to customers at checkout.', 'anypay-woocommerce' ),
					'default'     => __( 'Pay with Bitcoin, Ethereum, or stablecoins (USDC, USDT)', 'anypay-woocommerce' ),
					'desc_tip'    => true,
				),
				'api_key'     => array(
					'title'       => __( 'Anypay API Key', 'anypay-woocommerce' ),
					'type'        => 'password',
					/* translators: 1: Registration URL */
					'description' => sprintf( __( 'Get your API key from your Anypay account. No account? <a target="_blank" href="%s">Register for free</a>', 'anypay-woocommerce' ), 'https://anypayx.com/auth/register/' ),
					'default'     => '',
				),
			);
		}

		/**
		 * Display payment fields on checkout.
		 */
		public function payment_fields() {
			if ( $this->description ) {
				echo '<p>' . wp_kses_post( wpautop( wptexturize( $this->description ) ) ) . '</p>';
			}
		}

		/**
		 * Process payment.
		 *
		 * @param int $order_id Order ID.
		 * @return array
		 */
		public function process_payment( $order_id ) {
			$order   = wc_get_order( $order_id );
			$api_key = $this->get_option( 'api_key' );

			if ( empty( $api_key ) ) {
				wc_add_notice( __( 'Anypay API key is not configured. Please contact the store administrator.', 'anypay-woocommerce' ), 'error' );
				return array(
					'result' => 'failure',
				);
			}

			$args = array(
				'body'    => array(
					'amount'             => (float) $order->get_total(),
					'redirect_url'       => $this->get_return_url( $order ),
					'webhook_url'        => WC()->api_request_url( 'wc_gateway_anypay' ),
					'external_id'        => $order->get_id(),
					'wordpress_site_url' => get_site_url(),
				),
				'headers' => array(
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Used for HTTP Basic Auth, not code obfuscation.
					'Authorization' => 'Basic ' . base64_encode( $api_key . ':' ),
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'timeout' => 30,
			);

			$url    = 'https://api.anypayx.com/invoices';
			$result = wp_remote_post( $url, $args );

			if ( is_wp_error( $result ) ) {
				$order->add_order_note(
					sprintf(
						/* translators: %s: Error message */
						__( 'Anypay API error: %s', 'anypay-woocommerce' ),
						$result->get_error_message()
					)
				);
				wc_add_notice( __( 'Payment processing error. Please try again or contact support.', 'anypay-woocommerce' ), 'error' );
				return array(
					'result' => 'failure',
				);
			}

			$response_code = wp_remote_retrieve_response_code( $result );
			$body          = json_decode( wp_remote_retrieve_body( $result ) );

			if ( 200 !== $response_code || ! isset( $body->success ) || ! $body->success ) {
				$error_message = isset( $body->error ) ? $body->error : __( 'Unknown error', 'anypay-woocommerce' );
				$order->add_order_note(
					sprintf(
						/* translators: %s: Error message */
						__( 'Anypay invoice creation failed: %s', 'anypay-woocommerce' ),
						$error_message
					)
				);
				wc_add_notice( __( 'Unable to create payment invoice. Please try again or contact support.', 'anypay-woocommerce' ), 'error' );
				return array(
					'result' => 'failure',
				);
			}

			$invoice = $body->invoice;

			$safe_status       = isset( $invoice->status ) ? sanitize_text_field( $invoice->status ) : '';
			$safe_uid          = isset( $invoice->uid ) ? sanitize_text_field( $invoice->uid ) : '';
			$safe_account_id   = isset( $invoice->account_id ) ? absint( $invoice->account_id ) : 0;
			$safe_amount       = isset( $invoice->amount ) ? floatval( $invoice->amount ) : 0;
			$safe_currency     = isset( $invoice->currency ) ? sanitize_text_field( $invoice->currency ) : '';
			$safe_denomination = isset( $invoice->denomination_currency ) ? sanitize_text_field( $invoice->denomination_currency ) : '';

			$this->create_invoice_record( $order->get_id(), $safe_uid, $safe_account_id, $safe_amount, $safe_currency, $safe_status, $safe_denomination );

			$order->update_status( 'pending', __( 'Awaiting cryptocurrency payment via Anypay', 'anypay-woocommerce' ) );
			WC()->cart->empty_cart();

			return array(
				'result'   => 'success',
				'redirect' => 'https://anypayx.com/i/' . rawurlencode( $safe_uid ),
			);
		}

		/**
		 * Create invoice record in database.
		 *
		 * @param int    $order_id Order ID.
		 * @param string $uid Invoice UID.
		 * @param int    $account_id Account ID.
		 * @param float  $amount Amount.
		 * @param string $currency Currency.
		 * @param string $status Status.
		 * @param string $denomination Denomination.
		 * @return int|false
		 */
		private function create_invoice_record( $order_id, $uid, $account_id, $amount, $currency, $status, $denomination ) {
			global $wpdb;

			$invoice_table = $wpdb->prefix . 'woocommerce_anypay_invoices';

			return $wpdb->insert(
				$invoice_table,
				array(
					'order_id'     => $order_id,
					'uid'          => $uid,
					'account_id'   => $account_id,
					'amount'       => $amount,
					'currency'     => $currency,
					'status'       => $status,
					'denomination' => $denomination,
				),
				array(
					'%d',
					'%s',
					'%d',
					'%f',
					'%s',
					'%s',
					'%s',
				)
			);
		}

		/**
		 * Update invoice record in database.
		 *
		 * @param string $uid Invoice UID.
		 * @param string $hash Transaction hash.
		 * @param string $status Status.
		 * @param float  $amount_paid Amount paid.
		 * @param string $output_hash Output hash.
		 * @return int|false
		 */
		private function update_invoice_record( $uid, $hash, $status, $amount_paid, $output_hash ) {
			global $wpdb;

			$invoices_table = $wpdb->prefix . 'woocommerce_anypay_invoices';

			return $wpdb->update(
				$invoices_table,
				array(
					'hash'        => $hash,
					'status'      => $status,
					'amount_paid' => $amount_paid,
					'output_hash' => $output_hash,
				),
				array(
					'uid' => $uid,
				),
				array(
					'%s',
					'%s',
					'%f',
					'%s',
				),
				array(
					'%s',
				)
			);
		}
	}
}
add_action( 'plugins_loaded', 'anypay_wc_init_gateway_class' );

/**
 * Register WooCommerce Blocks integration.
 */
function anypay_wc_register_blocks_support() {
	if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		require_once ANYPAY_WC_PLUGIN_DIR . 'includes/class-wc-anypay-blocks-support.php';
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
				$payment_method_registry->register( new WC_Anypay_Blocks_Support() );
			}
		);
	}
}
add_action( 'woocommerce_blocks_loaded', 'anypay_wc_register_blocks_support' );
