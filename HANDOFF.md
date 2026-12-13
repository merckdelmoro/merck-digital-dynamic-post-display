# Dynamic Post Display: Handoff

**Version 1.0.0 · Handoff date: December 14, 2026**

An Elementor widget that shows any public post type as a grid, masonry, list or slider, with AJAX pagination and popups that load the full post.

![Grid layout with numbered pagination](docs/screenshots/01-grid-numbered-pagination.png)

## Status

**Partly tested in WordPress, not yet ready for release.** The responsive settings were tested with Elementor 4.3.5 and Elementor Pro 3.35.0. The release checklist below is still open.

| Area | State |
| --- | --- |
| Grid, masonry, list, slider, popup, loading and error states | Render correctly in the component demo |
| Unit tests | 12 of 12 pass; they cover `src/utils/helpers.js` and `src/utils/responsive.js` |
| Compiled files and ZIP | Rebuilt from the current source on December 14, 2026 |
| WordPress, Elementor editor and PHP | Responsive settings tested on the page and in the editor with PHP 8.4. Older versions and the remaining features are **not tested** |
| Version control | [GitHub repository](https://github.com/merckdelmoro/merck-digital-dynamic-post-display), branch `main` |

## Start here

1. Open [docs/index.html](docs/index.html) in a browser for the illustrated feature tour and settings reference.
2. Clone the repository and run the demo. It needs Node.js 20.19 or newer, but not WordPress.

   ```
   git clone https://github.com/merckdelmoro/merck-digital-dynamic-post-display.git
   cd merck-digital-dynamic-post-display
   npm install
   npm run dev
   ```

   Then open http://localhost:5180.
3. Read [docs/architecture.md](docs/architecture.md) before changing how posts or popups load.

## Known issues

- **List divider and image corners.** With the list divider on, images keep square corners and cover the card's rounded ones. Cosmetic only; the divider is off by default. The cause is `overflow: visible` on `.dpd__list.has-divider .dpd-card` in `src/styles/frontend.scss`, which the divider line needs.
- **Test coverage.** There are no tests for PHP, React components, or the AJAX endpoints.
- **Popup scope.** The popup endpoint accepts any viewable post of the widget's post type, not only posts matching the widget's filters. Excluding a post hides its card; it does not restrict access. Use `mddpd_can_view_post` for that.
- **Search engines.** Cards are drawn by JavaScript and are not in the initial HTML.
- **Third-party widgets.** Some Elementor add-ons that only start on page load may not work inside the popup.

### Changed during this handoff

- **Settings per device.** Layout, posts per page, card elements, slider options and more now take a separate value for each Elementor breakpoint. The code is in `src/utils/responsive.js`, `src/hooks/useResponsiveConfig.js` and `ContentControls.php`.
- **Full Screen on Mobile** is now **Full Screen**, set per device. A widget that used the old option must be set again.
- **Hidden elements are not secret.** An element shown on any device is sent to every device, and the browser hides it where it is off.

### Fixed during this handoff

The list layout was unstyled because the components printed `mddpd__list` and `mddpd__posts` while the stylesheet targets `dpd__list` and `dpd__posts`. The names now match in `PostList.jsx`, `PostListSkeleton.jsx` and `DynamicPostDisplay.jsx`. This also restored the fade-in and the dimming of old posts during a page change when the skeleton is off. **Replace any copy of the 1.0.0 ZIP made before this fix.**

## Next steps

1. Complete the WordPress checks below.
2. Add tests for `Sanitizer`, `Utils::sign()` and `Utils::verify()`, and popup access. These guard what visitors can see.
3. Decide whether to fix the divider corners.

### Release checklist

- [ ] Grid, masonry, list and slider checked in WordPress on desktop, tablet and mobile
- [x] `npm test` passes (December 14, 2026; repeat before release)
- [ ] `npm run package` completes and the ZIP installs on a clean site
- [ ] Widget appears in Elementor, and the post, term, author and field searches work
- [ ] All four pagination types work while signed out
- [ ] Popup checked with a block editor post, an Elementor post and a password-protected post
- [ ] Drafts and private posts are refused while signed out
- [ ] Minimum versions confirmed: WordPress 6.2, PHP 8.1, Elementor 3.20
- [ ] "Tested up to" in `readme.txt` (now 7.2) matches a version you have tested
- [ ] Version number matches in the plugin header, `MDDPD_VERSION`, `package.json` and `readme.txt`

## Where things are

| Path | Contents |
| --- | --- |
| `merck-digital-dynamic-post-display.php` | Plugin entry point and version constants |
| `includes/Plugin.php` | Startup: checks Elementor, then connects all services |
| `includes/Elementor/` | Widget, content and style controls, search control |
| `includes/Ajax/` | Endpoints for posts, popup content, nonce renewal and editor search |
| `includes/Services/` | Query, cache, content and Elementor rendering |
| `includes/Helpers/` | Input sanitizing and query signing |
| `src/` | React components, hooks and SCSS. Edit here |
| `assets/build/` | Compiled files. Generated; never edit, but commit them |
| `assets/editor/` | Editor script, loaded as is |
| `dev/` | Component demo with a fake backend |
| `dist/` | Installable ZIP. Generated and not in Git; create it with `npm run package` |
| `docs/` | Documentation and screenshots. Not included in the ZIP |

## Commands

| Command | Purpose |
| --- | --- |
| `npm run dev` | Component demo at http://localhost:5180 |
| `npm test` | Unit tests |
| `npm run build` | Compile into `assets/build/` |
| `npm run package` | Build, then create the ZIP in `dist/` |

`npm run watch` clears `assets/build/` and does not rebuild `slider.js`. Run `npm run build` before testing a slider or packaging.

## Rules to keep

- **The query stays signed.** Visitors send back a signed token, so they cannot request other post types or private fields. Anything that affects the query belongs in that token and must pass through `Sanitizer::config()`.
- **Shared results stay public.** Card data is cached for signed-out visitors. Do not add visitor-specific data to it.
- **Responsive settings stay in CSS variables.** Cards, skeletons, masonry and the slider all read them, so JavaScript needs no breakpoints. See "Responsive settings" in [docs/architecture.md](docs/architecture.md).

## Documentation

| Document | For |
| --- | --- |
| [docs/index.html](docs/index.html) | Feature tour, settings, filters and troubleshooting |
| [docs/installation.md](docs/installation.md) | Installing and packaging |
| [docs/development.md](docs/development.md) | Daily development and adding settings |
| [docs/architecture.md](docs/architecture.md) | Design decisions and limits |
| [docs/screenshots/](docs/screenshots/) | 17 full-resolution captures |

Screenshots come from the component demo with sample content. They show what visitors see; the Elementor editor panels are not pictured.
