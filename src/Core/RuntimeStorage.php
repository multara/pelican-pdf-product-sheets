<?php
namespace Pelican\Core;

final class RuntimeStorage {
	public const PROTECTION = array(
		'.htaccess'  => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
		'web.config' => '<configuration><system.webServer><security><authorization><clear/><add accessType="Deny" users="*"/></authorization></security></system.webServer></configuration>',
		'index.html' => '',
	);

	public static function path( bool $legacy = false ): ?string {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return null;
		}

		$slug = 'pelican-pdf-product-sheets';
		return trailingslashit( $uploads['basedir'] ) . ( $legacy ? $slug . '-' . get_current_blog_id() : $slug );
	}

	public static function directory(): ?string {
		$directory = self::path();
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
}
