=== Merck Digital - Dynamic Post Display ===
Contributors: merckdelmoro
Tags: elementor, posts, grid, slider, popup
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display any post type in Elementor as a grid, masonry, list or slider, and open posts in a popup.

== Description ==

Adds the "Dynamic Post Display" widget to Elementor:

* Grid, masonry, list and slider layouts, with separate settings for every Elementor breakpoint.
* Any public post type, filtered by posts, terms, authors or keyword.
* Numbered, previous/next, load more and infinite scroll pagination without page reloads.
* Popups that load the full post on demand, including posts designed with Elementor.
* Skeleton loading that matches the selected layout, and a spinner while a popup loads.
* A placeholder for posts without a featured image.

Requires Elementor 3.20 or newer. Elementor Pro is not required.

The plugin does not connect to external services and does not collect data.

This plugin is an independent project and is not affiliated with Elementor.

== Installation ==

1. Install and activate Elementor.
2. Install and activate this plugin.
3. Edit a page with Elementor and add the "Dynamic Post Display" widget.

== Frequently Asked Questions ==

= Does it need Elementor Pro? =

No. It works with the free version of Elementor.

= Why is my custom field not shown? =

Empty fields are skipped. Fields whose key starts with an underscore are private and are not shown.

= Can visitors open private or password-protected posts in the popup? =

No. Private posts and drafts are refused. Password-protected posts show a notice with a link to the full page.

= Where is the source code of the compiled files? =

It is public at https://github.com/merckdelmoro/merck-digital-dynamic-post-display. The files in `assets/build` are compiled from the `src` folder in that repository. To build them, run `npm install` and then `npm run build` in a copy of the repository.

== Changelog ==

= 1.0.0 =
* First release.
