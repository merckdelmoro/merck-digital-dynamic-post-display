import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

/**
 * Production build for WordPress: classic scripts that use the React bundled with WordPress.
 *
 * A classic script cannot share chunks, so each entry is its own build:
 * `vite build` makes frontend.js and frontend.css, `vite build --mode slider` makes slider.js.
 */
export default defineConfig(({ mode }) => {
	const slider = mode === 'slider';
	const name = slider ? 'slider' : 'frontend';

	return {
		// WordPress only ships the new JSX runtime since 6.6, so the classic one is used.
		plugins: [react({ jsxRuntime: 'classic' })],
		define: { 'process.env.NODE_ENV': '"production"' },
		publicDir: false,
		build: {
			outDir: 'assets/build',
			emptyOutDir: !slider,
			sourcemap: true,
			target: 'es2020',
			manifest: `manifest-${name}.json`,
			cssCodeSplit: false,
			lib: {
				entry: slider ? 'src/slider.js' : 'src/index.jsx',
				name: slider ? 'mddpdSliderBundle' : 'mddpdFrontendBundle',
				formats: ['iife'],
				fileName: () => `${name}.js`,
				cssFileName: name,
			},
			rollupOptions: {
				external: ['react', 'react-dom', 'react-dom/client'],
				output: {
					globals: { react: 'React', 'react-dom': 'ReactDOM', 'react-dom/client': 'ReactDOM' },
				},
			},
		},
	};
});
