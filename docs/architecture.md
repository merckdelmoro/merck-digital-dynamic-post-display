# Architecture

PHP owns data, access rules and Elementor rendering. React owns everything visible on the page.

## Loading posts

1. The widget prints an empty element with its configuration and a signed token that holds the query.
2. React mounts, shows the skeleton and sends the token with a page number and page size to `dynamic_post_get_posts`.
3. PHP checks the nonce and signature, sanitizes the query again and runs `WP_Query`.

**Signed query.** Visitors can read the token but not change it, so they cannot request other post types or custom fields.

**Nonce renewal.** Nonces expire, but full-page caches keep serving old ones. On an `invalid_nonce` answer the client fetches a new one and retries once. Access never relies on the nonce alone.

**Caching.** Results are cached for anonymous visitors only. Random order is not cached.

## Popup

1. React opens the popup with a spinner and calls `dynamic_post_get_content`.
2. PHP answers "not found" for missing, unpublished, private or wrong-type posts. Password-protected posts return a notice without content.
3. Elementor posts are rendered by Elementor's `get_builder_content()`; others pass through `the_content`.
4. The response includes the styles and scripts queued during rendering.
5. The client loads only the assets the page lacks, inserts the HTML and runs Elementor's ready trigger on each element.

Public content is kept in memory for reopening. Responses for signed-in users and protected posts are not.

The popup is attached to `<body>` inside wrappers that repeat the widget's Elementor classes, so the generated CSS applies. They use `display: contents`, which keeps the widget's own margin or background from affecting the popup.

## Responsive settings

Elementor writes responsive values as CSS variables such as `--dpd-cols`. Cards and skeletons share the same classes and variables. The slider reads its slide counts from them too, and masonry its column count, so no breakpoints exist in JavaScript.

Settings that React needs, such as the layout, visible elements and slider options, work the same way: Elementor writes `--dpd-layout` or `--dpd-show-title`, and `useResponsiveConfig` reads them on load and on resize. The printed configuration holds the desktop values as a fallback.

- **On/off settings** use `add_responsive_switch()`. An Elementor switcher cannot be turned off for one device, because its "off" is an empty value that means "inherit".
- **Conditions** use `any_device()`. A desktop setting must stay available when only a smaller device needs it, because that device inherits it.
- **Posts per page** is sent by the browser, but PHP only accepts sizes listed in the signed token.
- **Elements** shown on any device are part of the query. The browser hides those that the current device does not show, so hidden elements are not secret.

## Masonry

All cards share one CSS grid row. `PostMasonry.jsx` measures them, puts each in the shortest column and sets a top margin that clears the cards above. Cards keep the post order in the DOM, so keyboard and screen reader order is unaffected. A `ResizeObserver` repeats this when a card changes size.

## Builds

WordPress loads classic scripts, which cannot share chunks. Vite therefore builds `frontend.js` and `slider.js` separately, and the slider is only enqueued when a slider widget is on the page.

## Limits

- Posts are loaded by JavaScript, so cards are not in the initial HTML for crawlers that do not run it.
- Third-party Elementor widgets work in the popup if they use Elementor's standard asset and handler registration. Scripts that only start on page load may not.
