/**
 * Anypay payment method for WooCommerce Blocks.
 */

import { createElement } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';

const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
const { getSetting }            = window.wc.wcSettings;

const settings = getSetting( 'wc_gateway_anypay_data', {} );

const defaultLabel = decodeEntities(
	settings.title || 'Cryptocurrency (Anypay)'
);

const Content = () => {
	return decodeEntities( settings.description || '' );
};

const Label                      = ( props ) => {
	const { PaymentMethodLabel } = props.components;
	return createElement( PaymentMethodLabel, { text: defaultLabel } );
};

const AnypayPaymentMethod = {
	name: 'wc_gateway_anypay',
	label: createElement( Label, {} ),
	content: createElement( Content, {} ),
	edit: createElement( Content, {} ),
	canMakePayment: () => true,
	ariaLabel: defaultLabel,
	supports: {
		features: settings.supports || [],
	},
};

registerPaymentMethod( AnypayPaymentMethod );
