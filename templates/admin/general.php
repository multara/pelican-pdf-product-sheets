<?php
/**
 * General settings screen.
 *
 * @package Pelican
 */

use Pelican\Core\Settings;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included in Administration::page() method scope.

$positions  = array(
	'before-cart' => __( 'Before Add to cart', 'pelican-pdf-product-sheets' ),
	'after-cart'  => __( 'After Add to cart', 'pelican-pdf-product-sheets' ),
	'before-tabs' => __( 'Before the product tabs', 'pelican-pdf-product-sheets' ),
);
$pdf_fields = array(
	'image'       => __( 'Product image', 'pelican-pdf-product-sheets' ),
	'sku'         => __( 'SKU', 'pelican-pdf-product-sheets' ),
	'price'       => __( 'Price', 'pelican-pdf-product-sheets' ),
	'description' => __( 'Description', 'pelican-pdf-product-sheets' ),
	'attributes'  => __( 'Public attributes', 'pelican-pdf-product-sheets' ),
	'dimensions'  => __( 'Dimensions', 'pelican-pdf-product-sheets' ),
	'weight'      => __( 'Weight', 'pelican-pdf-product-sheets' ),
	'url'         => __( 'Product link', 'pelican-pdf-product-sheets' ),
);
?>
<h2 class="pelican-section-title"><?php esc_html_e( 'General', 'pelican-pdf-product-sheets' ); ?></h2>
<?php $this->reset_notice(); ?>
<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" class="pelican-stack">
	<?php settings_fields( self::PAGE ); ?>

	<section class="pelican-card" aria-labelledby="pelican-placement-title">
		<h3 id="pelican-placement-title"><?php esc_html_e( 'Download button', 'pelican-pdf-product-sheets' ); ?></h3>
		<div class="pelican-check-row">
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[automatic]" value="0">
			<input id="pelican-automatic" type="checkbox" name="<?php echo esc_attr( $name ); ?>[automatic]" value="1" aria-describedby="pelican-automatic-help" <?php checked( $settings['automatic'] ); ?>>
			<div>
				<label for="pelican-automatic"><?php esc_html_e( 'Add the button automatically on product pages', 'pelican-pdf-product-sheets' ); ?></label>
				<p id="pelican-automatic-help" class="description"><?php esc_html_e( 'Uses WooCommerce product hooks. You can also place a block or shortcode manually.', 'pelican-pdf-product-sheets' ); ?></p>
			</div>
		</div>
		<div class="pelican-grid">
			<div class="pelican-field">
				<label for="pelican-button-label"><?php esc_html_e( 'Button label', 'pelican-pdf-product-sheets' ); ?></label>
				<input id="pelican-button-label" type="text" name="<?php echo esc_attr( $name ); ?>[button_label]" value="<?php echo esc_attr( $settings['button_label'] ); ?>" maxlength="100" placeholder="<?php esc_attr_e( 'Download product sheet (PDF)', 'pelican-pdf-product-sheets' ); ?>">
			</div>
			<div class="pelican-field">
				<label for="pelican-position"><?php esc_html_e( 'Automatic button position', 'pelican-pdf-product-sheets' ); ?></label>
				<select id="pelican-position" name="<?php echo esc_attr( $name ); ?>[position]">
					<?php foreach ( $positions as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['position'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
	</section>

	<section class="pelican-card" aria-labelledby="pelican-page-title">
		<h3 id="pelican-page-title"><?php esc_html_e( 'PDF layout', 'pelican-pdf-product-sheets' ); ?></h3>
		<div class="pelican-grid pelican-paper-grid">
			<div class="pelican-field">
				<label for="pelican-paper"><?php esc_html_e( 'Paper size', 'pelican-pdf-product-sheets' ); ?></label>
				<select id="pelican-paper" name="<?php echo esc_attr( $name ); ?>[paper]">
					<option value="a4" <?php selected( $settings['paper'], 'a4' ); ?>><?php esc_html_e( 'A4', 'pelican-pdf-product-sheets' ); ?></option>
					<option value="letter" <?php selected( $settings['paper'], 'letter' ); ?>><?php esc_html_e( 'US Letter', 'pelican-pdf-product-sheets' ); ?></option>
				</select>
			</div>
			<?php
			$margins = array(
				'margin_vertical'   => __( 'Top and bottom (pt)', 'pelican-pdf-product-sheets' ),
				'margin_horizontal' => __( 'Left and right (pt)', 'pelican-pdf-product-sheets' ),
			);
			foreach ( $margins as $key => $label ) :
				?>
				<div class="pelican-field">
					<label for="pelican-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
					<input id="pelican-<?php echo esc_attr( $key ); ?>" type="number" min="<?php echo esc_attr( (string) Settings::MIN_MARGIN ); ?>" max="<?php echo esc_attr( (string) Settings::MAX_MARGIN ); ?>" required name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $settings[ $key ] ); ?>">
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="pelican-card" aria-labelledby="pelican-fields-title">
		<h3 id="pelican-fields-title"><?php esc_html_e( 'Product fields', 'pelican-pdf-product-sheets' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Choose which fields appear in the PDF. The product title identifies every sheet.', 'pelican-pdf-product-sheets' ); ?></p>
		<fieldset class="pelican-field-choices" aria-labelledby="pelican-fields-title">
			<?php foreach ( $pdf_fields as $key => $label ) : ?>
				<label>
					<input type="hidden" name="<?php echo esc_attr( $name . '[fields][' . $key . ']' ); ?>" value="0">
					<input type="checkbox" name="<?php echo esc_attr( $name . '[fields][' . $key . ']' ); ?>" value="1" <?php checked( $settings['fields'][ $key ] ); ?>>
					<?php echo esc_html( $label ); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>
	</section>

	<details class="pelican-card pelican-details">
		<summary><?php esc_html_e( 'Uninstall behavior', 'pelican-pdf-product-sheets' ); ?></summary>
		<p>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[remove_on_uninstall]" value="0">
			<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[remove_on_uninstall]" value="1" <?php checked( $settings['remove_on_uninstall'] ); ?>> <?php esc_html_e( 'Delete Pelican settings when the plugin is uninstalled', 'pelican-pdf-product-sheets' ); ?></label>
		</p>
	</details>

	<?php do_settings_sections( self::PAGE ); ?>
	<div class="pelican-actions">
		<?php submit_button( __( 'Save settings', 'pelican-pdf-product-sheets' ), 'primary', 'submit', false ); ?>
	</div>
</form>

<details class="pelican-card pelican-details pelican-reset">
	<summary><?php esc_html_e( 'Restore defaults', 'pelican-pdf-product-sheets' ); ?></summary>
	<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<input type="hidden" name="action" value="<?php echo esc_attr( self::RESET ); ?>">
		<?php wp_nonce_field( self::RESET ); ?>
		<p><?php esc_html_e( 'This resets Pelican’s saved preferences and removes the logo and contact details from your PDFs.', 'pelican-pdf-product-sheets' ); ?></p>
		<p><label><input type="checkbox" required name="pelican_confirm_reset" value="1"> <?php esc_html_e( 'I confirm that I want to restore the default settings.', 'pelican-pdf-product-sheets' ); ?></label></p>
		<?php submit_button( __( 'Restore defaults', 'pelican-pdf-product-sheets' ), 'secondary', 'restore', false ); ?>
	</form>
</details>
