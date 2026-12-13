import { useCallback, useEffect, useRef, useState } from 'react';
import { errorMessage, fetchPostContent } from '../services/ajax';
import { loadStyles } from '../services/assets';

const CLOSED = { post: null, status: 'idle', data: null, error: '' };

/** Controls the popup of one widget and remembers public posts already loaded. */
export const usePopup = (token) => {
	const [state, setState] = useState(CLOSED);
	const cache = useRef(new Map());
	const controller = useRef(null);

	const open = useCallback(
		async (post) => {
			controller.current?.abort();

			const cached = cache.current.get(post.id);
			if (cached) {
				setState({ post, status: 'success', data: cached, error: '' });
				return;
			}

			const current = new AbortController();
			controller.current = current;
			setState({ post, status: 'popup-loading', data: null, error: '' });

			try {
				const data = await fetchPostContent(token, post.id, current.signal);
				// Waiting for styles avoids a flash of unstyled content.
				await loadStyles(data.styles);
				if (data.cacheable) {
					cache.current.set(post.id, data);
				}
				if (!current.signal.aborted) {
					setState({ post, status: 'success', data, error: '' });
				}
			} catch (error) {
				if (!current.signal.aborted) {
					setState({ post, status: 'error', data: null, error: errorMessage(error) });
				}
			}
		},
		[token]
	);

	const close = useCallback(() => {
		controller.current?.abort();
		setState(CLOSED);
	}, []);

	useEffect(() => () => controller.current?.abort(), []);

	return { ...state, open, close };
};
