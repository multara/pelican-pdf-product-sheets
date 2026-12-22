<?php
namespace Pelican\Frontend;

use Pelican\Core\RuntimeStorage;

final class DownloadLimit {
	public const WINDOW      = 60;
	private const PER_CLIENT = 20;
	private const PER_SITE   = 60;
	private const LEGACY     = 'quota.php';

	/** Returns 200 for an admitted request, 429 for quota exhaustion or 503 for unavailable storage. */
	public function admit( string $address ): int {
		$secret    = wp_salt( 'auth' );
		$directory = RuntimeStorage::directory();
		$file      = null !== $directory ? $this->open( $directory . '/' . self::quota_name( $secret ) ) : false;
		if ( false === $file ) {
			return 503;
		}

		try {
			if ( ! flock( $file, LOCK_EX | LOCK_NB ) ) {
				return 503;
			}

			$now     = intdiv( time(), self::WINDOW );
			$content = stream_get_contents( $file, 8192 );
			if ( false === $content ) {
				return 503;
			}
			$state = json_decode( $content, true );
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
			if ( ! is_string( $json ) || ! rewind( $file ) ) {
				return 503;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Update while holding the quota lock.
			if ( strlen( $json ) !== fwrite( $file, $json ) || ! ftruncate( $file, strlen( $json ) ) || ! fflush( $file ) ) {
				return 503;
			}

			$legacy = RuntimeStorage::path( true );
			if ( null !== $legacy && ! is_link( $legacy ) && is_file( $legacy . '/' . self::LEGACY ) ) {
				wp_delete_file( $legacy . '/' . self::LEGACY );
			}
			return 200;
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the handle releases its lock.
			fclose( $file );
		}
	}

	/** @return resource|false A render slot held until the caller closes it. */
	public function acquire_slot() {
		$directory = RuntimeStorage::directory();
		if ( null === $directory ) {
			return false;
		}
		for ( $slot = 0; $slot < 2; ++$slot ) {
			$file = $this->open( $directory . '/' . self::render_name( $slot ) );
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

	private static function quota_name( string $secret ): string {
		$site = get_current_blog_id();
		return 'quota-' . $site . '-' . hash_hmac( 'sha256', 'pelican-download-quota:' . $site, $secret ) . '.json';
	}

	private static function render_name( int $slot ): string {
		return 'render-' . get_current_blog_id() . '-' . $slot;
	}

	/** Remove only this site's known runtime files during uninstall. */
	public static function uninstall(): void {
		$directory = RuntimeStorage::path();
		if ( null !== $directory && ! is_link( $directory ) && is_dir( $directory ) ) {
			$names   = array( self::render_name( 0 ), self::render_name( 1 ) );
			$pattern = '/^quota-' . get_current_blog_id() . '-[a-f0-9]{64}\.json$/D';
			$entries = scandir( $directory );
			foreach ( is_array( $entries ) ? $entries : array() as $name ) {
				if ( preg_match( $pattern, $name ) ) {
					$names[] = $name;
				}
			}
			foreach ( $names as $name ) {
				wp_delete_file( $directory . '/' . $name );
			}
			$remaining = scandir( $directory );
			if ( is_array( $remaining ) && ! array_diff( $remaining, array_merge( array( '.', '..' ), array_keys( RuntimeStorage::PROTECTION ) ) ) ) {
				self::remove_files( $directory, array_keys( RuntimeStorage::PROTECTION ) );
			}
		}

		$legacy = RuntimeStorage::path( true );
		if ( null !== $legacy && ! is_link( $legacy ) && is_dir( $legacy ) ) {
			self::remove_files( $legacy, array_merge( array( self::LEGACY, 'render-0', 'render-1' ), array_keys( RuntimeStorage::PROTECTION ) ) );
		}
	}

	private static function remove_files( string $directory, array $names ): void {
		foreach ( $names as $name ) {
			wp_delete_file( $directory . '/' . $name );
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Leave the directory in place if it contains other files.
		@rmdir( $directory );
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
