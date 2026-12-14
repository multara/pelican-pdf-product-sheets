<?php
/**
 * Autoload the private production namespaces, including the parser's legacy aliases.
 *
 * @package Pelican
 */

require_once __DIR__ . '/composer/ClassLoader.php';

$pelican_loader = new PelicanPdfVendor\Composer\Autoload\ClassLoader();
$pelican_loader->addPsr4( 'Pelican\\', dirname( __DIR__ ) . '/src' );
$pelican_loader->addPsr4( 'PelicanPdfVendor\\Dompdf\\', __DIR__ . '/dompdf/dompdf/src' );
$pelican_loader->addPsr4( 'PelicanPdfVendor\\FontLib\\', __DIR__ . '/dompdf/php-font-lib/src/FontLib' );
$pelican_loader->addPsr4( 'PelicanPdfVendor\\Svg\\', __DIR__ . '/dompdf/php-svg-lib/src/Svg' );
$pelican_loader->addPsr4( 'PelicanPdfVendor\\Masterminds\\', __DIR__ . '/masterminds/html5/src' );
$pelican_loader->addPsr4( 'PelicanPdfVendor\\Sabberworm\\CSS\\', __DIR__ . '/sabberworm/php-css-parser/src' );
$pelican_loader->addClassMap( array( 'PelicanPdfVendor\\Dompdf\\Cpdf' => __DIR__ . '/dompdf/dompdf/lib/Cpdf.php' ) );
$pelican_loader->register( true );

require_once __DIR__ . '/sabberworm/php-css-parser/src/Rule/Rule.php';
require_once __DIR__ . '/sabberworm/php-css-parser/src/RuleSet/RuleContainer.php';
