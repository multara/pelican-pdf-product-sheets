# Storefront integration

Under **WooCommerce → Product Sheets → General**, enable automatic placement, choose before or after the purchase form or before the product details, and set the default label. Classic templates need WooCommerce’s product summary hooks. Native single-product block templates need the corresponding WooCommerce Add to Cart Form, Add to Cart with Options, or Product Details block. If your template omits the placement anchor, add the download block or shortcode directly. Manual placements work with automatic placement disabled.

Use **Pelican PDF Download** in the block editor. The block uses the current product from its context or an explicit product ID from the inspector. The inspector also accepts a label and the toolbar sets left, center or right alignment. The editor displays a server-rendered preview when the product can be resolved. In a template without a concrete product in the preview context, the editor shows a placeholder until a product is specified or the template renders on a product page.

```text
[pelican_pdf]
[pelican_pdf product_id="123"]
[pelican_pdf product_id="123" label="Download product sheet"]
```

Links use the theme’s button classes. Pelican registers an editor script and loads no storefront script or stylesheet. The existing `[pelican_download]` spelling continues to work.

## Block source and packaging

The block metadata is in `blocks/download/block.json`. The readable `blocks/download/editor.js` uses the editor’s bundled WordPress packages and is served as written. No npm install, transpilation, or asset generation is needed. Run `node --check blocks/download/editor.js` to check its syntax. The standard plugin release script packages the entire `blocks` directory.

## Downloads

Published simple and parent variable products qualify when catalog-visible and publicly viewable. WooCommerce’s Coming Soon setting also closes public downloads. Parent variable sheets use parent information and omit variation pricing. Download links address a product ID on the store’s own endpoint. Successful public responses are attachments with private no-store caching. Administrative inline and attachment previews require WooCommerce management capability, permission to edit the product, and the matching nonce.

The download limiter allows up to 20 generation requests per client IP and 60 per store in a one-minute window. Quota counters are stored as private JSON in the plugin’s protected WordPress uploads directory. Reverse proxies should supply the trusted client address as `REMOTE_ADDR` at the web-server layer. On multi-node stores, enforce any shared quotas at the edge. Pelican returns HTTP 429 when a quota is exhausted and 503 when the local quota store is unavailable. Rendering also has image, markup, page and output limits, plus an elapsed-time check during PDF layout.

## Integration fixture

Use an isolated WooCommerce site served over HTTP with `PELICAN_PHASE2_FIXTURE` enabled and the Twenty Twenty-One and Twenty Twenty-Three themes installed. The fixture creates products and a page, changes the active theme and Pelican settings, tests all three positions in both themes, and checks authenticated server-side block previews and HTTP download behavior.

```sh
php tests/storefront-workflows.php /path/to/fixture-wordpress
```
