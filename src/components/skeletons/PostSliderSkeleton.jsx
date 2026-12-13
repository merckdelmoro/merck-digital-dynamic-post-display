import React from 'react';
import PostCardSkeleton from './PostCardSkeleton';

const MAX_VISIBLE = 8;

/** The viewport clips slides beyond the configured visible number. */
const PostSliderSkeleton = ({ config, count }) => (
	<div className="dpd-slider">
		<div className="dpd-slider__viewport">
			<div className="dpd-slider__track">
				{Array.from({ length: Math.min(count, MAX_VISIBLE) }, (_, i) => (
					<div key={i} className="dpd-slider__slide">
						<PostCardSkeleton config={config} />
					</div>
				))}
			</div>
		</div>
		{config.slider.dots && <div className="dpd-slider__dots" aria-hidden="true" />}
	</div>
);

export default PostSliderSkeleton;
