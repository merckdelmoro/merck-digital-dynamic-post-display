// Settings that React needs, by the CSS variable that Elementor writes for the current device.
const ELEMENTS = {
	image: '--dpd-show-image',
	title: '--dpd-show-title',
	excerpt: '--dpd-show-excerpt',
	content: '--dpd-show-content',
	date: '--dpd-show-date',
	modified: '--dpd-show-modified',
	author: '--dpd-show-author',
	categories: '--dpd-show-categories',
	tags: '--dpd-show-tags',
	custom_fields: '--dpd-show-custom-fields',
};
const LAYOUTS = ['grid', 'masonry', 'list', 'slider'];
const MIN_AUTOPLAY = 1000;

/**
 * Replaces the desktop values in the configuration with those of the current device.
 * An unset variable keeps the desktop value.
 *
 * @param {Object}   config Configuration printed by the widget.
 * @param {Function} read   Returns the value of a CSS variable, or an empty string.
 */
export const resolveConfig = (config, read) => {
	const flag = (name, fallback) => ({ yes: true, no: false })[read(name)] ?? Boolean(fallback);
	const number = (name, fallback) => {
		const value = parseInt(read(name), 10);
		return Number.isNaN(value) ? fallback : value;
	};

	const { slider } = config;
	const layout = read('--dpd-layout');
	const showButton = flag('--dpd-show-button', config.showButton);

	return {
		...config,
		layout: LAYOUTS.includes(layout) ? layout : config.layout,
		perPage: Math.max(1, number('--dpd-per-page', config.perPage)),
		elements: config.elements.filter((name) => flag(ELEMENTS[name], config.visible.includes(name))),
		divider: flag('--dpd-list-divider', config.divider),
		button: showButton ? config.button : '',
		clickable: !showButton && flag('--dpd-card-clickable', config.clickable),
		slider: slider && {
			autoplay: flag('--dpd-autoplay', slider.autoplay)
				? Math.max(MIN_AUTOPLAY, number('--dpd-autoplay-speed', slider.autoplaySpeed))
				: 0,
			pauseOnHover: flag('--dpd-pause-on-hover', slider.pauseOnHover),
			speed: number('--dpd-transition-speed', slider.speed),
			loop: flag('--dpd-loop', slider.loop),
			arrows: flag('--dpd-arrows', slider.arrows),
			dots: flag('--dpd-dots', slider.dots),
			draggable: flag('--dpd-draggable', slider.draggable),
			center: flag('--dpd-center-mode', slider.center),
		},
	};
};
