import { mountAll } from './mount';
import './styles/frontend.scss';

const start = () => mountAll(document);

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', start);
} else {
	start();
}

// Covers widgets added later: in the editor, in Elementor popups and in loops.
const watchElementor = () =>
	window.elementorFrontend.hooks.addAction('frontend/element_ready/dynamic-post-display.default', ($element) =>
		mountAll($element[0])
	);

if (window.elementorFrontend?.hooks) {
	watchElementor();
} else {
	window.addEventListener('elementor/frontend/init', watchElementor);
}
