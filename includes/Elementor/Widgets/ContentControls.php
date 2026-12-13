<?php
/**
 * Content tab of the widget.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Elementor\Widgets;

use MerckDigital\DynamicPostDisplay\Elementor\Controls\QuerySelect;
use MerckDigital\DynamicPostDisplay\Helpers\Sanitizer;
use MerckDigital\DynamicPostDisplay\Helpers\Utils;
use Elementor\Controls_Manager;
use Elementor\Plugin as ElementorPlugin;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

trait ContentControls {

	private function register_content_controls(): void {
		$this->source_section();
		$this->query_section();
		$this->layout_section();
		$this->elements_section();
		$this->pagination_section();
		$this->interaction_section();
		$this->popup_section();
		$this->loading_section();
	}

	/** Adds an on/off switch. */
	private function add_switch( string $id, string $label, bool $on = true, array $args = array() ): void {
		$this->add_control(
			$id,
			array(
				'label'   => $label,
				'type'    => Controls_Manager::SWITCHER,
				'default' => $on ? 'yes' : '',
			) + $args
		);
	}

	/**
	 * Adds an on/off setting per device. A switcher cannot do this: its "off" is an empty value,
	 * which Elementor reads as "same as the larger device".
	 *
	 * React reads the result from a CSS variable named after the setting.
	 */
	private function add_responsive_switch( string $id, string $label, bool $on = true, array $args = array() ): void {
		$this->add_responsive_control(
			$id,
			$args + array(
				'label'       => $label,
				'type'        => Controls_Manager::CHOOSE,
				'options'     => array(
					'yes' => array(
						'title' => __( 'On', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-check',
					),
					'no'  => array(
						'title' => __( 'Off', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-ban',
					),
				),
				'default'     => $on ? 'yes' : 'no',
				// Smaller devices can be cleared to inherit again; desktop always has a value.
				'device_args' => array( 'desktop' => array( 'toggle' => false ) ),
				'selectors'   => $this->css_setting( $id ),
				'render_type' => 'template',
			)
		);
	}

	/** Selectors that expose a setting to React as a CSS variable, for example --dpd-per-page. */
	private function css_setting( string $id ): array {
		return array( '{{WRAPPER}} .dpd' => '--dpd-' . str_replace( '_', '-', $id ) . ': {{VALUE}};' );
	}

	/** Setting suffix of every active device. Desktop has none. */
	private function device_suffixes(): array {
		return array_map(
			static fn( string $device ): string => 'desktop' === $device ? '' : '_' . $device,
			array_values( ElementorPlugin::$instance->breakpoints->get_active_devices_list() )
		);
	}

	/**
	 * Conditions that pass when at least one device uses one of the values.
	 * A setting must stay available on desktop when only a smaller device needs it.
	 */
	private function any_device( string $id, array $values = array( 'yes' ) ): array {
		return array(
			'relation' => 'or',
			'terms'    => array_map(
				static fn( string $suffix ): array => array(
					'name'     => $id . $suffix,
					'operator' => 'in',
					'value'    => $values,
				),
				$this->device_suffixes()
			),
		);
	}

	/** Conditions that pass when the setting is off on at least one device. */
	private function any_device_off( string $id ): array {
		$conditions            = $this->any_device( $id, array( 'no' ) );
		$conditions['terms'][] = array(
			'name'     => $id,
			'operator' => 'in',
			'value'    => array( '' ),
		);
		return $conditions;
	}

	private function all_of( array ...$conditions ): array {
		return array(
			'relation' => 'and',
			'terms'    => $conditions,
		);
	}

	private function start_content( string $id, string $label, array $condition = array() ): void {
		$this->start_controls_section(
			$id,
			array(
				'label'     => $label,
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => $condition,
			)
		);
	}

	private function source_section(): void {
		$types = Utils::post_types();

		$this->start_content( 'section_source', __( 'Content Source', 'merck-digital-dynamic-post-display' ) );

		$this->add_control(
			'post_type',
			array(
				'label'   => __( 'Post Type', 'merck-digital-dynamic-post-display' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $types,
				'default' => isset( $types['post'] ) ? 'post' : (string) array_key_first( $types ),
			)
		);

		$selects = array(
			'include_posts' => array( __( 'Show Only These Posts', 'merck-digital-dynamic-post-display' ), 'post' ),
			'exclude_posts' => array( __( 'Exclude Posts', 'merck-digital-dynamic-post-display' ), 'post' ),
			'include_terms' => array( __( 'Include Terms', 'merck-digital-dynamic-post-display' ), 'term' ),
			'exclude_terms' => array( __( 'Exclude Terms', 'merck-digital-dynamic-post-display' ), 'term' ),
		);
		foreach ( $selects as $id => [ $label, $object ] ) {
			$this->add_control(
				$id,
				array(
					'label'       => $label,
					'type'        => QuerySelect::TYPE,
					'object'      => $object,
					'description' => 'include_terms' === $id ? __( 'Searches categories, tags and custom taxonomies of the selected post type.', 'merck-digital-dynamic-post-display' ) : '',
				)
			);
		}

		$this->add_control(
			'terms_relation',
			array(
				'label'       => __( 'Match Taxonomies', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'OR'  => __( 'Any', 'merck-digital-dynamic-post-display' ),
					'AND' => __( 'All', 'merck-digital-dynamic-post-display' ),
				),
				'default'     => 'OR',
				'description' => __( 'Applies when included terms come from more than one taxonomy.', 'merck-digital-dynamic-post-display' ),
				'condition'   => array( 'include_terms!' => array( '', array() ) ),
			)
		);

		$this->end_controls_section();
	}

	private function query_section(): void {
		$this->start_content( 'section_query', __( 'Query Settings', 'merck-digital-dynamic-post-display' ) );

		$this->add_responsive_control(
			'per_page',
			array(
				'label'       => __( 'Posts Per Page', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => Sanitizer::MAX_PER_PAGE,
				'default'     => 6,
				'selectors'   => $this->css_setting( 'per_page' ),
				'render_type' => 'template',
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'       => __( 'Maximum Posts', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'description' => __( 'Total across all pages. 0 means no limit.', 'merck-digital-dynamic-post-display' ),
				'condition'   => array( 'pagination' => 'yes' ),
			)
		);
		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order By', 'merck-digital-dynamic-post-display' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'date'       => __( 'Date', 'merck-digital-dynamic-post-display' ),
					'title'      => __( 'Title', 'merck-digital-dynamic-post-display' ),
					'modified'   => __( 'Modified Date', 'merck-digital-dynamic-post-display' ),
					'menu_order' => __( 'Menu Order', 'merck-digital-dynamic-post-display' ),
					'rand'       => __( 'Random', 'merck-digital-dynamic-post-display' ),
				),
				'default' => 'date',
			)
		);
		$this->add_control(
			'order',
			array(
				'label'     => __( 'Order', 'merck-digital-dynamic-post-display' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'DESC' => __( 'Descending', 'merck-digital-dynamic-post-display' ),
					'ASC'  => __( 'Ascending', 'merck-digital-dynamic-post-display' ),
				),
				'default'   => 'DESC',
				'condition' => array( 'orderby!' => 'rand' ),
			)
		);
		$this->add_control(
			'offset',
			array(
				'label'   => __( 'Offset', 'merck-digital-dynamic-post-display' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'default' => 0,
			)
		);
		$this->add_control(
			'authors',
			array(
				'label'  => __( 'Authors', 'merck-digital-dynamic-post-display' ),
				'type'   => QuerySelect::TYPE,
				'object' => 'author',
			)
		);
		$this->add_control(
			'search',
			array(
				'label'       => __( 'Search Keyword', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$this->end_controls_section();
	}

	private function layout_section(): void {
		$grid     = $this->any_device( 'layout', array( 'grid', 'masonry' ) );
		$list     = $this->any_device( 'layout', array( 'list' ) );
		$slider   = $this->any_device( 'layout', array( 'slider' ) );
		$not_list = $this->any_device( 'layout', array( 'grid', 'masonry', 'slider' ) );
		$aligned  = $this->any_device( 'layout', array( 'grid', 'list', 'slider' ) );
		$autoplay = $this->all_of( $slider, $this->any_device( 'autoplay' ) );

		$this->start_content( 'section_layout', __( 'Layout Settings', 'merck-digital-dynamic-post-display' ) );

		$this->add_responsive_control(
			'layout',
			array(
				'label'       => __( 'Layout', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::CHOOSE,
				'options'     => array(
					'grid'    => array(
						'title' => __( 'Grid', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-posts-grid',
					),
					'masonry' => array(
						'title' => __( 'Masonry', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-posts-masonry',
					),
					'list'    => array(
						'title' => __( 'List', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-post-list',
					),
					'slider'  => array(
						'title' => __( 'Slider', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-slider-push',
					),
				),
				'default'     => 'grid',
				'device_args' => array( 'desktop' => array( 'toggle' => false ) ),
				'selectors'   => $this->css_setting( 'layout' ),
				'render_type' => 'template',
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'merck-digital-dynamic-post-display' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .dpd' => '--dpd-cols: {{VALUE}};' ),
				'conditions'     => $grid,
			)
		);
		$this->add_responsive_control(
			'slides',
			array(
				'label'          => __( 'Visible Slides', 'merck-digital-dynamic-post-display' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'step'           => 0.1,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .dpd' => '--dpd-slides: {{VALUE}};' ),
				'conditions'     => $slider,
			)
		);
		$this->add_responsive_control(
			'slides_to_scroll',
			array(
				'label'      => __( 'Slides to Scroll', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::NUMBER,
				'min'        => 1,
				'max'        => 8,
				'default'    => 1,
				'selectors'  => array( '{{WRAPPER}} .dpd' => '--dpd-scroll: {{VALUE}};' ),
				'conditions' => $slider,
			)
		);

		$this->add_responsive_control(
			'list_layout',
			array(
				'label'                => __( 'Direction', 'merck-digital-dynamic-post-display' ),
				'type'                 => Controls_Manager::SELECT,
				'options'              => array(
					'horizontal' => __( 'Horizontal', 'merck-digital-dynamic-post-display' ),
					'vertical'   => __( 'Vertical', 'merck-digital-dynamic-post-display' ),
				),
				'default'              => 'horizontal',
				'tablet_default'       => 'horizontal',
				'mobile_default'       => 'vertical',
				'selectors_dictionary' => array(
					'horizontal' => '--dpd-list-dir: row; --dpd-list-media: var(--dpd-list-image, 35%); --dpd-list-order: var(--dpd-list-side, 0);',
					'vertical'   => '--dpd-list-dir: column; --dpd-list-media: 100%; --dpd-list-order: 0;',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd' => '{{VALUE}}' ),
				'conditions'           => $list,
			)
		);
		$this->add_responsive_control(
			'list_image_position',
			array(
				'label'                => __( 'Image Position', 'merck-digital-dynamic-post-display' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'  => array(
						'title' => __( 'Left', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'default'              => 'left',
				'device_args'          => array( 'desktop' => array( 'toggle' => false ) ),
				'selectors_dictionary' => array(
					'left'  => '0',
					'right' => '2',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd' => '--dpd-list-side: {{VALUE}};' ),
				'conditions'           => $list,
			)
		);
		$this->add_responsive_control(
			'list_image_width',
			array(
				'label'      => __( 'Image Width', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array(
						'min' => 10,
						'max' => 80,
					),
					'px' => array(
						'min' => 60,
						'max' => 800,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 35,
				),
				'selectors'  => array( '{{WRAPPER}} .dpd' => '--dpd-list-image: {{SIZE}}{{UNIT}};' ),
				'conditions' => $list,
			)
		);
		$this->add_responsive_control(
			'grid_image_placement',
			array(
				'label'                => __( 'Image Placement', 'merck-digital-dynamic-post-display' ),
				'type'                 => Controls_Manager::SELECT,
				'options'              => array(
					'top'    => __( 'Above Content', 'merck-digital-dynamic-post-display' ),
					'bottom' => __( 'Below Content', 'merck-digital-dynamic-post-display' ),
				),
				'default'              => 'top',
				'selectors_dictionary' => array(
					'top'    => '0',
					'bottom' => '2',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd' => '--dpd-media-order: {{VALUE}};' ),
				'conditions'           => $not_list,
			)
		);

		$this->gap_control( 'column_gap', __( 'Horizontal Gap', 'merck-digital-dynamic-post-display' ), '--dpd-gap-x', $not_list );
		$this->gap_control( 'row_gap', __( 'Vertical Gap', 'merck-digital-dynamic-post-display' ), '--dpd-gap-y', $this->any_device( 'layout', array( 'grid', 'masonry', 'list' ) ) );

		$this->add_responsive_control(
			'card_align',
			array(
				'label'      => __( 'Card Alignment', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::SELECT,
				'options'    => array(
					'start'  => __( 'Top', 'merck-digital-dynamic-post-display' ),
					'center' => __( 'Middle', 'merck-digital-dynamic-post-display' ),
					'end'    => __( 'Bottom', 'merck-digital-dynamic-post-display' ),
				),
				'default'    => 'start',
				'selectors'  => array( '{{WRAPPER}} .dpd' => '--dpd-align: {{VALUE}};' ),
				'conditions' => $this->all_of( $aligned, $this->any_device_off( 'equal_height' ) ),
			)
		);
		$this->add_responsive_switch(
			'equal_height',
			__( 'Equal Height', 'merck-digital-dynamic-post-display' ),
			true,
			array(
				// "initial" unsets a variable, so Card Alignment applies again.
				'selectors_dictionary' => array(
					'yes' => '--dpd-equal: stretch; --dpd-auto-rows: 1fr;',
					'no'  => '--dpd-equal: initial; --dpd-auto-rows: initial;',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd' => '{{VALUE}}' ),
				'render_type'          => 'ui',
				'conditions'           => $aligned,
			)
		);
		$this->add_responsive_switch( 'list_divider', __( 'Divider', 'merck-digital-dynamic-post-display' ), false, array( 'conditions' => $list ) );

		$this->add_responsive_switch(
			'autoplay',
			__( 'Autoplay', 'merck-digital-dynamic-post-display' ),
			false,
			array(
				'separator'  => 'before',
				'conditions' => $slider,
			)
		);
		$this->add_responsive_control(
			'autoplay_speed',
			array(
				'label'       => __( 'Autoplay Speed (ms)', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1000,
				'step'        => 100,
				'default'     => 4000,
				'selectors'   => $this->css_setting( 'autoplay_speed' ),
				'render_type' => 'template',
				'conditions'  => $autoplay,
			)
		);
		$this->add_responsive_switch( 'pause_on_hover', __( 'Pause on Hover', 'merck-digital-dynamic-post-display' ), true, array( 'conditions' => $autoplay ) );
		$this->add_responsive_control(
			'transition_speed',
			array(
				'label'       => __( 'Transition Speed (ms)', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 3000,
				'step'        => 50,
				'default'     => 450,
				'selectors'   => $this->css_setting( 'transition_speed' ),
				'render_type' => 'template',
				'conditions'  => $slider,
			)
		);
		$this->add_responsive_switch( 'loop', __( 'Infinite Loop', 'merck-digital-dynamic-post-display' ), true, array( 'conditions' => $slider ) );
		$this->add_responsive_switch( 'arrows', __( 'Navigation Arrows', 'merck-digital-dynamic-post-display' ), true, array( 'conditions' => $slider ) );
		$this->add_responsive_switch( 'dots', __( 'Pagination Dots', 'merck-digital-dynamic-post-display' ), true, array( 'conditions' => $slider ) );
		$this->add_responsive_switch( 'draggable', __( 'Drag and Swipe', 'merck-digital-dynamic-post-display' ), true, array( 'conditions' => $slider ) );
		$this->add_responsive_switch( 'center_mode', __( 'Center Mode', 'merck-digital-dynamic-post-display' ), false, array( 'conditions' => $slider ) );

		$this->end_controls_section();
	}

	private function gap_control( string $id, string $label, string $variable, array $conditions ): void {
		$this->add_responsive_control(
			$id,
			array(
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'max' => 120 ) ),
				'default'    => array(
					'unit' => 'px',
					'size' => 28,
				),
				'selectors'  => array( '{{WRAPPER}} .dpd' => $variable . ': {{SIZE}}{{UNIT}};' ),
				'conditions' => $conditions,
			)
		);
	}

	private function elements_section(): void {
		$image = $this->any_device( 'show_image' );

		$this->start_content( 'section_elements', __( 'Display Elements', 'merck-digital-dynamic-post-display' ) );

		$this->add_responsive_switch( 'show_image', __( 'Featured Image', 'merck-digital-dynamic-post-display' ) );
		$this->add_control(
			'image_size',
			array(
				'label'      => __( 'Image Size', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::SELECT,
				'options'    => $this->image_sizes(),
				'default'    => 'medium_large',
				'conditions' => $image,
			)
		);
		$this->add_responsive_control(
			'image_ratio',
			array(
				'label'      => __( 'Aspect Ratio', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::SELECT,
				'options'    => array(
					'3 / 2'  => '3:2',
					'4 / 3'  => '4:3',
					'16 / 9' => '16:9',
					'1 / 1'  => '1:1',
					'3 / 4'  => '3:4',
					'2 / 3'  => '2:3',
					'21 / 9' => '21:9',
					'auto'   => __( 'Original', 'merck-digital-dynamic-post-display' ),
				),
				'default'    => '3 / 2',
				'selectors'  => array( '{{WRAPPER}} .dpd' => '--dpd-ratio: {{VALUE}};' ),
				'conditions' => $image,
			)
		);
		$this->add_responsive_control(
			'image_fit',
			array(
				'label'      => __( 'Object Fit', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::SELECT,
				'options'    => array(
					'cover'   => __( 'Cover', 'merck-digital-dynamic-post-display' ),
					'contain' => __( 'Contain', 'merck-digital-dynamic-post-display' ),
					'fill'    => __( 'Fill', 'merck-digital-dynamic-post-display' ),
				),
				'default'    => 'cover',
				'selectors'  => array( '{{WRAPPER}} .dpd' => '--dpd-fit: {{VALUE}};' ),
				'conditions' => $image,
			)
		);

		$this->add_switch(
			'show_placeholder',
			__( 'Image Placeholder', 'merck-digital-dynamic-post-display' ),
			true,
			array(
				'description' => __( 'Shown when a post has no featured image.', 'merck-digital-dynamic-post-display' ),
				'conditions'  => $image,
			)
		);
		$this->add_control(
			'placeholder_image',
			array(
				'label'       => __( 'Placeholder Image', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'image', 'svg' ),
				'description' => __( 'Leave empty to use the default icon.', 'merck-digital-dynamic-post-display' ),
				'conditions'  => $image,
				'condition'   => array( 'show_placeholder' => 'yes' ),
			)
		);

		$this->add_responsive_switch( 'show_title', __( 'Title', 'merck-digital-dynamic-post-display' ), true, array( 'separator' => 'before' ) );
		$this->add_control(
			'title_tag',
			array(
				'label'      => __( 'Title HTML Tag', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::SELECT,
				'options'    => array_combine( self::TITLE_TAGS, array_map( 'strtoupper', self::TITLE_TAGS ) ),
				'default'    => 'h3',
				'conditions' => $this->any_device( 'show_title' ),
			)
		);

		$this->add_responsive_switch( 'show_excerpt', __( 'Excerpt', 'merck-digital-dynamic-post-display' ), true, array( 'separator' => 'before' ) );
		$this->length_control( 'excerpt_length', __( 'Excerpt Length (words)', 'merck-digital-dynamic-post-display' ), 20, 'show_excerpt' );
		$this->add_responsive_switch( 'show_content', __( 'Content', 'merck-digital-dynamic-post-display' ), false );
		$this->length_control( 'content_length', __( 'Content Length (words)', 'merck-digital-dynamic-post-display' ), 60, 'show_content' );

		$this->add_responsive_switch( 'show_date', __( 'Publication Date', 'merck-digital-dynamic-post-display' ), true, array( 'separator' => 'before' ) );
		$this->add_responsive_switch( 'show_modified', __( 'Modified Date', 'merck-digital-dynamic-post-display' ), false );
		$this->add_control(
			'date_format',
			array(
				'label'       => __( 'Date Format', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_option( 'date_format' ),
				'description' => __( 'PHP date format. Leave empty to use the site setting.', 'merck-digital-dynamic-post-display' ),
				'conditions'  => array(
					'relation' => 'or',
					'terms'    => array( $this->any_device( 'show_date' ), $this->any_device( 'show_modified' ) ),
				),
			)
		);
		$this->add_responsive_switch( 'show_author', __( 'Author', 'merck-digital-dynamic-post-display' ), false );
		$this->add_responsive_switch( 'show_categories', __( 'Categories', 'merck-digital-dynamic-post-display' ) );
		$this->add_responsive_switch( 'show_tags', __( 'Tags', 'merck-digital-dynamic-post-display' ), false );

		$this->add_responsive_switch( 'show_custom_fields', __( 'Custom Fields', 'merck-digital-dynamic-post-display' ), false, array( 'separator' => 'before' ) );
		$repeater = new Repeater();
		$repeater->add_control(
			'key',
			array(
				'label'       => __( 'Field Key', 'merck-digital-dynamic-post-display' ),
				'type'        => QuerySelect::TYPE,
				'object'      => 'meta',
				'multiple'    => false,
				'description' => __( 'Pick a key or type one. Keys starting with an underscore are private and are not shown.', 'merck-digital-dynamic-post-display' ),
			)
		);
		$repeater->add_control(
			'label',
			array(
				'label' => __( 'Label', 'merck-digital-dynamic-post-display' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'custom_fields',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label || key }}}',
				'conditions'  => $this->any_device( 'show_custom_fields' ),
			)
		);

		$this->add_responsive_control(
			'content_align',
			array(
				'label'                => __( 'Content Alignment', 'merck-digital-dynamic-post-display' ),
				'type'                 => Controls_Manager::CHOOSE,
				'separator'            => 'before',
				'options'              => $this->align_options(),
				'selectors_dictionary' => array(
					'start'  => '--dpd-text: start; --dpd-justify: flex-start;',
					'center' => '--dpd-text: center; --dpd-justify: center;',
					'end'    => '--dpd-text: end; --dpd-justify: flex-end;',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd' => '{{VALUE}}' ),
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'       => __( 'Empty Message', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'No posts found.', 'merck-digital-dynamic-post-display' ),
			)
		);

		$this->end_controls_section();
	}

	private function length_control( string $id, string $label, int $words, string $switch ): void {
		$this->add_control(
			$id,
			array(
				'label'      => $label,
				'type'       => Controls_Manager::NUMBER,
				'min'        => 1,
				'default'    => $words,
				'conditions' => $this->any_device( $switch ),
			)
		);
	}

	private function align_options(): array {
		return array(
			'start'  => array(
				'title' => __( 'Start', 'merck-digital-dynamic-post-display' ),
				'icon'  => 'eicon-text-align-left',
			),
			'center' => array(
				'title' => __( 'Center', 'merck-digital-dynamic-post-display' ),
				'icon'  => 'eicon-text-align-center',
			),
			'end'    => array(
				'title' => __( 'End', 'merck-digital-dynamic-post-display' ),
				'icon'  => 'eicon-text-align-right',
			),
		);
	}

	private function image_sizes(): array {
		$options = array();
		foreach ( wp_get_registered_image_subsizes() as $name => $size ) {
			$options[ $name ] = sprintf( '%s (%d × %d)', ucwords( str_replace( array( '_', '-' ), ' ', $name ) ), $size['width'], $size['height'] );
		}
		$options['full'] = __( 'Full', 'merck-digital-dynamic-post-display' );
		return $options;
	}

	private function pagination_section(): void {
		$this->start_content( 'section_pagination', __( 'Pagination', 'merck-digital-dynamic-post-display' ) );

		$this->add_switch( 'pagination', __( 'Pagination', 'merck-digital-dynamic-post-display' ), false );
		$this->add_control(
			'pagination_type',
			array(
				'label'     => __( 'Type', 'merck-digital-dynamic-post-display' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'numbers'   => __( 'Numbers', 'merck-digital-dynamic-post-display' ),
					'prev_next' => __( 'Previous / Next', 'merck-digital-dynamic-post-display' ),
					'load_more' => __( 'Load More Button', 'merck-digital-dynamic-post-display' ),
					'infinite'  => __( 'Infinite Scroll', 'merck-digital-dynamic-post-display' ),
				),
				'default'   => 'numbers',
				'condition' => array( 'pagination' => 'yes' ),
			)
		);

		$paged  = array( 'numbers', 'prev_next' );
		$labels = array(
			'prev_label'      => array( __( 'Previous Label', 'merck-digital-dynamic-post-display' ), __( 'Previous', 'merck-digital-dynamic-post-display' ), $paged ),
			'next_label'      => array( __( 'Next Label', 'merck-digital-dynamic-post-display' ), __( 'Next', 'merck-digital-dynamic-post-display' ), $paged ),
			'load_more_label' => array( __( 'Button Label', 'merck-digital-dynamic-post-display' ), __( 'Load More', 'merck-digital-dynamic-post-display' ), 'load_more' ),
			'loading_label'   => array( __( 'Loading Label', 'merck-digital-dynamic-post-display' ), __( 'Loading…', 'merck-digital-dynamic-post-display' ), 'load_more' ),
		);
		foreach ( $labels as $id => [ $label, $default, $types ] ) {
			$this->add_control(
				$id,
				array(
					'label'     => $label,
					'type'      => Controls_Manager::TEXT,
					'default'   => $default,
					'condition' => array(
						'pagination'      => 'yes',
						'pagination_type' => $types,
					),
				)
			);
		}
		$this->add_responsive_control(
			'pagination_align',
			array(
				'label'                => __( 'Alignment', 'merck-digital-dynamic-post-display' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => $this->align_options(),
				'default'              => 'center',
				'selectors_dictionary' => array(
					'start' => 'flex-start',
					'end'   => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd-pagination' => 'justify-content: {{VALUE}};' ),
				'condition'            => array( 'pagination' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	private function interaction_section(): void {
		$button = $this->any_device( 'show_button' );

		$this->start_content( 'section_interaction', __( 'Content Interaction', 'merck-digital-dynamic-post-display' ) );

		$this->add_control(
			'click_action',
			array(
				'label'   => __( 'Click Action', 'merck-digital-dynamic-post-display' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'popup' => __( 'Open Popup', 'merck-digital-dynamic-post-display' ),
					'link'  => __( 'Go to Single Post', 'merck-digital-dynamic-post-display' ),
				),
				'default' => 'popup',
			)
		);
		$this->add_responsive_switch( 'show_button', __( 'View Content Button', 'merck-digital-dynamic-post-display' ) );
		$this->add_responsive_switch(
			'card_clickable',
			__( 'Make Entire Item Clickable', 'merck-digital-dynamic-post-display' ),
			true,
			array( 'conditions' => $this->any_device_off( 'show_button' ) )
		);
		$this->add_control(
			'button_text',
			array(
				'label'      => __( 'Button Text', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::TEXT,
				'default'    => __( 'Read More', 'merck-digital-dynamic-post-display' ),
				'conditions' => $button,
			)
		);
		$this->add_responsive_control(
			'button_align',
			array(
				'label'                => __( 'Button Alignment', 'merck-digital-dynamic-post-display' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => $this->align_options() + array(
					'stretch' => array(
						'title' => __( 'Full Width', 'merck-digital-dynamic-post-display' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'selectors_dictionary' => array(
					'start' => 'flex-start',
					'end'   => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd-card__button' => 'align-self: {{VALUE}};' ),
				'conditions'           => $button,
			)
		);
		$this->add_responsive_control(
			'button_position',
			array(
				'label'                => __( 'Button Position', 'merck-digital-dynamic-post-display' ),
				'type'                 => Controls_Manager::SELECT,
				'options'              => array(
					'bottom' => __( 'Bottom of Card', 'merck-digital-dynamic-post-display' ),
					'inline' => __( 'After Content', 'merck-digital-dynamic-post-display' ),
				),
				'default'              => 'bottom',
				'selectors_dictionary' => array(
					'bottom' => 'auto',
					'inline' => '0',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd-card__button' => 'margin-top: {{VALUE}};' ),
				'conditions'           => $button,
			)
		);

		$this->end_controls_section();
	}

	private function popup_section(): void {
		$this->start_content( 'section_popup', __( 'Popup Settings', 'merck-digital-dynamic-post-display' ), array( 'click_action' => 'popup' ) );

		$this->add_switch( 'popup_title', __( 'Show Title', 'merck-digital-dynamic-post-display' ) );
		$this->add_switch(
			'popup_image',
			__( 'Show Featured Image', 'merck-digital-dynamic-post-display' ),
			false,
			array( 'description' => __( 'Not added to posts designed with Elementor.', 'merck-digital-dynamic-post-display' ) )
		);
		$this->add_switch( 'popup_link', __( 'Show Full Page Link', 'merck-digital-dynamic-post-display' ), false );
		$this->add_switch( 'popup_close', __( 'Show Close Button', 'merck-digital-dynamic-post-display' ) );
		$this->add_switch( 'popup_overlay_close', __( 'Close on Overlay Click', 'merck-digital-dynamic-post-display' ) );

		$this->popup_size( 'popup_width', __( 'Width', 'merck-digital-dynamic-post-display' ), '--dpd-popup-width', array( '%', 'vw', 'px' ), array( 'unit' => 'vw', 'size' => 92 ) );
		$this->popup_size( 'popup_max_width', __( 'Maximum Width', 'merck-digital-dynamic-post-display' ), '--dpd-popup-max-width', array( 'px', 'vw' ), array( 'unit' => 'px', 'size' => 960 ) );
		$this->popup_size( 'popup_height', __( 'Height', 'merck-digital-dynamic-post-display' ), '--dpd-popup-height', array( 'vh', 'px' ), array( 'unit' => 'vh', 'size' => '' ) );
		$this->popup_size( 'popup_max_height', __( 'Maximum Height', 'merck-digital-dynamic-post-display' ), '--dpd-popup-max-height', array( 'vh', 'px' ), array( 'unit' => 'vh', 'size' => 88 ) );

		$positions = array(
			'popup_horizontal' => array( __( 'Horizontal Position', 'merck-digital-dynamic-post-display' ), 'justify-content', __( 'Left', 'merck-digital-dynamic-post-display' ), __( 'Right', 'merck-digital-dynamic-post-display' ) ),
			'popup_vertical'   => array( __( 'Vertical Position', 'merck-digital-dynamic-post-display' ), 'align-items', __( 'Top', 'merck-digital-dynamic-post-display' ), __( 'Bottom', 'merck-digital-dynamic-post-display' ) ),
		);
		foreach ( $positions as $id => [ $label, $property, $first, $last ] ) {
			$this->add_responsive_control(
				$id,
				array(
					'label'     => $label,
					'type'      => Controls_Manager::SELECT,
					'options'   => array(
						'flex-start' => $first,
						'center'     => __( 'Center', 'merck-digital-dynamic-post-display' ),
						'flex-end'   => $last,
					),
					'default'   => 'center',
					'selectors' => array( '{{WRAPPER}} .dpd-popup' => $property . ': {{VALUE}};' ),
				)
			);
		}

		$animations = array(
			'fade'       => __( 'Fade', 'merck-digital-dynamic-post-display' ),
			'zoom'       => __( 'Zoom', 'merck-digital-dynamic-post-display' ),
			'slide-up'   => __( 'Slide Up', 'merck-digital-dynamic-post-display' ),
			'slide-down' => __( 'Slide Down', 'merck-digital-dynamic-post-display' ),
			'slide-left' => __( 'Slide Left', 'merck-digital-dynamic-post-display' ),
			'none'       => __( 'None', 'merck-digital-dynamic-post-display' ),
		);
		$this->add_control(
			'popup_entrance',
			array(
				'label'   => __( 'Entrance Animation', 'merck-digital-dynamic-post-display' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $animations,
				'default' => 'slide-up',
			)
		);
		$this->add_control(
			'popup_exit',
			array(
				'label'   => __( 'Exit Animation', 'merck-digital-dynamic-post-display' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $animations,
				'default' => 'fade',
			)
		);
		$full = array(
			'width'      => '100%',
			'max-width'  => 'none',
			'height'     => '100dvh',
			'max-height' => 'none',
			'radius'     => '0',
			'space'      => '0',
		);
		$this->add_responsive_switch(
			'popup_full_screen',
			__( 'Full Screen', 'merck-digital-dynamic-post-display' ),
			false,
			array(
				'selectors_dictionary' => array(
					'yes' => $this->popup_full_variables( $full ),
					// "initial" unsets a variable, so the size settings apply again.
					'no'  => $this->popup_full_variables( array_fill_keys( array_keys( $full ), 'initial' ) ),
				),
				'selectors'            => array( '{{WRAPPER}} .dpd-popup' => '{{VALUE}}' ),
				'render_type'          => 'ui',
			)
		);

		$this->end_controls_section();
	}

	/** Variables that take precedence over the popup's own size, radius and outer spacing. */
	private function popup_full_variables( array $values ): string {
		$css = '';
		foreach ( $values as $name => $value ) {
			$css .= '--dpd-popup-full-' . $name . ': ' . $value . ';';
		}
		return $css;
	}

	private function popup_size( string $id, string $label, string $property, array $units, array $default ): void {
		$this->add_responsive_control(
			$id,
			array(
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => $units,
				'range'      => array(
					'px' => array(
						'min' => 200,
						'max' => 1920,
					),
				),
				'default'    => $default,
				'selectors'  => array( '{{WRAPPER}} .dpd-popup' => $property . ': {{SIZE}}{{UNIT}};' ),
			)
		);
	}

	private function loading_section(): void {
		$this->start_content( 'section_loading', __( 'Loading Settings', 'merck-digital-dynamic-post-display' ) );

		$this->add_switch( 'skeleton', __( 'Skeleton Loading', 'merck-digital-dynamic-post-display' ) );
		$this->add_control(
			'skeleton_count',
			array(
				'label'       => __( 'Skeleton Items', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 24,
				'default'     => 0,
				'description' => __( '0 uses the number of posts per page.', 'merck-digital-dynamic-post-display' ),
				'condition'   => array( 'skeleton' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}
}
