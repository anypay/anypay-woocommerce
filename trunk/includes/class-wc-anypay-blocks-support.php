<?php
/**
 * WooCommerce Blocks integration.
 *
 * @package Anypay_WooCommerce
 */

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Anypay Blocks support class.
 */
final class WC_Anypay_Blocks_Support extends AbstractPaymentMethodType {

	/**
	 * Payment method name.
	 *
	 * @var string
	 */
	protected $name = 'wc_gateway_anypay';

	/**
	 * Initialize.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_wc_gateway_anypay_settings', array() );
	}

	/**
	 * Check if payment method is active.
	 *
	 * @return boolean
	 */
	public function is_active() {
		$payment_gateways_class   = WC()->payment_gateways();
		$payment_gateways         = $payment_gateways_class->payment_gateways();

		return isset( $payment_gateways['wc_gateway_anypay'] ) && 'yes' === $payment_gateways['wc_gateway_anypay']->enabled;
	}

	/**
	 * Get payment method script handles.
	 *
	 * @return array
	 */
	public function get_payment_method_script_handles() {
		$script_path       = '/build/index.js';
		$script_asset_path = ANYPAY_WC_PLUGIN_DIR . 'build/index.asset.php';
		$script_asset      = file_exists( $script_asset_path )
			? require $script_asset_path
			: array(
				'dependencies' => array(),
				'version'      => ANYPAY_WC_VERSION,
			);
		$script_url        = plugins_url( $script_path, ANYPAY_WC_PLUGIN_FILE );

		wp_register_script(
			'wc-anypay-blocks',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		return array( 'wc-anypay-blocks' );
	}

	/**
	 * Get payment method data.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		return array(
			'title'       => isset( $this->settings['title'] ) ? $this->settings['title'] : __( 'Cryptocurrency (Anypay)', 'anypay-woocommerce' ),
			'description' => isset( $this->settings['description'] ) ? $this->settings['description'] : __( 'Pay with Bitcoin, Ethereum, or stablecoins (USDC, USDT)', 'anypay-woocommerce' ),
			'supports'    => $this->get_supported_features(),
			'icon'        => esc_url( plugins_url( 'anypay_logo.png', ANYPAY_WC_PLUGIN_FILE ) ),
		);
	}
}
