/**
 * @jest-environment jsdom
 */

describe( 'Anypay Blocks Payment Method', () => {
	let mockRegisterPaymentMethod;
	let mockGetSetting;

	beforeAll( () => {
		// Mock the global wc object before any imports
		mockRegisterPaymentMethod = jest.fn();
		mockGetSetting = jest.fn( ( key, defaultValue ) => {
			if ( key === 'wc_gateway_anypay_data' ) {
				return {
					title: 'Cryptocurrency (Anypay)',
					description: 'Pay with Bitcoin, Ethereum, or stablecoins',
					supports: [ 'products' ],
				};
			}
			return defaultValue;
		} );

		global.window.wc = {
			wcBlocksRegistry: {
				registerPaymentMethod: mockRegisterPaymentMethod,
			},
			wcSettings: {
				getSetting: mockGetSetting,
			},
		};

		// Now import the module
		require( './index' );
	} );

	it( 'registers the payment method', () => {
		expect( mockRegisterPaymentMethod ).toHaveBeenCalledWith(
			expect.objectContaining( {
				name: 'wc_gateway_anypay',
				ariaLabel: 'Cryptocurrency (Anypay)',
			} )
		);
	} );

	it( 'uses correct payment method name', () => {
		const registeredMethod = mockRegisterPaymentMethod.mock.calls[ 0 ][ 0 ];
		expect( registeredMethod.name ).toBe( 'wc_gateway_anypay' );
	} );

	it( 'has canMakePayment function that returns true', () => {
		const registeredMethod = mockRegisterPaymentMethod.mock.calls[ 0 ][ 0 ];
		expect( registeredMethod.canMakePayment() ).toBe( true );
	} );

	it( 'includes correct features in supports', () => {
		const registeredMethod = mockRegisterPaymentMethod.mock.calls[ 0 ][ 0 ];
		expect( registeredMethod.supports ).toEqual( {
			features: [ 'products' ],
		} );
	} );

	it( 'reads settings from wc.wcSettings', () => {
		expect( mockGetSetting ).toHaveBeenCalledWith(
			'wc_gateway_anypay_data',
			{}
		);
	} );
} );
