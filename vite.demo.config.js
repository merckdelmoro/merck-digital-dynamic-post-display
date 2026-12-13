import { fileURLToPath } from 'node:url';
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

/**
 * Development only: serves the components on a plain page with a fake backend (see dev/).
 * The WordPress plugin never uses this configuration or its output.
 */
export default defineConfig({
	root: fileURLToPath(new URL('./dev', import.meta.url)),
	plugins: [react()],
	server: { port: 5180 },
	preview: { port: 5181 },
	build: { outDir: '../.demo', emptyOutDir: true },
});
