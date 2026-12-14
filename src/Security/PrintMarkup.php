<?php
namespace Pelican\Security;

use WP_HTML_Tag_Processor;

final class PrintMarkup {
	public static function sanitize( string $html ): string {
		$markup = wp_kses(
			$html,
			array(
				'a'          => array( 'href' => true ),
				'p'          => array(),
				'br'         => array(),
				'strong'     => array(),
				'b'          => array(),
				'i'          => array(),
				'em'         => array(),
				'ul'         => array(),
				'ol'         => array(),
				'li'         => array(),
				'dl'         => array(),
				'dt'         => array(),
				'dd'         => array(),
				'h2'         => array(),
				'h3'         => array(),
				'blockquote' => array(),
			),
			array( 'http', 'https' )
		);

		$tags = new WP_HTML_Tag_Processor( $markup );
		while ( $tags->next_tag( 'A' ) ) {
			$href = $tags->get_attribute( 'href' );
			if ( ! is_string( $href ) || ! in_array( wp_parse_url( $href, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) || ! wp_parse_url( $href, PHP_URL_HOST ) ) {
				$tags->remove_attribute( 'href' );
			}
		}
		return $tags->get_updated_html();
	}
}
