import React, { useEffect, useRef } from 'react';
import { classNames, pageWindow, t } from '../utils/helpers';

const InfiniteTrigger = ({ onVisible }) => {
	const marker = useRef(null);

	useEffect(() => {
		const observer = new IntersectionObserver(([entry]) => entry.isIntersecting && onVisible(), { rootMargin: '300px' });
		observer.observe(marker.current);
		return () => observer.disconnect();
	}, [onVisible]);

	return <div ref={marker} className="dpd-pagination__marker" aria-hidden="true" />;
};

const Pagination = ({ options, page, pages, busy, failed, onPage, onMore }) => {
	const { type } = options;
	const hasMore = page < pages;

	if (type === 'infinite') {
		// After an error the retry button takes over, so a failing server is not hit in a loop.
		return hasMore && !busy && !failed ? <InfiniteTrigger onVisible={onMore} /> : null;
	}

	if (type === 'load_more') {
		return hasMore || busy ? (
			<div className="dpd-pagination">
				<button type="button" className="dpd-pagination__button" disabled={busy} onClick={onMore}>
					{busy ? options.loading : options.loadMore}
				</button>
			</div>
		) : null;
	}

	if (pages < 2) {
		return null;
	}

	const step = (target, label) => (
		<button
			type="button"
			className="dpd-pagination__button"
			disabled={busy || target < 1 || target > pages}
			onClick={() => onPage(target)}
		>
			{label}
		</button>
	);

	return (
		<nav className="dpd-pagination" aria-label={t('pagination')}>
			{step(page - 1, options.prev)}
			{type === 'numbers' ? (
				pageWindow(page, pages).map((number, i) =>
					number === null ? (
						<span key={`gap-${i}`} className="dpd-pagination__gap" aria-hidden="true">
							…
						</span>
					) : (
						<button
							key={number}
							type="button"
							className={classNames('dpd-pagination__button', number === page && 'is-active')}
							aria-label={t('page', number)}
							aria-current={number === page ? 'page' : undefined}
							disabled={busy}
							onClick={() => number !== page && onPage(number)}
						>
							{number}
						</button>
					)
				)
			) : (
				<span className="dpd-pagination__status">
					{page} / {pages}
				</span>
			)}
			{step(page + 1, options.next)}
		</nav>
	);
};

export default Pagination;
