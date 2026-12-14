<?php
namespace Pelican\Core;

use Pelican\Security\RasterImage;

final class Settings {
	public const OPTION     = 'pelican_pdf_product_sheets_settings';
	public const VERSION    = 1;
	public const MIN_MARGIN = 18;
	public const MAX_MARGIN = 90;

	public const POSITIONS = array(
		'before-cart' => array( 'woocommerce_single_product_summary', 25 ),
		'after-cart'  => array( 'woocommerce_single_product_summary', 35 ),
		'before-tabs' => array( 'woocommerce_after_single_product_summary', 5 ),
	);

	public const PDF_FIELDS = array(
		'image'       => array( 'image_attachment_id' => 0 ),
		'sku'         => array( 'sku' => '' ),
		'price'       => array(
			'price'         => '',
			'regular_price' => '',
		),
		'description' => array(
			'description_html'       => '',
			'short_description_html' => '',
		),
		'attributes'  => array( 'attributes' => array() ),
		'dimensions'  => array( 'dimensions' => '' ),
		'weight'      => array( 'weight' => '' ),
		'url'         => array( 'url' => '' ),
	);

	public const TEXT_LIMITS = array(
		'button_label'  => 100,
		'company_name'  => 120,
		'website'       => 250,
		'contact_email' => 254,
		'phone'         => 60,
		'address'       => 400,
		'footer'        => 500,
		'contact'       => 600,
	);

	public static function defaults(): array {
		return array(
			'version'             => self::VERSION,
			'paper'               => 'a4',
			'margin_vertical'     => 38,
			'margin_horizontal'   => 44,
			'logo_id'             => 0,
			'automatic'           => true,
			'position'            => 'after-cart',
			'fields'              => array_fill_keys( array_keys( self::PDF_FIELDS ), true ),
			'remove_on_uninstall' => false,
		) + array_fill_keys( array_keys( self::TEXT_LIMITS ), '' );
	}

	public function get(): array {
		$stored = get_option( self::OPTION, array() );
		return $this->normalize( is_array( $stored ) ? self::migrate( $stored ) : array() );
	}

	public static function migrate( array $settings ): array {
		// Version 0 used the same field names without an explicit schema version.
		if ( ! isset( $settings['version'] ) || 0 === $settings['version'] ) {
			$settings['version'] = self::VERSION;
		}
		return $settings;
	}

	public function save_input( mixed $input ): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? self::migrate( $stored ) : array();
		if ( ! is_array( $input ) || ( $stored['version'] ?? self::VERSION ) > self::VERSION ) {
			add_settings_error( self::OPTION, 'pelican_settings_version', __( 'Pelican could not save these settings.', 'pelican-pdf-product-sheets' ) );
			return $stored;
		}

		$error = $this->validation_error( $input );
		if ( '' !== $error ) {
			add_settings_error( self::OPTION, 'pelican_invalid_settings', $error );
			return $stored;
		}

