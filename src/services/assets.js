/**
 * Loads the styles and scripts that popup content needs, skipping what the page already has.
 */

/** Libraries that must never run twice, even if an optimizer merged them and removed their IDs. */
const GLOBALS = {
	jquery: 'jQuery',
	'jquery-core': 'jQuery',
	'jquery-migrate': 'jQuery',
	react: 'React',
	'react-dom': 'ReactDOM',
	'elementor-webpack-runtime': 'elementorFrontend',
	'elementor-frontend-modules': 'elementorFrontend',
	'elementor-frontend': 'elementorFrontend',
	'elementor-pro-webpack-runtime': 'elementorProFrontend',
	'elementor-pro-frontend': 'elementorProFrontend',
	'pro-elements-handlers': 'elementorProFrontend',
};

const INIT_EVENT = 'elementor/frontend/init';
const inlineStyles = new Set();

const parse = (html) => {
	const template = document.createElement('template');
	template.innerHTML = html || '';
	return template.content;
};

/** WordPress prints IDs such as "swiper-js" and "swiper-js-extra" for the handle "swiper". */
const scriptHandle = (id) => id.replace(/-js(-extra|-before|-after|-translations)?$/, '');

const withoutQuery = (url) => url.split('?')[0];

const isPresent = (selector, attribute, url) =>
	[...document.querySelectorAll(selector)].some((node) => withoutQuery(node[attribute]) === withoutQuery(url));

const settled = (node) =>
	new Promise((resolve) => {
		node.addEventListener('load', resolve, { once: true });
		node.addEventListener(
			'error',
			() => {
				// One missing addon file should not hide the whole post.
				window.console.warn('Dynamic Post Display: could not load', node.src || node.href);
				resolve();
			},
			{ once: true }
		);
	});

export const loadStyles = (html) => {
	const pending = [];

	parse(html)
		.querySelectorAll('link[rel="stylesheet"], style')
		.forEach((node) => {
			if (node.tagName === 'STYLE') {
				const existing = node.id && document.getElementById(node.id);
				if (!inlineStyles.has(node.textContent) && existing?.textContent !== node.textContent) {
					inlineStyles.add(node.textContent);
					document.head.append(document.importNode(node, true));
				}
				return;
			}
			if ((node.id && document.getElementById(node.id)) || isPresent('link[rel="stylesheet"]', 'href', node.href)) {
				return;
			}
			const link = document.importNode(node, true);
			pending.push(settled(link));
			document.head.append(link);
		});

	return Promise.all(pending);
};

/** Scripts created by a parser never run, so each one is rebuilt. */
const cloneScript = (node) => {
	const script = document.createElement('script');
	[...node.attributes].forEach(({ name, value }) => script.setAttribute(name, value));
	script.textContent = node.textContent;
	script.async = false;
	return script;
};

/**
 * Addons register widget handlers on Elementor's init event, which fired long before the popup.
 * While late scripts load, such listeners are called straight away.
 */
const replayElementorInit = () => {
	const { jQuery, elementorFrontend } = window;
	if (!jQuery || !elementorFrontend) {
		return () => {};
	}

	const originalOn = jQuery.fn.on;
	const originalAdd = window.addEventListener;

	jQuery.fn.on = function (events, ...args) {
		const result = originalOn.call(this, events, ...args);
		const handler = args.find((arg) => typeof arg === 'function');
		if (this[0] === window && typeof events === 'string' && events.split(' ').includes(INIT_EVENT) && handler) {
			handler.call(window, jQuery.Event(INIT_EVENT));
		}
		return result;
	};
	window.addEventListener = function (type, handler, ...args) {
		originalAdd.call(window, type, handler, ...args);
		if (type === INIT_EVENT && typeof handler === 'function') {
			handler.call(window, new Event(INIT_EVENT));
		}
	};

	return () => {
		jQuery.fn.on = originalOn;
		window.addEventListener = originalAdd;
	};
};

const runScripts = async (html) => {
	const nodes = [...parse(html).querySelectorAll('script')];
	const loaded = new Set(
		nodes
			.filter(
				(node) =>
					node.src &&
					(window[GLOBALS[scriptHandle(node.id)]] ||
						(node.id && document.getElementById(node.id)) ||
						isPresent('script[src]', 'src', node.src))
			)
			.map((node) => scriptHandle(node.id))
	);
	const missing = nodes.filter(
		(node) => !loaded.has(scriptHandle(node.id)) && !(node.id && document.getElementById(node.id))
	);
	if (!missing.length) {
		return;
	}

	const restore = replayElementorInit();
	try {
		for (const node of missing) {
			const script = cloneScript(node);
			const done = script.src ? settled(script) : null;
			document.body.append(script);
			await done; // Order matters: later scripts depend on earlier ones.
		}
	} finally {
		restore();
	}
};

let queue = Promise.resolve();

/** Runs one batch at a time, so two popups cannot load the same script twice. */
export const loadScripts = (html) => {
	queue = queue.then(() => runScripts(html)).catch((error) => window.console.error(error));
	return queue;
};

/** Runs scripts that are part of the post content itself, such as embeds. */
export const runInlineScripts = (container) =>
	container.querySelectorAll('script').forEach((node) => {
		if (!node.type || /javascript|module/.test(node.type)) {
			node.replaceWith(cloneScript(node));
		}
	});

/** Starts Elementor's widget handlers for content added after page load. */
export const initElementor = (container) => {
	const { jQuery, elementorFrontend } = window;
	if (!jQuery || !elementorFrontend?.elementsHandler) {
		return;
	}

	// Elementor hides container backgrounds until its own page-load observer marks them.
	container.querySelectorAll('.e-con.e-parent').forEach((node) => node.classList.add('e-lazyloaded'));

	container.querySelectorAll('.elementor-element').forEach((node) => {
		try {
			elementorFrontend.elementsHandler.runReadyTrigger(jQuery(node));
		} catch (error) {
			window.console.error('Dynamic Post Display: a widget failed to start.', error);
		}
	});
};
