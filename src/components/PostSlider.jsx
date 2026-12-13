import React, { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { classNames, normalizeIndex, t } from '../utils/helpers';

const DRAG_THRESHOLD = 8;

const Arrow = ({ direction, ...props }) => (
	<button type="button" className={`dpd-slider__arrow is-${direction}`} {...props}>
		<svg viewBox="0 0 24 24" aria-hidden="true">
			<path d={direction === 'prev' ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7'} />
		</svg>
	</button>
);

/**
 * Dependency-free carousel. Visible and scrolled slide counts come from CSS variables,
 * so Elementor's breakpoints apply without JavaScript knowing about them.
 */
const PostSlider = ({ items, renderItem, options }) => {
	const viewport = useRef(null);
	const track = useRef(null);
	const drag = useRef(null);
	const [size, setSize] = useState({ visible: 1, scroll: 1 });
	const [paused, setPaused] = useState(false);
	const [offset, setOffset] = useState(0);
	const [animate, setAnimate] = useState(false);

	const count = items.length;
	const loop = options.loop && count > size.visible;
	const copies = loop ? 3 : 1; // Copies on both sides make the loop seamless.
	const base = loop ? count : 0;
	const last = options.center ? count - 1 : Math.max(0, count - Math.floor(size.visible));
	const [index, setIndex] = useState(0); // May run outside 0..count-1 while looping.
	const current = normalizeIndex(index, count, loop);

	const measure = useCallback(() => {
		const slides = track.current?.children;
		const slide = slides?.[base + index];
		if (!slide) {
			return;
		}
		const styles = window.getComputedStyle(viewport.current);
		const visible = parseFloat(styles.getPropertyValue('--dpd-slides')) || 3;
		const scroll = parseInt(styles.getPropertyValue('--dpd-scroll'), 10) || 1;
		const direction = styles.direction === 'rtl' ? -1 : 1;
		const centering = options.center ? (direction * (viewport.current.clientWidth - slide.offsetWidth)) / 2 : 0;

		setSize((previous) => (previous.visible === visible && previous.scroll === scroll ? previous : { visible, scroll }));
		setOffset(slides[0].offsetLeft - slide.offsetLeft + centering);
	}, [base, index, options.center]);

	useLayoutEffect(measure, [measure, count]);

	useEffect(() => {
		const observer = new ResizeObserver(() => {
			setAnimate(false);
			measure();
		});
		observer.observe(viewport.current);
		return () => observer.disconnect();
	}, [measure]);

	// A breakpoint change can leave the index past the last position.
	useEffect(() => {
		if (!loop && index > last) {
			setIndex(last);
		}
	}, [loop, index, last]);

	const goTo = useCallback(
		(target) => {
			setAnimate(true);
			setIndex(loop ? target : Math.max(0, Math.min(target, last)));
		},
		[loop, last]
	);

	/** After sliding into a copy, jump to the matching original without animation. */
	const settle = useCallback(() => {
		setAnimate(false);
		setIndex((value) => normalizeIndex(value, count, loop));
	}, [count, loop]);

	const move = useCallback(
		(step) => {
			if (loop && (index < 0 || index >= count)) {
				return; // Still settling; another step could run past the copies.
			}
			const target = index + step * size.scroll;
			goTo(!loop && step > 0 && index >= last ? 0 : target);
		},
		[loop, index, count, size.scroll, goTo, last]
	);

	// A fallback for transitionend, which does not fire in hidden tabs or at zero speed.
	useEffect(() => {
		if (!animate) {
			return undefined;
		}
		const timer = setTimeout(settle, options.speed + 60);
		return () => clearTimeout(timer);
	}, [animate, index, settle, options.speed]);

	useEffect(() => {
		const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		if (!options.autoplay || paused || still || count <= size.visible) {
			return undefined;
		}
		const timer = setInterval(() => !document.hidden && move(1), options.autoplay);
		return () => clearInterval(timer);
	}, [options.autoplay, paused, count, size.visible, move]);

	const startDrag = (event) => {
		if (options.draggable && event.isPrimary && event.button === 0) {
			drag.current = { x: event.clientX, distance: 0, active: false };
		}
	};
	const moveDrag = (event) => {
		const state = drag.current;
		if (!state || state.done) {
			return;
		}
		state.distance = event.clientX - state.x;
		if (!state.active && Math.abs(state.distance) > DRAG_THRESHOLD) {
			state.active = true;
			viewport.current.setPointerCapture(event.pointerId);
			track.current.style.transitionDuration = '0ms';
		}
		if (state.active) {
			track.current.style.transform = `translate3d(${offset + state.distance}px, 0, 0)`;
		}
	};
	const endDrag = () => {
		const state = drag.current;
		if (!state || state.done) {
			return;
		}
		if (!state.active) {
			drag.current = null;
			return;
		}
		state.done = true; // Kept until the click that follows is swallowed.
		setTimeout(() => {
			drag.current = null;
		}, 0);

		const slides = track.current.children;
		const step = slides.length > 1 ? Math.abs(slides[1].offsetLeft - slides[0].offsetLeft) : viewport.current.clientWidth;
		const direction = window.getComputedStyle(viewport.current).direction === 'rtl' ? -1 : 1;
		const moved = -direction * (state.distance / step);
		const steps = Math.abs(moved) < 0.15 ? 0 : Math.sign(moved) * Math.max(1, Math.round(Math.abs(moved)));
		const limit = loop ? count : Infinity;

		// React does not see the style changes made while dragging, so restore them here.
		track.current.style.transitionDuration = `${options.speed}ms`;
		track.current.style.transform = `translate3d(${offset}px, 0, 0)`;
		goTo(index + Math.max(-limit, Math.min(limit, steps)));
	};
	const swallowClick = (event) => {
		if (drag.current?.done) {
			event.preventDefault();
			event.stopPropagation();
		}
	};

	const handleKeys = (event) => {
		if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
			const rtl = window.getComputedStyle(viewport.current).direction === 'rtl';
			event.preventDefault();
			move((event.key === 'ArrowRight') === rtl ? -1 : 1);
		}
	};

	const pausing = options.autoplay
		? {
				onMouseEnter: () => options.pauseOnHover && setPaused(true),
				onMouseLeave: () => setPaused(false),
				onFocus: () => setPaused(true),
				onBlur: () => setPaused(false),
			}
		: {};
	const reach = options.center ? Math.ceil(size.visible / 2) : 0;
	const isReachable = (position) =>
		position >= base + index - reach && position < base + index + Math.max(1, options.center ? reach + 1 : Math.ceil(size.visible));
	const stops = Array.from({ length: loop ? Math.ceil(count / size.scroll) : Math.ceil(last / size.scroll) + 1 }, (_, i) =>
		loop ? i * size.scroll : Math.min(i * size.scroll, last)
	);
	const activeStop = stops.reduce((found, stop, i) => (stop <= current ? i : found), 0);

	return (
		<div className="dpd-slider" role="group" aria-roledescription="carousel" aria-label={t('carousel')} onKeyDown={handleKeys} {...pausing}>
			<div className="dpd-slider__frame">
				<div
					ref={viewport}
					className={classNames('dpd-slider__viewport', options.draggable && 'is-draggable')}
					onPointerDown={startDrag}
					onPointerMove={moveDrag}
					onPointerUp={endDrag}
					onPointerCancel={endDrag}
					onClickCapture={swallowClick}
				>
					<div
						ref={track}
						className="dpd-slider__track"
						style={{ transform: `translate3d(${offset}px, 0, 0)`, transitionDuration: `${animate ? options.speed : 0}ms` }}
						onTransitionEnd={(event) => event.target === track.current && settle()}
					>
						{Array.from({ length: copies }, (_, copy) =>
							items.map((item, i) => {
								const reachable = isReachable(copy * count + i);
								return (
									<div
										key={`${copy}-${item.id}`}
										className="dpd-slider__slide"
										// Off-screen slides must not receive focus. React 18 needs a string here.
										{...(reachable ? {} : { inert: '', 'aria-hidden': true })}
									>
										{renderItem(item)}
									</div>
								);
							})
						)}
					</div>
				</div>
				{options.arrows && count > size.visible && (
					<>
						<Arrow direction="prev" aria-label={t('prevSlide')} disabled={!loop && index <= 0} onClick={() => move(-1)} />
						<Arrow direction="next" aria-label={t('nextSlide')} disabled={!loop && index >= last} onClick={() => move(1)} />
					</>
				)}
			</div>
			{options.dots && stops.length > 1 && (
				<div className="dpd-slider__dots">
					{stops.map((stop, i) => (
						<button
							key={stop}
							type="button"
							className={classNames('dpd-slider__dot', i === activeStop && 'is-active')}
							aria-label={t('slide', i + 1)}
							aria-current={i === activeStop || undefined}
							onClick={() => goTo(stop)}
						/>
					))}
				</div>
			)}
		</div>
	);
};

export default PostSlider;
