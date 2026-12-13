import React, { useCallback, useRef } from 'react';
import { usePopup } from '../hooks/usePopup';
import { usePosts } from '../hooks/usePosts';
import { useResponsiveConfig } from '../hooks/useResponsiveConfig';
import { t } from '../utils/helpers';
import Pagination from './Pagination';
import PostCard from './PostCard';
import PostGrid from './PostGrid';
import PostList from './PostList';
import PostMasonry from './PostMasonry';
import PostPopup from './popup/PostPopup';
import PostCardSkeleton from './skeletons/PostCardSkeleton';
import PostGridSkeleton from './skeletons/PostGridSkeleton';
import PostListSkeleton from './skeletons/PostListSkeleton';
import PostSliderSkeleton from './skeletons/PostSliderSkeleton';

const LAYOUTS = { grid: PostGrid, masonry: PostMasonry, list: PostList };
// Placeholder cards are equally tall, so masonry looks the same as the grid while loading.
const SKELETONS = { grid: PostGridSkeleton, masonry: PostGridSkeleton, list: PostListSkeleton, slider: PostSliderSkeleton };

const ErrorMessage = ({ message, onRetry }) => (
	<div className="dpd__message" role="alert">
		<p>{message}</p>
		<button type="button" className="dpd-pagination__button" onClick={onRetry}>
			{t('retry')}
		</button>
	</div>
);

const DynamicPostDisplay = ({ node, config: settings, scope }) => {
	const config = useResponsiveConfig(settings, node);
	const { status, posts, page, pages, error, load, retry } = usePosts(config.token, config.perPage);
	const popup = usePopup(config.token);
	const root = useRef(null);

	const { layout, skeleton } = config;
	const loadingMore = status === 'load-more-loading';
	const replacing = status === 'idle' || status === 'initial-loading' || status === 'pagination-loading';
	const busy = replacing || loadingMore;
	const placeholders = skeleton.count || config.perPage;

	const goToPage = useCallback(
		(target) => {
			load(target);
			if (root.current.getBoundingClientRect().top < 0) {
				root.current.scrollIntoView({ block: 'start' });
			}
		},
		[load]
	);
	const loadMore = useCallback(() => load(page + 1, true), [load, page]);

	const renderPosts = () => {
		if (layout === 'slider') {
			// Built as a separate file and only enqueued when this layout is used.
			const PostSlider = window.mddpdSlider;
			return PostSlider ? (
				<PostSlider
					key={config.pagination?.type === 'numbers' || config.pagination?.type === 'prev_next' ? page : 'all'}
					items={posts}
					options={config.slider}
					renderItem={(post) => <PostCard post={post} config={config} onOpen={popup.open} />}
				/>
			) : (
				<PostGrid posts={posts} config={config} onOpen={popup.open} />
			);
		}
		const Layout = LAYOUTS[layout];
		return (
			<Layout posts={posts} config={config} onOpen={popup.open}>
				{loadingMore &&
					skeleton.enabled &&
					Array.from({ length: placeholders }, (_, i) => <PostCardSkeleton key={`skeleton-${i}`} config={config} />)}
			</Layout>
		);
	};

	const renderContent = () => {
		if (replacing && skeleton.enabled) {
			const Skeleton = SKELETONS[layout];
			return <Skeleton config={config} count={placeholders} />;
		}
		if (posts.length) {
			return <div className={replacing ? 'dpd__posts is-dimmed' : 'dpd__posts'}>{renderPosts()}</div>;
		}
		if (replacing) {
			return <div className="dpd__spinner" aria-hidden="true" />;
		}
		return status === 'success' ? <p className="dpd__message">{config.emptyText}</p> : null;
	};

	return (
		<div ref={root} className="dpd__inner" aria-busy={busy}>
			<div className="dpd__status" role="status">
				{busy ? t('loading') : ''}
			</div>
			{/* A failed page change keeps the posts that were already there. */}
			{renderContent()}
			{status === 'error' && <ErrorMessage message={error} onRetry={retry} />}
			{config.pagination && (posts.length > 0 || pages > 0) && (
				<Pagination
					options={config.pagination}
					page={page}
					pages={pages}
					busy={busy}
					failed={status === 'error'}
					onPage={goToPage}
					onMore={loadMore}
				/>
			)}
			{config.popup && popup.post && <PostPopup key={popup.post.id} popup={popup} options={config.popup} scope={scope} />}
		</div>
	);
};

export default DynamicPostDisplay;
