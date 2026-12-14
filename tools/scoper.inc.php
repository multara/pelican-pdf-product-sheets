<?php
/**
 * Build-time namespace isolation for the locked PDF dependencies.
 */

return array(
	'prefix'                  => 'PelicanPdfVendor',
	'exclude-namespaces'      => array( 'Pelican' ),
	'expose-global-constants' => false,
	'expose-global-classes'   => false,
	'expose-global-functions' => false,
	'patchers'                => array(
		static function ( string $file, string $prefix, string $contents ): string {
			if ( str_contains( $file, '/dompdf/dompdf/src/' ) ) {
				$contents = str_replace(
					array( '$_dompdf_', '$_DOMPDF_DEBUG_TYPES' ),
					array( '$_pelican_dompdf_', '$_PELICAN_DOMPDF_DEBUG_TYPES' ),
					$contents
				);
			}
			// These locked libraries construct class names from runtime strings.
			if ( str_ends_with( $file, '/dompdf/dompdf/src/Frame/Factory.php' ) ) {
				return str_replace(
					array( '"Dompdf\\', "'\\\\Dompdf\\\\" ),
					array( '"' . $prefix . '\\\\Dompdf\\', "'\\\\" . $prefix . '\\\\Dompdf\\\\' ),
					$contents
				);
			}
			if ( str_ends_with( $file, '/php-font-lib/src/FontLib/TrueType/File.php' ) || str_ends_with( $file, '/php-font-lib/src/FontLib/Font.php' ) ) {
				$contents = str_replace( '"FontLib\\\\', '"' . $prefix . '\\\\FontLib\\\\', $contents );
				foreach ( array( 'TrueType', 'OpenType', 'WOFF', 'EOT' ) as $relative_namespace ) {
					$contents = str_replace( '"' . $prefix . '\\\\' . $relative_namespace . '\\\\', '"' . $relative_namespace . '\\\\', $contents );
				}
				return str_replace( 'return $class_parts[1];', 'return $class_parts[count($class_parts) - 2];', $contents );
			}
			return $contents;
		},
	),
);
