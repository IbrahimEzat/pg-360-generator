/**
 * ESLint config: the @wordpress/scripts defaults, plus the WordPress script
 * handles this plugin loads from core (they are externals, not npm deps).
 */
const base = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...base,
	{
		ignores: [ 'public/**', 'admin/**', 'blocks/**/*.js', 'vendor/**' ],
	},
	{
		languageOptions: {
			globals: { wp: 'readonly', PG360: 'readonly' },
		},
		settings: {
			'import/core-modules': [
				'@wordpress/a11y',
				'@wordpress/api-fetch',
				'@wordpress/block-editor',
				'@wordpress/blocks',
				'@wordpress/components',
				'@wordpress/compose',
				'@wordpress/data',
				'@wordpress/dom-ready',
				'@wordpress/element',
				'@wordpress/i18n',
				'@wordpress/notices',
				'@wordpress/primitives',
				'@wordpress/url',
			],
		},
		rules: {
			'jsdoc/require-param-type': 'off',
			'jsdoc/require-returns-type': 'off',
		},
	},
];
