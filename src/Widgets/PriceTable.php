<?php
/**
 * Price table widget: a heading, a price with its currency and period, a
 * list of features, a button and an optional ribbon. Settings match
 * Elementor Pro's price-table widget.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio\Widgets;

use KbrooStudio\ControlGroups;
use KbrooStudio\Icons;

defined( 'ABSPATH' ) || exit;

class PriceTable extends Widget {

	const TAGS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );

	/** Elementor's currency symbols. */
	const SYMBOLS = array(
		'dollar'       => '&#36;',
		'euro'         => '&#128;',
		'baht'         => '&#3647;',
		'franc'        => '&#8355;',
		'guilder'      => '&fnof;',
		'krona'        => 'kr',
		'lira'         => '&#8356;',
		'peseta'       => '&#8359;',
		'peso'         => '&#8369;',
		'pound'        => '&#163;',
		'real'         => 'R$',
		'ruble'        => '&#8381;',
		'rupee'        => '&#8360;',
		'indian_rupee' => '&#8377;',
		'shekel'       => '&#8362;',
		'yen'          => '&#165;',
		'won'          => '&#8361;',
	);

	public function get_name(): string {
		return 'price-table';
	}

	public function get_title(): string {
		return __( 'Price table', 'kbroo-studio' );
	}

	public function get_icon(): string {
		return 'dashicons-tag';
	}

	public function server_preview(): bool {
		return true;
	}

	protected function widget_controls(): array {
		$header   = array( 'section' => __( 'Header', 'kbroo-studio' ) );
		$pricing  = array( 'section' => __( 'Pricing', 'kbroo-studio' ) );
		$features = array( 'section' => __( 'Features', 'kbroo-studio' ) );
		$footer   = array( 'section' => __( 'Footer', 'kbroo-studio' ) );
		$ribbon   = array( 'section' => __( 'Ribbon', 'kbroo-studio' ) );
		$style    = function ( string $section, array $extra = array() ) {
			return $extra + array(
				'tab'     => 'style',
				'section' => $section,
			);
		};
		$s_header   = $style( __( 'Header', 'kbroo-studio' ) );
		$s_pricing  = $style( __( 'Pricing', 'kbroo-studio' ) );
		$s_features = $style( __( 'Features', 'kbroo-studio' ) );
		$s_footer   = $style( __( 'Footer', 'kbroo-studio' ) );
		$s_hover    = $style( __( 'Button on hover', 'kbroo-studio' ) );
		$s_ribbon   = $style( __( 'Ribbon', 'kbroo-studio' ), array( 'condition' => array( 'show_ribbon' => 'yes' ) ) );
		$w          = '{{WRAPPER}} .kbroo-price-table';
		$button     = $w . '__button';
		$vertical   = array(
			'top'    => __( 'Top', 'kbroo-studio' ),
			'middle' => __( 'Middle', 'kbroo-studio' ),
			'bottom' => __( 'Bottom', 'kbroo-studio' ),
		);
		$v_css      = array(
			'top'    => 'flex-start',
			'middle' => 'center',
			'bottom' => 'flex-end',
		);
		$color      = function ( array $base, string $label, string $selector, string $property = 'color' ) {
			return $base + array(
				'type'      => 'color',
				'label'     => $label,
				'default'   => '',
				'selectors' => array( $selector => $property . ': {{VALUE}};' ),
			);
		};
		$padding    = function ( array $base, string $selector ) {
			return $base + array(
				'type'       => 'dimensions',
				'label'      => __( 'Padding', 'kbroo-studio' ),
				'units'      => array( 'px', 'em', '%' ),
				'responsive' => true,
				'selectors'  => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			);
		};

		return array_merge(
			array(
				'heading'                => $header + array(
					'type'    => 'text',
					'label'   => __( 'Title', 'kbroo-studio' ),
					'default' => __( 'Enter your title', 'kbroo-studio' ),
				),
				'sub_heading'            => $header + array(
					'type'    => 'text',
					'label'   => __( 'Description', 'kbroo-studio' ),
					'default' => __( 'Enter your description', 'kbroo-studio' ),
				),
				'heading_tag'            => $header + array(
					'type'    => 'select',
					'label'   => __( 'Title HTML tag', 'kbroo-studio' ),
					'default' => 'h3',
					'options' => array_combine( self::TAGS, array_map( 'strtoupper', self::TAGS ) ),
				),

				'currency_symbol'        => $pricing + array(
					'type'    => 'select',
					'label'   => __( 'Currency symbol', 'kbroo-studio' ),
					'default' => 'dollar',
					'options' => array(
						''             => __( 'None', 'kbroo-studio' ),
						'dollar'       => '$ ' . __( 'Dollar', 'kbroo-studio' ),
						'euro'         => '€ ' . __( 'Euro', 'kbroo-studio' ),
						'baht'         => '฿ ' . __( 'Baht', 'kbroo-studio' ),
						'franc'        => '₣ ' . __( 'Franc', 'kbroo-studio' ),
						'guilder'      => 'ƒ ' . __( 'Guilder', 'kbroo-studio' ),
						'krona'        => 'kr ' . __( 'Krona', 'kbroo-studio' ),
						'lira'         => '₤ ' . __( 'Lira', 'kbroo-studio' ),
						'peseta'       => '₧ ' . __( 'Peseta', 'kbroo-studio' ),
						'peso'         => '₱ ' . __( 'Peso', 'kbroo-studio' ),
						'pound'        => '£ ' . __( 'Pound sterling', 'kbroo-studio' ),
						'real'         => 'R$ ' . __( 'Real', 'kbroo-studio' ),
						'ruble'        => '₽ ' . __( 'Ruble', 'kbroo-studio' ),
						'rupee'        => '₨ ' . __( 'Rupee', 'kbroo-studio' ),
						'indian_rupee' => '₹ ' . __( 'Rupee (Indian)', 'kbroo-studio' ),
						'shekel'       => '₪ ' . __( 'Shekel', 'kbroo-studio' ),
						'yen'          => '¥ ' . __( 'Yen/Yuan', 'kbroo-studio' ),
						'won'          => '₩ ' . __( 'Won', 'kbroo-studio' ),
						'custom'       => __( 'Custom', 'kbroo-studio' ),
					),
				),
				'currency_symbol_custom' => $pricing + array(
					'type'      => 'text',
					'label'     => __( 'Custom symbol', 'kbroo-studio' ),
					'default'   => '',
					'condition' => array( 'currency_symbol' => 'custom' ),
				),
				'price'                  => $pricing + array(
					'type'    => 'text',
					'label'   => __( 'Price', 'kbroo-studio' ),
					'default' => '39.99',
				),
				'currency_format'        => $pricing + array(
					'type'    => 'select',
					'label'   => __( 'Currency format', 'kbroo-studio' ),
					'default' => '',
					'options' => array(
						''  => '1,234.56 (' . __( 'Default', 'kbroo-studio' ) . ')',
						',' => '1.234,56',
					),
				),
				'sale'                   => $pricing + array(
					'type'    => 'switcher',
					'label'   => __( 'Sale', 'kbroo-studio' ),
					'default' => '',
				),
				'original_price'         => $pricing + array(
					'type'      => 'text',
					'label'     => __( 'Original price', 'kbroo-studio' ),
					'default'   => '59',
					'condition' => array( 'sale' => 'yes' ),
				),
				'period'                 => $pricing + array(
					'type'    => 'text',
					'label'   => __( 'Period', 'kbroo-studio' ),
					'default' => __( 'Monthly', 'kbroo-studio' ),
				),

				'features_list'          => $features + array(
					'type'        => 'repeater',
					'label'       => __( 'Features', 'kbroo-studio' ),
					'item_label'  => __( 'Feature', 'kbroo-studio' ),
					'title_field' => 'item_text',
					'default'     => array(
						$this->feature( 'p7a1c01', __( 'List item #1', 'kbroo-studio' ) ),
						$this->feature( 'p7a1c02', __( 'List item #2', 'kbroo-studio' ) ),
						$this->feature( 'p7a1c03', __( 'List item #3', 'kbroo-studio' ) ),
					),
					'fields'      => array(
						'item_text'          => array(
							'type'    => 'text',
							'label'   => __( 'Text', 'kbroo-studio' ),
							'default' => __( 'List item', 'kbroo-studio' ),
						),
						'selected_item_icon' => array(
							'type'    => 'icons',
							'label'   => __( 'Icon', 'kbroo-studio' ),
							'default' => array(
								'value'   => 'far fa-circle-check',
								'library' => 'fa-regular',
							),
						),
						'item_icon_color'    => array(
							'type'      => 'color',
							'label'     => __( 'Icon colour', 'kbroo-studio' ),
							'default'   => '',
							'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .kbroo-price-table__feature-icon' => 'color: {{VALUE}};' ),
						),
					),
				),

				'button_text'            => $footer + array(
					'type'    => 'text',
					'label'   => __( 'Button text', 'kbroo-studio' ),
					'default' => __( 'Click here', 'kbroo-studio' ),
				),
				'link'                   => $footer + array(
					'type'  => 'url',
					'label' => __( 'Link', 'kbroo-studio' ),
				),
				'footer_additional_info' => $footer + array(
					'type'    => 'textarea',
					'rows'    => 2,
					'label'   => __( 'Additional info', 'kbroo-studio' ),
					'default' => __( 'This is text element', 'kbroo-studio' ),
				),

				'show_ribbon'                => $ribbon + array(
					'type'    => 'switcher',
					'label'   => __( 'Show ribbon', 'kbroo-studio' ),
					'default' => 'yes',
				),
				'ribbon_title'               => $ribbon + array(
					'type'      => 'text',
					'label'     => __( 'Title', 'kbroo-studio' ),
					'default'   => __( 'Popular', 'kbroo-studio' ),
					'condition' => array( 'show_ribbon' => 'yes' ),
				),
				'ribbon_horizontal_position' => $ribbon + array(
					'type'      => 'select',
					'label'     => __( 'Position', 'kbroo-studio' ),
					'default'   => 'right',
					'options'   => array(
						'left'  => __( 'Left', 'kbroo-studio' ),
						'right' => __( 'Right', 'kbroo-studio' ),
					),
					'condition' => array( 'show_ribbon' => 'yes' ),
				),

				'header_bg_color'  => $color( $s_header, __( 'Background colour', 'kbroo-studio' ), $w . '__header', 'background-color' ),
				'header_padding'   => $padding( $s_header, $w . '__header' ),
				'heading_color'    => $color( $s_header, __( 'Title colour', 'kbroo-studio' ), $w . '__heading' ),
			),
			ControlGroups::typography( 'heading_typography', $w . '__heading', $style( __( 'Title typography', 'kbroo-studio' ) ) ),
			array(
				'sub_heading_color' => $color( $s_header, __( 'Description colour', 'kbroo-studio' ), $w . '__subheading' ),
			),
			ControlGroups::typography( 'sub_heading_typography', $w . '__subheading', $style( __( 'Description typography', 'kbroo-studio' ) ) ),
			array(
				'pricing_element_bg_color' => $color( $s_pricing, __( 'Background colour', 'kbroo-studio' ), $w . '__price', 'background-color' ),
				'pricing_element_padding'  => $padding( $s_pricing, $w . '__price' ),
				'price_color'              => $color(
					$s_pricing,
					__( 'Colour', 'kbroo-studio' ),
					$w . '__currency, ' . $w . '__integer-part, ' . $w . '__fractional-part'
				),
			),
			ControlGroups::typography( 'price_typography', $w . '__price', $style( __( 'Price typography', 'kbroo-studio' ) ) ),
			array(
				'currency_size'                     => $s_pricing + array(
					'type'        => 'slider',
					'label'       => __( 'Currency size (% of the price)', 'kbroo-studio' ),
					'units'       => array( 'px' ),
					'min'         => 0,
					'max'         => 100,
					'selectors'   => array( $w . '__currency' => 'font-size: calc({{SIZE}}em / 100);' ),
				),
				'currency_position'                 => $s_pricing + array(
					'type'    => 'select',
					'label'   => __( 'Currency position', 'kbroo-studio' ),
					'default' => 'before',
					'options' => array(
						'before' => __( 'Before', 'kbroo-studio' ),
						'after'  => __( 'After', 'kbroo-studio' ),
					),
				),
				'currency_vertical_position'        => $s_pricing + array(
					'type'                 => 'select',
					'label'                => __( 'Currency vertical position', 'kbroo-studio' ),
					'default'              => 'top',
					'options'              => $vertical,
					'selectors_dictionary' => $v_css,
					'selectors'            => array( $w . '__currency' => 'align-self: {{VALUE}};' ),
				),
				'fractional_part_size'              => $s_pricing + array(
					'type'      => 'slider',
					'label'     => __( 'Fractional part size (% of the price)', 'kbroo-studio' ),
					'units'     => array( 'px' ),
					'min'       => 0,
					'max'       => 100,
					'selectors' => array( $w . '__fractional-part' => 'font-size: calc({{SIZE}}em / 100);' ),
				),
				'fractional_part_vertical_position' => $s_pricing + array(
					'type'                 => 'select',
					'label'                => __( 'Fractional part vertical position', 'kbroo-studio' ),
					'default'              => 'top',
					'options'              => $vertical,
					'selectors_dictionary' => $v_css,
					'selectors'            => array( $w . '__after-price' => 'justify-content: {{VALUE}};' ),
				),
				'original_price_color'              => $color( $s_pricing + array( 'condition' => array( 'sale' => 'yes' ) ), __( 'Original price colour', 'kbroo-studio' ), $w . '__original-price' ),
			),
			ControlGroups::typography( 'original_price_typography', $w . '__original-price', $style( __( 'Original price typography', 'kbroo-studio' ), array( 'condition' => array( 'sale' => 'yes' ) ) ) ),
			array(
				'original_price_vertical_position' => $s_pricing + array(
					'type'                 => 'select',
					'label'                => __( 'Original price vertical position', 'kbroo-studio' ),
					'default'              => 'bottom',
					'options'              => $vertical,
					'condition'            => array( 'sale' => 'yes' ),
					'selectors_dictionary' => $v_css,
					'selectors'            => array( $w . '__original-price' => 'align-self: {{VALUE}};' ),
				),
				'period_color'                     => $color( $s_pricing, __( 'Period colour', 'kbroo-studio' ), $w . '__period' ),
			),
			ControlGroups::typography( 'period_typography', $w . '__period', $style( __( 'Period typography', 'kbroo-studio' ) ) ),
			array(
				'period_position' => $s_pricing + array(
					'type'    => 'select',
					'label'   => __( 'Period position', 'kbroo-studio' ),
					'default' => 'below',
					'options' => array(
						'below'  => __( 'Below the price', 'kbroo-studio' ),
						'beside' => __( 'Beside the price', 'kbroo-studio' ),
					),
				),

				'features_list_bg_color'  => $color( $s_features, __( 'Background colour', 'kbroo-studio' ), $w . '__features-list', 'background-color' ),
				'features_list_padding'   => $padding( $s_features, $w . '__features-list' ),
				'features_list_color'     => $color( $s_features, __( 'Text colour', 'kbroo-studio' ), $w . '__features-list' ),
			),
			ControlGroups::typography( 'features_list_typography', $w . '__features-list li', $style( __( 'Features typography', 'kbroo-studio' ) ) ),
			array(
				'features_list_alignment' => $s_features + array(
					'type'                 => 'select',
					'label'                => __( 'Alignment', 'kbroo-studio' ),
					'default'              => '',
					'responsive'           => true,
					'options'              => array(
						''       => __( 'Default', 'kbroo-studio' ),
						'left'   => __( 'Left', 'kbroo-studio' ),
						'center' => __( 'Center', 'kbroo-studio' ),
						'right'  => __( 'Right', 'kbroo-studio' ),
					),
					'selectors_dictionary' => array(
						'left'   => 'flex-start',
						'center' => 'center',
						'right'  => 'flex-end',
					),
					'selectors'            => array( $w . '__feature-inner' => 'justify-content: {{VALUE}};' ),
				),
				'item_width'              => $s_features + array(
					'type'      => 'slider',
					'label'     => __( 'Width (%)', 'kbroo-studio' ),
					'units'     => array( '%' ),
					'min'       => 25,
					'max'       => 100,
					'selectors' => array( $w . '__feature-inner' => 'margin-left: calc((100% - {{SIZE}}%) / 2); margin-right: calc((100% - {{SIZE}}%) / 2);' ),
				),
				'list_divider'            => $s_features + array(
					'type'    => 'switcher',
					'label'   => __( 'Divider', 'kbroo-studio' ),
					'default' => 'yes',
				),
				'divider_style'           => $s_features + array(
					'type'      => 'select',
					'label'     => __( 'Divider style', 'kbroo-studio' ),
					'default'   => 'solid',
					'condition' => array( 'list_divider' => 'yes' ),
					'options'   => array(
						'solid'  => __( 'Solid', 'kbroo-studio' ),
						'double' => __( 'Double', 'kbroo-studio' ),
						'dotted' => __( 'Dotted', 'kbroo-studio' ),
						'dashed' => __( 'Dashed', 'kbroo-studio' ),
					),
					'selectors' => array( $w . '__features-list li::before' => 'border-top-style: {{VALUE}};' ),
				),
				'divider_color'           => $s_features + array(
					'type'      => 'color',
					'label'     => __( 'Divider colour', 'kbroo-studio' ),
					'default'   => '',
					'condition' => array( 'list_divider' => 'yes' ),
					'selectors' => array( $w . '__features-list li::before' => 'border-top-color: {{VALUE}};' ),
				),
				'divider_weight'          => $s_features + array(
					'type'      => 'slider',
					'label'     => __( 'Divider weight', 'kbroo-studio' ),
					'units'     => array( 'px' ),
					'min'       => 1,
					'max'       => 10,
					'condition' => array( 'list_divider' => 'yes' ),
					'selectors' => array( $w . '__features-list li::before' => 'border-top-width: {{SIZE}}{{UNIT}};' ),
				),
				'divider_width'           => $s_features + array(
					'type'      => 'slider',
					'label'     => __( 'Divider width (%)', 'kbroo-studio' ),
					'units'     => array( '%' ),
					'condition' => array( 'list_divider' => 'yes' ),
					'selectors' => array( $w . '__features-list li::before' => 'margin-left: calc((100% - {{SIZE}}%) / 2); margin-right: calc((100% - {{SIZE}}%) / 2);' ),
				),
				'divider_gap'             => $s_features + array(
					'type'      => 'slider',
					'label'     => __( 'Divider gap', 'kbroo-studio' ),
					'units'     => array( 'px' ),
					'condition' => array( 'list_divider' => 'yes' ),
					'selectors' => array( $w . '__features-list li::before' => 'margin-top: {{SIZE}}{{UNIT}}; margin-bottom: {{SIZE}}{{UNIT}};' ),
				),

				'footer_bg_color'               => $color( $s_footer, __( 'Background colour', 'kbroo-studio' ), $w . '__footer', 'background-color' ),
				'footer_padding'                => $padding( $s_footer, $w . '__footer' ),
				'button_size'                   => $s_footer + array(
					'type'    => 'select',
					'label'   => __( 'Button size', 'kbroo-studio' ),
					'default' => 'md',
					'options' => array(
						'xs' => __( 'Extra small', 'kbroo-studio' ),
						'sm' => __( 'Small', 'kbroo-studio' ),
						'md' => __( 'Medium', 'kbroo-studio' ),
						'lg' => __( 'Large', 'kbroo-studio' ),
						'xl' => __( 'Extra large', 'kbroo-studio' ),
					),
				),
				'button_text_color'             => $color( $s_footer, __( 'Button text colour', 'kbroo-studio' ), $button ),
			),
			ControlGroups::typography( 'button_typography', $button, $style( __( 'Button typography', 'kbroo-studio' ) ) ),
			array(
				'button_background_color' => $color( $s_footer, __( 'Button background colour', 'kbroo-studio' ), $button, 'background-color' ),
			),
			ControlGroups::border( $button, $s_footer, 'button_border' ),
			array(
				'button_text_padding'           => $padding( $s_footer, $button ),
				'button_hover_color'            => $color( $s_hover, __( 'Text colour', 'kbroo-studio' ), $button . ':hover' ),
				'button_background_hover_color' => $color( $s_hover, __( 'Background colour', 'kbroo-studio' ), $button . ':hover', 'background-color' ),
				'button_hover_border_color'     => $color( $s_hover, __( 'Border colour', 'kbroo-studio' ), $button . ':hover', 'border-color' ),
			),
			$this->renamed( ControlGroups::hover_animation( $button, $s_hover ), 'button_hover_animation' ),
			array(
				'additional_info_color'  => $color( $s_footer, __( 'Additional info colour', 'kbroo-studio' ), $w . '__additional_info' ),
				'additional_info_margin' => $s_footer + array(
					'type'       => 'dimensions',
					'label'      => __( 'Additional info margin', 'kbroo-studio' ),
					'units'      => array( 'px', 'em', '%' ),
					'selectors'  => array( $w . '__additional_info' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				),
			),
			ControlGroups::typography( 'additional_info_typography', $w . '__additional_info', $style( __( 'Additional info typography', 'kbroo-studio' ) ) ),
			array(
				'ribbon_bg_color'   => $color( $s_ribbon, __( 'Background colour', 'kbroo-studio' ), $w . '__ribbon-inner', 'background-color' ),
				'ribbon_distance'   => $s_ribbon + array(
					'type'      => 'slider',
					'label'     => __( 'Distance', 'kbroo-studio' ),
					'units'     => array( 'px' ),
					'min'       => 0,
					'max'       => 50,
					'selectors' => array( $w . '__ribbon-inner' => 'margin-top: {{SIZE}}{{UNIT}}; transform: translateY(-50%) translateX(-50%) translateX({{SIZE}}{{UNIT}}) rotate(-45deg);' ),
				),
				'ribbon_text_color' => $color( $s_ribbon, __( 'Text colour', 'kbroo-studio' ), $w . '__ribbon-inner' ),
			),
			ControlGroups::typography( 'ribbon_typography', $w . '__ribbon-inner', $style( __( 'Ribbon typography', 'kbroo-studio' ), array( 'condition' => array( 'show_ribbon' => 'yes' ) ) ) ),
			ControlGroups::box_shadow( $w . '__ribbon-inner', $s_ribbon )
		);
	}

	private function feature( string $id, string $text ): array {
		return array(
			'_id'                => $id,
			'item_text'          => $text,
			'selected_item_icon' => array(
				'value'   => 'far fa-circle-check',
				'library' => 'fa-regular',
			),
		);
	}

	/**
	 * A group's single control under another setting name.
	 */
	private function renamed( array $group, string $name ): array {
		return array( $name => reset( $group ) );
	}

	/** The currency symbol's HTML, or ''. */
	private static function symbol( array $settings ): string {
		$symbol = (string) $settings['currency_symbol'];
		if ( 'custom' === $symbol ) {
			return esc_html( (string) $settings['currency_symbol_custom'] );
		}
		return self::SYMBOLS[ $symbol ] ?? '';
	}

	public function render( array $settings ): string {
		$symbol   = self::symbol( $settings );
		$price    = explode( ',' === $settings['currency_format'] ? ',' : '.', (string) $settings['price'], 2 );
		$integer  = $price[0];
		$fraction = $price[1] ?? '';
		$after    = 'after' === $settings['currency_position'];
		$currency = '' !== $symbol ? '<span class="kbroo-price-table__currency">' . $symbol . '</span>' : '';
		$period   = '' !== trim( (string) $settings['period'] ) ? '<span class="kbroo-price-table__period">' . esc_html( $settings['period'] ) . '</span>' : '';
		$beside   = 'beside' === $settings['period_position'];
		$tag      = in_array( $settings['heading_tag'], self::TAGS, true ) ? $settings['heading_tag'] : 'h3';

		$html = '';
		if ( '' !== trim( (string) $settings['heading'] ) || '' !== trim( (string) $settings['sub_heading'] ) ) {
			$html .= '<div class="kbroo-price-table__header">';
			if ( '' !== trim( (string) $settings['heading'] ) ) {
				$html .= sprintf( '<%1$s class="kbroo-price-table__heading">%2$s</%1$s>', $tag, esc_html( $settings['heading'] ) );
			}
			if ( '' !== trim( (string) $settings['sub_heading'] ) ) {
				$html .= '<span class="kbroo-price-table__subheading">' . esc_html( $settings['sub_heading'] ) . '</span>';
			}
			$html .= '</div>';
		}

		$html .= '<div class="kbroo-price-table__price">';
		if ( 'yes' === $settings['sale'] && '' !== trim( (string) $settings['original_price'] ) ) {
			$original = esc_html( $settings['original_price'] );
			$html    .= '<div class="kbroo-price-table__original-price">' . ( $after ? $original . $symbol : $symbol . $original ) . '</div>';
		}
		if ( ! $after ) {
			$html .= $currency;
		}
		if ( '' !== $integer ) {
			$html .= '<span class="kbroo-price-table__integer-part">' . esc_html( $integer ) . '</span>';
		}
		if ( '' !== $fraction || ( $beside && '' !== $period ) ) {
			$html .= '<div class="kbroo-price-table__after-price">';
			if ( '' !== $fraction ) {
				$html .= '<span class="kbroo-price-table__fractional-part">' . esc_html( $fraction ) . '</span>';
			}
			if ( $beside ) {
				$html .= $period;
			}
			$html .= '</div>';
		}
		if ( $after ) {
			$html .= $currency;
		}
		if ( ! $beside ) {
			$html .= $period;
		}
		$html .= '</div>';

		$items = '';
		foreach ( is_array( $settings['features_list'] ) ? $settings['features_list'] : array() as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$svg    = Icons::svg( $item['selected_item_icon'] ?? array() );
			$items .= sprintf(
				'<li class="kbroo-repeater-item-%1$s"><div class="kbroo-price-table__feature-inner">%2$s<span>%3$s</span></div></li>',
				esc_attr( preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $item['_id'] ?? '' ) ) ),
				'' !== $svg ? '<span class="kbroo-price-table__feature-icon">' . $svg . '</span>' : '',
				esc_html( (string) ( $item['item_text'] ?? '' ) )
			);
		}
		if ( '' !== $items ) {
			$classes = 'kbroo-price-table__features-list' . ( 'yes' === $settings['list_divider'] ? ' kbroo-price-table__features-list--divider' : '' );
			$html   .= '<ul class="' . $classes . '">' . $items . '</ul>';
		}

		$button = '';
		if ( '' !== trim( (string) $settings['button_text'] ) ) {
			$size      = in_array( $settings['button_size'], Button::SIZES, true ) ? $settings['button_size'] : 'md';
			$link      = self::link_attributes( $settings['link'] );
			$btn_tag   = '' === $link ? 'span' : 'a';
			$button    = sprintf(
				'<%1$s class="kbroo-button kbroo-button--%2$s kbroo-price-table__button"%3$s>%4$s</%1$s>',
				$btn_tag,
				$size,
				$link,
				'<span class="kbroo-button__text">' . esc_html( $settings['button_text'] ) . '</span>'
			);
		}
		$info = '' !== trim( (string) $settings['footer_additional_info'] )
			? '<div class="kbroo-price-table__additional_info">' . wp_kses_post( nl2br( esc_html( $settings['footer_additional_info'] ) ) ) . '</div>'
			: '';
		if ( '' !== $button || '' !== $info ) {
			$html .= '<div class="kbroo-price-table__footer">' . $button . $info . '</div>';
		}

		$ribbon = '';
		if ( 'yes' === $settings['show_ribbon'] && '' !== trim( (string) $settings['ribbon_title'] ) ) {
			$ribbon = sprintf(
				'<div class="kbroo-price-table__ribbon kbroo-price-table__ribbon--%1$s"><div class="kbroo-price-table__ribbon-inner">%2$s</div></div>',
				'left' === $settings['ribbon_horizontal_position'] ? 'left' : 'right',
				esc_html( $settings['ribbon_title'] )
			);
		}

		return '<div class="kbroo-price-table">' . $html . $ribbon . '</div>';
	}
}
