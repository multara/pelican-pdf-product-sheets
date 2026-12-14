# Pelican Lite 1.0.0 release audit

Audit date 2026-12-13. This report covers plugin-owned PHP, JavaScript, CSS, block metadata, templates, documentation, tests and build scripts. It also covers the locked dependency inventory, licenses and installed runtime files. Tests used disposable WordPress installations and synthetic catalog and account data.

## Implemented functionality

The Classic template generates individual A4 and US Letter product sheets locally. It supports discoverable simple and parent variable products, field visibility, public branding, and a signed administration preview. Storefront links can be placed automatically, with a dynamic block, or with a shortcode. Variable sheets use parent data and omit variation prices.

## Security and performance

| Area | Review and fixes |
| --- | --- |
| Product access | The common eligibility gate requires a publicly viewable, published, password-free supported product. It honors catalog exclusions, the store's out-of-stock policy and a denial from WooCommerce's visibility hook. Public downloads and links honor Coming Soon mode. Administrative preview additionally checks WooCommerce management, product edit permission and a nonce bound to the product, template and disposition. |
| CSRF and requests | Settings writes use the WordPress Settings API and the WooCommerce management capability. Reset requires POST, that capability, the action nonce and explicit confirmation. The two PDF actions accept GET, validate inputs and return private, no-store responses. The block uses WordPress's authenticated core renderer in the editor. The plugin registers no custom REST or AJAX endpoints. |
| SQL and rendering | Product and settings access use WordPress and WooCommerce APIs. No plugin-owned raw SQL was found. Reviewed HTML and attribute escaping, JavaScript data insertion, controlled CSS presets, and the print markup allowlist. Printed descriptions and add-on fragments are limited to basic tags and absolute HTTP(S) links. |
| File access and SSRF | Image data comes from canonical local upload paths, with MIME-by-content and GD verification. The attachment and its parent are checked before exposing images in PDFs or saved-branding previews. Nonpublic attachments, invalid upload roots and orphaned parent references are excluded. The renderer denies file and remote resource protocols and disables inline PHP and PDF JavaScript. |
| PDF resource abuse | Kept byte, pixel, markup, depth, page and output limits. Added two nonblocking per-site render slots per host for downloads and previews. Public downloads also have per-IP and per-site minute quotas. Render slots are released on exit. Temp render files are removed on normal return and handled exceptions. |
| Avoidable work | Disabled description, price and attribute fields skip their corresponding preparation. Global attribute term queries are limited to 30 names and the admin picker is limited to 30 products. Raster decoding releases buffers once resampling no longer needs them. The Classic stylesheet is loaded at PDF request time. Automatic placement checks product context before fetching settings. Storefront templates only render links. An occupied render pool returned 503 for a PDF and left the product page available. |
| Dependencies | Packagist returned no advisory for the five locked production dependencies. PHP-Scoper isolates the shipped PDF libraries. The build removes unused Adobe AFM assets and carries the LGPL, MIT, DejaVu, ICC and GPL notices applicable to the production bundle. |

The audit found no runtime telemetry, license gating, external PDF service, remote executable loading, promotional screens or persistent promotional notices. Notices are limited to dependency or initialization failures and settings feedback. The release includes readable plugin and vendor code, a locked runtime dependency graph and a companion archive with the source build scripts. [WordPress.org Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/)

## Verified results

| Check | Result |
| --- | --- |
| Standalone PHP suite | Nine tests passed on PHP 8.1.2, 8.2.4, 8.3.21 and 8.4.7 at a 128 MiB memory limit. Covered input, option migration, registry contracts, Classic rendering, Unicode fonts and JPEG embedding, and scratch cleanup after exceeding the page limit. |
| Scoped production smoke test | Nine tests passed on PHP 8.1.2 with the original and scoped dependency graphs loaded together. |
| WordPress HTTP integration | WordPress 7.0 with PHP 8.1.2, WordPress 7.1.5 with PHP 8.2.4, and WordPress 7.2 with PHP 8.3.21 and 8.4.7 passed with WooCommerce 11.3.2 and MariaDB 10.4.28 on the local PHP development web server at 192 MiB. Used the installed ZIP, Twenty Twenty-One and Twenty Twenty-Three. |
| Admin and storefront | Passed section-specific asset checks, settings save and validation, permission checks, preview access and disposition, reset confirmation, automatic placements, block and shortcode output, editor block rendering, guest and customer download access, and rejected ineligible products. PDFs for inline preview, the admin download and the public Classic download matched after normalizing PDF timestamps and the generated identifier. |
| PDF content and size | PDFKit opened the outputs and verified A4 and Letter geometry, product URL annotations, EUR, USD and JPY currency signs, Cyrillic content, all 30 public attribute rows, and no blank pages in the long fixture. The long fixture rendered 10 A4 and 12 Letter pages. Missing, oversized and nonpublic images were omitted. |
| Lifecycle | WordPress 7.2 accepted the ZIP on a clean site, rejected activation without WooCommerce, left the feature inactive when WooCommerce was removed from the active list, preserved settings across deactivation and reactivation, and read legacy settings after replacing a prior development build with the candidate ZIP. Default uninstall kept settings. Opt-in uninstall removed the plugin option while retaining products and media. |
| Tooling | PHP lint, WordPress-Extra PHPCS, Node syntax checks, shell syntax, Composer validation, PHP 8.1 platform requirements and WordPress translation extraction passed. WordPress Plugin Check 2.2.0 reported no findings with static and runtime checks enabled on the installed candidate on WordPress 7.0, 7.1.5 and 7.2. [Plugin Check](https://wordpress.org/plugins/plugin-check/) |

## Remaining limits and release checks

- Route concurrency and rate counters are local to a host and temp directory. A horizontally scaled site should enforce a shared edge quota. On shared-IP networks, public users can share a client's quota.
- A hard kill or host crash can leave a mode-0700 render directory in system temporary storage. The host's temporary-file policy should clear abandoned render directories. Pelican renders in memory, without maintaining a PDF cache.
- The public PDF uses the store's price basis and currency. It does not calculate personalized pricing or selected-variation sheets. Membership, role-based catalog access and other visibility extensions need their own staging checks.
- Full multisite lifecycle and network activation, Apache and PHP-FPM hosting, restrictive `open_basedir`, offloaded media services, distributed throttling, PHP 8.5, broad third-party theme compatibility and complex-script PDF layout were not verified.
- Final staging should check the Media Library picker and PDF iframe in target browsers, run a keyboard and screen-reader pass, and visually inspect long and branded PDFs with the target site's data. Confirm the WordPress.org account, assigned slug, listing screenshots and source availability before submission. No submission or publishing was performed.
