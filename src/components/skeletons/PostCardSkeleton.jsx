import React, { memo } from 'react';
import SkeletonBase, { Bone, Lines } from './SkeletonBase';

/** Reuses the card's own classes, so every layout and spacing setting applies to it too. */
const PostCardSkeleton = ({ config, withButton = true }) => {
	const shows = (...names) => names.some((name) => config.elements.includes(name));

	return (
		<SkeletonBase className="dpd-card is-skeleton">
			{shows('image') && (
				<div className="dpd-card__media">
					<Bone className="dpd-bone--fill" />
				</div>
			)}
			<div className="dpd-card__body">
				{shows('categories') && <Bone width="28%" />}
				{shows('title') && <Bone className="dpd-bone--title" width="82%" />}
				{shows('date', 'modified', 'author') && <Bone width="44%" />}
				{shows('excerpt') && <Lines count={3} />}
				{shows('content') && <Lines count={5} />}
				{withButton && config.button && <Bone className="dpd-bone--button" />}
			</div>
		</SkeletonBase>
	);
};

export default memo(PostCardSkeleton);
