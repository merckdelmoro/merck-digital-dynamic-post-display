import React from 'react';
import { classNames } from '../utils/helpers';
import PostCard from './PostCard';

const PostList = ({ posts, config, onOpen, children }) => (
	<div className={classNames('dpd__list', config.divider && 'has-divider')}>
		{posts.map((post) => (
			<PostCard key={post.id} post={post} config={config} onOpen={onOpen} />
		))}
		{children}
	</div>
);

export default PostList;
