import assert from 'node:assert/strict';
import { test } from 'node:test';
import { resolveConfig } from '../src/utils/responsive.js';

const config = {
	layout: 'grid',
	perPage: 6,
	elements: ['image', 'title', 'tags'],
	visible: ['image', 'title'],
	divider: false,
	button: 'Read More',
	showButton: true,
	clickable: true,
	slider: { autoplay: false, autoplaySpeed: 4000, pauseOnHover: true, speed: 450, loop: true, arrows: true, dots: true, draggable: true, center: false },
};
const resolve = (variables = {}, changes = {}) => resolveConfig({ ...config, ...changes }, (name) => variables[name] ?? '');

test('resolveConfig keeps the desktop values when no variable is set', () => {
	const result = resolve();
	assert.equal(result.layout, 'grid');
	assert.equal(result.perPage, 6);
	assert.deepEqual(result.elements, ['image', 'title']);
	assert.equal(result.button, 'Read More');
	assert.equal(result.clickable, false);
	assert.equal(result.slider.autoplay, 0);
	assert.equal(result.slider.loop, true);
});

test('resolveConfig applies the values of the current device', () => {
	const result = resolve({
		'--dpd-layout': 'slider',
		'--dpd-per-page': '3',
		'--dpd-show-title': 'no',
		'--dpd-show-tags': 'yes',
		'--dpd-arrows': 'no',
		'--dpd-autoplay': 'yes',
		'--dpd-autoplay-speed': '2500',
		'--dpd-transition-speed': '0',
	});
	assert.equal(result.layout, 'slider');
	assert.equal(result.perPage, 3);
	assert.deepEqual(result.elements, ['image', 'tags']);
	assert.equal(result.slider.arrows, false);
	assert.equal(result.slider.autoplay, 2500);
	assert.equal(result.slider.speed, 0);
});

test('resolveConfig makes the card clickable only while the button is hidden', () => {
	assert.deepEqual([resolve({ '--dpd-show-button': 'no' })].map(({ button, clickable }) => [button, clickable]), [['', true]]);
	assert.equal(resolve({ '--dpd-show-button': 'no', '--dpd-card-clickable': 'no' }).clickable, false);
});

test('resolveConfig ignores invalid values and limits the autoplay speed', () => {
	const result = resolve({ '--dpd-layout': 'table', '--dpd-per-page': '0', '--dpd-autoplay': 'yes', '--dpd-autoplay-speed': '5' });
	assert.equal(result.layout, 'grid');
	assert.equal(result.perPage, 1);
	assert.equal(result.slider.autoplay, 1000);
	assert.equal(resolve({}, { slider: null }).slider, null);
});
