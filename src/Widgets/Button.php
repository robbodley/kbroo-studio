<?php
/**
 * Button widget. Settings match Elementor's button widget.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio\Widgets;

use KbrooStudio\ControlGroups;
use KbrooStudio\Icons;

defined( 'ABSPATH' ) || exit;

class Button extends Widget {

	const SIZES = array( 'xs', 'sm', 'md', 'lg', 'xl' );

	public function get_name(): string {
		return 'button';
	}

	public function get_title(): string {
		return __( 'Button', 'kbroo-studio' );
	}

	public function get_icon(): string {
		return 'dashicons-button';
	}

	protected function widget_controls(): array {
		$content = array( 'section' => __( 'Button', 'kbroo-studio' ) );
		$normal  = array(
			'tab'     => 'style',
			'section' => __( 'Button', 'kbroo-studio' ),
		);
		$hover   = array(
			'tab'     => 'style',
			'section' => __( 'Button on hover', 'kbroo-studio' ),
		);
		$button  = '{{WRAPPER}} .kbroo-button';
		$hovered = '{{WRAPPER}} .kbroo-button:hover, {{WRAPPER}} .kbroo-button:focus-visible';

		return array_merge(
			array(
				'text'  => $content + array(
					'type'    => 'text',
					'label'   => __( 'Text', 'kbroo-studio' ),
					'default' => __( 'Click here', 'kbroo-studio' ),
				),
				'link'  => $content + array(
					'type'  => 'url',
					'label' => __( 'Link', 'kbroo-studio' ),
				),
				'align' => $content + array(
					'type'                 => 'select',
					'label'                => __( 'Alignment', 'kbroo-studio' ),
					'default'              => '',
					'responsive'           => true,
					'options'              => array(
						''        => __( 'Default', 'kbroo-studio' ),
						'left'    => __( 'Left', 'kbroo-studio' ),
						'center'  => __( 'Center', 'kbroo-studio' ),
						'right'   => __( 'Right', 'kbroo-studio' ),
						'justify' => __( 'Full width', 'kbroo-studio' ),
					),
					'selectors_dictionary' => array(
						'left'    => 'flex-start',
						'center'  => 'center',
						'right'   => 'flex-end',
						'justify' => 'stretch',
					),
					'selectors'            => array( '{{WRAPPER}} .kbroo-button-wrapper' => 'align-items: {{VALUE}};' ),
				),
				'selected_icon' => $content + array(
					'type'    => 'icons',
					'label'   => __( 'Icon', 'kbroo-studio' ),
					'default' => array(
						'value'   => '',
						'library' => '',
					),
				),
				'icon_align'    => $content + array(
					'type'    => 'select',
					'label'   => __( 'Icon position', 'kbroo-studio' ),
					'default' => 'left',
					'options' => array(
						'left'  => __( 'Before the text', 'kbroo-studio' ),
						'right' => __( 'After the text', 'kbroo-studio' ),
					),
				),
				'icon_indent'   => $content + array(
					'type'      => 'slider',
					'label'     => __( 'Icon spacing', 'kbroo-studio' ),
					'units'     => array( 'px' ),
					'min'       => 0,
					'max'       => 50,
					'selectors' => array( '{{WRAPPER}} .kbroo-button__content' => 'gap: {{SIZE}}{{UNIT}};' ),
				),
				'size'  => $content + array(
					'type'    => 'select',
					'label'   => __( 'Size', 'kbroo-studio' ),
					'default' => 'sm',
					'options' => array(
						'xs' => __( 'Extra small', 'kbroo-studio' ),
						'sm' => __( 'Small', 'kbroo-studio' ),
						'md' => __( 'Medium', 'kbroo-studio' ),
						'lg' => __( 'Large', 'kbroo-studio' ),
						'xl' => __( 'Extra large', 'kbroo-studio' ),
					),
				),
			),
			ControlGroups::typography( 'typography', $button ),
			array(
				'button_text_color'             => $normal + array(
					'type'      => 'color',
					'label'     => __( 'Text color', 'kbroo-studio' ),
					'default'   => '',
					'selectors' => array( $button => 'color: {{VALUE}};' ),
				),
				'background_color'              => $normal + array(
					'type'      => 'color',
					'label'     => __( 'Background color', 'kbroo-studio' ),
					'default'   => '',
					'selectors' => array( $button => 'background-color: {{VALUE}};' ),
				),
				'text_padding'                  => $normal + array(
					'type'       => 'dimensions',
					'label'      => __( 'Padding', 'kbroo-studio' ),
					'units'      => array( 'px', 'em', '%' ),
					'responsive' => true,
					'selectors'  => array( $button => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				),
				'hover_color'                   => $hover + array(
					'type'      => 'color',
					'label'     => __( 'Text color', 'kbroo-studio' ),
					'default'   => '',
					'selectors' => array( $hovered => 'color: {{VALUE}};' ),
				),
				'button_background_hover_color' => $hover + array(
					'type'      => 'color',
					'label'     => __( 'Background color', 'kbroo-studio' ),
					'default'   => '',
					'selectors' => array( $hovered => 'background-color: {{VALUE}};' ),
				),
				'button_hover_border_color'     => $hover + array(
					'type'      => 'color',
					'label'     => __( 'Border color', 'kbroo-studio' ),
					'default'   => '',
					'condition' => array( 'border_border!' => '' ),
					'selectors' => array( $hovered => 'border-color: {{VALUE}};' ),
				),
			),
			ControlGroups::text_shadow( $button, $normal ),
			ControlGroups::hover_animation( $button, $hover ),
			ControlGroups::border( $button ),
			ControlGroups::box_shadow( $button, $normal, 'button_box_shadow' )
		);
	}

	public function render( array $settings ): string {
		$size = in_array( $settings['size'], self::SIZES, true ) ? $settings['size'] : 'sm';
		$link = self::link_attributes( $settings['link'] );
		$tag  = '' === $link ? 'span' : 'a';

		return sprintf(
			'<div class="kbroo-button-wrapper"><%1$s class="kbroo-button kbroo-button--%2$s"%3$s>%4$s</%1$s></div>',
			$tag,
			$size,
			$link,
			self::content( $settings['text'], $settings['selected_icon'] ?? null, (string) ( $settings['icon_align'] ?? '' ) )
		);
	}

	/**
	 * A button's text with its icon before or after it. Also used by the
	 * Form and Price table widgets. The JavaScript twin is buttonContent()
	 * in widgets.js.
	 *
	 * @param mixed $icon Icons setting.
	 */
	public static function content( string $text, $icon, string $align = 'left' ): string {
		$svg  = Icons::svg( $icon );
		$html = '<span class="kbroo-button__text">' . esc_html( $text ) . '</span>';
		if ( '' === $svg ) {
			return $html;
		}
		$icon = '<span class="kbroo-button__icon">' . $svg . '</span>';
		return '<span class="kbroo-button__content">' . ( 'right' === $align ? $html . $icon : $icon . $html ) . '</span>';
	}
}
