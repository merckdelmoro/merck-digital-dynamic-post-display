import React from 'react';
import { classNames } from '../../utils/helpers';

/** One shimmering shape. */
export const Bone = ({ className, width, height }) => (
	<span className={classNames('dpd-bone', className)} style={{ width, height }} />
);

/** Several text lines, the last one shorter like a real paragraph. */
export const Lines = ({ count = 3 }) =>
	Array.from({ length: count }, (_, i) => <Bone key={i} width={i === count - 1 ? '62%' : '100%'} />);

/** Skeletons are decorative: the widget announces loading separately. */
const SkeletonBase = ({ className, children }) => (
	<div className={className} aria-hidden="true">
		{children}
	</div>
);

export default SkeletonBase;
