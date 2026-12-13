<?php
/**
 * AJAX endpoint for the post list.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Ajax;

use MerckDigital\DynamicPostDisplay\Helpers\Sanitizer;
use MerckDigital\DynamicPostDisplay\Helpers\Utils;
use MerckDigital\DynamicPostDisplay\Services\PostQueryService;
use MerckDigital\DynamicPostDisplay\Services\QueryCache;

defined( 'ABSPATH' ) || exit;

final class PostQueryHandler {

	public function __construct(
		private readonly PostQueryService $posts,
		private readonly QueryCache $cache
	) {}

	public function register(): void {
		add_action( 'wp_ajax_dynamic_post_get_posts', array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_dynamic_post_get_posts', array( $this, 'handle' ) );
	}

	public function handle(): void {
		NonceHandler::require_valid();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
		$token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$page  = isset( $_POST['page'] ) && is_scalar( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
		$size  = isset( $_POST['per_page'] ) && is_scalar( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : 0;
		// phpcs:enable
		$config = Utils::verify( $token );

		if ( null === $config ) {
			NonceHandler::fail( 'invalid_request', __( 'Invalid request.', 'merck-digital-dynamic-post-display' ), 400 );
		}

		$config = Sanitizer::config( $config );
		// Only sizes from the signed token are accepted, so visitors cannot request larger pages.
		if ( in_array( $size, $config['perPageSizes'], true ) ) {
			$config['perPage'] = $size;
		}
		wp_send_json_success( $this->cache->remember( $config, $page, fn(): array => $this->posts->get_page( $config, $page ) ) );
	}
}
