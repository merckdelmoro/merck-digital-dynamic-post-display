import React from 'react';
import { classNames } from '../../utils/helpers';
import PostCardSkeleton from './PostCardSkeleton';

const PostListSkeleton = ({ config, count }) => (
	<div className={classNames('dpd__list', config.divider && 'has-divider')}>
		{Array.from({ length: count }, (_, i) => (
			<PostCardSkeleton key={i} config={config} />
		))}
	</div>
);

export default PostListSkeleton;
