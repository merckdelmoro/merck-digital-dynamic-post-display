import { useCallback, useMemo, useSyncExternalStore } from 'react';
import { resolveConfig } from '../utils/responsive';

/** The load event covers stylesheets that arrive after the first render. */
const subscribe = (onChange) => {
	window.addEventListener('resize', onChange);
	window.addEventListener('load', onChange);
	return () => {
		window.removeEventListener('resize', onChange);
		window.removeEventListener('load', onChange);
	};
};

/**
 * The configuration for the current device. Elementor's media queries pick the values,
 * so every breakpoint of the site works without being known here.
 */
export const useResponsiveConfig = (config, node) => {
	// A string, so an unchanged configuration does not render again.
	const getSnapshot = useCallback(() => {
		const styles = window.getComputedStyle(node);
		return JSON.stringify(resolveConfig(config, (name) => styles.getPropertyValue(name).trim()));
	}, [config, node]);
	const snapshot = useSyncExternalStore(subscribe, getSnapshot);

	return useMemo(() => JSON.parse(snapshot), [snapshot]);
};
