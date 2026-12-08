/**
 * REST calls used by the admin app.
 */
import apiFetch from '@wordpress/api-fetch';

const NS = '/pg360/v1';

export const getProjects = () => apiFetch( { path: `${ NS }/projects` } );

export const getProject = ( id ) =>
	apiFetch( { path: `${ NS }/projects/${ id }` } );

export const createProject = ( data ) =>
	apiFetch( { path: `${ NS }/projects`, method: 'POST', data } );

export const updateProject = ( id, data ) =>
	apiFetch( { path: `${ NS }/projects/${ id }`, method: 'POST', data } );

export const deleteProject = ( id, deleteMedia ) =>
	apiFetch( {
		path: `${ NS }/projects/${ id }${ deleteMedia ? '?delete_attachments=1' : '' }`,
		method: 'DELETE',
	} );

export const duplicateProject = ( id ) =>
	apiFetch( { path: `${ NS }/projects/${ id }/duplicate`, method: 'POST' } );

export const previewProject = ( data, signal ) =>
	apiFetch( { path: `${ NS }/preview`, method: 'POST', data, signal } );

export const getSettings = () => apiFetch( { path: '/wp/v2/settings' } );

export const saveSettings = ( data ) =>
	apiFetch( { path: '/wp/v2/settings', method: 'POST', data } );

export const restoreSettings = () =>
	apiFetch( { path: `${ NS }/settings/restore`, method: 'POST' } );

/**
 * Upload one file to the Media Library.
 *
 * @param {File}        file   File.
 * @param {AbortSignal} signal Abort signal.
 * @return {Promise<Object>} Media object.
 */
export function uploadFile( file, signal ) {
	const body = new window.FormData();
	body.append( 'file', file, file.name );
	return apiFetch( { path: '/wp/v2/media', method: 'POST', body, signal } );
}

/**
 * Readable message from an apiFetch error.
 * @param error
 * @param fallback
 */
export function errorMessage( error, fallback ) {
	if ( error && typeof error.message === 'string' && error.message ) {
		return error.message;
	}
	return fallback;
}
