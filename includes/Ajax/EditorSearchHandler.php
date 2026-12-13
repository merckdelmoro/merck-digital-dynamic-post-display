<?php
/**
 * Searches posts, terms and authors for the editor's select controls.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Ajax;

use MerckDigital\DynamicPostDisplay\Helpers\Sanitizer;
use MerckDigital\DynamicPostDisplay\Helpers\Utils;

defined( 'ABSPATH' ) || exit;

final class EditorSearchHandler {

	public const ACTION = 'mddpd_editor_search';
	private const LIMIT = 30;

	public function register(): void {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
	}

	public function handle(): void {
		check_ajax_referer( self::ACTION, 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			NonceHandler::fail( 'forbidden', __( 'You are not allowed to do this.', 'merck-digital-dynamic-post-display' ), 403 );
		}

		$object    = isset( $_POST['object'] ) ? sanitize_key( wp_unslash( $_POST['object'] ) ) : '';
		$search    = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$post_type = isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : 'post';
		$ids       = isset( $_POST['ids'] ) ? Sanitizer::ids( wp_unslash( $_POST['ids'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast to integers.

		if ( ! isset( Utils::post_types()[ $post_type ] ) ) {
			wp_send_json_success( array() );
		}

		wp_send_json_success(
			match ( $object ) {
				'post'   => $this->posts( $search, $post_type, $ids ),
				'term'   => $this->terms( $search, $post_type, $ids ),
				'author' => $this->authors( $search, $ids ),
				'meta'   => $this->meta_keys( $search, $post_type ),
				default  => array(),
			}
		);
	}

	private function posts( string $search, string $post_type, array $ids ): array {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => $ids ? count( $ids ) : self::LIMIT,
				'post__in'       => $ids,
				's'              => $search,
				'orderby'        => $ids ? 'post__in' : 'date',
			)
		);
		return array_map( static fn( $post ): array => self::option( $post->ID, get_the_title( $post ) . ' (#' . $post->ID . ')' ), $posts );
	}

	private function terms( string $search, string $post_type, array $ids ): array {
		$taxonomies = Utils::taxonomies( $post_type );
		if ( ! $taxonomies ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomies,
				'hide_empty' => false,
				'number'     => $ids ? 0 : self::LIMIT,
				'include'    => $ids,
				'search'     => $search,
			)
		);
		return array_map(
			static fn( $term ): array => self::option( $term->term_id, get_taxonomy( $term->taxonomy )->labels->singular_name . ': ' . $term->name ),
			is_array( $terms ) ? $terms : array()
		);
	}

	private function authors( string $search, array $ids ): array {
		$args = array(
			'number'         => $ids ? -1 : self::LIMIT,
			'include'        => $ids,
			'search'         => '' !== $search ? '*' . $search . '*' : '',
			'search_columns' => array( 'display_name', 'user_login' ),
			'fields'         => array( 'ID', 'display_name' ),
		);
		if ( ! $ids ) {
			$args['capability'] = 'edit_posts';
		}
		return array_map( static fn( $user ): array => self::option( (int) $user->ID, $user->display_name ), get_users( $args ) );
	}

	/** Suggests public meta keys in use. Editors can also type a key that is not listed. */
	private function meta_keys( string $search, string $post_type ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- editor-only lookup with no core API.
		$keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_key FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE p.post_type = %s AND pm.meta_key NOT LIKE %s AND pm.meta_key LIKE %s
				ORDER BY pm.meta_key LIMIT %d",
				$post_type,
				$wpdb->esc_like( '_' ) . '%',
				'%' . $wpdb->esc_like( $search ) . '%',
				self::LIMIT
			)
		);
		return array_map( static fn( string $key ): array => self::option( $key, $key ), $keys );
	}

	private static function option( int|string $id, string $text ): array {
		return array(
			'id'   => $id,
			'text' => Utils::plain( $text ),
		);
	}
}
