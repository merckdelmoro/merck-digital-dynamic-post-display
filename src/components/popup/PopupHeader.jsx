import React from 'react';
import { t } from '../../utils/helpers';

const PopupHeader = ({ title, titleId, showClose, onClose }) =>
	title || showClose ? (
		<header className="dpd-popup__header">
			{title && (
				<h2 id={titleId} className="dpd-popup__title">
					{title}
				</h2>
			)}
			{showClose && (
				<button type="button" className="dpd-popup__close" aria-label={t('close')} onClick={onClose}>
					<svg viewBox="0 0 24 24" aria-hidden="true">
						<path d="M6 6l12 12M18 6L6 18" />
					</svg>
				</button>
			)}
		</header>
	) : null;

export default PopupHeader;
