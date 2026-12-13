import { install } from './mock';
import '../src/slider';

window.mddpdConfig = {
	ajaxUrl: '/mock',
	nonce: 'demo',
	i18n: {
		loading: 'Loading content',
		error: 'Something went wrong. Please try again.',
		retry: 'Try again',
		close: 'Close',
		pagination: 'Posts pagination',
		page: 'Page %d',
		slide: 'Go to slide %d',
		carousel: 'Posts carousel',
		prevSlide: 'Previous slide',
		nextSlide: 'Next slide',
		openFullPage: 'Open full page',
		by: 'By',
		updated: 'Updated',
	},
};
install();

const labels = { prev: 'Previous', next: 'Next', loadMore: 'Load More', loading: 'Loading…' };
const slider = { autoplay: 0, pauseOnHover: true, speed: 450, loop: true, arrows: true, dots: true, draggable: true, center: false };

const widget = (id, options) => {
	const config = {
		layout: 'grid',
		elements: ['image', 'title', 'excerpt', 'date', 'categories'],
		perPage: 3,
		titleTag: 'h3',
		emptyText: 'No posts found.',
		placeholder: { enabled: true, url: '' },
		divider: false,
		skeleton: { enabled: true, count: 0 },
		pagination: null,
		action: 'popup',
		button: 'Read More',
		clickable: false,
		slider: null,
		popup: { title: true, image: false, link: false, close: true, overlayClose: true, entrance: 'slide-up', exit: 'fade', mobileFull: false },
		...options,
	};
	// The real token is signed by PHP; the fake backend only needs the page size.
	config.token = JSON.stringify({ perPage: config.perPage, id });

	const section = document.createElement('section');
	const node = document.createElement('div');
	section.id = id;
	node.className = `dpd dpd--${config.layout}`;
	node.dataset.dpd = JSON.stringify(config);
	section.append(node);
	document.getElementById('demo').append(section);
};

widget('numbers', { pagination: { type: 'numbers', ...labels } });
widget('more', { pagination: { type: 'load_more', ...labels }, button: '', clickable: true });
widget('masonry', { layout: 'masonry', perPage: 6, pagination: { type: 'load_more', ...labels } });
widget('list', { layout: 'list', divider: true, pagination: { type: 'prev_next', ...labels } });
widget('slider', { layout: 'slider', perPage: 7, slider });
widget('center', { layout: 'slider', perPage: 5, slider: { ...slider, loop: false, center: true } });

import('../src/index.jsx');
