<?php
/**
 * AJAX endpoint that returns the rendered content of one post.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Ajax;

use MerckDigital\DynamicPostDisplay\Helpers\Sanitizer;
use MerckDigital\DynamicPostDisplay\Helpers\Utils;
use MerckDigital\DynamicPostDisplay\Services\ContentService;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class PopupContentHandler {

	public function __construct( private readonly ContentService $content ) {}

	public function register(): void {
		add_action( 'wp_ajax_dynamic_post_get_content', array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_dynamic_post_get_content', array( $this, 'handle' ) );
	}

	public function handle(): void {
		NonceHandler::require_valid();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
		$token   = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		// phpcs:enable
		$config = Utils::verify( $token );

		if ( null === $config || ! $post_id ) {
			NonceHandler::fail( 'invalid_request', __( 'Invalid request.', 'merck-digital-dynamic-post-display' ), 400 );
		}

		$config = Sanitizer::config( $config );
		$post   = get_post( $post_id );

		// One answer for missing, hidden and wrong-type posts, so IDs cannot be probed.
		if ( ! $config['popup'] || ! $post instanceof WP_Post || $post->post_type !== $config['postType'] || ! $this->can_view( $post ) ) {
			NonceHandler::fail( 'not_found', __( 'This content is not available.', 'merck-digital-dynamic-post-display' ), 404 );
		}

		$data = array(
			'id'    => $post->ID,
			'title' => Utils::plain( get_the_title( $post ) ),
			'url'   => get_permalink( $post ),
		);

		if ( post_password_required( $post ) ) {
			wp_send_json_success(
				$data + array(
					'protected' => true,
					'cacheable' => false,
					'message'   => __( 'This content is password protected. Open the full page to enter the password.', 'merck-digital-dynamic-post-display' ),
				)
			);
		}

		$image = get_the_post_thumbnail_url( $post, 'large' );

		wp_send_json_success(
			$data + $this->content->render( $post ) + array(
				'protected' => false,
				'image'     => $image ? $image : '',
				// Signed-in users and unlocked posts may receive content others must not see.
				'cacheable' => ! is_user_logged_in() && '' === $post->post_password,
			)
		);
	}

	private function can_view( WP_Post $post ): bool {
		$visible = is_post_publicly_viewable( $post )
			|| ( 'private' === $post->post_status && is_post_type_viewable( $post->post_type ) && current_user_can( 'read_post', $post->ID ) );

		/** Filters access, e.g. for membership plugins. */
		return (bool) apply_filters( 'mddpd_can_view_post', $visible, $post );
	}
}
