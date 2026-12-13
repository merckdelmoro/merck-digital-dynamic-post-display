export const classNames = (...names) => names.filter(Boolean).join(' ');

/** Returns a translated string from PHP, filling in %d when a number is given. */
export const t = (key, number) => {
	const text = window.mddpdConfig?.i18n?.[key] ?? key;
	return number === undefined ? text : text.replace('%d', number);
};

/** True for clicks that should keep the browser's default, such as "open in new tab". */
export const isModifiedClick = (event) =>
	event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;

/**
 * Page numbers to show around the current page. `null` marks a gap.
 * A gap is only used when it hides at least two pages.
 */
export const pageWindow = (current, total) => {
	const pages = [];
	for (let page = 1; page <= total; page++) {
		const nearEdge = page === 1 || page === total;
		const nearCurrent = Math.abs(page - current) <= 1;
		const fillsGap = (page === 2 && current === 4) || (page === total - 1 && current === total - 3);
		if (nearEdge || nearCurrent || fillsGap) {
			pages.push(page);
		} else if (pages[pages.length - 1] !== null) {
			pages.push(null);
		}
	}
	return pages;
};

/** Keeps an index in range: wraps when looping, clamps otherwise. */
export const normalizeIndex = (index, count, loop) => {
	if (count < 1) {
		return 0;
	}
	return loop ? ((index % count) + count) % count : Math.max(0, Math.min(index, count - 1));
};

/**
 * Puts each card in the shortest column. Returns its column and what is above it:
 * the summed card heights and the number of gaps.
 */
export const masonryPlacement = (heights, columns, gap) => {
	const stacks = Array.from({ length: columns }, (_, column) => ({ column, height: 0, gaps: 0 }));
	const bottom = (stack) => stack.height + stack.gaps * gap;

	return heights.map((height) => {
		const shortest = stacks.reduce((best, stack) => (bottom(stack) < bottom(best) ? stack : best));
		const placement = { ...shortest };
		shortest.height += height;
		shortest.gaps += 1;
		return placement;
	});
};

/** Appends new posts, dropping any that moved between pages while loading. */
export const mergePosts = (current, incoming) => {
	const known = new Set(current.map((post) => post.id));
	return [...current, ...incoming.filter((post) => !known.has(post.id))];
};
