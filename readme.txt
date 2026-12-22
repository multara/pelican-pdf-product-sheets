=== Pelican – PDF Product Sheets for WooCommerce ===
Contributors: multara
Tags: woocommerce, pdf, product sheet, printable, catalog
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.2
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Generate and download a printable PDF sheet for an individual WooCommerce product.

== Description ==

Pelican adds printable PDF product sheets to WooCommerce. Customers can download a sheet for a published, catalog-visible simple or parent variable product. Pelican generates the PDF on request on your WordPress server.

* Choose portrait A4 or US Letter, page margins and which product fields appear.
* Include the product image, SKU, descriptions, visible attributes, dimensions, weight and a link to the product.
* Show the store's catalog price for simple products, including zero prices and sale pricing where applicable.
* Add an optional store logo, contact details and custom footer to the included Classic template.
* Place a download link automatically on supported product templates or use the Pelican PDF Download block or the [pelican_pdf] shortcode.
* Preview or download a sample PDF using saved settings under WooCommerce > Product Sheets.

Pelican needs no external PDF service, account or API key. Company details entered under Branding can appear in publicly downloadable PDFs.

== Source code ==

The [public source repository](https://github.com/multara/pelican-pdf-product-sheets) includes the plugin source, build tools and instructions for reproducing the installation ZIP.

== Installation ==

1. Install and activate WooCommerce 11.3.2 or later.
2. Install Pelican using Plugins > Add New Plugin or upload the production ZIP using Upload Plugin, then activate it.
3. Open WooCommerce > Product Sheets. Use General for placement, paper size, margins and product fields, Branding for store details, and Templates to preview a product.
4. Open an eligible product page to check the download link. For manual placement, add the Pelican PDF Download block or the [pelican_pdf] shortcode.

PHP requires DOM, mbstring, iconv and GD with JPEG and PNG support. Pelican also needs writable WordPress uploads for download limits and temporary PDF rendering files.

== Frequently Asked Questions ==

= Which products can customers download? =

Pelican supports catalog-visible, published simple and parent variable products on a live storefront. Password-protected and hidden products are excluded. Products excluded by WooCommerce's out-of-stock setting are also excluded. A variable product sheet uses the parent's information and omits variation prices.

= How do I add a link to a different page or template? =

Set a product ID in the download block or use [pelican_pdf product_id="123" label="Download product sheet"]. The block and shortcode also support the current product context. Manual placement works with automatic placement disabled.

= What happens when an image is missing? =

The PDF omits unavailable images. Pelican supports readable local JPEG and PNG attachments. Offloaded-only images, unsupported formats and images exceeding the size or memory limits are omitted.

= Which currency appears? =

A simple product sheet uses the configured WooCommerce store currency and shop tax display settings. Pelican uses the same catalog pricing basis for guests and signed-in customers.

= Does Pelican send product or visitor data to a service? =

Pelican generates sheets on the WordPress server. To limit repeated downloads, it keeps a short-window request count and a keyed hash of the client IP in a protected subfolder of the site's WordPress uploads directory. A download in a new window replaces the previous counters. Pelican removes the quota files on uninstall.

= What happens to settings when I uninstall? =

Settings are retained by default. Select the removal option under General before deleting Pelican to clear its settings. Products and Media Library files are preserved.

== Screenshots ==

1. General settings for button placement, paper size, margins and visible product fields.
2. Branding settings for the store logo, public contact details and footer.
3. Templates screen with an inline Classic PDF preview and download controls.
4. An eligible WooCommerce product page with its PDF download link.

== Changelog ==

= 1.0.2 =
* Store download counters as private JSON and keep PDF render files in protected WordPress uploads storage.

= 1.0.1 =
* Moved download limits to protected WordPress uploads storage and added uninstall cleanup. PDF responses now respect WordPress debug settings.

= 1.0.0 =
* Initial release with local Classic A4 and US Letter PDFs for eligible WooCommerce products, configurable branding and content, an administration preview, and automatic, block and shortcode placement.
