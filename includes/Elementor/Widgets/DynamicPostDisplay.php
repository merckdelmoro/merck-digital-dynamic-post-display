<?php
/**
 * The Dynamic Post Display widget.
 *
 * Prints a mount point with its configuration; React renders everything inside it.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Elementor\Widgets;

use MerckDigital\DynamicPostDisplay\Assets;
use MerckDigital\DynamicPostDisplay\Helpers\Sanitizer;
use MerckDigital\DynamicPostDisplay\Helpers\Utils;
use Elementor\Plugin as ElementorPlugin;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

final class DynamicPostDisplay extends Widget_Base {

	use ContentControls;
	use StyleControls;

	private const TITLE_TAGS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' );
	private const ELEMENTS   = array( 'image', 'title', 'excerpt', 'content', 'date', 'modified', 'author', 'categories', 'tags', 'custom_fields' );

	/** Responsive settings that the conditions of other settings depend on. */
	private const CONDITION_SETTINGS = array(
		'layout',
		'autoplay',
		'equal_height',
		'list_divider',
		'show_image',
		'show_title',
		'show_excerpt',
		'show_content',
		'show_date',
		'show_modified',
		'show_custom_fields',
		'show_button',
	);

	public function get_name() {
		return 'dynamic-post-display';
	}

	public function get_title() {
		return __( 'Dynamic Post Display', 'merck-digital-dynamic-post-display' );
	}

	public function get_icon() {
		return 'eicon-posts-grid';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'post', 'grid', 'masonry', 'list', 'slider', 'carousel', 'popup', 'query', 'loop', 'product' );
	}

	public function get_style_depends() {
		return array( Assets::FRONTEND );
	}

	/** The slider is only requested when used; the editor needs it to switch layouts live. */
	public function get_script_depends() {
		$elementor = ElementorPlugin::$instance;
		$editing   = $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode();

		return $editing || in_array( 'slider', $this->device_values( $this->get_settings(), 'layout' ), true )
			? array( Assets::SLIDER, Assets::FRONTEND )
			: array( Assets::FRONTEND );
	}

	public function has_widget_inner_wrapper(): bool {
		return ! ElementorPlugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/** Keeps Elementor's element cache from freezing the random seed. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Elementor only registers the desktop version of responsive controls here, so settings of other
	 * devices are missing until they are saved. Conditions read them and expect them to exist.
	 */
	protected function get_init_settings() {
		return parent::get_init_settings() + $this->condition_defaults();
	}

	/** Elementor limits these to registered controls, which drops the other devices again. */
	public function get_controls_settings() {
		return parent::get_controls_settings() + array_intersect_key( $this->get_settings(), $this->condition_defaults() );
	}

	private function condition_defaults(): array {
		$defaults = array();
		foreach ( self::CONDITION_SETTINGS as $id ) {
			foreach ( $this->device_suffixes() as $suffix ) {
				$defaults[ $id . $suffix ] = '';
			}
		}
		return $defaults;
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$on       = static fn( string $key ): bool => 'yes' === ( $settings[ $key ] ?? '' );
		$text     = static fn( string $key ): string => sanitize_text_field( (string) ( $settings[ $key ] ?? '' ) );
		$anywhere = fn( string $key, string $value = 'yes' ): bool => in_array( $value, $this->device_values( $settings, $key ), true );
		$elements = array_values( array_filter( self::ELEMENTS, static fn( string $name ): bool => $anywhere( 'show_' . $name ) ) );
		$popup    = 'link' !== $settings['click_action'];
		$query    = $this->query_config( $settings, $elements, $popup );
		$layout   = in_array( $settings['layout'], array( 'grid', 'masonry', 'list', 'slider' ), true ) ? $settings['layout'] : 'grid';

		// Values are those for desktop. src/utils/responsive.js replaces them with the values of the current device.
		$config = array(
			'token'       => Utils::sign( $query ),
			'layout'      => $layout,
			'elements'    => $elements,
			'visible'     => array_values( array_filter( $elements, static fn( string $name ): bool => $on( 'show_' . $name ) ) ),
			'perPage'     => $query['perPage'],
			'titleTag'    => in_array( $settings['title_tag'] ?? '', self::TITLE_TAGS, true ) ? $settings['title_tag'] : 'h3',
			'emptyText'   => $text( 'empty_text' ),
			'placeholder' => array(
				'enabled' => $on( 'show_placeholder' ),
				'url'     => $this->placeholder_url( (array) ( $settings['placeholder_image'] ?? array() ), $query['imageSize'] ),
			),
			'divider'     => $on( 'list_divider' ),
			'skeleton'    => array(
				'enabled' => $on( 'skeleton' ),
				'count'   => min( 24, absint( $settings['skeleton_count'] ?? 0 ) ),
			),
			'pagination'  => $on( 'pagination' ) ? array(
				'type'     => sanitize_key( $settings['pagination_type'] ),
				'prev'     => $text( 'prev_label' ),
				'next'     => $text( 'next_label' ),
				'loadMore' => $text( 'load_more_label' ),
				'loading'  => $text( 'loading_label' ),
			) : null,
			'action'      => $popup ? 'popup' : 'link',
			'button'      => $text( 'button_text' ),
			'showButton'  => $on( 'show_button' ),
			'clickable'   => $on( 'card_clickable' ),
			'slider'      => $anywhere( 'layout', 'slider' ) ? array(
				'autoplay'      => $on( 'autoplay' ),
				'autoplaySpeed' => absint( $settings['autoplay_speed'] ?? 0 ),
				'pauseOnHover'  => $on( 'pause_on_hover' ),
				'speed'         => absint( $settings['transition_speed'] ?? 0 ),
				'loop'          => $on( 'loop' ),
				'arrows'        => $on( 'arrows' ),
				'dots'          => $on( 'dots' ),
				'draggable'     => $on( 'draggable' ),
				'center'        => $on( 'center_mode' ),
			) : null,
			'popup'       => $popup ? array(
				'title'        => $on( 'popup_title' ),
				'image'        => $on( 'popup_image' ),
				'link'         => $on( 'popup_link' ),
				'close'        => $on( 'popup_close' ),
				'overlayClose' => $on( 'popup_overlay_close' ),
				'entrance'     => sanitize_key( $settings['popup_entrance'] ),
				'exit'         => sanitize_key( $settings['popup_exit'] ),
			) : null,
		);

		printf(
			'<div class="dpd dpd--%1$s" data-dpd="%2$s"></div>',
			esc_attr( $layout ),
			esc_attr( (string) wp_json_encode( $config ) )
		);
	}

	/** Values of a responsive setting on every device. An empty value is the same as on the larger device. */
	private function device_values( array $settings, string $id ): array {
		return array_map( static fn( string $suffix ): mixed => $settings[ $id . $suffix ] ?? '', $this->device_suffixes() );
	}

	/** Prefers the configured image size; images inserted by URL have no attachment. */
	private function placeholder_url( array $media, string $size ): string {
		$url = empty( $media['id'] ) ? '' : wp_get_attachment_image_url( (int) $media['id'], $size );
		return esc_url_raw( $url ? $url : (string) ( $media['url'] ?? '' ) );
	}

	private function query_config( array $settings, array $elements, bool $popup ): array {
		return Sanitizer::config(
			array(
				'postType'      => $settings['post_type'] ?? 'post',
				'termsInclude'  => $settings['include_terms'] ?? array(),
				'termsExclude'  => $settings['exclude_terms'] ?? array(),
				'termsRelation' => $settings['terms_relation'] ?? 'OR',
				'includeIds'    => $settings['include_posts'] ?? array(),
				'excludeIds'    => $settings['exclude_posts'] ?? array(),
				'authors'       => $settings['authors'] ?? array(),
				'search'        => $settings['search'] ?? '',
				'perPage'       => $settings['per_page'] ?? 6,
				'perPageSizes'  => $this->device_values( $settings, 'per_page' ),
				'limit'         => $settings['limit'] ?? 0,
				'offset'        => $settings['offset'] ?? 0,
				'orderby'       => $settings['orderby'] ?? 'date',
				'order'         => $settings['order'] ?? 'DESC',
				// One seed per page view keeps random order stable across pages.
				'seed'          => wp_rand( 1, 100000 ),
				'elements'      => $elements,
				'imageSize'     => $settings['image_size'] ?? 'large',
				'excerptLength' => $settings['excerpt_length'] ?? 20,
				'contentLength' => $settings['content_length'] ?? 60,
				'dateFormat'    => $settings['date_format'] ?? '',
				'customFields'  => $settings['custom_fields'] ?? array(),
				'popup'         => $popup,
			)
		);
	}
}
