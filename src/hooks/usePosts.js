import { useCallback, useEffect, useReducer, useRef } from 'react';
import { errorMessage, fetchPosts } from '../services/ajax';
import { mergePosts } from '../utils/helpers';

const initialState = { status: 'idle', posts: [], page: 1, pages: 0, requested: 1, append: false, error: '' };

const reducer = (state, action) => {
	switch (action.type) {
		case 'load':
			return {
				...state,
				status: action.append ? 'load-more-loading' : state.posts.length ? 'pagination-loading' : 'initial-loading',
				requested: action.page,
				append: action.append,
				error: '',
			};
		case 'loaded':
			return {
				...state,
				status: 'success',
				posts: state.append ? mergePosts(state.posts, action.data.posts) : action.data.posts,
				page: action.data.page,
				pages: action.data.pages,
			};
		case 'failed':
			return { ...state, status: 'error', error: action.error };
		default:
			return state;
	}
};

/** Loads posts for one widget, and starts over when the page size changes with the device. Each call site has its own state and its own request. */
export const usePosts = (token, perPage) => {
	const [state, dispatch] = useReducer(reducer, initialState);
	const controller = useRef(null);

	const load = useCallback(
		async (page, append = false) => {
			if (controller.current) {
				return;
			}
			const current = new AbortController();
			controller.current = current;
			dispatch({ type: 'load', page, append });

			try {
				const data = await fetchPosts(token, perPage, page, current.signal);
				if (!current.signal.aborted) {
					dispatch({ type: 'loaded', data });
				}
			} catch (error) {
				if (!current.signal.aborted) {
					dispatch({ type: 'failed', error: errorMessage(error) });
				}
			} finally {
				if (controller.current === current) {
					controller.current = null;
				}
			}
		},
		[token, perPage]
	);

	useEffect(() => {
		load(1);
		return () => {
			controller.current?.abort();
			controller.current = null;
		};
	}, [load]);

	const retry = useCallback(() => load(state.requested, state.append), [load, state.requested, state.append]);

	return { ...state, load, retry };
};
