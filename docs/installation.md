# Installation

Requirements: WordPress 6.2+, PHP 8.1+, Elementor 3.20+. Building needs Node.js 20.19+.

## Build and package

```
git clone https://github.com/merckdelmoro/merck-digital-dynamic-post-display.git
cd merck-digital-dynamic-post-display
npm install
npm run package
```

This creates `dist/merck-digital-dynamic-post-display.zip`. Upload it under **Plugins > Add New > Upload Plugin**.

To work inside a WordPress site instead, clone the repository into `wp-content/plugins/`. The compiled files are included, so you only need `npm install` and `npm run build` after changing `src/`.
Do not upload `node_modules` to a live site.

## Use

1. Edit a page with Elementor and search for **Dynamic Post Display**.
2. Choose a post type and layout. The defaults show the six latest posts in a grid.

## Troubleshooting

| Problem | Cause |
| --- | --- |
| Notice about missing compiled assets | `assets/build/` is missing or incomplete. Run `npm install` and `npm run build`. |
| Widget is not listed | Elementor is inactive or older than 3.20. |
| Posts never load | A security plugin or firewall blocks `admin-ajax.php`. |
| A custom field is missing | It is empty, or its key starts with an underscore (private). See [development](development.md#filters). |
| New posts appear late for visitors | Results are cached for up to 5 minutes; saving a post clears them. A page or CDN cache is separate. |
