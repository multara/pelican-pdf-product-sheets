<?php
/**
 * Help and compatibility screen.
 *
 * @package Pelican
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included in Administration::page() method scope.

$extensions = array( 'dom', 'gd', 'iconv', 'mbstring' );
$loaded     = array_filter( $extensions, 'extension_loaded' );
?>
<h2 class="pelican-section-title"><?php esc_html_e( 'Help', 'pelican-pdf-product-sheets' ); ?></h2>
<div class="pelican-stack">
	<section class="pelican-card" aria-labelledby="pelican-start-title">
		<h3 id="pelican-start-title"><?php esc_html_e( 'Getting started', 'pelican-pdf-product-sheets' ); ?></h3>
		<ol class="pelican-steps">
			<li><a href="<?php echo esc_url( $this->section_url( 'general' ) ); ?>"><?php esc_html_e( 'Choose where the download button appears and what the sheet includes.', 'pelican-pdf-product-sheets' ); ?></a></li>
			<li><a href="<?php echo esc_url( $this->section_url( 'branding' ) ); ?>"><?php esc_html_e( 'Add your company details and logo.', 'pelican-pdf-product-sheets' ); ?></a></li>
			<li><a href="<?php echo esc_url( $this->section_url( 'templates' ) ); ?>"><?php esc_html_e( 'Generate a PDF for a sample product.', 'pelican-pdf-product-sheets' ); ?></a></li>
		</ol>
		<a href="<?php echo esc_url( $this->url . 'readme.txt' ); ?>"><?php esc_html_e( 'Open the installation and usage guide', 'pelican-pdf-product-sheets' ); ?></a>
	</section>

	<section class="pelican-card" aria-labelledby="pelican-placement-help">
		<h3 id="pelican-placement-help"><?php esc_html_e( 'Place the button manually', 'pelican-pdf-product-sheets' ); ?></h3>
		<p><?php esc_html_e( 'In the block editor, add the Pelican PDF Download block. Use the current product on a product page, or enter a product ID to link from another page.', 'pelican-pdf-product-sheets' ); ?></p>
		<dl class="pelican-reference">
			<div><dt><?php esc_html_e( 'On a product page', 'pelican-pdf-product-sheets' ); ?></dt><dd><code>[pelican_pdf]</code></dd></div>
			<div><dt><?php esc_html_e( 'For a specific product', 'pelican-pdf-product-sheets' ); ?></dt><dd><code>[pelican_pdf product_id="123"]</code></dd></div>
			<div><dt><?php esc_html_e( 'With a custom label', 'pelican-pdf-product-sheets' ); ?></dt><dd><code>[pelican_pdf product_id="123" label="Download product sheet"]</code></dd></div>
		</dl>
	</section>

	<section class="pelican-card" aria-labelledby="pelican-system-title">
		<h3 id="pelican-system-title"><?php esc_html_e( 'System compatibility', 'pelican-pdf-product-sheets' ); ?></h3>
		<dl class="pelican-reference">
			<div><dt><?php esc_html_e( 'WordPress', 'pelican-pdf-product-sheets' ); ?></dt><dd><?php echo esc_html( get_bloginfo( 'version' ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'WooCommerce', 'pelican-pdf-product-sheets' ); ?></dt><dd><?php echo esc_html( WC_VERSION ); ?></dd></div>
			<div><dt><?php esc_html_e( 'PHP', 'pelican-pdf-product-sheets' ); ?></dt><dd><?php echo esc_html( PHP_VERSION ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Required PHP extensions loaded', 'pelican-pdf-product-sheets' ); ?></dt><dd><?php echo esc_html( implode( ', ', $loaded ) ); ?></dd></div>
		</dl>
	</section>

	<section class="pelican-card" aria-labelledby="pelican-troubleshoot-title">
		<h3 id="pelican-troubleshoot-title"><?php esc_html_e( 'Troubleshooting', 'pelican-pdf-product-sheets' ); ?></h3>
		<dl class="pelican-troubleshooting">
			<dt><?php esc_html_e( 'The download button is missing', 'pelican-pdf-product-sheets' ); ?></dt>
			<dd><?php esc_html_e( 'Check that the product is a published, catalog-visible simple or variable product. If your theme omits the relevant WooCommerce hook or product block, place the download block or shortcode manually.', 'pelican-pdf-product-sheets' ); ?></dd>
			<dt><?php esc_html_e( 'The inline PDF is blank', 'pelican-pdf-product-sheets' ); ?></dt>
			<dd><?php esc_html_e( 'Open the PDF in a new tab or download it. Some browsers disable embedded PDF viewers.', 'pelican-pdf-product-sheets' ); ?></dd>
			<dt><?php esc_html_e( 'A logo or product image is missing', 'pelican-pdf-product-sheets' ); ?></dt>
			<dd><?php esc_html_e( 'Use a local JPEG or PNG in the Media Library. Private, remote and oversized images are skipped.', 'pelican-pdf-product-sheets' ); ?></dd>
		</dl>
	</section>
</div>
