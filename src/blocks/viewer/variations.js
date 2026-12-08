import { __ } from '@wordpress/i18n';

import { BlockIcon, CubeIcon, PanoramaIcon } from './icons';

/**
 * Variations change what "Create from images" makes and which projects the
 * picker lists first. Once a project is chosen they all render the same way.
 */
const variations = [
	{
		name: 'spin',
		title: __( '360° Product Spin', 'pg-360-generator' ),
		description: __(
			'Turn a sequence of product photos into a drag-to-spin view.',
			'pg-360-generator'
		),
		icon: BlockIcon,
		attributes: { variation: 'spin' },
		isDefault: true,
		scope: [ 'inserter', 'transform' ],
		keywords: [ 'product', 'spin', 'rotate', 'turntable' ],
	},
	{
		name: '3d',
		title: __( '3D Object (multi-row)', 'pg-360-generator' ),
		description: __(
			'Several rings of photos, so visitors can turn the object and tilt it up and down.',
			'pg-360-generator'
		),
		icon: CubeIcon,
		attributes: { variation: '3d' },
		scope: [ 'inserter', 'transform' ],
		keywords: [ '3d', 'object', 'rows', 'tilt' ],
	},
	{
		name: 'panorama',
		title: __( '360° Panorama', 'pg-360-generator' ),
		description: __(
			'A wide or full 360° panorama visitors can drag around.',
			'pg-360-generator'
		),
		icon: PanoramaIcon,
		attributes: { variation: 'panorama', aspectRatio: '16/9' },
		scope: [ 'inserter', 'transform' ],
		keywords: [ 'panorama', 'tour', 'room', 'equirectangular' ],
	},
];

variations.forEach( ( variation ) => {
	variation.isActive = [ 'variation' ];
} );

export default variations;
