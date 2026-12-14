<?php
namespace Pelican\Security;

final class RasterImage {
	public static function is_public_attachment( int $id ): bool {
		$attachment = $id > 0 ? get_post( $id ) : null;
		if ( ! $attachment || 'attachment' !== $attachment->post_type || ! in_array( $attachment->post_status, array( 'publish', 'inherit' ), true ) || '' !== $attachment->post_password ) {
			return false;
		}
		if ( ! $attachment->post_parent ) {
			return true;
		}
		$parent = get_post( $attachment->post_parent );
		return $parent && 'publish' === $parent->post_status && '' === $parent->post_password && is_post_publicly_viewable( $parent );
	}

	/** @return array{source: string, width: int, height: int}|null */
	public function render_data( int $id ): ?array {
		if ( ! self::is_public_attachment( $id ) ) {
			return null;
		}
		$uploads = wp_get_upload_dir();
		$file    = get_attached_file( $id, true );
		$root    = empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ? realpath( $uploads['basedir'] ) : false;
		$path    = is_string( $file ) ? realpath( $file ) : false;
		if ( false === $root || false === $path || ! str_starts_with( $path, rtrim( $root, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR ) || ! is_file( $path ) || ! is_readable( $path ) ) {
			return null;
		}

		// Bound the read as well as the decoded pixel count. Corrupt files are optional.
		// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$bytes = @file_get_contents( $path, false, null, 0, 4 * 1024 * 1024 + 1 );
		if ( false === $bytes || strlen( $bytes ) > 4 * 1024 * 1024 ) {
			return null;
		}
		$size = @getimagesizefromstring( $bytes );
		if ( false === $size || ! in_array( $size[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG ), true ) || $size[0] < 1 || $size[1] < 1 || $size[0] > 4000 || $size[1] > 4000 || $size[0] * $size[1] > 6000000 ) {
			return null;
		}
		$memory_limit = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
		// Allow for the truecolor buffer, normalized canvas and codec overhead.
		if ( $memory_limit > 0 && $memory_limit - memory_get_usage( true ) < $size[0] * $size[1] * 5 + 8 * MB_IN_BYTES ) {
			return null;
		}
		$image = @imagecreatefromstring( $bytes );
		// phpcs:enable
		unset( $bytes );
		if ( false === $image ) {
			return null;
		}
		$scale  = min( 1, 1000 / max( $size[0], $size[1] ) );
		$width  = max( 1, (int) round( $size[0] * $scale ) );
		$height = max( 1, (int) round( $size[1] * $scale ) );
		$canvas = imagecreatetruecolor( $width, $height );
		if ( false === $canvas ) {
			return null;
		}
		imagefill( $canvas, 0, 0, imagecolorallocate( $canvas, 255, 255, 255 ) );
		imagecopyresampled( $canvas, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1] );

		unset( $image );
		ob_start();
		try {
			if ( ! imagejpeg( $canvas, null, 82 ) || ! ob_get_length() ) {
				return null;
			}
			return array(
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Embed newly encoded raster bytes in a data URI.
				'source' => 'data:image/jpeg;base64,' . base64_encode( (string) ob_get_contents() ),
				'width'  => $width,
				'height' => $height,
			);
		} finally {
			ob_end_clean();
		}
	}
}
