<?php
namespace Pelican\Frontend;

final class DownloadLimit {
	public const WINDOW       = 60;
	private const PER_CLIENT  = 20;
	private const PER_SITE    = 60;
	private const DATA_HEADER = "<?php exit; __halt_compiler();\n";
	private const QUOTA       = 'quota.php';
	private const PROTECTION  = array(
		'.htaccess'  => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
		'web.config' => '<configuration><system.webServer><security><authorization><clear/><add accessType="Deny" users="*"/></authorization></security></system.webServer></configuration>',
		'index.html' => '',
	);

	/** Returns 200 for an admitted request, 429 for quota exhaustion or 503 for unavailable storage. */
	public function admit( string $address ): int {
		$secret    = wp_salt( 'auth' );
		$directory = $this->directory();
		$file      = null !== $directory ? $this->open( $directory . '/' . self::QUOTA ) : false;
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
			$state = str_starts_with( $content, self::DATA_HEADER ) ? json_decode( substr( $content, strlen( self::DATA_HEADER ) ), true ) : null;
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
			$data = self::DATA_HEADER . $json;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Update while holding the quota lock.
			return strlen( $data ) === fwrite( $file, $data ) && ftruncate( $file, strlen( $data ) ) && fflush( $file ) ? 200 : 503;
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the handle releases its lock.
			fclose( $file );
		}
	}

	/** @return resource|false A render slot held until the caller closes it. */
	public function acquire_slot() {
		$directory = $this->directory();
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

	/** Remove only this site's known runtime files during uninstall. */
	public static function uninstall(): void {
		$directory = self::storage_path();
		if ( null === $directory || is_link( $directory ) || ! is_dir( $directory ) ) {
			return;
		}

		foreach ( array_merge( array( self::QUOTA, 'render-0', 'render-1' ), array_keys( self::PROTECTION ) ) as $name ) {
			wp_delete_file( $directory . '/' . $name );
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Leave the directory in place if it contains other files.
		@rmdir( $directory );
	}

	private static function storage_path(): ?string {
		$uploads = wp_upload_dir( null, false );
		if ( empty( $uploads['basedir'] ) ) {
			return null;
		}

		return trailingslashit( $uploads['basedir'] ) . 'pelican-pdf-product-sheets-' . get_current_blog_id();
	}

	private function directory(): ?string {
		$directory = self::storage_path();
		if ( null === $directory || is_link( $directory ) ) {
			return null;
		}

		if ( ! is_dir( $directory ) ) {
			if ( ! wp_mkdir_p( dirname( $directory ) ) ) {
				return null;
			}
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create with private permissions, including when downloads race to initialize storage.
			@mkdir( $directory, 0700 );
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- An unavailable directory must fail closed.
		$mode = @fileperms( $directory );
		if ( is_link( $directory ) || ! is_dir( $directory ) || false === $mode || 0 !== ( $mode & 0077 ) ) {
			return null;
		}

		foreach ( self::PROTECTION as $name => $content ) {
			$path = $directory . '/' . $name;
			if ( is_link( $path ) || ( file_exists( $path ) && ! is_file( $path ) ) ) {
				return null;
			}
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- These access rules must be created locally alongside the lock files.
			if ( ! is_file( $path ) && false === @file_put_contents( $path, $content, LOCK_EX ) ) {
				return null;
			}
		}

		return $directory;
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