		$values           = $input + $stored;
		$stored_fields    = is_array( $stored['fields'] ?? null ) ? $stored['fields'] : array();
		$values['fields'] = ( $input['fields'] ?? array() ) + $stored_fields;
		return $this->normalize( $values ) + $stored;
	}

	public function reset(): bool {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		if ( ( $stored['version'] ?? self::VERSION ) > self::VERSION ) {
			return false;
		}
		$defaults = self::defaults() + $stored;
		return $defaults === $stored || update_option( self::OPTION, $defaults );
	}

	private function validation_error( array $input ): string {
		foreach ( self::TEXT_LIMITS as $key => $limit ) {
			if ( array_key_exists( $key, $input ) && ( ! is_string( $input[ $key ] ) || mb_strlen( $input[ $key ], 'UTF-8' ) > $limit ) ) {
				return __( 'A text field is invalid or exceeds its character limit. Your previous settings were kept.', 'pelican-pdf-product-sheets' );
			}
		}

		$website = trim( $input['website'] ?? '' );
		if ( '' !== $website && '' === self::website( $website ) ) {
			return __( 'Enter a complete website address beginning with https:// or http://.', 'pelican-pdf-product-sheets' );
		}
		$email = trim( $input['contact_email'] ?? '' );
		if ( '' !== $email && ! is_email( $email ) ) {
			return __( 'Enter a valid contact email address.', 'pelican-pdf-product-sheets' );
		}
		$phone = trim( $input['phone'] ?? '' );
		if ( '' !== $phone && ! self::valid_phone( $phone ) ) {
			return __( 'Enter a phone number using digits and standard dialing punctuation.', 'pelican-pdf-product-sheets' );
		}

		if ( array_key_exists( 'logo_id', $input ) ) {
			$id = Input::id( $input['logo_id'] );
			if ( ( 0 === $id && ! in_array( $input['logo_id'], array( '', 0, '0' ), true ) ) ||
				( $id > 0 && ( ! RasterImage::is_public_attachment( $id ) || ! in_array( get_post_mime_type( $id ), array( 'image/jpeg', 'image/png' ), true ) ) ) ) {
				return __( 'Choose a public JPEG or PNG logo from the Media Library, or remove the current logo.', 'pelican-pdf-product-sheets' );
			}
		}

		$choices = array(
			'paper'               => array( 'a4', 'letter' ),
			'position'            => array_keys( self::POSITIONS ),
			'automatic'           => array( true, false, 0, 1, '0', '1' ),
			'remove_on_uninstall' => array( true, false, 0, 1, '0', '1' ),
		);
		foreach ( $choices as $key => $allowed ) {
			if ( array_key_exists( $key, $input ) && ! in_array( $input[ $key ], $allowed, true ) ) {
				return __( 'Select one of the supported settings options.', 'pelican-pdf-product-sheets' );
			}
		}

		foreach ( array( 'margin_vertical', 'margin_horizontal' ) as $key ) {
			if ( array_key_exists( $key, $input ) && 0 === self::margin( $input[ $key ], 0 ) ) {
				return __( 'Enter whole-number margins from 18 to 90 points.', 'pelican-pdf-product-sheets' );
			}
		}

		if ( array_key_exists( 'fields', $input ) ) {
			if ( ! is_array( $input['fields'] ) || array_diff_key( $input['fields'], self::PDF_FIELDS ) ) {
				return __( 'Choose only the available PDF fields.', 'pelican-pdf-product-sheets' );
			}
			foreach ( $input['fields'] as $value ) {
				if ( ! in_array( $value, $choices['automatic'], true ) ) {
					return __( 'Choose only the available PDF fields.', 'pelican-pdf-product-sheets' );
				}
			}
		}
		return '';
	}

	private function normalize( array $input ): array {
		$defaults = self::defaults();
		$values   = $input + $defaults;
		$fields   = is_array( $values['fields'] ) ? $values['fields'] : array();
		$settings = array(
			'version'             => self::VERSION,
			'paper'               => in_array( $values['paper'], array( 'a4', 'letter' ), true ) ? $values['paper'] : $defaults['paper'],
			'margin_vertical'     => self::margin( $values['margin_vertical'], $defaults['margin_vertical'] ),
			'margin_horizontal'   => self::margin( $values['margin_horizontal'], $defaults['margin_horizontal'] ),
			'logo_id'             => Input::id( $values['logo_id'] ),
			'automatic'           => self::enabled( $values['automatic'] ),
			'position'            => is_string( $values['position'] ) && isset( self::POSITIONS[ $values['position'] ] ) ? $values['position'] : $defaults['position'],
			'fields'              => array_map( self::enabled( ... ), array_intersect_key( $fields, self::PDF_FIELDS ) + $defaults['fields'] ),
			'remove_on_uninstall' => self::enabled( $values['remove_on_uninstall'] ),
		);
		foreach ( self::TEXT_LIMITS as $key => $limit ) {
			$text             = is_string( $values[ $key ] ) ? mb_substr( $values[ $key ], 0, $limit, 'UTF-8' ) : '';
			$settings[ $key ] = match ( $key ) {
				'address', 'contact', 'footer' => sanitize_textarea_field( $text ),
				'website' => self::website( $text ),
				'contact_email' => is_email( trim( $text ) ) ? sanitize_email( trim( $text ) ) : '',
				'phone' => self::valid_phone( trim( $text ) ) ? trim( $text ) : '',
				default => sanitize_text_field( $text ),
			};
		}
		return $settings;
	}

	private static function enabled( mixed $value ): bool {
		return in_array( $value, array( true, 1, '1' ), true );
	}

	private static function website( string $value ): string {
		$parts = wp_parse_url( trim( $value ) );
		if ( empty( $parts['host'] ) || isset( $parts['user'] ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) ) {
			return '';
		}
		return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
	}

	private static function valid_phone( string $value ): bool {
		return '' === $value || 1 === preg_match( '/\A(?=[^\r\n]*\d)[+0-9(). \/#-]+(?: *(?:x|ext\.?) *\d+)?\z/i', $value );
	}

	private static function margin( mixed $value, int $fallback ): int {
		$margin = Input::id( $value );
		return $margin >= self::MIN_MARGIN && $margin <= self::MAX_MARGIN ? $margin : $fallback;
	}
}
