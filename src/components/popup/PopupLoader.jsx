import React from 'react';
import { t } from '../../utils/helpers';

const PopupLoader = () => (
	<>
		<span className="dpd__status" role="status">
			{t('loading')}
		</span>
		<div className="dpd__spinner" aria-hidden="true" />
	</>
);

export default PopupLoader;
