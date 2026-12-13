import React from 'react';
import { createRoot } from 'react-dom/client';
import DynamicPostDisplay from './components/DynamicPostDisplay';

const roots = new Map();

/** Elementor classes that its generated CSS uses to target this widget. */
const getScope = (node) => {
	const documentId = node.closest('[data-elementor-id]')?.dataset.elementorId;
	const elementId = node.closest('.elementor-element[data-id]')?.dataset.id;
	return {
		documentClass: documentId ? `elementor-${documentId}` : '',
		elementClass: elementId ? `elementor-element-${elementId}` : '',
	};
};

export const mount = (node) => {
	if (roots.has(node)) {
		return;
	}
	// The editor replaces widget markup on every change; drop roots whose node is gone.
	roots.forEach((root, mounted) => {
		if (!mounted.isConnected) {
			root.unmount();
			roots.delete(mounted);
		}
	});

	let config;
	try {
		config = JSON.parse(node.dataset.dpd);
	} catch (error) {
		window.console.error('Dynamic Post Display: invalid widget configuration.', error);
		return;
	}
	const root = createRoot(node);
	roots.set(node, root);
	root.render(<DynamicPostDisplay node={node} config={config} scope={getScope(node)} />);
};

export const mountAll = (container) => container.querySelectorAll('.dpd[data-dpd]').forEach(mount);

export const unmountAll = (container) =>
	container.querySelectorAll('.dpd[data-dpd]').forEach((node) => {
		const root = roots.get(node);
		if (root) {
			roots.delete(node);
			// React cannot unmount one root while another is still rendering.
			setTimeout(() => root.unmount(), 0);
		}
	});
