# Development and packaging

Use the plugin source directory or the companion source archive. PHP, Composer, Node (for script syntax checks), WordPress Coding Standards for PHPCS, and Zip are development tools. Pelican ships plain JavaScript and CSS with no frontend compilation.

```sh
composer install
composer validate --strict
composer check-platform-reqs --no-dev
composer audit --locked --no-dev
composer test
phpcs
node --check blocks/download/editor.js
node --check assets/js/admin.js
```

Run the packaged HTTP fixtures on a disposable WordPress installation with WooCommerce, Twenty Twenty-One and Twenty Twenty-Three. Set `PELICAN_PHASE2_FIXTURE` to `true` in the test configuration, enable permalinks and serve the installation over HTTP.

```sh
php tests/woocommerce-fixtures.php /path/to/test-site /path/to/pdf-output
php tests/admin-workflows.php /path/to/test-site /path/to/pdf-output/preview.pdf
php tests/storefront-workflows.php /path/to/test-site
wp --path=/path/to/test-site plugin check pelican-pdf-product-sheets \
  --require=/path/to/test-site/wp-content/plugins/plugin-check/cli.php --format=strict-json
```

Build with Composer 2.8.9, PHP-Scoper 0.19.0, a PHP 8.4 build interpreter and a PHP 8.1 test interpreter. The PHP-Scoper PHAR SHA-256 is `4260a0fb3e66a5367ecf49e8a40addd5bd79e4717d554a293211e00768649844`. [PHP-Scoper release](https://github.com/humbug/php-scoper/releases/tag/0.19.0)

```sh
PHP_SCOPER=/path/to/php-scoper.phar BUILD_PHP=/path/to/php-8.4 \
  TEST_PHP=/path/to/php-8.1 SOURCE_ZIP=output/pelican-pdf-product-sheets-source.zip \
  sh tools/package.sh
```

The script installs the locked production packages, removes unused Adobe font metrics, scopes the PDF libraries, installs the private autoloader and runs a smoke test with both the original and scoped graphs loaded. It normalizes archive timestamps and entry order. The patcher and production autoloader are in `tools/`. Exact unmodified dependency sources are listed in `composer.lock`.

The installation archive contains the scoped runtime source and legal notices. The companion source archive supplies the unscoped Pelican sources, build scripts and test runners. Reproduce the build from that archive with a fresh Composer vendor directory. Provide the source archive or a verified public source URL with the directory submission.

See [PDF engine](PDF-ENGINE.md) for resource limits and [test report](TEST-REPORT.md) for current results.
