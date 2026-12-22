# Changelog

## 1.0.2

- Store download counters as private JSON with an unpredictable filename and remove the previous quota file on first successful update.
- Keep temporary PDF render files in protected WordPress uploads storage.

## 1.0.1

- Store rate limits and render locks in protected per-site WordPress uploads storage and remove them on uninstall.
- Respect the site’s PHP error display settings when serving PDFs.

## 1.0.0

- Introduced local Classic PDF product sheets for eligible simple and parent variable WooCommerce products.
- Added A4 and US Letter paper, configurable margins, product fields, branding and administration preview.
- Added automatic download link placement, a dynamic block and the `[pelican_pdf]` shortcode.
- Added product visibility checks, verified local raster inputs, private scratch storage and bounded PDF rendering.
- Packaged private PDF dependencies and their license notices for installation without Composer.
