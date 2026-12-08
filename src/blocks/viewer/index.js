/**
 * 360° View block.
 */
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import { BlockIcon } from './icons';
import variations from './variations';
import './editor.scss';

registerBlockType( metadata.name, {
	icon: BlockIcon,
	edit: Edit,
	save: () => null,
	variations,
	transforms: {
		from: [
			{
				type: 'shortcode',
				tag: 'pg360',
				attributes: {
					projectId: {
						type: 'number',
						shortcode: ( { named } ) =>
							parseInt( named.id, 10 ) || 0,
					},
					width: {
						type: 'number',
						shortcode: ( { named } ) =>
							parseInt( named.width, 10 ) || 100,
					},
					aspectRatio: {
						type: 'string',
						shortcode: ( { named } ) =>
							( named.ratio || '' ).replace( ':', '/' ),
					},
					autoplayMode: {
						type: 'string',
						shortcode: ( { named } ) => {
							if ( named.autoplay === undefined ) {
								return 'project';
							}
							return [ '1', 'true', 'yes', 'on' ].includes(
								String( named.autoplay ).toLowerCase()
							)
								? 'on'
								: 'off';
						},
					},
				},
				isMatch: ( { named } ) => !! named.id,
			},
		],
	},
} );
