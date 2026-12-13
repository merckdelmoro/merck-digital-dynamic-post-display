import React from 'react';
import PostCard from './PostCard';

const PostGrid = ({ posts, config, onOpen, children }) => (
	<div className="dpd__grid">
		{posts.map((post) => (
			<PostCard key={post.id} post={post} config={config} onOpen={onOpen} />
		))}
		{children}
	</div>
);

export default PostGrid;
