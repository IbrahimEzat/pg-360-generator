/**
 * Routes between the projects list, the editor and the settings screen.
 */
import { useState, useEffect, useCallback, useRef } from '@wordpress/element';
import { useSelect, useDispatch } from '@wordpress/data';
import { store as noticesStore } from '@wordpress/notices';
import { SnackbarList } from '@wordpress/components';

import ProjectsList from './ProjectsList';
import Editor from './Editor';
import SettingsPage from './SettingsPage';
import { config, adminUrl } from '../utils';

function readLocation() {
	const params = new URLSearchParams( window.location.search );
	const page = params.get( 'page' );
	if ( page === 'pg360-settings' ) {
		return { view: 'settings' };
	}
	if ( page === 'pg360-new' ) {
		return { view: 'new', preset: params.get( 'preset' ) || '' };
	}
	const id = parseInt( params.get( 'project' ) || '0', 10 );
	return id ? { view: 'edit', id } : { view: 'projects' };
}

function Notices() {
	const notices = useSelect(
		( select ) =>
			select( noticesStore )
				.getNotices()
				.filter( ( n ) => n.type === 'snackbar' ),
		[]
	);
	const { removeNotice } = useDispatch( noticesStore );
	return (
		<SnackbarList
			className="pg360-snackbars"
			notices={ notices }
			onRemove={ removeNotice }
		/>
	);
}

export default function App() {
	const [ route, setRoute ] = useState( readLocation );
	const guard = useRef( null );

	useEffect( () => {
		const onPop = () => setRoute( readLocation() );
		window.addEventListener( 'popstate', onPop );
		return () => window.removeEventListener( 'popstate', onPop );
	}, [] );

	/**
	 * Go to another screen without reloading the page.
	 *
	 * @param {string} view    projects | edit | new | settings
	 * @param {Object} options { id, preset, replace }
	 */
	const navigate = useCallback( ( view, options = {} ) => {
		if ( guard.current && ! guard.current() ) {
			return;
		}
		let url = adminUrl( view, options.id );
		if ( view === 'new' && options.preset ) {
			url += `&preset=${ encodeURIComponent( options.preset ) }`;
		}
		window.history[ options.replace ? 'replaceState' : 'pushState' ](
			{},
			'',
			url
		);
		setRoute( readLocation() );
		window.scrollTo( 0, 0 );
	}, [] );

	/** The editor registers a callback that asks before leaving unsaved changes. */
	const setGuard = useCallback( ( fn ) => {
		guard.current = fn;
	}, [] );

	let screen;
	if ( route.view === 'settings' && config.user && config.user.canManage ) {
		screen = <SettingsPage navigate={ navigate } />;
	} else if ( route.view === 'edit' || route.view === 'new' ) {
		screen = (
			<Editor
				key={ route.id || `new-${ route.preset }` }
				projectId={ route.id || 0 }
				preset={ route.preset }
				navigate={ navigate }
				setGuard={ setGuard }
			/>
		);
	} else {
		screen = <ProjectsList navigate={ navigate } />;
	}

	return (
		<div className="pg360-app">
			{ screen }
			<Notices />
		</div>
	);
}
