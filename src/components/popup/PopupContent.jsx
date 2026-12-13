import React, { memo, useEffect, useRef } from 'react';
import { initElementor, loadScripts, runInlineScripts } from '../../services/assets';
import { mountAll, unmountAll } from '../../mount';
import { t } from '../../utils/helpers';

const PopupContent = ({ data, withImage }) => {
	const container = useRef(null);

	useEffect(() => {
		const node = container.current;
		if (!node) {
			return undefined;
		}
		let active = true;

		// The server rendered and filtered this HTML exactly as it does for the post's own page.
		node.innerHTML = data.html;
		runInlineScripts(node);
		loadScripts(data.scripts).then(() => {
			if (active) {
				initElementor(node);
				mountAll(node);
			}
		});

		return () => {
			active = false;
			unmountAll(node);
			// jQuery's empty() also removes the handlers that widgets attached.
			if (window.jQuery) {
				window.jQuery(node).empty();
			} else {
				node.replaceChildren();
			}
		};
	}, [data]);

	if (data.protected) {
		return (
			<div className="dpd-popup__notice">
				<p>{data.message}</p>
				<a className="dpd-popup__link" href={data.url}>
					{t('openFullPage')}
				</a>
			</div>
		);
	}

	return (
		<>
			{withImage && !data.isElementor && data.image && <img className="dpd-popup__image" src={data.image} alt="" />}
			<div ref={container} className="dpd-popup__content entry-content" />
		</>
	);
};

export default memo(PopupContent);
