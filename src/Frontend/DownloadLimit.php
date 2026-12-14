<?php
namespace Pelican\Frontend;

use Pelican\Core\Input;

final class DownloadLimit {
	public const WINDOW      = 60;
	private const PER_CLIENT = 20;
	private const PER_SITE   = 60;

	/** Returns 200 for an admitted request, 429 for quota exhaustion or 503 for unavailable storage. */
	public function admit( string $address ): int {
		$secret    = wp_salt( 'auth' );
		$directory = $this->directory( $secret );
		$file      = null !== $directory ? $this->open( $directory . '/quota' ) : false;
		if ( false === $file ) {
			return 503;
		}

		try {
			if ( ! flock( $file, LOCK_EX | LOCK_NB ) ) {
				return 503;
			}

			$now   = intdiv( time(), self::WINDOW );
			$state = json_decode( (string) stream_get_contents( $file, 8192 ), true );
			if ( ( $state['window'] ?? null ) !== $now ) {
				$state = array(
					'window'  => $now,
					'total'   => 0,
					'clients' => array(),
				);
			}

			$ip     = filter_var( $address, FILTER_VALIDATE_IP ) ? inet_pton( $address ) : '';
			$client = hash_hmac( 'sha256', (string) $ip, $secret );
			$count  = $state['clients'][ $client ] ?? 0;
			if ( $count >= self::PER_CLIENT || $state['total'] >= self::PER_SITE ) {
				return 429;
			}

			++$state['total'];
			$state['clients'][ $client ] = $count + 1;

			$json = wp_json_encode( $state );
			rewind( $file );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Update while holding the quota lock.
			return is_string( $json ) && ftruncate( $file, 0 ) && strlen( $json ) === fwrite( $file, $json ) && fflush( $file ) ? 200 : 503;
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the handle releases its lock.
			fclose( $file );
		}
	}

	/** @return resource|false A render slot held until the caller closes it. */
	public function acquire_slot() {
		$directory = $this->directory( wp_salt( 'auth' ) );
		if ( null === $directory ) {
			return false;
		}
		for ( $slot = 0; $slot < 2; ++$slot ) {
			$file = $this->open( $directory . '/render-' . $slot );
			if ( false !== $file ) {
				if ( flock( $file, LOCK_EX | LOCK_NB ) ) {
					return $file;
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the handle releases its lock.
				fclose( $file );
			}
		}
		return false;
	}

	private function directory( string $secret ): ?string {
		$site = hash_hmac( 'sha256', ABSPATH . ':' . get_current_blog_id(), $secret );
		$temp = realpath( sys_get_temp_dir() );
		if ( false === $temp ) {
			return null;
		}
		foreach ( array( realpath( ABSPATH ), Input::document_root() ) as $root ) {
			if ( false !== $root && str_starts_with( $temp . '/', rtrim( $root, '/' ) . '/' ) ) {
				return null;
			}
		}
		$directory = $temp . '/pelican-download-' . $site;
		// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions -- Create private local lock storage.
		@mkdir( $directory, 0700 );
		$mode = @fileperms( $directory );
		return ! is_link( $directory ) && is_dir( $directory ) && false !== $mode && 0 === ( $mode & 0077 ) ? $directory : null;
		// phpcs:enable
	}

	/** @return resource|false */
	private function open( string $path ) {
		if ( is_link( $path ) || ( file_exists( $path ) && ! is_file( $path ) ) ) {
			return false;
		}
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions -- Locking requires a file handle.
		return @fopen( $path, 'c+' );
	}
}
