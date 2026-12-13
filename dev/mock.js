/**
 * Fake admin-ajax.php. URL options: ?delay=2000 slows it down, ?fail=1 fails each request once,
 * ?broken=1 gives every second post an image that cannot be loaded.
 */
const params = new URLSearchParams(window.location.search);
const delay = Number(params.get('delay') ?? 600);
const failed = new Set();

export const requests = [];

const image = (id) =>
	`data:image/svg+xml,${encodeURIComponent(
		`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400"><rect width="600" height="400" fill="hsl(${id * 37} 45% 78%)"/><circle cx="${120 + id * 25}" cy="210" r="110" fill="hsl(${id * 37} 50% 62%)"/></svg>`
	)}`;

const posts = Array.from({ length: 14 }, (_, i) => ({
	id: i + 1,
	title: `Sample post ${i + 1}${i % 3 === 1 ? ' with a noticeably longer title that wraps' : ''}`,
	url: `#post-${i + 1}`,
	image: i === 2 ? null : { src: params.has('broken') && i % 2 ? '/missing.jpg?x' : image(i + 1), width: 600, height: 400, srcset: '', alt: '' },
	excerpt: 'A short summary of the post. '.repeat(1 + (i % 3)).trim(),
	date: { label: 'December 14, 2026', iso: '2026-12-14' },
	categories: [{ id: 1, name: 'Design', url: '#design' }],
}));

const answer = (data) => {
	if (data.get('action') === 'dynamic_post_get_posts') {
		const { perPage } = JSON.parse(data.get('token'));
		const page = Number(data.get('page'));
		return {
			posts: posts.slice((page - 1) * perPage, page * perPage),
			total: posts.length,
			pages: Math.ceil(posts.length / perPage),
			page,
		};
	}
	const post = posts.find(({ id }) => id === Number(data.get('post_id')));
	return {
		id: post.id,
		title: post.title,
		url: post.url,
		html: `<p>Full content of ${post.title}.</p><p><a href="#x">A link</a></p>${'<p>More text to scroll through.</p>'.repeat(30)}`,
		styles: '',
		scripts: '<script id="demo-extra-js">window.demoScriptRuns=(window.demoScriptRuns||0)+1;</script>',
		isElementor: false,
		protected: false,
		image: '',
		cacheable: true,
	};
};

export const install = () => {
	window.fetch = (url, { body, signal }) =>
		new Promise((resolve, reject) => {
			requests.push(Object.fromEntries(body));
			signal?.addEventListener('abort', () => reject(new DOMException('Aborted', 'AbortError')));
			setTimeout(() => {
				const key = body.toString();
				const fail = params.has('fail') && !failed.has(key);
				failed.add(key);
				resolve(
					fail
						? Response.json({ success: false, data: { message: 'Demo error.' } }, { status: 500 })
						: Response.json({ success: true, data: answer(body) })
				);
			}, delay);
		});
	window.demoRequests = requests;
};
