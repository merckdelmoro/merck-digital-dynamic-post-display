import React from 'react';
import { t } from '../../utils/helpers';

const PopupError = ({ message, onRetry }) => (
	<div className="dpd-popup__notice" role="alert">
		<p>{message}</p>
		<button type="button" className="dpd-popup__retry" onClick={onRetry}>
			{t('retry')}
		</button>
	</div>
);

export default PopupError;
