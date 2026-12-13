import React from 'react';
import PostCardSkeleton from './PostCardSkeleton';

const PostGridSkeleton = ({ config, count }) => (
	<div className="dpd__grid">
		{Array.from({ length: count }, (_, i) => (
			<PostCardSkeleton key={i} config={config} />
		))}
	</div>
);

export default PostGridSkeleton;
