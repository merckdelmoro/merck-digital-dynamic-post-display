let locks = 0;
let previous = {};

/** Stops background scrolling. Counted, so closing a nested popup keeps the outer lock. */
export const lockScroll = () => {
	const { style } = document.documentElement;

	if (locks++ === 0) {
		const scrollbar = window.innerWidth - document.documentElement.clientWidth;
		previous = { overflow: style.overflow, paddingRight: style.paddingRight };
		style.overflow = 'hidden';
		if (scrollbar > 0) {
			style.paddingRight = `${scrollbar}px`; // Prevents the page from shifting sideways.
		}
	}

	return () => {
		if (--locks === 0) {
			Object.assign(style, previous);
		}
	};
};
