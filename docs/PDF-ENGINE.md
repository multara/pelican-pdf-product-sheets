# PDF generation

Pelican Lite uses Dompdf 3.1.6 through its internal PDF engine interface. The Classic template produces UTF-8 HTML with plain CSS, native tables and page breaks. Dompdf renders this layout in PHP with bundled DejaVu Sans fonts and no external service, browser binary or shell process. The adapter owns page geometry and scratch files. WooCommerce data mapping and template rendering are independent of the PDF library. [Dompdf 3.1.6 documentation](https://github.com/dompdf/dompdf/tree/v3.1.6)

## Store output

- Classic supports portrait A4 and US Letter. WooCommerce → Product Sheets exposes top/bottom and left/right margins from 18 to 90 pt. Existing settings retain the 38 pt vertical and 44 pt horizontal defaults.
- WooCommerce supplies the effective catalog price, regular price for active sales, display currency, base tax rates, shop tax display and tax rounding options. The PDF uses store settings and locale for consistent public output regardless of who downloads it.
- Classic shows the product image, SKU, short and full descriptions when distinct, visible local and taxonomy attributes, units, permalink, site name and optional store contact and logo. Empty values and unavailable images are omitted. Only eligible published simple and parent variable products can be downloaded or previewed.
- The response includes a Unicode product filename and an ASCII fallback. Successful responses use PDF content type and private, no-store caching. Downloads use attachment disposition and admin previews use inline disposition.

## Hosting and limits

- Requires PHP 8.1+, WooCommerce 11.3.2+, WordPress 7.0+, DOM, GD with JPEG/PNG, iconv and mbstring. PHP must have write access to the site's WordPress uploads directory. The installed plugin directory can be read-only.
- Templates have no file or network resource protocols. The only image resources supplied to the renderer are JPEG data URIs created from verified local attachments. Inline PHP and PDF JavaScript are disabled. Product and add-on fragments use an allowlist and links must be absolute HTTP(S).
- Images are accepted up to 4 MiB, 4,000 px on either side and six million pixels. GD normalizes them to JPEG, scales the longest side to 1,000 px and flattens transparency onto white. Classic preserves image proportions. An image is omitted if PHP has insufficient estimated decode headroom. Offloaded-only assets are omitted.
- The short and full descriptions are limited to 6,000 and 32,000 UTF-8 bytes, respectively. Classic displays up to 30 public attributes with up to 30 values per attribute. Renderer inputs are capped near 3 MiB and at 1,800 HTML elements and 48 ancestors per element. The adapter stops after 40 pages and the service rejects output larger than 10 MiB.
- Each site can hold two concurrent renders across processes that share uploads storage and support file locking. Public requests also have limits of 20 per client IP and 60 per site per fixed minute. Pelican stores counts and a keyed IP hash in a JSON file with a site-specific, unpredictable name in the protected `pelican-pdf-product-sheets` folder within WordPress uploads and overwrites them on the first admitted download of a later window. Uninstall removes the quota and lock files. The plugin makes no network requests for throttling. Hosts behind shared proxies should configure their trusted real-IP handling and apply edge limits if needed.
- Work files live in a unique mode-0700 directory per render under the plugin's uploads folder and are removed on return or exception. The PDF is returned in memory. An abrupt process termination can leave a render work directory under uploads.
- DejaVu Sans covers Cyrillic and Latin. Full CJK, color emoji and complex-script shaping are outside the verified font coverage. Dompdf cannot split a table row across pages and does not support flexbox or grid. Classic bounds attribute rows and uses normal document flow for long descriptions. Arbitrary HTML tables, embedded media and custom styling from product descriptions are outside Classic's supported formatting set. [Dompdf rendering limitations](https://github.com/dompdf/dompdf/tree/v3.1.6#limitations-known-issues)

## Dependencies and build

| Runtime package | Locked version | License in the distribution |
| --- | --- | --- |
| Dompdf | 3.1.6 | LGPL 2.1 |
| PHP FontLib | 1.0.2 | LGPL 2.1 or later |
| PHP SvgLib | 1.0.2 | LGPL 3.0 or later |
| Masterminds HTML5 | 2.13.0 | MIT |
| Sabberworm CSS Parser | 9.5.0 | MIT |

The ZIP retains package license files, the bundled ICC notice, and the [DejaVu font notice](DEJAVU-LICENSE.txt). Pelican uses the Composer ClassLoader under a scoped namespace with its MIT notice. [DejaVu licensing](https://dejavu-fonts.github.io/License.html)

Run the release build from a clean source checkout. PHP-Scoper prefixes the bundled packages and the build config handles runtime class names in the locked versions. The smoke test loads the original Composer dependency graph first, then renders with the isolated graph in the same process.

~~~sh
composer validate --strict
composer audit --locked --no-dev
PHP_SCOPER=/path/to/php-scoper.phar BUILD_PHP=/path/to/build-php \
  TEST_PHP=/path/to/php-8.1 tools/package.sh
~~~

Use [PHP-Scoper 0.19.0](https://github.com/humbug/php-scoper/releases/tag/0.19.0) with a PHP version supported by that tool. The tested PHAR SHA-256 is 4260a0fb3e66a5367ecf49e8a40addd5bd79e4717d554a293211e00768649844. The installable ZIP includes runtime dependencies and does not require Composer on the customer's site.

## Reproduce the fixture tests

Run Composer test from source. For end-to-end checks, use a disposable WordPress and WooCommerce installation served over HTTP, install the ZIP and define PELICAN_PHASE2_FIXTURE as true in that site's wp-config.php. Set the test web server's PHP memory limit to 192 MiB or higher, create an output directory and run:

~~~sh
php -d memory_limit=128M tests/woocommerce-fixtures.php /path/to/fixture-wordpress /path/to/output
~~~

The script writes synthetic products to the test database through WooCommerce CRUD, changes fixture pricing and PDF settings, and downloads sheets over HTTP. Use a fresh test site for release checks.

## Phase 2 engine baseline

- On PHP 8.1.2, 8.2.4 and 8.3.21, all seven PHP tests passed. The isolated package also passed the PHP 8.1.2 smoke test with the unscoped dependency graph loaded. Composer validated the lockfile and found no advisory for the locked production graph when checked.
- The installed ZIP passed HTTP fixture checks on local WordPress 7.2, WooCommerce 11.3.2 and PHP 8.1.2 with a 192 MiB PHP limit. The long fixture rendered 10 A4 pages and 11 Letter pages. It includes Ukrainian and Russian text, regular and sale prices with base tax and Euro formatting, 30 public attributes, a logo and a 2,500 × 1,600 image normalized to 1,000 × 640. The fixture PDFs preserve searchable Cyrillic text, embedded fonts, links and configured margins. A missing image, oversized image and attachment of an unpublished product were omitted. Hidden, draft, password-protected and excluded out-of-stock products returned 404.
- The long HTTP requests took about 0.53 seconds each and peaked at approximately 118–122 MiB of PHP-allocated memory, including WordPress and WooCommerce. At 128 MiB the heavy fixture could render with the product image omitted by the memory guard. Memory and latency vary by host and active plugins.
- The minimum WordPress 7.0 pair, shared hosting and restrictive open_basedir setups, multisite, browser-based settings interactions and broad script coverage were outside this fixture matrix. The checked ZIP is an installation artifact. WordPress.org Plugin Check and directory review are separate release steps.

## Phase 3 Classic layout checks

On the same isolated WordPress 7.2, WooCommerce 11.3.2 and PHP 8.1.2 installation, the retail and sparse fixtures each rendered on one A4 page. The long Cyrillic fixture rendered on 10 A4 and 12 Letter pages with all 30 specification rows, repeated column headers and a clickable product link. PDFKit checked every page for blank output and orphaned section headings, and representative pages were inspected visually. The fixtures use synthetic logo and product-image assets.

An independently registered fixture block rendered alongside built-in blocks through the same template registry and renderer. Its template overrode the store's paper size and margins and applied a shared alignment preset. See the [template schema and block settings](TEMPLATE-SCHEMA.md).
