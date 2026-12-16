# User guide

Install the production ZIP on a WordPress site with active WooCommerce. Open **WooCommerce → Product Sheets**.

1. In **General**, set the placement, button label, paper size, margins and visible product fields.
2. In **Branding**, choose a public local JPEG or PNG logo and enter the company details and footer you want customers to see.
3. In **Templates**, choose a published product or enter its ID. Generate the preview, then open or download the PDF to check the result.
4. On an eligible product page, verify the link as a visitor. If your theme replaces the supported placement hooks, add a **Pelican PDF Download** block to the single-product template or use `[pelican_pdf]`. On another page, set the product ID in the block or use `[pelican_pdf product_id="123"]`.

Classic uses the store locale and currency. Parent variable sheets omit variation prices. Missing images are omitted. Descriptions support basic text formatting and links. The bundled fonts cover common Latin and Cyrillic text. Check your own scripts and symbols in preview.

If generation fails, confirm that the product is published, discoverable, password-free and eligible under the store's visibility settings. Check that GD supports JPEG and PNG and the host provides writable WordPress uploads and writable system temporary storage outside the web root. A busy download endpoint may ask visitors to retry.

Deactivation preserves settings. To remove settings on uninstall, enable **Remove settings on uninstall** in General before deleting the plugin. Pelican removes its quota and lock files on uninstall. Products and uploaded media remain in WordPress.
