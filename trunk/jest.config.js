module.exports = {
	...require( '@wordpress/scripts/config/jest-unit.config' ),
	testMatch: [
		'**/__tests__/**/*.[jt]s?(x)',
		'**/?(*.)+(spec|test).[jt]s?(x)',
	],
	coverageDirectory: '../coverage-js',
	collectCoverageFrom: [
		'src/**/*.{js,jsx}',
		'!src/**/*.test.{js,jsx}',
		'!**/node_modules/**',
		'!**/vendor/**',
	],
	coverageReporters: [ 'lcov', 'text', 'html' ],
	transform: {
		'^.+\\.[jt]sx?$': '<rootDir>/node_modules/@wordpress/scripts/config/babel-transform',
	},
};
