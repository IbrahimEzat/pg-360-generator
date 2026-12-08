/**
 * Undo/redo history for the editor draft.
 *
 * Edits with the same `group` within 800 ms are merged, so typing a title or
 * dragging a slider is one undo step.
 */
const LIMIT = 100;
const MERGE_MS = 800;

export const initialHistory = ( draft ) => ( {
	past: [],
	present: draft,
	future: [],
	group: null,
	time: 0,
} );

export function historyReducer( state, action ) {
	switch ( action.type ) {
		case 'edit': {
			const next =
				typeof action.update === 'function'
					? action.update( state.present )
					: { ...state.present, ...action.update };
			if ( next === state.present ) {
				return state;
			}
			const now = Date.now();
			const merge =
				action.group &&
				action.group === state.group &&
				now - state.time < MERGE_MS;
			return {
				past: merge
					? state.past
					: [ ...state.past, state.present ].slice( -LIMIT ),
				present: next,
				future: [],
				group: action.group || null,
				time: now,
			};
		}
		case 'undo': {
			if ( ! state.past.length ) {
				return state;
			}
			const previous = state.past[ state.past.length - 1 ];
			return {
				past: state.past.slice( 0, -1 ),
				present: previous,
				future: [ state.present, ...state.future ],
				group: null,
				time: 0,
			};
		}
		case 'redo': {
			if ( ! state.future.length ) {
				return state;
			}
			return {
				past: [ ...state.past, state.present ],
				present: state.future[ 0 ],
				future: state.future.slice( 1 ),
				group: null,
				time: 0,
			};
		}
		case 'reset':
			return initialHistory( action.draft );
		case 'replace':
			// Server response after saving: keep history, swap the present.
			return { ...state, present: action.draft, group: null };
		default:
			return state;
	}
}
