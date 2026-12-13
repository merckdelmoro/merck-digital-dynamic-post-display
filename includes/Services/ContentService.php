<?php
/**
 * Produces excerpts, trimmed content and full popup content.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Services;

use MerckDigital\DynamicPostDisplay\Helpers\Utils;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class ContentService {

	public function __construct( private readonly ElementorRenderService $elementor ) {}

	public function excerpt( WP_Post $post, int $words ): string {
		$source = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
		return $this->trim( $source, $words );
	}

	public function trimmed_content( WP_Post $post, int $words ): string {
		return $this->trim( $post->post_content, $words );
	}

	/** Reads stored text only: running the_content for every card would be slow. */
	private function trim( string $source, int $words ): string {
		if ( $words < 1 ) {
			return '';
		}
		$text = strip_shortcodes( excerpt_remove_blocks( $source ) );
		// Keeps words apart when blocks follow each other without whitespace.
		$text = preg_replace( '#</(?:p|div|li|h[1-6]|blockquote|td)>|<br\s*/?>#i', '$0 ', $text ) ?? $text;
		return Utils::plain( wp_trim_words( $text, $words, '…' ) );
	}

	/**
	 * Renders the full post with its assets.
	 *
	 * @return array{html:string,styles:string,scripts:string,isElementor:bool}
	 */
	public function render( WP_Post $post ): array {
		$is_elementor = $this->elementor->is_built_with_elementor( $post->ID );

		$rendered = $this->elementor->with_assets(
			$post,
			fn(): string => $is_elementor
				? $this->elementor->render( $post->ID )
				: (string) apply_filters( 'the_content', $post->post_content ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		);

		return $rendered + array( 'isElementor' => $is_elementor );
	}
}
