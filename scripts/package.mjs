/**
 * Creates dist/merck-digital-dynamic-post-display.zip.
 * The React source and build files are included: WordPress.org requires readable source for compiled code.
 */
import { execFileSync } from 'node:child_process';
import { cpSync, existsSync, mkdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const NAME = 'merck-digital-dynamic-post-display';
const FILES = [
	`${NAME}.php`,
	'uninstall.php',
	'readme.txt',
	'includes',
	'assets',
	'src',
	'package.json',
	'package-lock.json',
	'vite.config.js',
];

const root = fileURLToPath(new URL('..', import.meta.url));
const dist = join(root, 'dist');
const zip = `${NAME}.zip`;

if (!existsSync(join(root, 'assets/build/frontend.js'))) {
	throw new Error('Compiled assets are missing. Run "npm run build" first.');
}

rmSync(dist, { recursive: true, force: true });
mkdirSync(join(dist, NAME), { recursive: true });
for (const file of FILES) {
	cpSync(join(root, file), join(dist, NAME, file), { recursive: true, filter: (path) => !path.endsWith('.map') });
}

// Windows and macOS ship bsdtar, which writes ZIP files. Linux has the zip command.
const [command, args] =
	process.platform === 'linux'
		? ['zip', ['-qr', zip, NAME]]
		: [
				process.platform === 'win32' ? join(process.env.SystemRoot, 'System32', 'tar.exe') : '/usr/bin/tar',
				['-a', '-c', '-f', zip, NAME],
			];
execFileSync(command, args, { cwd: dist, stdio: 'inherit' });

console.log(`Created ${join(dist, zip)}`);
