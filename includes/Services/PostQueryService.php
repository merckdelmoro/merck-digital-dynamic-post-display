<?php
/**
 * Runs the widget query and shapes posts for the frontend.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Services;

use MerckDigital\DynamicPostDisplay\Helpers\Utils;
use WP_Post;
use WP_Query;
use WP_Term;

defined( 'ABSPATH' ) || exit;

final class PostQueryService {

	public function __construct( private readonly ContentService $content ) {}

	/**
	 * Fetches one page of posts.
	 *
	 * @param array $config Output of Sanitizer::config().
	 * @param int   $page   1-based page number.
	 * @return array{posts:array,total:int,pages:int,page:int}
	 */
	public function get_page( array $config, int $page ): array {
		$page    = max( 1, $page );
		$skipped = ( $page - 1 ) * $config['perPage'];
		$size    = $config['limit'] ? min( $config['perPage'], $config['limit'] - $skipped ) : $config['perPage'];

		if ( $size < 1 ) {
			return array(
				'posts' => array(),
				'total' => 0,
				'pages' => 0,
				'page'  => $page,
			);
		}

		$query = new WP_Query( $this->query_args( $config, $size, $config['offset'] + $skipped ) );
		$total = max( 0, (int) $query->found_posts - $config['offset'] );
		$total = $config['limit'] ? min( $total, $config['limit'] ) : $total;

		if ( in_array( 'image', $config['elements'], true ) ) {
			update_post_thumbnail_cache( $query );
		}

		return array(
			'posts' => array_map( fn( WP_Post $post ): array => $this->format( $post, $config ), $query->posts ),
			'total' => $total,
			'pages' => (int) ceil( $total / $config['perPage'] ),
			'page'  => $page,
		);
	}

	private function query_args( array $config, int $size, int $offset ): array {
		$args = array(
			'post_type'           => $config['postType'],
			'post_status'         => 'publish',
			'posts_per_page'      => $size,
			'offset'              => $offset,
			'orderby'             => 'rand' === $config['orderby']
				? 'RAND(' . $config['seed'] . ')'
				// The ID tiebreak keeps pages stable when values are equal.
				: array(
					$config['orderby'] => $config['order'],
					'ID'               => $config['order'],
				),
			'ignore_sticky_posts' => true,
		);

		if ( $config['includeIds'] ) {
			// WP_Query ignores post__not_in when post__in is set.
			$allowed          = array_diff( $config['includeIds'], $config['excludeIds'] );
			$args['post__in'] = $allowed ? $allowed : array( 0 );
		} elseif ( $config['excludeIds'] ) {
			$args['post__not_in'] = $config['excludeIds']; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- short list chosen by the editor.
		}
		if ( $config['authors'] ) {
			$args['author__in'] = $config['authors'];
		}
		if ( '' !== $config['search'] ) {
			$args['s'] = $config['search'];
		}

		$tax_query = $this->tax_query( $config );
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		/** Filters the WP_Query arguments. */
		return (array) apply_filters( 'mddpd_query_args', $args, $config );
	}

	private function tax_query( array $config ): array {
		$include = $this->term_clauses( $config['termsInclude'], 'IN' );
		$clauses = $this->term_clauses( $config['termsExclude'], 'NOT IN' );

		if ( $include ) {
			$clauses[] = array( 'relation' => $config['termsRelation'] ) + $include;
		} elseif ( $config['termsInclude'] ) {
			// Every selected term was deleted: show nothing rather than everything.
			$clauses[] = array(
				'taxonomy' => 'category',
				'terms'    => array( 0 ),
			);
		}

		if ( 'product' === $config['postType'] && taxonomy_exists( 'product_visibility' ) ) {
			$clauses[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'exclude-from-catalog' ),
				'operator' => 'NOT IN',
			);
		}

		return $clauses ? array( 'relation' => 'AND' ) + $clauses : array();
	}

	private function term_clauses( array $term_ids, string $operator ): array {
		$groups = array();
		foreach ( $term_ids as $term_id ) {
			$term = get_term( $term_id );
			if ( $term instanceof WP_Term ) {
				$groups[ $term->taxonomy ][] = $term->term_id;
			}
		}

		$clauses = array();
		foreach ( $groups as $taxonomy => $ids ) {
			$clauses[] = array(
				'taxonomy' => $taxonomy,
				'terms'    => $ids,
				'operator' => $operator,
			);
		}
		return $clauses;
	}

	private function format( WP_Post $post, array $config ): array {
		$shows     = static fn( string $element ): bool => in_array( $element, $config['elements'], true );
		$protected = '' !== $post->post_password;
		$format    = $config['dateFormat'] ? $config['dateFormat'] : get_option( 'date_format' );

		$data = array(
			'id'    => $post->ID,
			'title' => Utils::plain( get_the_title( $post ) ),
			'url'   => get_permalink( $post ),
		);

		if ( $shows( 'image' ) ) {
			$data['image'] = $this->image( $post, $config['imageSize'] );
		}
		if ( $shows( 'excerpt' ) && ! $protected ) {
			$data['excerpt'] = $this->content->excerpt( $post, $config['excerptLength'] );
		}
		if ( $shows( 'content' ) && ! $protected ) {
			$data['content'] = $this->content->trimmed_content( $post, $config['contentLength'] );
		}
		if ( $shows( 'date' ) ) {
			$data['date'] = array(
				'label' => get_the_date( $format, $post ),
				'iso'   => get_the_date( 'c', $post ),
			);
		}
		if ( $shows( 'modified' ) ) {
			$data['modified'] = array(
				'label' => get_the_modified_date( $format, $post ),
				'iso'   => get_the_modified_date( 'c', $post ),
			);
		}
		if ( $shows( 'author' ) ) {
			$data['author'] = get_the_author_meta( 'display_name', (int) $post->post_author );
		}
		if ( $shows( 'categories' ) ) {
			$data['categories'] = $this->terms( $post, true );
		}
		if ( $shows( 'tags' ) ) {
			$data['tags'] = $this->terms( $post, false );
		}
		if ( $shows( 'custom_fields' ) && ! $protected ) {
			$data['fields'] = $this->fields( $post, $config['customFields'] );
		}

		/** Filters the data of a single post sent to the browser. */
		return (array) apply_filters( 'mddpd_post_data', $data, $post, $config );
	}

	private function image( WP_Post $post, string $size ): ?array {
		$id  = (int) get_post_thumbnail_id( $post );
		$src = $id ? wp_get_attachment_image_src( $id, $size ) : false;
		if ( ! $src ) {
			return null;
		}
		return array(
			'src'    => $src[0],
			'width'  => $src[1],
			'height' => $src[2],
			'srcset' => (string) wp_get_attachment_image_srcset( $id, $size ),
			'alt'    => Utils::plain( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
		);
	}

	/** Hierarchical taxonomies act as categories, flat ones as tags, for every post type. */
	private function terms( WP_Post $post, bool $hierarchical ): array {
		$result = array();
		foreach ( Utils::taxonomies( $post->post_type ) as $taxonomy ) {
			if ( 'post_format' === $taxonomy || is_taxonomy_hierarchical( $taxonomy ) !== $hierarchical ) {
				continue;
			}
			$terms = get_the_terms( $post, $taxonomy );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$link     = get_term_link( $term );
				$result[] = array(
					'id'   => $term->term_id,
					'name' => Utils::plain( $term->name ),
					'url'  => is_wp_error( $link ) ? '' : $link,
				);
			}
		}
		return $result;
	}

	private function fields( WP_Post $post, array $fields ): array {
		$result = array();
		foreach ( $fields as $field ) {
			$value = get_post_meta( $post->ID, $field['key'], true );
			if ( is_array( $value ) ) {
				$value = implode( ', ', array_filter( $value, 'is_scalar' ) );
			}
			$value = is_scalar( $value ) ? Utils::plain( (string) $value ) : '';
			if ( '' !== $value ) {
				$result[] = array(
					'key'   => $field['key'],
					'label' => $field['label'],
					'value' => $value,
				);
			}
		}
		return $result;
	}
}
