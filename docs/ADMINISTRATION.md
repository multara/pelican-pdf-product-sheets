# Pelican Lite administration

Open WooCommerce → Product Sheets with an account that can manage WooCommerce.

- **General** controls automatic button placement, the displayed label, paper size, margins and optional PDF fields. Automatic placement uses standard WooCommerce product hooks. The shortcode and download block remain available when automatic placement is disabled.
- **Branding** accepts a JPEG or PNG Media Library attachment, company name, website, contact email, phone number, address and closing text. Saved legacy contact lines remain editable. An empty company name falls back to the public site name.
- **Templates** lists Classic and any valid templates registered by an add-on. Choose a recent eligible product or enter its ID, then generate a preview using saved settings. The preview and the download use separate signed links. Both require permission to edit the selected product.
- **Help** covers installation, manual placement, system versions and common PDF issues.

The Settings API checks the WooCommerce management capability and settings nonce. Invalid submissions leave the saved settings intact. Restore defaults is a separate signed POST action with an explicit confirmation checkbox. Visibility settings clear the corresponding values before the PDF context reaches template or add-on rendering.

## Workflow regression

On the disposable WooCommerce installation used for the PDF fixtures, run the following after generating the WooCommerce test products. This test changes settings and creates a subscriber in the fixture site.

~~~sh
php tests/admin-workflows.php /path/to/fixture-wordpress /tmp/pelican-admin-preview.pdf
~~~

It checks page-specific assets, valid and invalid Settings API posts, nonce and capability checks, signed inline preview and attachment responses, and confirmed reset. The PDF output is available for checking the saved branding and field visibility.
