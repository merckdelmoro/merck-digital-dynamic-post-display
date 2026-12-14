# Development

| Command | Purpose |
| --- | --- |
| `npm run dev` | Component demo with a fake backend at http://localhost:5180. No WordPress needed. |
| `npm run watch` | Rebuilds `frontend.js` and `frontend.css` on change, for work inside WordPress. |
| `npm run build` | Production build into `assets/build/`, with source maps and manifests. |
| `npm run preview` | Builds the demo and serves the result. |
| `npm run package` | Builds, then creates the installable ZIP in `dist/`. Includes `src/` and the build files. |
| `npm run plugin-zip` | Builds, then creates `merck-digital-dynamic-post-display.zip` in the plugin folder with only the files WordPress runs, from the `INCLUDE` list in `tools/plugin-zip.mjs`. |
| `npm test` | Unit tests for the helper functions and per-device settings. |

`watch` empties `assets/build/` and does not rebuild `slider.js`. Run `npm run build` after changing `PostSlider.jsx`.

The demo accepts `?delay=2000` (slow network), `?fail=1` (each request fails once) and `?broken=1` (some images fail). Resize the window to see its last widget change layout, page size and elements per device.

## Where things are

- `src/`: React and SCSS source. `assets/build/` is generated; never edit it. It is kept in Git so a clone works in WordPress without a build: run `npm run build` and commit the result with every change to `src/`.
- `assets/editor/query-control.js`: editor script, loaded as is.
- `includes/Elementor/Widgets/`: widget, split into content and style controls.
- `dev/`: the demo. It is not part of the ZIP.

React comes from WordPress at runtime. The npm copies of React only serve the demo.

## Adding a setting

1. Add the control in `ContentControls.php` or `StyleControls.php`. Prefer CSS variables for visual and responsive settings: the skeleton then follows automatically.
2. If it affects the query, add it to `query_config()` and `Sanitizer::config()`.
3. If React needs it, add it to `$config` in `DynamicPostDisplay::render()`. For a value per device, also give the control `css_setting()` selectors and read the variable in `src/utils/responsive.js`.

## Filters

| Filter | Arguments | Purpose |
| --- | --- | --- |
| `mddpd_post_types` | `$types` | Selectable post types (slug => label). |
| `mddpd_query_args` | `$args, $config` | WP_Query arguments. |
| `mddpd_post_data` | `$data, $post, $config` | Data sent for each card. |
| `mddpd_can_view_post` | `$visible, $post` | Popup access, for example for membership plugins. |
| `mddpd_allow_protected_meta` | `false, $key` | Permit a custom field key that starts with an underscore. |
| `mddpd_query_cache_ttl` | `$seconds` | Cache lifetime for visitors. |

Card results for visitors are cached and shared. Filters on `mddpd_query_args` and `mddpd_post_data` must not depend on the individual visitor.
