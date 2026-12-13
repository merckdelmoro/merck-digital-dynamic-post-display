import React, { useCallback, useEffect, useId, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { classNames, t } from '../../utils/helpers';
import { lockScroll } from '../../utils/scrollLock';
import PopupContent from './PopupContent';
import PopupError from './PopupError';
import PopupHeader from './PopupHeader';
import PopupLoader from './PopupLoader';

const EXIT_DURATION = 220; // Matches $popup-exit in popup.scss.
const FOCUSABLE =
	'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), iframe, [tabindex]:not([tabindex="-1"])';

const PostPopup = ({ popup, options, scope }) => {
	const { post, status, data, error, open, close } = popup;
	const dialog = useRef(null);
	const pressedOverlay = useRef(false);
	const [closing, setClosing] = useState(false);
	const titleId = useId();

	const requestClose = useCallback(() => setClosing(true), []);

	useEffect(() => {
		if (!closing) {
			return undefined;
		}
		const timer = setTimeout(close, options.exit === 'none' ? 0 : EXIT_DURATION);
		return () => clearTimeout(timer);
	}, [closing, close, options.exit]);

	useEffect(() => {
		const opener = document.activeElement;
		const unlock = lockScroll();
		dialog.current.focus({ preventScroll: true });
		return () => {
			unlock();
			opener?.focus?.({ preventScroll: true });
		};
	}, []);

	const handleKeyDown = (event) => {
		// React events bubble through portals: without this a nested popup would close both.
		event.stopPropagation();
		if (event.key === 'Escape') {
			requestClose();
			return;
		}
		if (event.key !== 'Tab') {
			return;
		}
		const items = [...dialog.current.querySelectorAll(FOCUSABLE)].filter((node) => node.getClientRects().length);
		const first = items[0] || dialog.current;
		const last = items[items.length - 1] || dialog.current;
		const active = document.activeElement;
		if (event.shiftKey && (active === first || active === dialog.current)) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && (active === last || !items.length)) {
			event.preventDefault();
			first.focus();
		}
	};

	const title = data?.title || post.title;
	const loading = status === 'popup-loading';

	// The wrappers repeat the widget's Elementor classes, so its generated CSS also styles the popup.
	return createPortal(
		<div className={classNames('dpd-portal', 'elementor', scope.documentClass)}>
			<div className={classNames('dpd-portal', 'elementor-element', scope.elementClass)}>
				<div
					className={classNames(
						'dpd-popup',
						closing ? `is-closing exit-${options.exit}` : `enter-${options.entrance}`,
						options.mobileFull && 'is-mobile-full'
					)}
					onKeyDown={handleKeyDown}
					onMouseDown={(event) => {
						pressedOverlay.current = event.target === event.currentTarget;
					}}
					onClick={(event) => {
						event.stopPropagation();
						// Ignores text selections that start inside and end on the overlay.
						if (options.overlayClose && pressedOverlay.current && event.target === event.currentTarget) {
							requestClose();
						}
					}}
				>
					<div
						ref={dialog}
						className="dpd-popup__dialog"
						role="dialog"
						aria-modal="true"
						aria-busy={loading}
						aria-labelledby={options.title ? titleId : undefined}
						aria-label={options.title ? undefined : title}
						tabIndex={-1}
					>
						<PopupHeader
							title={options.title ? title : ''}
							titleId={titleId}
							showClose={options.close}
							onClose={requestClose}
						/>
						<div className="dpd-popup__scroll">
							{loading && <PopupLoader />}
							{status === 'error' && <PopupError message={error} onRetry={() => open(post)} />}
							{status === 'success' && <PopupContent data={data} withImage={options.image} />}
							{options.link && status === 'success' && !data.protected && (
								<a className="dpd-popup__link" href={post.url}>
									{t('openFullPage')}
								</a>
							)}
						</div>
					</div>
				</div>
			</div>
		</div>,
		document.body
	);
};

export default PostPopup;
