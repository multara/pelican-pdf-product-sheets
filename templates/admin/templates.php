<?php
/**
 * Registered templates and PDF preview screen.
 *
 * @package Pelican
 */

use Pelican\Frontend\PdfResponse;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included in Administration::page() method scope.

$templates = $this->templates->labels();
$options   = $this->product_options();
list( $template, $custom_id, $product_id, $submitted, $product, $available ) = $this->preview_selection( $templates );
?>
<h2 class="pelican-section-title"><?php esc_html_e( 'Templates', 'pelican-pdf-product-sheets' ); ?></h2>
<div class="pelican-stack">
	<section class="pelican-card pelican-template-card" aria-labelledby="pelican-classic-title">
		<span class="pelican-template-icon dashicons dashicons-media-document" aria-hidden="true"></span>
		<div>
			<h3 id="pelican-classic-title"><?php echo esc_html( $templates['pelican/classic'] ); ?></h3>
			<p class="description"><?php esc_html_e( 'A portrait product sheet with a large image, product details and a specifications table.', 'pelican-pdf-product-sheets' ); ?></p>
		</div>
	</section>

	<section class="pelican-card" aria-labelledby="pelican-preview-title">
		<h3 id="pelican-preview-title"><?php esc_html_e( 'Preview a product sheet', 'pelican-pdf-product-sheets' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Generate a PDF for a published product using your saved settings.', 'pelican-pdf-product-sheets' ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get" class="pelican-preview-form">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
			<input type="hidden" name="section" value="templates">
			<div class="pelican-grid">
				<div class="pelican-field">
					<label for="pelican-template"><?php esc_html_e( 'Template', 'pelican-pdf-product-sheets' ); ?></label>
					<select id="pelican-template" name="template_id">
						<?php foreach ( $templates as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $template, $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="pelican-field">
					<label for="pelican-sample"><?php esc_html_e( 'Sample product', 'pelican-pdf-product-sheets' ); ?></label>
					<select id="pelican-sample" name="product_id">
						<option value=""><?php esc_html_e( 'Choose a recent product', 'pelican-pdf-product-sheets' ); ?></option>
						<?php foreach ( $options as $option_id => $label ) : ?>
							<option value="<?php echo esc_attr( (string) $option_id ); ?>" <?php selected( $product_id, $option_id ); ?>>
								<?php
								printf(
									/* translators: 1: Product name. 2: Product ID. */
									esc_html__( '%1$s (#%2$d)', 'pelican-pdf-product-sheets' ),
									esc_html( $label ),
									(int) $option_id
								);
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<?php if ( ! $options ) : ?>
						<p class="description"><?php esc_html_e( 'No eligible products in the recent list. Enter an existing product ID or publish a simple product in WooCommerce.', 'pelican-pdf-product-sheets' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<details class="pelican-media-manual" <?php echo $custom_id ? 'open' : ''; ?>>
				<summary><?php esc_html_e( 'Use a different product ID', 'pelican-pdf-product-sheets' ); ?></summary>
				<div class="pelican-field">
					<label for="pelican-custom-product"><?php esc_html_e( 'Product ID', 'pelican-pdf-product-sheets' ); ?></label>
					<input id="pelican-custom-product" type="number" min="1" name="custom_product" value="<?php echo esc_attr( $custom_id ? (string) $custom_id : '' ); ?>" aria-describedby="pelican-custom-help">
					<p id="pelican-custom-help" class="description"><?php esc_html_e( 'An entered ID takes priority over the recent product selection.', 'pelican-pdf-product-sheets' ); ?></p>
				</div>
			</details>
			<div class="pelican-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Generate preview', 'pelican-pdf-product-sheets' ); ?></button>
			</div>
		</form>
	</section>

	<?php if ( $product ) : ?>
		<?php $preview_url = PdfResponse::url( $product_id, true, $template ); ?>
		<section class="pelican-card pelican-preview" aria-labelledby="pelican-pdf-title">
			<div class="pelican-preview-heading">
				<div>
					<h3 id="pelican-pdf-title"><?php echo esc_html( $product->get_name() ); ?></h3>
					<p class="description"><?php echo esc_html( $templates[ $template ] ); ?></p>
				</div>
				<div class="pelican-actions">
					<a class="button" href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open PDF in a new tab', 'pelican-pdf-product-sheets' ); ?></a>
					<a class="button button-primary" href="<?php echo esc_url( PdfResponse::url( $product_id, true, $template, true ) ); ?>"><?php esc_html_e( 'Download PDF', 'pelican-pdf-product-sheets' ); ?></a>
				</div>
			</div>
			<div class="pelican-preview-body" data-pdf-url="<?php echo esc_url( $preview_url ); ?>" data-pdf-loading="<?php esc_attr_e( 'Generating the PDF…', 'pelican-pdf-product-sheets' ); ?>" data-pdf-ready="<?php esc_attr_e( 'PDF ready. If it does not display below, open it in a new tab.', 'pelican-pdf-product-sheets' ); ?>" data-pdf-error="<?php esc_attr_e( 'The preview could not load. Try opening the PDF in a new tab or generate the preview again.', 'pelican-pdf-product-sheets' ); ?>">
				<p class="description pelican-pdf-status" role="status"><?php esc_html_e( 'Open the PDF in a new tab to view it.', 'pelican-pdf-product-sheets' ); ?></p>
				<iframe class="pelican-pdf-frame" title="<?php esc_attr_e( 'Product sheet PDF preview', 'pelican-pdf-product-sheets' ); ?>" hidden></iframe>
			</div>
		</section>
	<?php elseif ( $submitted ) : ?>
		<div class="notice notice-error inline" role="alert"><p>
			<?php
			if ( ! $available ) {
				esc_html_e( 'That template is no longer available. Select a registered template and try again.', 'pelican-pdf-product-sheets' );
			} elseif ( $product_id ) {
				esc_html_e( 'This product is unavailable for preview. Choose a published simple or variable product you can edit.', 'pelican-pdf-product-sheets' );
			} else {
				esc_html_e( 'Choose a sample product or enter its product ID to generate a preview.', 'pelican-pdf-product-sheets' );
			}
			?>
		</p></div>
	<?php endif; ?>
</div>
