<?php
/**
 * Image widget. Settings match Elementor's image widget.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio\Widgets;

use KbrooStudio\ControlGroups;

defined( 'ABSPATH' ) || exit;

class Image extends Widget {

	const SIZES = array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' );

	public function get_name(): string {
		return 'image';
	}

	public function get_title(): string {
		return __( 'Image', 'kbroo-studio' );
	}

	public function get_icon(): string {
		return 'dashicons-format-image';
	}

	protected function widget_controls(): array {
		$content = array( 'section' => __( 'Image', 'kbroo-studio' ) );
		$style   = array(
			'tab'     => 'style',
			'section' => __( 'Image', 'kbroo-studio' ),
		);
		$hover   = array(
			'tab'     => 'style',
			'section' => __( 'Image on hover', 'kbroo-studio' ),
		);
		$caption = array(
			'tab'       => 'style',
			'section'   => __( 'Caption', 'kbroo-studio' ),
			'condition' => array( 'caption_source!' => 'none' ),
		);
		$img     = '{{WRAPPER}} .kbroo-image img';

		return array_merge(
			array(
				'image'           => $content + array(
					'type'  => 'media',
					'label' => __( 'Choose image', 'kbroo-studio' ),
				),
				'image_size'      => $content + array(
					'type'    => 'select',
					'label'   => __( 'Image size', 'kbroo-studio' ),
					'default' => 'large',
					'options' => array(
						'thumbnail'    => __( 'Thumbnail', 'kbroo-studio' ),
						'medium'       => __( 'Medium', 'kbroo-studio' ),
						'medium_large' => __( 'Medium large', 'kbroo-studio' ),
						'large'        => __( 'Large', 'kbroo-studio' ),
						'full'         => __( 'Full', 'kbroo-studio' ),
					),
				),
				'align'           => ControlGroups::align( '{{WRAPPER}} .kbroo-image', $content ),
				'caption_source'  => $content + array(
					'type'    => 'select',
					'label'   => __( 'Caption', 'kbroo-studio' ),
					'default' => 'none',
					'options' => array(
						'none'       => __( 'None', 'kbroo-studio' ),
						'attachment' => __( 'From Media Library', 'kbroo-studio' ),
						'custom'     => __( 'Custom', 'kbroo-studio' ),
					),
				),
				'caption'         => $content + array(
					'type'      => 'text',
					'label'     => __( 'Custom caption', 'kbroo-studio' ),
					'default'   => '',
					'condition' => array( 'caption_source' => 'custom' ),
				),
				'link_to'         => $content + array(
					'type'    => 'select',
					'label'   => __( 'Link', 'kbroo-studio' ),
					'default' => 'none',
					'options' => array(
						'none'   => __( 'None', 'kbroo-studio' ),
						'file'   => __( 'Image file', 'kbroo-studio' ),
						'custom' => __( 'Custom URL', 'kbroo-studio' ),
					),
				),
				'link'            => $content + array(
					'type'      => 'url',
					'label'     => __( 'Link URL', 'kbroo-studio' ),
					'condition' => array( 'link_to' => 'custom' ),
				),
				'width'           => $style + array(
					'type'       => 'slider',
					'label'      => __( 'Width', 'kbroo-studio' ),
					'units'      => array( '%', 'px', 'vw' ),
					'responsive' => true,
					'selectors'  => array( $img => 'width: {{SIZE}}{{UNIT}};' ),
				),
				'space'           => $style + array(
					'type'       => 'slider',
					'label'      => __( 'Max width', 'kbroo-studio' ),
					'units'      => array( '%', 'px', 'vw' ),
					'responsive' => true,
					'selectors'  => array( $img => 'max-width: {{SIZE}}{{UNIT}};' ),
				),
				'height'          => $style + array(
					'type'       => 'slider',
					'label'      => __( 'Height', 'kbroo-studio' ),
					'units'      => array( 'px', 'vh' ),
					'responsive' => true,
					'selectors'  => array( $img => 'height: {{SIZE}}{{UNIT}};' ),
				),
				'object-fit'      => $style + array(
					'type'       => 'select',
					'label'      => __( 'Object fit', 'kbroo-studio' ),
					'default'    => '',
					'responsive' => true,
					'options'    => array(
						''           => __( 'Default', 'kbroo-studio' ),
						'fill'       => __( 'Fill', 'kbroo-studio' ),
						'cover'      => __( 'Cover', 'kbroo-studio' ),
						'contain'    => __( 'Contain', 'kbroo-studio' ),
						'scale-down' => __( 'Scale down', 'kbroo-studio' ),
					),
					'selectors'  => array( $img => 'object-fit: {{VALUE}};' ),
				),
				'object-position' => $style + array(
					'type'        => 'select',
					'label'       => __( 'Object position', 'kbroo-studio' ),
					'description' => __( 'Which part of the image stays in view when Cover crops it.', 'kbroo-studio' ),
					'default'     => '',
					'responsive'  => true,
					'condition'   => array( 'object-fit' => 'cover' ),
					'options'     => array(
						''              => __( 'Default', 'kbroo-studio' ),
						'center center' => __( 'Center center', 'kbroo-studio' ),
						'center left'   => __( 'Center left', 'kbroo-studio' ),
						'center right'  => __( 'Center right', 'kbroo-studio' ),
						'top center'    => __( 'Top center', 'kbroo-studio' ),
						'top left'      => __( 'Top left', 'kbroo-studio' ),
						'top right'     => __( 'Top right', 'kbroo-studio' ),
						'bottom center' => __( 'Bottom center', 'kbroo-studio' ),
						'bottom left'   => __( 'Bottom left', 'kbroo-studio' ),
						'bottom right'  => __( 'Bottom right', 'kbroo-studio' ),
					),
					'selectors'   => array( $img => 'object-position: {{VALUE}};' ),
				),
				'opacity'         => $style + array(
					'type'      => 'slider',
					'label'     => __( 'Opacity (0 to 1)', 'kbroo-studio' ),
					'units'     => array( 'px' ),
					'min'       => 0,
					'max'       => 1,
					'selectors' => array( $img => 'opacity: {{SIZE}};' ),
				),
			),
			ControlGroups::css_filters( $img, $style ),
			array(
				'opacity_hover'               => $hover + array(
					'type'      => 'slider',
					'label'     => __( 'Opacity (0 to 1)', 'kbroo-studio' ),
					'units'     => array( 'px' ),
					'min'       => 0,
					'max'       => 1,
					'selectors' => array( '{{WRAPPER}}:hover .kbroo-image img' => 'opacity: {{SIZE}};' ),
				),
				'background_hover_transition' => $hover + array(
					'type'      => 'slider',
					'label'     => __( 'Transition duration (s)', 'kbroo-studio' ),
					'units'     => array( 's' ),
					'selectors' => array( $img => 'transition-duration: {{SIZE}}s;' ),
				),
			),
			ControlGroups::hover_animation( '{{WRAPPER}} .kbroo-image', $hover ),
			ControlGroups::css_filters( '{{WRAPPER}}:hover .kbroo-image img', $hover, 'css_filters_hover' ),
			ControlGroups::border( $img, array(), 'image_border' ),
			ControlGroups::box_shadow( $img, array(), 'image_box_shadow' ),
			array(
				'caption_align' => ControlGroups::align( '{{WRAPPER}} .kbroo-image__caption', $caption ),
				'text_color'    => $caption + array(
					'type'      => 'color',
					'label'     => __( 'Text color', 'kbroo-studio' ),
					'default'   => '',
					'selectors' => array( '{{WRAPPER}} .kbroo-image__caption' => 'color: {{VALUE}};' ),
				),
			),
			ControlGroups::typography( 'caption_typography', '{{WRAPPER}} .kbroo-image__caption', $caption )
		);
	}

	public function render( array $settings ): string {
		$image = is_array( $settings['image'] ) ? $settings['image'] : array();
		$id    = absint( $image['id'] ?? 0 );
		$url   = (string) ( $image['url'] ?? '' );
		$size  = in_array( $settings['image_size'], self::SIZES, true ) ? $settings['image_size'] : 'large';

		$img = $id ? wp_get_attachment_image( $id, $size ) : '';
		if ( '' === $img ) {
			if ( '' === $url ) {
				return '';
			}
			$img = '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async" />';
		}

		$link = '';
		if ( 'file' === $settings['link_to'] ) {
			$file = $id ? wp_get_attachment_url( $id ) : $url;
			$link = $file ? ' href="' . esc_url( $file ) . '"' : '';
		} elseif ( 'custom' === $settings['link_to'] ) {
			$link = self::link_attributes( $settings['link'] );
		}
		if ( '' !== $link ) {
			$img = '<a' . $link . '>' . $img . '</a>';
		}

		$caption = '';
		if ( 'attachment' === $settings['caption_source'] && $id ) {
			$caption = (string) wp_get_attachment_caption( $id );
		} elseif ( 'custom' === $settings['caption_source'] ) {
			$caption = (string) $settings['caption'];
		}
		if ( '' !== $caption ) {
			$img .= '<figcaption class="kbroo-image__caption">' . esc_html( $caption ) . '</figcaption>';
		}

		return '<figure class="kbroo-image">' . $img . '</figure>';
	}
}
