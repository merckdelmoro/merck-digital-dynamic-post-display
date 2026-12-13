import React, { useLayoutEffect, useRef } from 'react';
import { masonryPlacement } from '../utils/helpers';
import PostCard from './PostCard';

/** Column count and gap come from CSS variables, so Elementor's breakpoints apply here too. */
const arrange = (container) => {
	const items = [...container.children];
	const styles = window.getComputedStyle(container);
	const columns = Math.max(1, parseInt(styles.getPropertyValue('--dpd-cols'), 10) || 3);

	// After a breakpoint change, a card beyond the last column would add an extra one and narrow the rest.
	items.forEach((item) => {
		if (Number(item.style.gridColumnStart) > columns) {
			item.style.gridColumnStart = 1;
		}
	});

	const heights = items.map((item) => item.offsetHeight);
	masonryPlacement(heights, columns, parseFloat(styles.rowGap) || 0).forEach(({ column, height, gaps }, i) => {
		items[i].style.gridColumnStart = column + 1;
		// The gap stays a variable, so changing it in the editor applies at once.
		items[i].style.marginTop = `calc(${height}px + ${gaps} * var(--dpd-gap-y, 28px))`;
	});
};

/** Every card shares one grid row and is pushed below the cards above it. DOM order stays the post order. */
const PostMasonry = ({ posts, config, onOpen, children }) => {
	const container = useRef(null);

	// Runs after every render, because posts and loading placeholders both change the cards.
	useLayoutEffect(() => {
		const node = container.current;
		arrange(node);
		// Card sizes change with the viewport, late fonts and images without fixed dimensions.
		const observer = new ResizeObserver(() => arrange(node));
		[...node.children].forEach((item) => observer.observe(item));
		return () => observer.disconnect();
	});

	return (
		<div ref={container} className="dpd__masonry">
			{posts.map((post) => (
				<PostCard key={post.id} post={post} config={config} onOpen={onOpen} />
			))}
			{children}
		</div>
	);
};

export default PostMasonry;
