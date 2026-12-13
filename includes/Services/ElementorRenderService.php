<?php
/**
 * Renders Elementor documents outside their own page and collects the assets they need.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Services;

use Elementor\Plugin as ElementorPlugin;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class ElementorRenderService {

	public function is_built_with_elementor( int $post_id ): bool {
		$document = ElementorPlugin::$instance->documents->get( $post_id );
		return $document && $document->is_built_with_elementor();
	}

	/**
	 * Uses Elementor's own frontend renderer, including the document CSS.
	 *
	 * Not get_builder_content_for_display(): its recursion guard returns nothing when the
	 * post is also the current post, which with_assets() needs for dynamic tags.
	 */
	public function render( int $post_id ): string {
		return (string) ElementorPlugin::$instance->frontend->get_builder_content( $post_id, true );
	}

	/**
	 * Runs a renderer in the context of $post and returns its HTML plus newly enqueued assets.
	 *
	 * @return array{html:string,styles:string,scripts:string}
	 */
	public function with_assets( WP_Post $post, callable $renderer ): array {
		// admin-ajax.php never fires this, so themes and addons have not registered their assets.
		$this->capture( static fn() => do_action( 'wp_enqueue_scripts' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		// Whatever is queued site-wide is already on the host page: only report what rendering adds.
		$styles         = wp_styles();
		$scripts        = wp_scripts();
		$styles->queue  = array();
		$scripts->queue = array();

		$html = $this->in_post_context( $post, $renderer );

		return array(
			'html'    => $html,
			'styles'  => $this->capture( static fn() => $styles->do_items() ),
			'scripts' => $this->capture( static fn() => $scripts->do_items() ),
		);
	}

	/** Makes the post the queried object so dynamic tags and the loop resolve to it. */
	private function in_post_context( WP_Post $post, callable $renderer ): string {
		global $wp_query;

		$previous_query = $wp_query;
		$previous_post  = $GLOBALS['post'] ?? null;

		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
		$wp_query = new \WP_Query(
			array(
				'p'         => $post->ID,
				'post_type' => $post->post_type,
			)
		);

		$GLOBALS['post'] = $post;
		setup_postdata( $post );

		try {
			return (string) $renderer();
		} finally {
			$wp_query        = $previous_query;
			$GLOBALS['post'] = $previous_post;
			if ( $previous_post instanceof WP_Post ) {
				setup_postdata( $previous_post );
			}
		}
		// phpcs:enable
	}

	private function capture( callable $callback ): string {
		ob_start();
		$callback();
		return (string) ob_get_clean();
	}
}
