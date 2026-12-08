/**
 * Shared helpers for the admin app.
 */
import { __ } from '@wordpress/i18n';

export const config = window.pg360Admin || {};

/** Project settings keys that the editor edits (3.x names, kept by the REST API). */
export const SETTING_KEYS = [
	'ProjectWidth',
	'ProjectHeight',
	'NoOfLayer',
	'Mode',
	'CursorShape',
	'ColorFilter',
	'FilterSettings',
	'DisplayControlBtn',
	'Speed',
	'Preloader',
	'Interactive',
	'Orientable',
	'ClickFree',
	'CW',
	'Shy',
	'wheelable',
	'360Type',
	'DisableRightClick',
	'DisplayMouseHint',
	'MouseHint',
	'Display360Hint',
	'360Hint',
	'saleText',
	'overlay',
	'overlayText',
	'EnableZoom',
	'EnableWatermark',
	'WatermarkText',
];

/**
 * Same rule as Pg360_Renderer::resolve_mode().
 * @param mode
 * @param frameCount
 */
export function resolveMode( mode, frameCount ) {
	if ( [ 'spin', 'panorama', 'sphere', 'still' ].includes( mode ) ) {
		return mode === 'spin' && frameCount < 2 ? 'still' : mode;
	}
	return frameCount === 1 ? 'panorama' : 'spin';
}

export function modeLabel( mode, frameCount, rows ) {
	switch ( resolveMode( mode, frameCount ) ) {
		case 'panorama':
			return __( 'Panorama', 'pg-360-generator' );
		case 'sphere':
			return __( '360° Sphere', 'pg-360-generator' );
		case 'still':
			return __( 'Still image', 'pg-360-generator' );
		default:
			return rows > 1
				? __( '3D Multi-Row', 'pg-360-generator' )
				: __( '360° Spin', 'pg-360-generator' );
	}
}

/** Natural compare: "frame2" before "frame10". */
const collator = new Intl.Collator( undefined, {
	numeric: true,
	sensitivity: 'base',
} );
export const naturalCompare = ( a, b ) => collator.compare( a || '', b || '' );

/**
 * Guess the number of rows from file names such as `row2_frame05.jpg`,
 * `r3-f10.png` or `ring_1_012.jpg`. Returns 0 when there is no clear pattern.
 *
 * @param {string[]} names File names.
 * @return {number} Detected rows.
 */
export function detectRows( names ) {
	if ( names.length < 4 ) {
		return 0;
	}
	const rows = new Set();
	for ( const name of names ) {
		const m =
			/(?:^|[^a-z])(?:row|ring|r|layer|level)[\s_-]?(\d{1,2})(?=[^\d]|$)/i.exec(
				name || ''
			);
		if ( ! m ) {
			return 0;
		}
		rows.add( parseInt( m[ 1 ], 10 ) );
	}
	return rows.size > 1 && names.length % rows.size === 0 ? rows.size : 0;
}

/**
 * Turn a project from the REST API into editor state.
 * @param project
 */
export function projectToDraft( project ) {
	const draft = { ProjectName: project.ProjectName };
	SETTING_KEYS.forEach( ( key ) => {
		draft[ key ] = project[ key ];
	} );
	draft.frames = ( project.images || [] ).map( ( img ) => ( {
		key: img.ImageID,
		image_id: img.ImageID,
		attachment_id: img.AttachmentID,
		url: img.ImageURL,
		thumb: img.Thumb || img.ImageURL,
		width: img.Width,
		height: img.Height,
		filename: img.Filename || '',
	} ) );
	draft.hotspots = ( project.annotations || [] ).map( ( a ) => ( { ...a } ) );
	return draft;
}

/**
 * Editor state for a new project.
 * @param preset
 */
export function newDraft( preset ) {
	const draft = {
		ProjectName: ( config.defaults && config.defaults.defaultTitle ) || '',
		...( config.newProject || {} ),
		frames: [],
		hotspots: [],
	};
	if ( preset === 'spin' ) {
		draft.Mode = 'spin';
		draft.NoOfLayer = 1;
	} else if ( preset === '3d' ) {
		draft.Mode = 'spin';
		draft.NoOfLayer = Math.max( 2, draft.NoOfLayer || 1 );
	} else if ( preset === 'panorama' || preset === 'sphere' ) {
		draft.Mode = preset;
	}
	return draft;
}

/**
 * Body for create/update/preview requests.
 * @param draft
 */
export function draftToPayload( draft ) {
	const payload = { ProjectName: draft.ProjectName };
	SETTING_KEYS.forEach( ( key ) => {
		if ( draft[ key ] !== undefined ) {
			payload[ key ] = draft[ key ];
		}
	} );
	payload.frames = draft.frames.map( ( f ) =>
		f.image_id
			? { image_id: f.image_id }
			: { attachment_id: f.attachment_id }
	);
	payload.hotspots = draft.hotspots;
	return payload;
}

/**
 * Frame from a wp.media attachment model (toJSON()).
 * @param att
 */
export function frameFromAttachment( att ) {
	const medium = att.sizes && ( att.sizes.medium || att.sizes.thumbnail );
	return {
		key: `att-${ att.id }-${ Math.random().toString( 36 ).slice( 2, 8 ) }`,
		attachment_id: att.id,
		url: att.url,
		thumb: medium ? medium.url : att.url,
		width: att.width || 0,
		height: att.height || 0,
		filename: att.filename || '',
	};
}

/**
 * Frame from a /wp/v2/media REST response.
 * @param media
 */
export function frameFromMedia( media ) {
	const details = media.media_details || {};
	const sizes = details.sizes || {};
	const medium = sizes.medium || sizes.thumbnail;
	const url = media.source_url;
	return {
		key: `att-${ media.id }-${ Math.random().toString( 36 ).slice( 2, 8 ) }`,
		attachment_id: media.id,
		url,
		thumb: medium ? medium.source_url : url,
		width: details.width || 0,
		height: details.height || 0,
		filename: decodeURIComponent( ( url || '' ).split( '/' ).pop() || '' ),
	};
}

export const shortcodeFor = ( id ) => `[pg360 id="${ id }"]`;

/**
 * True when a keyboard event comes from a text field (keep native undo there).
 * @param target
 */
export function isTypingTarget( target ) {
	if ( ! target ) {
		return false;
	}
	const tag = target.tagName;
	return (
		tag === 'INPUT' ||
		tag === 'TEXTAREA' ||
		tag === 'SELECT' ||
		target.isContentEditable
	);
}

export function adminUrl( view, id ) {
	const urls = config.urls || {};
	if ( view === 'edit' && id ) {
		return `${ urls.projects }&project=${ id }`;
	}
	return urls[ view ] || urls.projects;
}
