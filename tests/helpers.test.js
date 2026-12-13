import assert from 'node:assert/strict';
import { test } from 'node:test';
import { masonryPlacement, mergePosts, normalizeIndex, pageWindow } from '../src/utils/helpers.js';

test('pageWindow lists every page when there are few', () => {
	assert.deepEqual(pageWindow(1, 1), [1]);
	assert.deepEqual(pageWindow(2, 3), [1, 2, 3]);
});

test('pageWindow marks gaps around the current page', () => {
	assert.deepEqual(pageWindow(5, 10), [1, null, 4, 5, 6, null, 10]);
	assert.deepEqual(pageWindow(1, 10), [1, 2, null, 10]);
});

test('pageWindow never hides a single page behind a gap', () => {
	assert.deepEqual(pageWindow(4, 10), [1, 2, 3, 4, 5, null, 10]);
	assert.deepEqual(pageWindow(7, 10), [1, null, 6, 7, 8, 9, 10]);
});

test('normalizeIndex wraps when looping and clamps otherwise', () => {
	assert.equal(normalizeIndex(-1, 5, true), 4);
	assert.equal(normalizeIndex(6, 5, true), 1);
	assert.equal(normalizeIndex(-1, 5, false), 0);
	assert.equal(normalizeIndex(9, 5, false), 4);
	assert.equal(normalizeIndex(3, 0, true), 0);
});

test('mergePosts drops posts that are already shown', () => {
	assert.deepEqual(mergePosts([{ id: 1 }, { id: 2 }], [{ id: 2 }, { id: 3 }]), [{ id: 1 }, { id: 2 }, { id: 3 }]);
});

test('masonryPlacement fills the first row, then the shortest column', () => {
	const columns = masonryPlacement([300, 100, 200, 150, 50], 3, 10).map(({ column }) => column);
	assert.deepEqual(columns, [0, 1, 2, 1, 2]);
});

test('masonryPlacement reports the heights and gaps above each card', () => {
	assert.deepEqual(masonryPlacement([100, 60, 40], 1, 10), [
		{ column: 0, height: 0, gaps: 0 },
		{ column: 0, height: 100, gaps: 1 },
		{ column: 0, height: 160, gaps: 2 },
	]);
	assert.deepEqual(masonryPlacement([], 3, 10), []);
});

test('masonryPlacement counts gaps when comparing columns', () => {
	// Left is 100 + 10, right is 50 + 45 + 2 gaps: the gaps make the left column shorter.
	assert.equal(masonryPlacement([100, 50, 45, 10], 2, 10)[3].column, 0);
});
