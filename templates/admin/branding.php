<?php
/**
 * Branding settings screen.
 *
 * @package Pelican
 */

use Pelican\Core\Settings;
use Pelican\Security\RasterImage;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included in Administration::page() method scope.

$logo_url = RasterImage::is_public_attachment( $settings['logo_id'] ) ? wp_get_attachment_image_url( $settings['logo_id'], 'thumbnail' ) : false;
$details  = array(
	'company_name'  => array( __( 'Company name', 'pelican-pdf-product-sheets' ), 'text', 'organization' ),
	'website'       => array( __( 'Website', 'pelican-pdf-product-sheets' ), 'url', 'url' ),
	'contact_email' => array( __( 'Contact email', 'pelican-pdf-product-sheets' ), 'email', 'email' ),
	'phone'         => array( __( 'Phone number', 'pelican-pdf-product-sheets' ), 'tel', 'tel' ),
);
?>
<h2 class="pelican-section-title"><?php esc_html_e( 'Branding', 'pelican-pdf-product-sheets' ); ?></h2>
<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" class="pelican-stack">
	<?php settings_fields( self::BRANDING ); ?>

	<section class="pelican-card" aria-labelledby="pelican-logo-title">
		<h3 id="pelican-logo-title"><?php esc_html_e( 'Store logo', 'pelican-pdf-product-sheets' ); ?></h3>
		<div class="pelican-media">
			<div class="pelican-media-preview">
				<img id="pelican-logo-preview" 
				<?php
				if ( $logo_url ) :
					?>
					src="<?php echo esc_url( $logo_url ); ?>"
					<?php
else :
	?>
					hidden<?php endif; ?> alt="<?php esc_attr_e( 'Selected store logo', 'pelican-pdf-product-sheets' ); ?>">
				<span id="pelican-logo-placeholder" class="dashicons dashicons-format-image" <?php echo $logo_url ? 'hidden' : ''; ?> aria-hidden="true"></span>
			</div>
			<div>
				<p class="description"><?php esc_html_e( 'Choose a JPEG or PNG for the top of the product sheet.', 'pelican-pdf-product-sheets' ); ?></p>
				<?php if ( current_user_can( 'upload_files' ) ) : ?>
					<div class="pelican-actions pelican-media-actions">
						<button type="button" class="button" id="pelican-choose-logo" data-title="<?php esc_attr_e( 'Choose store logo', 'pelican-pdf-product-sheets' ); ?>" data-button="<?php esc_attr_e( 'Use this image', 'pelican-pdf-product-sheets' ); ?>" data-invalid="<?php esc_attr_e( 'Choose a JPEG or PNG image.', 'pelican-pdf-product-sheets' ); ?>" data-selected="<?php esc_attr_e( 'Logo selected. Save settings to apply it.', 'pelican-pdf-product-sheets' ); ?>" data-removed="<?php esc_attr_e( 'Logo removed. Save settings to apply the change.', 'pelican-pdf-product-sheets' ); ?>"><?php esc_html_e( 'Choose from Media Library', 'pelican-pdf-product-sheets' ); ?></button>
						<button type="button" class="button-link" id="pelican-remove-logo" <?php echo $settings['logo_id'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove logo', 'pelican-pdf-product-sheets' ); ?></button>
					</div>
				<?php endif; ?>
				<p id="pelican-logo-status" class="description" role="status"><?php echo esc_html( $settings['logo_id'] && ! $logo_url ? __( 'The selected logo is unavailable.', 'pelican-pdf-product-sheets' ) : '' ); ?></p>
				<details class="pelican-media-manual" <?php echo current_user_can( 'upload_files' ) ? '' : 'open'; ?>>
					<summary><?php esc_html_e( 'Enter an attachment ID', 'pelican-pdf-product-sheets' ); ?></summary>
					<div class="pelican-field">
						<label for="pelican-logo"><?php esc_html_e( 'Logo attachment ID', 'pelican-pdf-product-sheets' ); ?></label>
						<input id="pelican-logo" type="number" min="0" name="<?php echo esc_attr( $name ); ?>[logo_id]" value="<?php echo esc_attr( $settings['logo_id'] ? (string) $settings['logo_id'] : '' ); ?>">
					</div>
				</details>
			</div>
		</div>
	</section>

	<section class="pelican-card" aria-labelledby="pelican-company-title">
		<h3 id="pelican-company-title"><?php esc_html_e( 'Company details', 'pelican-pdf-product-sheets' ); ?></h3>
		<p class="description"><?php esc_html_e( 'These details are public on generated product sheets.', 'pelican-pdf-product-sheets' ); ?></p>
		<div class="pelican-grid">
			<?php foreach ( $details as $key => list( $label, $input_type, $autocomplete ) ) : ?>
				<div class="pelican-field">
					<label for="pelican-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
					<input id="pelican-<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $input_type ); ?>" maxlength="<?php echo esc_attr( (string) Settings::TEXT_LIMITS[ $key ] ); ?>" autocomplete="<?php echo esc_attr( $autocomplete ); ?>" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $settings[ $key ] ); ?>" 
					<?php
					if ( 'company_name' === $key ) :
						?>
						placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"
						<?php
elseif ( 'website' === $key ) :
	?>
						placeholder="https://example.com"<?php endif; ?>>
				</div>
			<?php endforeach; ?>
			<div class="pelican-field pelican-full">
				<label for="pelican-address"><?php esc_html_e( 'Company address', 'pelican-pdf-product-sheets' ); ?></label>
				<textarea id="pelican-address" rows="3" maxlength="400" autocomplete="street-address" name="<?php echo esc_attr( $name ); ?>[address]"><?php echo esc_textarea( $settings['address'] ); ?></textarea>
			</div>
			<?php if ( '' !== $settings['contact'] ) : ?>
				<div class="pelican-field pelican-full">
					<label for="pelican-contact"><?php esc_html_e( 'Additional contact lines', 'pelican-pdf-product-sheets' ); ?></label>
					<textarea id="pelican-contact" rows="3" maxlength="600" name="<?php echo esc_attr( $name ); ?>[contact]"><?php echo esc_textarea( $settings['contact'] ); ?></textarea>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="pelican-card" aria-labelledby="pelican-footer-title">
		<h3 id="pelican-footer-title"><?php esc_html_e( 'PDF footer', 'pelican-pdf-product-sheets' ); ?></h3>
		<div class="pelican-field">
			<label for="pelican-footer"><?php esc_html_e( 'Footer text', 'pelican-pdf-product-sheets' ); ?></label>
			<textarea id="pelican-footer" rows="3" maxlength="500" aria-describedby="pelican-footer-help" name="<?php echo esc_attr( $name ); ?>[footer]"><?php echo esc_textarea( $settings['footer'] ); ?></textarea>
			<p id="pelican-footer-help" class="description"><?php esc_html_e( 'Optional text at the end of the product sheet.', 'pelican-pdf-product-sheets' ); ?></p>
		</div>
	</section>

	<div class="pelican-actions">
		<?php submit_button( __( 'Save settings', 'pelican-pdf-product-sheets' ), 'primary', 'submit', false ); ?>
	</div>
</form>
