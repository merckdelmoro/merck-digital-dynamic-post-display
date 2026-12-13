<?php
/**
 * Style tab of the widget.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

trait StyleControls {

	private function register_style_controls(): void {
		$this->container_style();
		$this->card_style();
		$this->image_style();
		$this->typography_style();
		$this->metadata_style();
		$this->button_style();
		$this->pagination_style();
		$this->slider_style();
		$this->popup_style();
		$this->skeleton_style();
	}

	private function start_style( string $id, string $label, array $condition = array(), array $conditions = array() ): void {
		$this->start_controls_section(
			$id,
			array(
				'label'     => $label,
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			) + ( $conditions ? array( 'conditions' => $conditions ) : array() )
		);
	}

	/** Adds a color picker that sets one CSS property or variable. */
	private function add_color( string $id, string $label, string $selector, string $property = 'color', array $args = array() ): void {
		$this->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} ' . $selector => $property . ': {{VALUE}};' ),
			) + $args
		);
	}

	/** Adds padding, margin or radius. */
	private function add_box( string $id, string $label, string $selector, string $property ): void {
		$this->add_responsive_control(
			$id,
			array(
				'label'      => $label,
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} ' . $selector => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
	}

	private function add_size( string $id, string $label, string $selector, string $property, int $max = 100, array $units = array( 'px', 'em' ) ): void {
		$this->add_responsive_control(
			$id,
			array(
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => $units,
				'range'      => array( 'px' => array( 'max' => $max ) ),
				'selectors'  => array( '{{WRAPPER}} ' . $selector => $property . ': {{SIZE}}{{UNIT}};' ),
			)
		);
	}

	private function add_group( string $type, string $name, string $selector, string $label = '' ): void {
		$args = array(
			'name'     => $name,
			'selector' => '{{WRAPPER}} ' . $selector,
		);
		if ( '' !== $label ) {
			$args['label'] = $label;
		}
		if ( Group_Control_Background::get_type() === $type ) {
			$args['types'] = array( 'classic', 'gradient' );
		}
		$this->add_group_control( $type, $args );
	}

	private function start_state( string $id, string $label ): void {
		$this->start_controls_tab( $id, array( 'label' => $label ) );
	}

	private function container_style(): void {
		$this->start_style( 'style_container', __( 'Container', 'merck-digital-dynamic-post-display' ) );
		$this->add_group( Group_Control_Background::get_type(), 'container_background', '.dpd' );
		$this->add_box( 'container_padding', __( 'Padding', 'merck-digital-dynamic-post-display' ), '.dpd', 'padding' );
		$this->add_box( 'container_margin', __( 'Margin', 'merck-digital-dynamic-post-display' ), '.dpd', 'margin' );
		$this->add_group( Group_Control_Border::get_type(), 'container_border', '.dpd' );
		$this->add_box( 'container_radius', __( 'Border Radius', 'merck-digital-dynamic-post-display' ), '.dpd', 'border-radius' );
		$this->add_group( Group_Control_Box_Shadow::get_type(), 'container_shadow', '.dpd' );
		$this->end_controls_section();
	}

	private function card_style(): void {
		$this->start_style( 'style_card', __( 'Post Card', 'merck-digital-dynamic-post-display' ) );
		$this->add_box( 'card_padding', __( 'Card Padding', 'merck-digital-dynamic-post-display' ), '.dpd-card', 'padding' );
		$this->add_box( 'card_content_padding', __( 'Content Padding', 'merck-digital-dynamic-post-display' ), '.dpd-card__body', 'padding' );
		$this->add_size( 'card_spacing', __( 'Element Spacing', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-space', 60 );
		$this->add_box( 'card_radius', __( 'Border Radius', 'merck-digital-dynamic-post-display' ), '.dpd-card', 'border-radius' );

		$this->start_controls_tabs( 'card_states' );
		$this->start_state( 'card_normal', __( 'Normal', 'merck-digital-dynamic-post-display' ) );
		$this->add_group( Group_Control_Background::get_type(), 'card_background', '.dpd-card' );
		$this->add_group( Group_Control_Border::get_type(), 'card_border', '.dpd-card' );
		$this->add_group( Group_Control_Box_Shadow::get_type(), 'card_shadow', '.dpd-card' );
		$this->end_controls_tab();
		$this->start_state( 'card_hover', __( 'Hover', 'merck-digital-dynamic-post-display' ) );
		$this->add_group( Group_Control_Background::get_type(), 'card_hover_background', '.dpd-card:not(.is-skeleton):hover' );
		$this->add_color( 'card_hover_border', __( 'Border Color', 'merck-digital-dynamic-post-display' ), '.dpd-card:not(.is-skeleton):hover', 'border-color' );
		$this->add_group( Group_Control_Box_Shadow::get_type(), 'card_hover_shadow', '.dpd-card:not(.is-skeleton):hover' );
		$this->add_size( 'card_hover_lift', __( 'Lift', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-lift', 30, array( 'px' ) );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'card_transition',
			array(
				'label'     => __( 'Transition (ms)', 'merck-digital-dynamic-post-display' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 3000,
				'step'      => 50,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .dpd' => '--dpd-transition: {{VALUE}}ms;' ),
			)
		);
		$this->add_color( 'divider_color', __( 'Divider Color', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-divider', array( 'conditions' => $this->all_of( $this->any_device( 'layout', array( 'list' ) ), $this->any_device( 'list_divider' ) ) ) );
		$this->end_controls_section();
	}

	private function image_style(): void {
		$this->start_style( 'style_image', __( 'Featured Image', 'merck-digital-dynamic-post-display' ), array(), $this->any_device( 'show_image' ) );
		$this->add_responsive_control(
			'image_width',
			array(
				'label'      => __( 'Width', 'merck-digital-dynamic-post-display' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array( 'px' => array( 'max' => 1000 ) ),
				'selectors'  => array( '{{WRAPPER}} .dpd' => '--dpd-media-width: {{SIZE}}{{UNIT}};' ),
				'conditions' => $this->any_device( 'layout', array( 'grid', 'masonry', 'slider' ) ),
			)
		);
		$this->add_responsive_control(
			'image_height',
			array(
				'label'       => __( 'Height', 'merck-digital-dynamic-post-display' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'vh' ),
				'range'       => array( 'px' => array( 'max' => 1000 ) ),
				'description' => __( 'Overrides the aspect ratio.', 'merck-digital-dynamic-post-display' ),
				'selectors'   => array( '{{WRAPPER}} .dpd' => '--dpd-media-height: {{SIZE}}{{UNIT}}; --dpd-ratio: auto;' ),
			)
		);
		$this->add_box( 'image_radius', __( 'Border Radius', 'merck-digital-dynamic-post-display' ), '.dpd-card__media', 'border-radius' );
		$placeholder = array( 'condition' => array( 'show_placeholder' => 'yes' ) );
		$this->add_color( 'placeholder_background', __( 'Placeholder Background', 'merck-digital-dynamic-post-display' ), '.dpd-card__media.is-placeholder', 'background-color', $placeholder );
		$this->add_color(
			'placeholder_color',
			__( 'Placeholder Icon Color', 'merck-digital-dynamic-post-display' ),
			'.dpd-card__media.is-placeholder',
			'color',
			array(
				'condition' => array(
					'show_placeholder'       => 'yes',
					'placeholder_image[url]' => '',
				),
			)
		);

		$this->start_controls_tabs( 'image_states' );
		$this->start_state( 'image_normal', __( 'Normal', 'merck-digital-dynamic-post-display' ) );
		$this->add_group( Group_Control_Css_Filter::get_type(), 'image_filter', '.dpd-card__media img' );
		$this->end_controls_tab();
		$this->start_state( 'image_hover', __( 'Hover', 'merck-digital-dynamic-post-display' ) );
		$this->add_group( Group_Control_Css_Filter::get_type(), 'image_hover_filter', '.dpd-card:hover .dpd-card__media img' );
		$this->add_control(
			'image_zoom',
			array(
				'label'     => __( 'Zoom', 'merck-digital-dynamic-post-display' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 1,
						'max'  => 1.5,
						'step' => 0.01,
					),
				),
				'selectors' => array( '{{WRAPPER}} .dpd' => '--dpd-zoom: {{SIZE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function typography_style(): void {
		$this->start_style( 'style_typography', __( 'Typography', 'merck-digital-dynamic-post-display' ) );
		$texts = array(
			'title'   => __( 'Title', 'merck-digital-dynamic-post-display' ),
			'excerpt' => __( 'Excerpt', 'merck-digital-dynamic-post-display' ),
			'content' => __( 'Content', 'merck-digital-dynamic-post-display' ),
		);
		foreach ( $texts as $name => $label ) {
			$this->add_control(
				$name . '_heading',
				array(
					'label'      => $label,
					'type'       => Controls_Manager::HEADING,
					'separator'  => 'title' === $name ? 'none' : 'before',
					'conditions' => $this->any_device( 'show_' . $name ),
				)
			);
			$this->add_color( $name . '_color', __( 'Color', 'merck-digital-dynamic-post-display' ), '.dpd-card__' . $name, 'color', array( 'conditions' => $this->any_device( 'show_' . $name ) ) );
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array(
					'name'       => $name . '_typography',
					'selector'   => '{{WRAPPER}} .dpd-card__' . $name,
					'conditions' => $this->any_device( 'show_' . $name ),
				)
			);
		}
		$this->add_color( 'title_hover_color', __( 'Title Hover Color', 'merck-digital-dynamic-post-display' ), '.dpd-card:hover .dpd-card__title', 'color', array( 'separator' => 'before', 'conditions' => $this->any_device( 'show_title' ) ) );
		$this->end_controls_section();
	}

	private function metadata_style(): void {
		$this->start_style( 'style_meta', __( 'Metadata', 'merck-digital-dynamic-post-display' ) );
		$this->add_color( 'meta_color', __( 'Color', 'merck-digital-dynamic-post-display' ), '.dpd-card__meta, {{WRAPPER}} .dpd-card__fields' );
		$this->add_group( Group_Control_Typography::get_type(), 'meta_typography', '.dpd-card__meta, {{WRAPPER}} .dpd-card__fields' );
		$this->add_size( 'meta_gap', __( 'Spacing', 'merck-digital-dynamic-post-display' ), '.dpd-card__meta', 'column-gap', 40 );
		$this->add_color( 'term_color', __( 'Term Color', 'merck-digital-dynamic-post-display' ), '.dpd-card__term', 'color', array( 'separator' => 'before' ) );
		$this->add_color( 'term_background', __( 'Term Background', 'merck-digital-dynamic-post-display' ), '.dpd-card__term', 'background-color' );
		$this->add_group( Group_Control_Typography::get_type(), 'term_typography', '.dpd-card__term', __( 'Term Typography', 'merck-digital-dynamic-post-display' ) );
		$this->add_box( 'term_padding', __( 'Term Padding', 'merck-digital-dynamic-post-display' ), '.dpd-card__term', 'padding' );
		$this->add_box( 'term_radius', __( 'Term Radius', 'merck-digital-dynamic-post-display' ), '.dpd-card__term', 'border-radius' );
		$this->end_controls_section();
	}

	/** Normal and hover states shared by the card and pagination buttons. */
	private function button_controls( string $prefix, string $selector, string $active = '' ): void {
		$this->add_group( Group_Control_Typography::get_type(), $prefix . '_typography', $selector );

		$states = array(
			'normal' => array( __( 'Normal', 'merck-digital-dynamic-post-display' ), $selector ),
			'hover'  => array( __( 'Hover', 'merck-digital-dynamic-post-display' ), $selector . ':hover:not(:disabled)' ),
		);
		if ( '' !== $active ) {
			$states['active'] = array( __( 'Active', 'merck-digital-dynamic-post-display' ), $active );
		}

		$this->start_controls_tabs( $prefix . '_states' );
		foreach ( $states as $state => [ $label, $target ] ) {
			$this->start_state( $prefix . '_' . $state, $label );
			$this->add_color( $prefix . '_' . $state . '_color', __( 'Text Color', 'merck-digital-dynamic-post-display' ), $target );
			$this->add_color( $prefix . '_' . $state . '_background', __( 'Background', 'merck-digital-dynamic-post-display' ), $target, 'background-color' );
			$this->add_color( $prefix . '_' . $state . '_border_color', __( 'Border Color', 'merck-digital-dynamic-post-display' ), $target, 'border-color' );
			$this->add_group( Group_Control_Box_Shadow::get_type(), $prefix . '_' . $state . '_shadow', $target );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_group( Group_Control_Border::get_type(), $prefix . '_border', $selector );
		$this->add_box( $prefix . '_padding', __( 'Padding', 'merck-digital-dynamic-post-display' ), $selector, 'padding' );
		$this->add_box( $prefix . '_radius', __( 'Border Radius', 'merck-digital-dynamic-post-display' ), $selector, 'border-radius' );
	}

	private function button_style(): void {
		$this->start_style( 'style_button', __( 'Buttons', 'merck-digital-dynamic-post-display' ), array(), $this->any_device( 'show_button' ) );
		$this->button_controls( 'button', '.dpd-card__button' );
		$this->end_controls_section();
	}

	private function pagination_style(): void {
		$this->start_style( 'style_pagination', __( 'Pagination', 'merck-digital-dynamic-post-display' ), array( 'pagination' => 'yes' ) );
		$this->button_controls( 'pagination', '.dpd-pagination__button', '.dpd-pagination__button.is-active' );
		$this->add_size( 'pagination_gap', __( 'Spacing', 'merck-digital-dynamic-post-display' ), '.dpd-pagination', 'gap', 40 );
		$this->add_size( 'pagination_top', __( 'Distance from Posts', 'merck-digital-dynamic-post-display' ), '.dpd-pagination', 'margin-top' );
		$this->end_controls_section();
	}

	private function slider_style(): void {
		$this->start_style( 'style_slider', __( 'Slider', 'merck-digital-dynamic-post-display' ), array(), $this->any_device( 'layout', array( 'slider' ) ) );
		$this->add_size( 'arrow_size', __( 'Arrow Size', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-arrow', 100, array( 'px' ) );
		$this->add_color( 'arrow_color', __( 'Arrow Color', 'merck-digital-dynamic-post-display' ), '.dpd-slider__arrow' );
		$this->add_color( 'arrow_background', __( 'Arrow Background', 'merck-digital-dynamic-post-display' ), '.dpd-slider__arrow', 'background-color' );
		$this->add_color( 'arrow_hover_color', __( 'Arrow Hover Color', 'merck-digital-dynamic-post-display' ), '.dpd-slider__arrow:hover:not(:disabled)' );
		$this->add_color( 'arrow_hover_background', __( 'Arrow Hover Background', 'merck-digital-dynamic-post-display' ), '.dpd-slider__arrow:hover:not(:disabled)', 'background-color' );
		$this->add_box( 'arrow_radius', __( 'Arrow Radius', 'merck-digital-dynamic-post-display' ), '.dpd-slider__arrow', 'border-radius' );
		$this->add_size( 'dot_size', __( 'Dot Size', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-dot', 30, array( 'px' ) );
		$this->add_color( 'dot_color', __( 'Dot Color', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-dot-color' );
		$this->add_color( 'dot_active_color', __( 'Active Dot Color', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-dot-active' );
		$this->end_controls_section();
	}

	private function popup_style(): void {
		$this->start_style( 'style_popup', __( 'Popup', 'merck-digital-dynamic-post-display' ), array( 'click_action' => 'popup' ) );
		$this->add_color( 'overlay_color', __( 'Overlay Color', 'merck-digital-dynamic-post-display' ), '.dpd-popup', '--dpd-overlay' );
		$this->add_control(
			'overlay_opacity',
			array(
				'label'     => __( 'Overlay Opacity', 'merck-digital-dynamic-post-display' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'max'  => 1,
						'step' => 0.01,
					),
				),
				'selectors' => array( '{{WRAPPER}} .dpd-popup' => '--dpd-overlay-opacity: {{SIZE}};' ),
			)
		);
		$this->add_size( 'overlay_blur', __( 'Backdrop Blur', 'merck-digital-dynamic-post-display' ), '.dpd-popup', '--dpd-blur', 40, array( 'px' ) );
		$this->add_group( Group_Control_Background::get_type(), 'popup_background', '.dpd-popup__dialog' );
		$this->add_box( 'popup_padding', __( 'Content Padding', 'merck-digital-dynamic-post-display' ), '.dpd-popup__scroll', 'padding' );
		$this->add_group( Group_Control_Border::get_type(), 'popup_border', '.dpd-popup__dialog' );
		$this->add_box( 'popup_radius', __( 'Border Radius', 'merck-digital-dynamic-post-display' ), '.dpd-popup', '--dpd-popup-radius' );
		$this->add_group( Group_Control_Box_Shadow::get_type(), 'popup_shadow', '.dpd-popup__dialog' );
		$this->add_color( 'popup_title_color', __( 'Title Color', 'merck-digital-dynamic-post-display' ), '.dpd-popup__title', 'color', array( 'separator' => 'before' ) );
		$this->add_group( Group_Control_Typography::get_type(), 'popup_title_typography', '.dpd-popup__title', __( 'Title Typography', 'merck-digital-dynamic-post-display' ) );
		$this->add_color( 'popup_text_color', __( 'Text Color', 'merck-digital-dynamic-post-display' ), '.dpd-popup__dialog' );

		$close = array( 'popup_close' => 'yes' );
		$this->add_color( 'close_color', __( 'Close Button Color', 'merck-digital-dynamic-post-display' ), '.dpd-popup__close', 'color', array( 'separator' => 'before', 'condition' => $close ) );
		$this->add_color( 'close_background', __( 'Close Button Background', 'merck-digital-dynamic-post-display' ), '.dpd-popup__close', 'background-color', array( 'condition' => $close ) );
		$this->add_control(
			'close_position',
			array(
				'label'                => __( 'Close Button Position', 'merck-digital-dynamic-post-display' ),
				'type'                 => Controls_Manager::SELECT,
				'options'              => array(
					'right' => __( 'Right', 'merck-digital-dynamic-post-display' ),
					'left'  => __( 'Left', 'merck-digital-dynamic-post-display' ),
				),
				'default'              => 'right',
				'selectors_dictionary' => array(
					'right' => '2',
					'left'  => '-1',
				),
				'selectors'            => array( '{{WRAPPER}} .dpd-popup__close' => 'order: {{VALUE}};' ),
				'condition'            => $close,
			)
		);
		$this->end_controls_section();
	}

	private function skeleton_style(): void {
		$this->start_style( 'style_skeleton', __( 'Skeleton Loader', 'merck-digital-dynamic-post-display' ), array( 'skeleton' => 'yes' ) );
		$this->add_color( 'skeleton_base', __( 'Base Color', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-sk-base' );
		$this->add_color( 'skeleton_shine', __( 'Shimmer Color', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-sk-shine' );
		$this->add_size( 'skeleton_radius', __( 'Border Radius', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-sk-radius', 40, array( 'px' ) );
		$this->add_size( 'skeleton_gap', __( 'Line Spacing', 'merck-digital-dynamic-post-display' ), '.dpd', '--dpd-sk-gap', 40, array( 'px' ) );
		$this->add_control(
			'skeleton_speed',
			array(
				'label'     => __( 'Animation Speed (ms)', 'merck-digital-dynamic-post-display' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 400,
				'max'       => 6000,
				'step'      => 100,
				'selectors' => array( '{{WRAPPER}} .dpd' => '--dpd-sk-speed: {{VALUE}}ms;' ),
			)
		);
		$this->end_controls_section();
	}
}
