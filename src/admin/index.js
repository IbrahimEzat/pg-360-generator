/**
 * 360° Generator admin app entry.
 */
import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import '@wordpress/notices';

import App from './components/App';
import './style.scss';

domReady( () => {
	const root = document.getElementById( 'pg360-admin-app' );
	if ( root ) {
		createRoot( root ).render( <App /> );
	}
} );
