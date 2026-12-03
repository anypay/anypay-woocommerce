<?php
/**
 * Plugin Name: Anypay for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/anypay-woocommerce/
 * Description: Accept Bitcoin, Ethereum, and stablecoins (USDC, USDT) on your WooCommerce store via Anypay.
 * Version: 1.0.0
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

define( 'ANYPAY_WC_VERSION', '1.0.0' );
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
		 *
		 * Anypay webhooks are unsigned, so the posted body is only used to
		 * find the invoice and the order. The invoice status that decides
		 * whether the order is paid comes from re-fetching the invoice from
		 * the Anypay API (client spec P9, webhooks.verify).
		 */
		public function handle_webhook() {
			$raw_post = file_get_contents( 'php://input' );

			// Optional: when a webhook secret is configured, the body must carry a valid X-Anypay-Signature.
			$signature = isset( $_SERVER['HTTP_X_ANYPAY_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_ANYPAY_SIGNATURE'] ) ) : '';
			if ( ! $this->verify_signature( $raw_post, $signature ) ) {
				$result = $this->webhook_response( 401, 'Invalid signature' );
				status_header( $result['code'] );
				wp_die( esc_html( $result['message'] ), esc_html( $result['title'] ), array( 'response' => (int) $result['code'] ) );
			}

			$result = $this->process_webhook( json_decode( $raw_post ) );

			status_header( $result['code'] );
			wp_die( esc_html( $result['message'] ), esc_html( $result['title'] ), array( 'response' => (int) $result['code'] ) );
		}

		/**
		 * Process a decoded webhook body.
		 *
		 * Returns the HTTP response to send instead of exiting, so that the
		 * verification logic can be tested without wp_die().
		 *
		 * @param mixed $decoded Decoded JSON webhook body.
		 * @return array { code: int, title: string, message: string }
		 */
		public function process_webhook( $decoded ) {
			if ( ! $decoded || ! is_object( $decoded ) ) {
				return $this->webhook_response( 400, 'Invalid JSON' );
			}

			list( $safe_uid, $safe_external_id ) = $this->extract_webhook_identifiers( $decoded );

			if ( strlen( $safe_uid ) > 255 ) {
				$safe_uid = substr( $safe_uid, 0, 255 );
			}

			// Typed events ({topic, payload}) carry no external_id: use the order recorded for the invoice.
			if ( '' !== $safe_uid && ! $safe_external_id ) {
				$safe_external_id = $this->get_order_id_for_invoice( $safe_uid );
			}

			if ( ! $safe_external_id || '' === $safe_uid ) {
				return $this->webhook_response( 400, 'Missing required fields' );
			}

			$order = wc_get_order( $safe_external_id );

			if ( ! $order ) {
				return $this->webhook_response( 404, 'Order not found' );
			}

			// The invoice must be the one this plugin created for this order,
			// so a real paid invoice cannot be replayed against another order.
			if ( ! $this->invoice_belongs_to_order( $safe_uid, $order->get_id() ) ) {
				return $this->webhook_response( 400, 'Invoice does not match order' );
			}

			$verified_invoice = $this->fetch_invoice_from_api( $safe_uid );

			if ( ! $verified_invoice ) {
				return $this->webhook_response( 502, 'Failed to verify invoice with API' );
			}

			if ( $verified_invoice['uid'] !== $safe_uid ) {
				return $this->webhook_response( 400, 'Invoice UID mismatch' );
			}

			// Use the status from the API, never the status from the posted body.
			$verified_status = sanitize_text_field( $verified_invoice['status'] );

			$safe_hash = '';
			foreach ( array( 'txid', 'hash' ) as $tx_field ) {
				if ( isset( $verified_invoice[ $tx_field ] ) && is_scalar( $verified_invoice[ $tx_field ] ) && '' !== (string) $verified_invoice[ $tx_field ] ) {
					$safe_hash = sanitize_text_field( $verified_invoice[ $tx_field ] );
					break;
				}
			}
			if ( '' === $safe_hash ) {
				$safe_hash = $this->webhook_transaction_id( $decoded );
			}
			$safe_output_hash = isset( $decoded->output_hash ) && is_scalar( $decoded->output_hash ) ? sanitize_text_field( wp_unslash( $decoded->output_hash ) ) : '';
			$safe_amount_paid = 0;
			if ( isset( $verified_invoice['amount_paid'] ) && is_scalar( $verified_invoice['amount_paid'] ) ) {
				$safe_amount_paid = floatval( $verified_invoice['amount_paid'] );
			} elseif ( isset( $decoded->invoice_amount_paid ) && is_scalar( $decoded->invoice_amount_paid ) ) {
				$safe_amount_paid = floatval( $decoded->invoice_amount_paid );
			} elseif ( isset( $decoded->payload->invoice->amount_paid ) && is_scalar( $decoded->payload->invoice->amount_paid ) ) {
				$safe_amount_paid = floatval( $decoded->payload->invoice->amount_paid );
			}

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

			return $this->webhook_response( 200, 'OK' );
		}

		/**
		 * Read the invoice UID and order ID from a webhook body.
		 *
		 * Two shapes are sent today: a flat invoice row (`uid`, `external_id`, `hash`)
		 * and a typed event (`{ topic, payload: { invoice: { uid }, payment: { txid } } }`).
		 * Neither is signed, so the values are only used to find the invoice and the order.
		 *
		 * @param object $decoded Decoded JSON webhook body.
		 * @return array { 0: string uid, 1: int external_id }
		 */
		private function extract_webhook_identifiers( $decoded ) {
			$uid         = '';
			$external_id = 0;

			if ( isset( $decoded->payload ) && is_object( $decoded->payload ) && isset( $decoded->payload->invoice ) && is_object( $decoded->payload->invoice ) ) {
				$invoice = $decoded->payload->invoice;
				if ( isset( $invoice->uid ) && is_scalar( $invoice->uid ) ) {
					$uid = sanitize_text_field( wp_unslash( $invoice->uid ) );
				}
				if ( isset( $invoice->external_id ) && is_scalar( $invoice->external_id ) ) {
					$external_id = absint( $invoice->external_id );
				}
			} else {
				if ( isset( $decoded->uid ) && is_scalar( $decoded->uid ) ) {
					$uid = sanitize_text_field( wp_unslash( $decoded->uid ) );
				}
				if ( isset( $decoded->external_id ) && is_scalar( $decoded->external_id ) ) {
					$external_id = absint( $decoded->external_id );
				}
			}

			return array( $uid, $external_id );
		}

		/**
		 * Read the transaction ID from a webhook body (flat `hash` or typed `payload.payment.txid`).
		 *
		 * @param object $decoded Decoded JSON webhook body.
		 * @return string
		 */
		private function webhook_transaction_id( $decoded ) {
			if ( isset( $decoded->payload->payment->txid ) && is_scalar( $decoded->payload->payment->txid ) ) {
				return sanitize_text_field( wp_unslash( $decoded->payload->payment->txid ) );
			}

			if ( isset( $decoded->hash ) && is_scalar( $decoded->hash ) ) {
				return sanitize_text_field( wp_unslash( $decoded->hash ) );
			}

			return '';
		}

		/**
		 * Look up the order recorded for an invoice UID.
		 *
		 * @param string $uid Invoice UID.
		 * @return int Order ID, or 0 when this plugin did not create the invoice.
		 */
		private function get_order_id_for_invoice( $uid ) {
			global $wpdb;

			$invoices_table = $wpdb->prefix . 'woocommerce_anypay_invoices';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table lookup on a webhook; must not be cached.
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT order_id FROM %i WHERE uid = %s LIMIT 1',
					$invoices_table,
					$uid
				)
			);
		}

		/**
		 * Base URL of the Anypay API (no trailing slash).
		 *
		 * Defaults to production. Change it in the gateway settings to point at your own
		 * Anypay server, for example a local one used for testing.
		 *
		 * @return string
		 */
		private function get_api_base_url() {
			$url = trim( (string) $this->get_option( 'api_url', 'https://api.anypayx.com' ) );
			if ( '' === $url ) {
				$url = 'https://api.anypayx.com';
			}

			/**
			 * Filters the Anypay API base URL.
			 *
			 * @param string $url API base URL.
			 */
			return untrailingslashit( esc_url_raw( apply_filters( 'anypay_wc_api_url', $url ) ) );
		}

		/**
		 * Base URL of the hosted checkout page (no trailing slash).
		 *
		 * @return string
		 */
		private function get_checkout_base_url() {
			$url = trim( (string) $this->get_option( 'checkout_url', 'https://anypayx.com' ) );
			if ( '' === $url ) {
				$url = 'https://anypayx.com';
			}

			return untrailingslashit( esc_url_raw( $url ) );
		}

		/**
		 * Verify the X-Anypay-Signature header against the raw webhook body.
		 *
		 * Header format: `t=<unix seconds>,v1=<hex hmac-sha256 of "<t>.<body>">`. Signing is optional on the
		 * server: with no webhook secret saved in the settings this returns true and the plugin relies on the
		 * invoice re-fetch alone. With a secret saved, an unsigned or badly signed request is rejected.
		 *
		 * @param string $raw_body  Raw request body.
		 * @param string $header    Value of the X-Anypay-Signature header ('' when absent).
		 * @param int    $tolerance Allowed clock difference in seconds.
		 * @return bool
		 */
		public function verify_signature( $raw_body, $header, $tolerance = 300 ) {
			$secret = trim( (string) $this->get_option( 'webhook_secret', '' ) );

			if ( '' === $secret ) {
				return true;
			}

			$timestamp = null;
			$given     = null;
			foreach ( explode( ',', (string) $header ) as $part ) {
				$pair = explode( '=', trim( $part ), 2 );
				if ( 2 !== count( $pair ) ) {
					continue;
				}
				if ( 't' === $pair[0] ) {
					$timestamp = $pair[1];
				} elseif ( 'v1' === $pair[0] ) {
					$given = $pair[1];
				}
			}

			if ( null === $timestamp || null === $given || ! ctype_digit( $timestamp ) ) {
				return false;
			}

			if ( abs( time() - (int) $timestamp ) > $tolerance ) {
				return false;
			}

			$expected = hash_hmac( 'sha256', $timestamp . '.' . $raw_body, $secret );

			return hash_equals( $expected, strtolower( $given ) );
		}

		/**
		 * Build a webhook response array.
		 *
		 * @param int    $code HTTP status code.
		 * @param string $message Response message.
		 * @return array
		 */
		private function webhook_response( $code, $message ) {
			$titles = array(
				200 => 'OK',
				400 => 'Bad Request',
				401 => 'Unauthorized',
				404 => 'Not Found',
				502 => 'Bad Gateway',
			);

			return array(
				'code'    => $code,
				'title'   => isset( $titles[ $code ] ) ? $titles[ $code ] : 'Error',
				'message' => $message,
			);
		}

		/**
		 * Check that an invoice UID was recorded for an order by this plugin.
		 *
		 * @param string $uid Invoice UID.
		 * @param int    $order_id Order ID.
		 * @return bool
		 */
		private function invoice_belongs_to_order( $uid, $order_id ) {
			global $wpdb;

			$invoices_table = $wpdb->prefix . 'woocommerce_anypay_invoices';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table lookup on a webhook; must not be cached.
			$found = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE uid = %s AND order_id = %d',
					$invoices_table,
					$uid,
					$order_id
				)
			);

			return (int) $found > 0;
		}

		/**
		 * Fetch an invoice from the public Anypay API for verification.
		 *
		 * The API answers `{ "invoice": { "uid": ..., "status": ... } }`; a flat
		 * body with `uid` and `status` at the top level is also accepted.
		 *
		 * @param string $uid Invoice UID.
		 * @return array|false Invoice data with at least `uid` and `status`, or false on failure.
		 */
		private function fetch_invoice_from_api( $uid ) {
			$api_url = $this->get_api_base_url() . '/api/v1/invoices/' . rawurlencode( $uid );

			$response = wp_remote_get( $api_url, array( 'timeout' => 15 ) );

			if ( is_wp_error( $response ) ) {
				return false;
			}

			if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				return false;
			}

			$data = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( ! is_array( $data ) ) {
				return false;
			}

			if ( isset( $data['invoice'] ) && is_array( $data['invoice'] ) ) {
				$data = $data['invoice'];
			}

			if ( ! isset( $data['uid'], $data['status'] ) || ! is_string( $data['uid'] ) || ! is_string( $data['status'] ) ) {
				return false;
			}

			return $data;
		}

		/**
		 * Initialize form fields.
		 */
		public function init_form_fields() {
			$this->form_fields = array(
				'enabled'        => array(
					'title'   => __( 'Enable/Disable', 'anypay-woocommerce' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable Anypay payment gateway', 'anypay-woocommerce' ),
					'default' => 'no',
				),
				'title'          => array(
					'title'       => __( 'Title', 'anypay-woocommerce' ),
					'type'        => 'text',
					'description' => __( 'Payment method title shown to customers at checkout.', 'anypay-woocommerce' ),
					'default'     => __( 'Cryptocurrency (Anypay)', 'anypay-woocommerce' ),
					'desc_tip'    => true,
				),
				'description'    => array(
					'title'       => __( 'Description', 'anypay-woocommerce' ),
					'type'        => 'textarea',
					'description' => __( 'Payment method description shown to customers at checkout.', 'anypay-woocommerce' ),
					'default'     => __( 'Pay with Bitcoin, Ethereum, or stablecoins (USDC, USDT)', 'anypay-woocommerce' ),
					'desc_tip'    => true,
				),
				'api_key'        => array(
					'title'       => __( 'Anypay API Key', 'anypay-woocommerce' ),
					'type'        => 'password',
					/* translators: 1: Registration URL */
					'description' => sprintf( __( 'Get your API key from your Anypay account. No account? <a target="_blank" href="%s">Register for free</a>', 'anypay-woocommerce' ), 'https://anypayx.com/auth/register/' ),
					'default'     => '',
				),
				'webhook_secret' => array(
					'title'       => __( 'Webhook secret', 'anypay-woocommerce' ),
					'type'        => 'password',
					'description' => __( 'Optional. Your account webhook secret (GET /webhook_secret on your Anypay server). When set, webhooks without a valid X-Anypay-Signature are rejected. Leave empty if your server does not sign webhooks.', 'anypay-woocommerce' ),
					'default'     => '',
					'desc_tip'    => true,
				),
				'api_url'        => array(
					'title'       => __( 'Anypay API URL', 'anypay-woocommerce' ),
					'type'        => 'text',
					'description' => __( 'Leave as is unless you run your own Anypay server (for example a local test server).', 'anypay-woocommerce' ),
					'default'     => 'https://api.anypayx.com',
					'desc_tip'    => true,
				),
				'checkout_url'   => array(
					'title'       => __( 'Anypay checkout URL', 'anypay-woocommerce' ),
					'type'        => 'text',
					'description' => __( 'Where customers are sent to pay. Leave as is unless you host your own checkout page.', 'anypay-woocommerce' ),
					'default'     => 'https://anypayx.com',
					'desc_tip'    => true,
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

			$url    = $this->get_api_base_url() . '/invoices';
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
				'redirect' => $this->get_checkout_base_url() . '/i/' . rawurlencode( $safe_uid ),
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
 * Create the invoice table when it is missing.
 *
 * The activation hook only runs when the plugin is activated with WooCommerce already active, so a store that
 * activates Anypay first (or updates from an older version) would otherwise have no table and silently lose
 * invoice records. dbDelta() is idempotent, so running it when the stored DB version is stale is safe.
 */
function anypay_wc_maybe_install() {
	if ( get_option( 'anypay_wc_db_version' ) !== ANYPAY_WC_DB_VERSION ) {
		anypay_wc_install();
		update_option( 'anypay_wc_db_version', ANYPAY_WC_DB_VERSION );
	}
}
add_action( 'plugins_loaded', 'anypay_wc_maybe_install', 20 );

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
