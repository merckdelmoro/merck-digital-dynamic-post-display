import { t } from '../utils/helpers';

const post = async (action, data, signal) => {
	const { ajaxUrl, nonce } = window.mddpdConfig;
	const response = await fetch(ajaxUrl, {
		method: 'POST',
		credentials: 'same-origin',
		body: new URLSearchParams({ action, nonce, ...data }),
		signal,
	});
	// A fatal error or a security plugin may answer with HTML instead of JSON.
	const body = await response.json().catch(() => null);
	return { success: response.ok && body?.success === true, data: body?.data };
};

/** Sends a request, renewing an expired nonce once (pages may come from a full-page cache). */
const request = async (action, data, signal) => {
	let result = await post(action, data, signal);

	if (!result.success && result.data?.code === 'invalid_nonce') {
		const renewed = await post('mddpd_refresh_nonce', {}, signal);
		if (renewed.success) {
			window.mddpdConfig.nonce = renewed.data.nonce;
			result = await post(action, data, signal);
		}
	}

	if (!result.success) {
		const error = new Error(result.data?.message || t('error'));
		error.userMessage = error.message;
		throw error;
	}
	return result.data;
};

/** Network failures have browser-specific messages, so visitors get the generic one. */
export const errorMessage = (error) => error.userMessage || t('error');

export const fetchPosts = (token, perPage, page, signal) =>
	request('dynamic_post_get_posts', { token, page, per_page: perPage }, signal);

export const fetchPostContent = (token, postId, signal) =>
	request('dynamic_post_get_content', { token, post_id: postId }, signal);
