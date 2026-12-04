<?php
/**
 * Reusable sets of controls (typography, border, background, the Advanced tab).
 *
 * Setting names follow Elementor's group controls, e.g. typography_font_size,
 * border_border, border_width, background_color.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

defined( 'ABSPATH' ) || exit;

final class ControlGroups {

	/**
	 * Typography controls applied to $selector.
	 *
	 * @param string $prefix   Setting name prefix, e.g. "typography".
	 * @param string $selector CSS selector, using {{WRAPPER}}.
	 * @param array  $base     Keys merged into every control (tab, section, condition).
	 */
	public static function typography( string $prefix, string $selector, array $base = array() ): array {
		$base = array_merge(
			array(
				'tab'     => 'style',
				'section' => __( 'Typography', 'kbroo-studio' ),
			),
			$base
		);

		$group    = $prefix . '_typography';
		$controls = array(
			$prefix . '_font_family'    => $base + array(
				'type'                 => 'select',
				'label'                => __( 'Font family', 'kbroo-studio' ),
				'default'              => '',
				'options'              => Fonts::options(),
				'selectors_dictionary' => Fonts::stacks(),
				'selectors'            => array( $selector => 'font-family: {{VALUE}};' ),
				'global_property'      => 'font-family',
			),
			$prefix . '_font_size'      => $base + array(
				'type'       => 'slider',
				'label'      => __( 'Font size', 'kbroo-studio' ),
				'units'      => array( 'px', 'em', 'rem', 'vw' ),
				'responsive' => true,
				'selectors'  => array( $selector => 'font-size: {{SIZE}}{{UNIT}};' ),
				'global_property' => 'font-size',
			),
			$prefix . '_font_weight'    => $base + array(
				'type'      => 'select',
				'label'     => __( 'Weight', 'kbroo-studio' ),
				'default'   => '',
				'options'   => array(
					''       => __( 'Default', 'kbroo-studio' ),
					'300'    => '300',
					'400'    => '400',
					'500'    => '500',
					'600'    => '600',
					'700'    => '700',
					'800'    => '800',
					'normal' => __( 'Normal', 'kbroo-studio' ),
					'bold'   => __( 'Bold', 'kbroo-studio' ),
				),
				'selectors' => array( $selector => 'font-weight: {{VALUE}};' ),
				'global_property' => 'font-weight',
			),
			$prefix . '_text_transform' => $base + array(
				'type'      => 'select',
				'label'     => __( 'Transform', 'kbroo-studio' ),
				'default'   => '',
				'options'   => array(
					''           => __( 'Default', 'kbroo-studio' ),
					'uppercase'  => __( 'Uppercase', 'kbroo-studio' ),
					'lowercase'  => __( 'Lowercase', 'kbroo-studio' ),
					'capitalize' => __( 'Capitalize', 'kbroo-studio' ),
					'none'       => __( 'Normal', 'kbroo-studio' ),
				),
				'selectors' => array( $selector => 'text-transform: {{VALUE}};' ),
				'global_property' => 'text-transform',
			),
			$prefix . '_font_style'     => $base + array(
				'type'            => 'select',
				'label'           => __( 'Style', 'kbroo-studio' ),
				'default'         => '',
				'options'         => array(
					''        => __( 'Default', 'kbroo-studio' ),
					'normal'  => __( 'Normal', 'kbroo-studio' ),
					'italic'  => __( 'Italic', 'kbroo-studio' ),
					'oblique' => __( 'Oblique', 'kbroo-studio' ),
				),
				'selectors'       => array( $selector => 'font-style: {{VALUE}};' ),
				'global_property' => 'font-style',
			),
			$prefix . '_text_decoration' => $base + array(
				'type'            => 'select',
				'label'           => __( 'Decoration', 'kbroo-studio' ),
				'default'         => '',
				'options'         => array(
					''             => __( 'Default', 'kbroo-studio' ),
					'underline'    => __( 'Underline', 'kbroo-studio' ),
					'overline'     => __( 'Overline', 'kbroo-studio' ),
					'line-through' => __( 'Line through', 'kbroo-studio' ),
					'none'         => __( 'None', 'kbroo-studio' ),
				),
				'selectors'       => array( $selector => 'text-decoration: {{VALUE}};' ),
				'global_property' => 'text-decoration',
			),
			$prefix . '_line_height'    => $base + array(
				'type'       => 'slider',
				'label'      => __( 'Line height', 'kbroo-studio' ),
				'units'      => array( 'em', 'px' ),
				'responsive' => true,
				'selectors'  => array( $selector => 'line-height: {{SIZE}}{{UNIT}};' ),
				'global_property' => 'line-height',
			),
			$prefix . '_letter_spacing' => $base + array(
				'type'       => 'slider',
				'label'      => __( 'Letter spacing', 'kbroo-studio' ),
				'units'      => array( 'px', 'em' ),
				'responsive' => true,
				'selectors'  => array( $selector => 'letter-spacing: {{SIZE}}{{UNIT}};' ),
				'global_property' => 'letter-spacing',
			),
		);

		// Every property can come from a global font linked under
		// __globals__[ "<prefix>_typography" ]; the element's own values win.
		foreach ( $controls as $key => $control ) {
			$controls[ $key ]['global_group'] = $group;
		}
		return $controls;
	}

	/**
	 * Border controls applied to $selector.
	 *
	 * @param string $selector CSS selector, using {{WRAPPER}}.
	 * @param array  $base     Keys merged into every control.
	 * @param string $prefix   Setting name prefix: "border" gives border_border,
	 *                         border_width, border_color and border_radius, as in
	 *                         Elementor; the image widget uses "image_border".
	 */
	public static function border( string $selector, array $base = array(), string $prefix = 'border' ): array {
		$base = array_merge(
			array(
				'tab'     => 'style',
				'section' => __( 'Border', 'kbroo-studio' ),
			),
			$base
		);
		$when = array( 'condition' => array_merge( $base['condition'] ?? array(), array( $prefix . '_border!' => '' ) ) );

		return array(
			$prefix . '_border' => $base + array(
				'type'      => 'select',
				'label'     => __( 'Border type', 'kbroo-studio' ),
				'default'   => '',
				'options'   => array(
					''       => __( 'None', 'kbroo-studio' ),
					'solid'  => __( 'Solid', 'kbroo-studio' ),
					'dashed' => __( 'Dashed', 'kbroo-studio' ),
					'dotted' => __( 'Dotted', 'kbroo-studio' ),
					'double' => __( 'Double', 'kbroo-studio' ),
				),
				'selectors' => array( $selector => 'border-style: {{VALUE}};' ),
			),
			$prefix . '_width'  => $when + $base + array(
				'type'       => 'dimensions',
				'label'      => __( 'Border width', 'kbroo-studio' ),
				'units'      => array( 'px' ),
				'responsive' => true,
				'selectors'  => array( $selector => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			),
			$prefix . '_color'  => $when + $base + array(
				'type'      => 'color',
				'label'     => __( 'Border color', 'kbroo-studio' ),
				'default'   => '',
				'selectors' => array( $selector => 'border-color: {{VALUE}};' ),
			),
			$prefix . '_radius' => $base + array(
				'type'       => 'dimensions',
				'label'      => __( 'Border radius', 'kbroo-studio' ),
				'units'      => array( 'px', '%' ),
				'responsive' => true,
				'selectors'  => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			),
		);
	}

	/**
	 * Box shadow (Elementor's box_shadow group). Elementor keeps the shadow
	 * in one value, { horizontal, vertical, blur, spread, color }; here
	 * each part is its own control (the converter splits it):
	 * <prefix>_box_shadow_type, _horizontal, _vertical, _blur, _spread,
	 * _color and _position.
	 *
	 * @param string $prefix "box_shadow" for sections, columns and
	 *                       containers, "_box_shadow" for widgets.
	 */
	public static function box_shadow( string $selector, array $base = array(), string $prefix = 'box_shadow' ): array {
		$p    = $prefix . '_box_shadow';
		$base = array_merge(
			array(
				'tab'     => 'style',
				'section' => __( 'Box shadow', 'kbroo-studio' ),
			),
			$base
		);
		$on     = array( 'condition' => array_merge( $base['condition'] ?? array(), array( $p . '_type' => 'yes' ) ) ) + $base;
		$slider = function ( string $label, $default, int $min, int $max ) use ( $on ) {
			return $on + array(
				'type'    => 'slider',
				'label'   => $label,
				'units'   => array( 'px' ),
				'min'     => $min,
				'max'     => $max,
				'default' => array(
					'unit' => 'px',
					'size' => $default,
				),
			);
		};
		$parts = "{{{$p}_horizontal.SIZE}}px {{{$p}_vertical.SIZE}}px {{{$p}_blur.SIZE}}px {{{$p}_spread.SIZE}}px";
		return array(
			$p . '_type'       => $base + array(
				'type'    => 'switcher',
				'label'   => __( 'Box shadow', 'kbroo-studio' ),
				'default' => '',
			),
			$p . '_horizontal' => $slider( __( 'Horizontal', 'kbroo-studio' ), 0, -100, 100 ),
			$p . '_vertical'   => $slider( __( 'Vertical', 'kbroo-studio' ), 0, -100, 100 ),
			$p . '_blur'       => $slider( __( 'Blur', 'kbroo-studio' ), 10, 0, 100 ),
			$p . '_spread'     => $slider( __( 'Spread', 'kbroo-studio' ), 0, -100, 100 ),
			$p . '_color'      => $on + array(
				'type'      => 'color',
				'label'     => __( 'Shadow colour', 'kbroo-studio' ),
				'default'   => '#00000080',
				'selectors' => array( $selector => "box-shadow: {$parts} {{VALUE}};" ),
			),
			$p . '_position'   => $on + array(
				'type'                 => 'select',
				'label'                => __( 'Position', 'kbroo-studio' ),
				'default'              => '',
				'options'              => array(
					''      => __( 'Outside', 'kbroo-studio' ),
					'inset' => __( 'Inside', 'kbroo-studio' ),
				),
				'selectors_dictionary' => array( 'inset' => 'inset' ),
				'selectors'            => array( $selector => "box-shadow: {{VALUE}} {$parts} {{{$p}_color.VALUE}};" ),
			),
		);
	}

	/**
	 * Text shadow (Elementor's text_shadow group). Elementor keeps it in one
	 * value, { horizontal, vertical, blur, color }; here each part has a
	 * control, named <prefix>_text_shadow_<part>. The Elementor converter
	 * splits it.
	 */
	public static function text_shadow( string $selector, array $base = array(), string $prefix = 'text_shadow' ): array {
		$p      = $prefix . '_text_shadow';
		$on     = array( 'condition' => array_merge( $base['condition'] ?? array(), array( $p . '_type' => 'yes' ) ) ) + $base;
		$slider = function ( string $label, $default, int $min, int $max ) use ( $on ) {
			return $on + array(
				'type'    => 'slider',
				'label'   => $label,
				'units'   => array( 'px' ),
				'min'     => $min,
				'max'     => $max,
				'default' => array(
					'unit' => 'px',
					'size' => $default,
				),
			);
		};
		return array(
			$p . '_type'       => $base + array(
				'type'    => 'switcher',
				'label'   => __( 'Text shadow', 'kbroo-studio' ),
				'default' => '',
			),
			$p . '_horizontal' => $slider( __( 'Horizontal', 'kbroo-studio' ), 0, -100, 100 ),
			$p . '_vertical'   => $slider( __( 'Vertical', 'kbroo-studio' ), 0, -100, 100 ),
			$p . '_blur'       => $slider( __( 'Blur', 'kbroo-studio' ), 10, 0, 100 ),
			$p . '_color'      => $on + array(
				'type'      => 'color',
				'label'     => __( 'Shadow colour', 'kbroo-studio' ),
				'default'   => '#0000004d',
				'selectors' => array( $selector => "text-shadow: {{{$p}_horizontal.SIZE}}px {{{$p}_vertical.SIZE}}px {{{$p}_blur.SIZE}}px {{VALUE}};" ),
			),
		);
	}

	/**
	 * Background controls in Elementor's shape: a type (classic colour and
	 * image, gradient or video) and its settings, e.g. background_background,
	 * background_color, background_image, background_gradient_angle.
	 *
	 * @param string $selector CSS selector, using {{WRAPPER}}.
	 * @param array  $base     Keys merged into every control.
	 * @param string $prefix   Setting name prefix ("background", "_background"
	 *                         for widgets, "background_overlay").
	 * @param array  $args     types: background types offered (classic,
	 *                         gradient, video); hover: selector for a second
	 *                         set of controls applied on hover ("<prefix>_hover").
	 */
	public static function background( string $selector, array $base = array(), string $prefix = 'background', array $args = array() ): array {
		$args = array_merge(
			array(
				'types' => array( 'classic', 'gradient' ),
				'hover' => null,
			),
			$args
		);
		$base = array_merge(
			array(
				'tab'     => 'style',
				'section' => __( 'Background', 'kbroo-studio' ),
			),
			$base
		);

		$controls = self::background_set( $selector, $base, $prefix, $args['types'] );
		if ( $args['hover'] ) {
			$hover    = array( 'section' => $base['section'] . ' ' . __( 'on hover', 'kbroo-studio' ) ) + $base;
			$controls = array_merge(
				$controls,
				self::background_set( $args['hover'], $hover, $prefix . '_hover', array_diff( $args['types'], array( 'video', 'slideshow' ) ) ),
				array(
					$prefix . '_hover_transition' => $hover + array(
						'type'      => 'slider',
						'label'     => __( 'Transition duration (s)', 'kbroo-studio' ),
						'units'     => array( 's' ),
						'condition' => array( $prefix . '_hover_background' => array( 'classic', 'gradient' ) ),
						'selectors' => array( $selector => 'transition: background {{SIZE}}s, border {{SIZE}}s, border-radius {{SIZE}}s, box-shadow {{SIZE}}s;' ),
					),
				)
			);
		}
		return $controls;
	}

	/**
	 * One background group (normal or hover).
	 *
	 * @param string[] $types Background types offered.
	 */
	private static function background_set( string $selector, array $base, string $p, array $types ): array {
		$type_labels = array(
			'classic'  => __( 'Colour or image', 'kbroo-studio' ),
			'gradient' => __( 'Gradient', 'kbroo-studio' ),
			'video'     => __( 'Video', 'kbroo-studio' ),
			'slideshow' => __( 'Slideshow', 'kbroo-studio' ),
		);
		$options     = array( '' => __( 'None', 'kbroo-studio' ) );
		foreach ( $types as $type ) {
			$options[ $type ] = $type_labels[ $type ];
		}

		$type     = $p . '_background';
		$colored  = array( 'condition' => array_merge( $base['condition'] ?? array(), array( $type => array( 'classic', 'gradient' ) ) ) ) + $base;
		$classic  = array( 'condition' => array_merge( $base['condition'] ?? array(), array( $type => 'classic' ) ) ) + $base;
		$gradient = array( 'condition' => array_merge( $base['condition'] ?? array(), array( $type => 'gradient' ) ) ) + $base;
		$stops    = "{{{$p}_color.VALUE}} {{{$p}_color_stop.SIZE}}{{{$p}_color_stop.UNIT}}, {{{$p}_color_b.VALUE}} {{{$p}_color_b_stop.SIZE}}{{{$p}_color_b_stop.UNIT}}";

		$positions = array(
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
		);

		$controls = array(
			$type                    => $base + array(
				'type'    => 'select',
				'label'   => __( 'Background type', 'kbroo-studio' ),
				'default' => '',
				'options' => $options,
			),
			$p . '_color'            => $colored + array(
				'type'      => 'color',
				'label'     => __( 'Colour', 'kbroo-studio' ),
				'default'   => '',
				'selectors' => array( $selector => 'background-color: {{VALUE}};' ),
			),
		);

		if ( in_array( 'gradient', $types, true ) ) {
			$linear   = array( 'condition' => $gradient['condition'] + array( $p . '_gradient_type' => 'linear' ) ) + $gradient;
			$radial   = array( 'condition' => $gradient['condition'] + array( $p . '_gradient_type' => 'radial' ) ) + $gradient;
			$controls = array_merge(
				$controls,
				array(
					$p . '_color_stop'        => $gradient + array(
						'type'    => 'slider',
						'label'   => __( 'Location', 'kbroo-studio' ),
						'units'   => array( '%' ),
						'default' => array(
							'unit' => '%',
							'size' => 0,
						),
					),
					$p . '_color_b'           => $gradient + array(
						'type'    => 'color',
						'label'   => __( 'Second colour', 'kbroo-studio' ),
						'default' => '#f2295b',
					),
					$p . '_color_b_stop'      => $gradient + array(
						'type'    => 'slider',
						'label'   => __( 'Location', 'kbroo-studio' ),
						'units'   => array( '%' ),
						'default' => array(
							'unit' => '%',
							'size' => 100,
						),
					),
					$p . '_gradient_type'     => $gradient + array(
						'type'    => 'select',
						'label'   => __( 'Gradient type', 'kbroo-studio' ),
						'default' => 'linear',
						'options' => array(
							'linear' => __( 'Linear', 'kbroo-studio' ),
							'radial' => __( 'Radial', 'kbroo-studio' ),
						),
					),
					$p . '_gradient_angle'    => $linear + array(
						'type'      => 'slider',
						'label'     => __( 'Angle', 'kbroo-studio' ),
						'units'     => array( 'deg' ),
						'default'   => array(
							'unit' => 'deg',
							'size' => 180,
						),
						'selectors' => array( $selector => "background-color: transparent; background-image: linear-gradient({{SIZE}}{{UNIT}}, {$stops});" ),
					),
					$p . '_gradient_position' => $radial + array(
						'type'      => 'select',
						'label'     => __( 'Position', 'kbroo-studio' ),
						'default'   => 'center center',
						'options'   => array_slice( $positions, 1 ),
						'selectors' => array( $selector => "background-color: transparent; background-image: radial-gradient(at {{VALUE}}, {$stops});" ),
					),
				)
			);
		}

		$custom_position = array( 'condition' => $classic['condition'] + array( $p . '_position' => 'initial' ) ) + $classic;
		$custom_size     = array( 'condition' => $classic['condition'] + array( $p . '_size' => 'initial' ) ) + $classic;

		$controls = array_merge(
			$controls,
			array(
				$p . '_image_source' => $classic + array(
					'type'        => 'select',
					'label'       => __( 'Image source', 'kbroo-studio' ),
					'default'     => '',
					'options'     => array(
						''         => __( 'The image chosen below', 'kbroo-studio' ),
						'featured' => __( 'The post\'s featured image', 'kbroo-studio' ),
					),
					'description' => __( 'In a single post template or loop item, each post shows its own featured image (the editor previews the image chosen below, which also shows when a post has none).', 'kbroo-studio' ),
				),
				$p . '_image'      => $classic + array(
					'type'       => 'media',
					'label'      => __( 'Image', 'kbroo-studio' ),
					'responsive' => true,
					'selectors'  => array( $selector => 'background-image: {{URL}};' ),
				),
				$p . '_position'   => $classic + array(
					'type'       => 'select',
					'label'      => __( 'Position', 'kbroo-studio' ),
					'default'    => '',
					'responsive' => true,
					'options'    => $positions + array( 'initial' => __( 'Custom', 'kbroo-studio' ) ),
					'selectors'  => array( $selector => 'background-position: {{VALUE}};' ),
				),
				$p . '_xpos'       => $custom_position + array(
					'type'       => 'slider',
					'label'      => __( 'X position', 'kbroo-studio' ),
					'units'      => array( 'px', '%', 'em', 'vw' ),
					'responsive' => true,
					'default'    => array(
						'unit' => 'px',
						'size' => 0,
					),
					'selectors'  => array( $selector => "background-position: {{SIZE}}{{UNIT}} {{{$p}_ypos.SIZE}}{{{$p}_ypos.UNIT}};" ),
				),
				$p . '_ypos'       => $custom_position + array(
					'type'       => 'slider',
					'label'      => __( 'Y position', 'kbroo-studio' ),
					'units'      => array( 'px', '%', 'em', 'vh' ),
					'responsive' => true,
					'default'    => array(
						'unit' => 'px',
						'size' => 0,
					),
					'selectors'  => array( $selector => "background-position: {{{$p}_xpos.SIZE}}{{{$p}_xpos.UNIT}} {{SIZE}}{{UNIT}};" ),
				),
				$p . '_attachment' => $classic + array(
					'type'      => 'select',
					'label'     => __( 'Attachment', 'kbroo-studio' ),
					'default'   => '',
					'options'   => array(
						''       => __( 'Default', 'kbroo-studio' ),
						'scroll' => __( 'Scroll', 'kbroo-studio' ),
						'fixed'  => __( 'Fixed', 'kbroo-studio' ),
					),
					'selectors' => array( $selector => 'background-attachment: {{VALUE}};' ),
				),
				$p . '_repeat'     => $classic + array(
					'type'       => 'select',
					'label'      => __( 'Repeat', 'kbroo-studio' ),
					'default'    => '',
					'responsive' => true,
					'options'    => array(
						''          => __( 'Default', 'kbroo-studio' ),
						'no-repeat' => __( 'No repeat', 'kbroo-studio' ),
						'repeat'    => __( 'Repeat', 'kbroo-studio' ),
						'repeat-x'  => __( 'Repeat across', 'kbroo-studio' ),
						'repeat-y'  => __( 'Repeat down', 'kbroo-studio' ),
					),
					'selectors'  => array( $selector => 'background-repeat: {{VALUE}};' ),
				),
				$p . '_size'       => $classic + array(
					'type'       => 'select',
					'label'      => __( 'Display size', 'kbroo-studio' ),
					'default'    => '',
					'responsive' => true,
					'options'    => array(
						''        => __( 'Default', 'kbroo-studio' ),
						'auto'    => __( 'Auto', 'kbroo-studio' ),
						'cover'   => __( 'Cover', 'kbroo-studio' ),
						'contain' => __( 'Contain', 'kbroo-studio' ),
						'initial' => __( 'Custom', 'kbroo-studio' ),
					),
					'selectors'  => array( $selector => 'background-size: {{VALUE}};' ),
				),
				$p . '_bg_width'   => $custom_size + array(
					'type'       => 'slider',
					'label'      => __( 'Width', 'kbroo-studio' ),
					'units'      => array( '%', 'px', 'vw' ),
					'responsive' => true,
					'default'    => array(
						'unit' => '%',
						'size' => 100,
					),
					'selectors'  => array( $selector => 'background-size: {{SIZE}}{{UNIT}} auto;' ),
				),
			)
		);

		if ( in_array( 'video', $types, true ) ) {
			$video    = array( 'condition' => array_merge( $base['condition'] ?? array(), array( $type => 'video' ) ) ) + $base;
			$controls = array_merge(
				$controls,
				array(
					$p . '_video_link'     => $video + array(
						'type'        => 'text',
						'label'       => __( 'Video link', 'kbroo-studio' ),
						'default'     => '',
						'description' => __( 'A YouTube or Vimeo link, or the address of an MP4 file.', 'kbroo-studio' ),
					),
					$p . '_video_start'    => $video + array(
						'type'  => 'number',
						'label' => __( 'Start time (seconds)', 'kbroo-studio' ),
						'min'   => 0,
					),
					$p . '_video_end'      => $video + array(
						'type'  => 'number',
						'label' => __( 'End time (seconds)', 'kbroo-studio' ),
						'min'   => 0,
					),
					$p . '_play_once'      => $video + array(
						'type'  => 'switcher',
						'label' => __( 'Play once', 'kbroo-studio' ),
					),
					$p . '_play_on_mobile' => $video + array(
						'type'  => 'switcher',
						'label' => __( 'Play on mobile', 'kbroo-studio' ),
					),
					$p . '_video_fallback' => $video + array(
						'type'        => 'media',
						'label'       => __( 'Fallback image', 'kbroo-studio' ),
						'description' => __( 'Shown while the video loads, and on phones unless it plays there.', 'kbroo-studio' ),
						'selectors'   => array( $selector => 'background: {{URL}} 50% 50%; background-size: cover;' ),
					),
				)
			);
		}

		if ( in_array( 'slideshow', $types, true ) ) {
			$show     = array( 'condition' => array_merge( $base['condition'] ?? array(), array( $type => 'slideshow' ) ) ) + $base;
			$image    = $selector . ' > .kbroo-bg-slideshow .kbroo-bg-slideshow__image';
			$controls = array_merge(
				$controls,
				array(
					$p . '_slideshow_gallery'                  => $show + array(
						'type'  => 'gallery',
						'label' => __( 'Images', 'kbroo-studio' ),
					),
					$p . '_slideshow_loop'                     => $show + array(
						'type'    => 'switcher',
						'label'   => __( 'Loop', 'kbroo-studio' ),
						'default' => 'yes',
					),
					$p . '_slideshow_slide_duration'           => $show + array(
						'type'    => 'number',
						'label'   => __( 'Time on each image (ms)', 'kbroo-studio' ),
						'default' => 5000,
						'min'     => 500,
						'max'     => 60000,
					),
					$p . '_slideshow_transition_duration'      => $show + array(
						'type'    => 'number',
						'label'   => __( 'Fade (ms)', 'kbroo-studio' ),
						'default' => 500,
						'min'     => 0,
						'max'     => 10000,
					),
					$p . '_slideshow_background_size'          => $show + array(
						'type'      => 'select',
						'label'     => __( 'Display size', 'kbroo-studio' ),
						'default'   => '',
						'options'   => array(
							''        => __( 'Default (cover)', 'kbroo-studio' ),
							'auto'    => __( 'Auto', 'kbroo-studio' ),
							'cover'   => __( 'Cover', 'kbroo-studio' ),
							'contain' => __( 'Contain', 'kbroo-studio' ),
						),
						'selectors' => array( $image => 'background-size: {{VALUE}};' ),
					),
					$p . '_slideshow_background_position'      => $show + array(
						'type'      => 'select',
						'label'     => __( 'Position', 'kbroo-studio' ),
						'default'   => '',
						'options'   => $positions,
						'selectors' => array( $image => 'background-position: {{VALUE}};' ),
					),
					$p . '_slideshow_ken_burns'                => $show + array(
						'type'    => 'switcher',
						'label'   => __( 'Ken Burns effect (slow zoom)', 'kbroo-studio' ),
						'default' => '',
					),
					$p . '_slideshow_ken_burns_zoom_direction' => array( 'condition' => $show['condition'] + array( $p . '_slideshow_ken_burns' => 'yes' ) ) + $show + array(
						'type'    => 'select',
						'label'   => __( 'Zoom', 'kbroo-studio' ),
						'default' => 'in',
						'options' => array(
							'in'  => __( 'In', 'kbroo-studio' ),
							'out' => __( 'Out', 'kbroo-studio' ),
						),
					),
				)
			);
		}

		return $controls;
	}

	/**
	 * Background overlay: a layer over the element's background and under
	 * its content, drawn by $selector (a ::before pseudo-element).
	 *
	 * @param string $selector       Overlay selector, e.g. "{{WRAPPER}}::before".
	 * @param string $hover_selector The same on hover.
	 */
	public static function overlay( string $selector, string $hover_selector ): array {
		$base    = array(
			'tab'     => 'style',
			'section' => __( 'Background overlay', 'kbroo-studio' ),
		);
		$hover   = array( 'section' => __( 'Background overlay on hover', 'kbroo-studio' ) ) + $base;
		$has     = array( 'condition' => array( 'background_overlay_background' => array( 'classic', 'gradient' ) ) );
		$has_hov = array( 'condition' => array( 'background_overlay_hover_background' => array( 'classic', 'gradient' ) ) );

		$opacity = array(
			'type'    => 'slider',
			'label'   => __( 'Opacity', 'kbroo-studio' ),
			'units'   => array( 'px' ),
			'min'     => 0,
			'max'     => 1,
			'step'    => 0.01,
			'default' => array(
				'unit' => 'px',
				'size' => 0.5,
			),
		);

		return array_merge(
			self::background( $selector, $base, 'background_overlay' ),
			array(
				'background_overlay_opacity' => $has + $base + $opacity + array(
					'selectors' => array( $selector => 'opacity: {{SIZE}};' ),
				),
				'overlay_blend_mode'         => $has + $base + array(
					'type'      => 'select',
					'label'     => __( 'Blend mode', 'kbroo-studio' ),
					'default'   => '',
					'options'   => array(
						''            => __( 'Normal', 'kbroo-studio' ),
						'multiply'    => 'Multiply',
						'screen'      => 'Screen',
						'overlay'     => 'Overlay',
						'darken'      => 'Darken',
						'lighten'     => 'Lighten',
						'color-dodge' => 'Color dodge',
						'saturation'  => 'Saturation',
						'color'       => 'Color',
						'luminosity'  => 'Luminosity',
					),
					'selectors' => array( $selector => 'mix-blend-mode: {{VALUE}};' ),
				),
			),
			// Elementor's CSS filters on the overlay (css_filters_*).
			self::css_filters( $selector, $has + $base ),
			self::background( $hover_selector, $hover, 'background_overlay_hover' ),
			array(
				'background_overlay_hover_opacity'    => $has_hov + $hover + $opacity + array(
					'selectors' => array( $hover_selector => 'opacity: {{SIZE}};' ),
				),
				'background_overlay_hover_transition' => $hover + array(
					'type'      => 'slider',
					'label'     => __( 'Transition duration (s)', 'kbroo-studio' ),
					'units'     => array( 's' ),
					'selectors' => array( $selector => 'transition: background {{SIZE}}s, border-radius {{SIZE}}s, opacity {{SIZE}}s;' ),
				),
			)
		);
	}

	/**
	 * CSS filters (Elementor's css_filters group): blur, brightness,
	 * contrast, saturation and hue, applied when the type is "custom".
	 *
	 * @param string $prefix "css_filters" or "css_filters_hover".
	 */
	public static function css_filters( string $selector, array $base, string $prefix = 'css_filters' ): array {
		$on     = array( 'condition' => array( $prefix . '_css_filter' => 'custom' ) ) + $base;
		$slider = function ( string $label, $default, int $max, string $unit = 'px' ) use ( $on ) {
			return $on + array(
				'type'    => 'slider',
				'label'   => $label,
				'units'   => array( $unit ),
				'min'     => 0,
				'max'     => $max,
				'default' => array(
					'unit' => $unit,
					'size' => $default,
				),
			);
		};
		$p      = $prefix;
		return array(
			$p . '_css_filter' => $base + array(
				'type'      => 'select',
				'label'     => __( 'CSS filters', 'kbroo-studio' ),
				'default'   => '',
				'options'   => array(
					''       => __( 'None', 'kbroo-studio' ),
					'custom' => __( 'Custom', 'kbroo-studio' ),
				),
				'selectors' => array(
					$selector => "filter: brightness({{{$p}_brightness.SIZE}}%) contrast({{{$p}_contrast.SIZE}}%) saturate({{{$p}_saturate.SIZE}}%) blur({{{$p}_blur.SIZE}}px) hue-rotate({{{$p}_hue.SIZE}}deg);",
				),
			),
			$p . '_blur'       => $slider( __( 'Blur', 'kbroo-studio' ), 0, 10 ),
			$p . '_brightness' => $slider( __( 'Brightness (%)', 'kbroo-studio' ), 100, 200 ),
			$p . '_contrast'   => $slider( __( 'Contrast (%)', 'kbroo-studio' ), 100, 200 ),
			$p . '_saturate'   => $slider( __( 'Saturation (%)', 'kbroo-studio' ), 100, 200 ),
			$p . '_hue'        => $slider( __( 'Hue (deg)', 'kbroo-studio' ), 0, 360 ),
		);
	}

	/** Elementor's hover animations that are a single transform. */
	const HOVER_ANIMATIONS = array(
		'grow'          => 'scale(1.1)',
		'shrink'        => 'scale(0.9)',
		'float'         => 'translateY(-8px)',
		'sink'          => 'translateY(8px)',
		'rotate'        => 'rotate(4deg)',
		'grow-rotate'   => 'scale(1.1) rotate(4deg)',
		'skew'          => 'skew(-10deg)',
		'skew-forward'  => 'skew(-10deg)',
		'skew-backward' => 'skew(10deg)',
		'bounce-in'     => 'scale(1.2)',
		'bounce-out'    => 'scale(0.8)',
	);

	/**
	 * Elementor's hover animations that play keyframes (see
	 * frontend.css, @keyframes kbroo-hover-*): name => animation.
	 */
	const HOVER_KEYFRAMES = array(
		'pulse'             => 'kbroo-hover-pulse 1s linear infinite',
		'pulse-grow'        => 'kbroo-hover-pulse-grow 0.3s linear infinite alternate',
		'pulse-shrink'      => 'kbroo-hover-pulse-shrink 0.3s linear infinite alternate',
		'push'              => 'kbroo-hover-push 0.3s linear 1',
		'pop'               => 'kbroo-hover-pop 0.3s linear 1',
		'bob'               => 'kbroo-hover-bob-float 0.3s ease-out forwards, kbroo-hover-bob 1.5s 0.3s ease-in-out infinite alternate',
		'hang'              => 'kbroo-hover-hang-sink 0.3s ease-out forwards, kbroo-hover-hang 1.5s 0.3s ease-in-out infinite alternate',
		'buzz'              => 'kbroo-hover-buzz 0.15s linear infinite',
		'buzz-out'          => 'kbroo-hover-buzz-out 0.75s linear 1',
		'wobble-vertical'   => 'kbroo-hover-wobble-vertical 1s ease-in-out 1',
		'wobble-horizontal' => 'kbroo-hover-wobble-horizontal 1s ease-in-out 1',
	);

	/** Whether Kbroo Studio has an Elementor hover animation. */
	public static function has_hover_animation( string $name ): bool {
		return isset( self::HOVER_ANIMATIONS[ $name ] ) || isset( self::HOVER_KEYFRAMES[ $name ] );
	}

	/**
	 * Hover animation (Elementor's hover_animation): a transform on hover,
	 * set through --kbroo-hover-transform on $selector, or keyframes, set
	 * through --kbroo-hover-animation.
	 */
	public static function hover_animation( string $selector, array $base ): array {
		$options    = array( '' => __( 'None', 'kbroo-studio' ) );
		$dictionary = array();
		foreach ( self::HOVER_ANIMATIONS as $name => $transform ) {
			$options[ $name ]    = ucfirst( str_replace( '-', ' ', $name ) );
			$dictionary[ $name ] = '--kbroo-hover-transform: ' . $transform . ';';
		}
		foreach ( self::HOVER_KEYFRAMES as $name => $animation ) {
			$options[ $name ]    = ucfirst( str_replace( '-', ' ', $name ) );
			$dictionary[ $name ] = '--kbroo-hover-animation: ' . $animation . ';';
		}
		return array(
			'hover_animation' => $base + array(
				'type'                 => 'select',
				'label'                => __( 'Hover animation', 'kbroo-studio' ),
				'default'              => '',
				'options'              => $options,
				'selectors_dictionary' => $dictionary,
				'selectors'            => array( $selector => '{{VALUE}}' ),
			),
		);
	}

	/**
	 * How a widget sizes itself (Elementor's _element_width): full width,
	 * inline (as wide as its content, so inline widgets sit side by side)
	 * or a custom width.
	 */
	public static function element_width(): array {
		$layout = array(
			'tab'     => 'advanced',
			'section' => __( 'Layout', 'kbroo-studio' ),
		);
		return array(
			'_element_width'        => $layout + array(
				'type'                 => 'select',
				'label'                => __( 'Width', 'kbroo-studio' ),
				'default'              => '',
				'responsive'           => true,
				'options'              => array(
					''        => __( 'Default', 'kbroo-studio' ),
					'inherit' => __( 'Full width', 'kbroo-studio' ),
					'auto'    => __( 'Inline (as wide as its content)', 'kbroo-studio' ),
					'initial' => __( 'Custom', 'kbroo-studio' ),
				),
				'selectors_dictionary' => array(
					'inherit' => 'width: 100%;',
					'auto'    => 'width: fit-content; flex-basis: auto;',
					'initial' => 'flex-basis: auto;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			),
			'_element_custom_width' => $layout + array(
				'type'       => 'slider',
				'label'      => __( 'Custom width', 'kbroo-studio' ),
				'units'      => array( '%', 'px', 'vw' ),
				'responsive' => true,
				'default'    => array(
					'unit' => '%',
					'size' => 50,
				),
				'condition'  => array( '_element_width' => 'initial' ),
				'selectors'  => array( '{{WRAPPER}}' => 'width: {{SIZE}}{{UNIT}};' ),
			),
		);
	}

	/**
	 * A widget's position (Elementor's _position group): in the flow, or
	 * absolute (placed over its column or container) or fixed (placed on
	 * the screen), moved from a side by an offset, with a z-index.
	 */
	public static function position(): array {
		$base   = array(
			'tab'     => 'advanced',
			'section' => __( 'Position', 'kbroo-studio' ),
		);
		$placed = array( 'condition' => array( '_position!' => '' ) ) + $base;
		$offset = function ( string $label, string $side, string $orientation, string $edge ) use ( $placed ) {
			return array( 'condition' => array( '_position!' => '', $orientation => $edge ) ) + $placed + array(
				'type'       => 'slider',
				'label'      => $label,
				'units'      => array( 'px', '%', 'vw', 'vh' ),
				'min'        => -1000,
				'max'        => 1000,
				'responsive' => true,
				'default'    => array(
					'unit' => 'px',
					'size' => 0,
				),
				'selectors'  => array( '{{WRAPPER}}' => $side . ': {{SIZE}}{{UNIT}};' ),
			);
		};
		$sides  = function ( string $label, string $start, string $end ) use ( $placed ) {
			return $placed + array(
				'type'    => 'select',
				'label'   => $label,
				'default' => 'start',
				'options' => array(
					'start' => $start,
					'end'   => $end,
				),
			);
		};
		return array(
			'_position'             => $base + array(
				'type'                 => 'select',
				'label'                => __( 'Position', 'kbroo-studio' ),
				'default'              => '',
				'options'              => array(
					''         => __( 'Default', 'kbroo-studio' ),
					'absolute' => __( 'Absolute (over its column or container)', 'kbroo-studio' ),
					'fixed'    => __( 'Fixed (on the screen)', 'kbroo-studio' ),
				),
				'selectors_dictionary' => array(
					'absolute' => 'position: absolute; z-index: 1;',
					'fixed'    => 'position: fixed; z-index: 1;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			),
			'_offset_orientation_h' => $sides( __( 'Horizontal from', 'kbroo-studio' ), __( 'Left', 'kbroo-studio' ), __( 'Right', 'kbroo-studio' ) ),
			'_offset_x'             => $offset( __( 'Offset', 'kbroo-studio' ), 'left', '_offset_orientation_h', 'start' ),
			'_offset_x_end'         => $offset( __( 'Offset', 'kbroo-studio' ), 'right', '_offset_orientation_h', 'end' ),
			'_offset_orientation_v' => $sides( __( 'Vertical from', 'kbroo-studio' ), __( 'Top', 'kbroo-studio' ), __( 'Bottom', 'kbroo-studio' ) ),
			'_offset_y'             => $offset( __( 'Offset', 'kbroo-studio' ), 'top', '_offset_orientation_v', 'start' ),
			'_offset_y_end'         => $offset( __( 'Offset', 'kbroo-studio' ), 'bottom', '_offset_orientation_v', 'end' ),
			'_z_index'              => $base + array(
				'type'       => 'number',
				'label'      => __( 'Z-index', 'kbroo-studio' ),
				'responsive' => true,
				'selectors'  => array( '{{WRAPPER}}' => 'z-index: {{VALUE}};' ),
			),
		);
	}

	/** Whether a widget's settings make it inline on any screen size. */
	public static function is_inline( array $settings ): bool {
		foreach ( array( '', '_tablet', '_mobile' ) as $suffix ) {
			if ( in_array( $settings[ '_element_width' . $suffix ] ?? '', array( 'auto', 'initial' ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * How a widget or container sits in a flexbox container (Elementor's
	 * flex item group, _flex_*): align self, order, and grow or shrink.
	 */
	public static function flex_item(): array {
		$base = array(
			'tab'        => 'advanced',
			'section'    => __( 'Position in its container', 'kbroo-studio' ),
			'responsive' => true,
		);
		return array(
			'_flex_align_self'   => $base + array(
				'type'      => 'select',
				'label'     => __( 'Align self', 'kbroo-studio' ),
				'default'   => '',
				'options'   => array(
					''           => __( 'Default', 'kbroo-studio' ),
					'flex-start' => __( 'Start', 'kbroo-studio' ),
					'center'     => __( 'Center', 'kbroo-studio' ),
					'flex-end'   => __( 'End', 'kbroo-studio' ),
					'stretch'    => __( 'Stretch', 'kbroo-studio' ),
				),
				'selectors' => array( '{{WRAPPER}}' => 'align-self: {{VALUE}};' ),
			),
			'_flex_order'        => $base + array(
				'type'                 => 'select',
				'label'                => __( 'Order', 'kbroo-studio' ),
				'default'              => '',
				'options'              => array(
					''       => __( 'Default', 'kbroo-studio' ),
					'start'  => __( 'First', 'kbroo-studio' ),
					'end'    => __( 'Last', 'kbroo-studio' ),
					'custom' => __( 'Custom', 'kbroo-studio' ),
				),
				'selectors_dictionary' => array(
					'start'  => 'order: -99999;',
					'end'    => 'order: 99999;',
					'custom' => '',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			),
			'_flex_order_custom' => $base + array(
				'type'      => 'number',
				'label'     => __( 'Custom order', 'kbroo-studio' ),
				'condition' => array( '_flex_order' => 'custom' ),
				'selectors' => array( '{{WRAPPER}}' => 'order: {{VALUE}};' ),
			),
			'_flex_size'         => $base + array(
				'type'                 => 'select',
				'label'                => __( 'Size', 'kbroo-studio' ),
				'default'              => '',
				'options'              => array(
					''       => __( 'Default', 'kbroo-studio' ),
					'none'   => __( 'Fixed (no grow or shrink)', 'kbroo-studio' ),
					'grow'   => __( 'Grow to fill space', 'kbroo-studio' ),
					'shrink' => __( 'Shrink to fit', 'kbroo-studio' ),
					'custom' => __( 'Custom', 'kbroo-studio' ),
				),
				'selectors_dictionary' => array(
					'none'   => 'flex-grow: 0; flex-shrink: 0;',
					'grow'   => 'flex-grow: 1; flex-shrink: 0;',
					'shrink' => 'flex-grow: 0; flex-shrink: 1;',
					'custom' => '',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			),
			'_flex_grow'         => $base + array(
				'type'      => 'number',
				'label'     => __( 'Flex grow', 'kbroo-studio' ),
				'min'       => 0,
				'condition' => array( '_flex_size' => 'custom' ),
				'selectors' => array( '{{WRAPPER}}' => 'flex-grow: {{VALUE}};' ),
			),
			'_flex_shrink'       => $base + array(
				'type'      => 'number',
				'label'     => __( 'Flex shrink', 'kbroo-studio' ),
				'min'       => 0,
				'condition' => array( '_flex_size' => 'custom' ),
				'selectors' => array( '{{WRAPPER}}' => 'flex-shrink: {{VALUE}};' ),
			),
		);
	}

	/**
	 * Mouse effects (Elementor Pro's motion_fx mouse settings): the element
	 * follows the pointer (mouse track) or tilts towards it (3D tilt), on
	 * computers. frontend.js reads them from data-kbroo-mouse.
	 */
	public static function mouse_effects( array $motion ): array {
		$on    = array( 'condition' => array( 'motion_fx_motion_fx_mouse' => 'yes' ) ) + $motion;
		$track = array( 'condition' => array( 'motion_fx_motion_fx_mouse' => 'yes', 'motion_fx_mouseTrack_effect' => 'yes' ) ) + $motion;
		$tilt  = array( 'condition' => array( 'motion_fx_motion_fx_mouse' => 'yes', 'motion_fx_tilt_effect' => 'yes' ) ) + $motion;
		$speed = function ( $default ) {
			return array(
				'type'    => 'slider',
				'label'   => __( 'Speed', 'kbroo-studio' ),
				'units'   => array( 'px' ),
				'min'     => 0,
				'max'     => 10,
				'step'    => 0.1,
				'default' => array(
					'unit' => 'px',
					'size' => $default,
				),
			);
		};
		return array(
			'motion_fx_motion_fx_mouse'      => $motion + array(
				'type'        => 'switcher',
				'label'       => __( 'Mouse effects', 'kbroo-studio' ),
				'default'     => '',
				'description' => __( 'Move with the pointer on computers. Skipped for visitors who ask for reduced motion.', 'kbroo-studio' ),
			),
			'motion_fx_mouseTrack_effect'    => $on + array(
				'type'    => 'switcher',
				'label'   => __( 'Mouse track', 'kbroo-studio' ),
				'default' => '',
			),
			'motion_fx_mouseTrack_direction' => $track + array(
				'type'    => 'select',
				'label'   => __( 'Direction', 'kbroo-studio' ),
				'default' => '',
				'options' => array(
					''         => __( 'Opposite', 'kbroo-studio' ),
					'negative' => __( 'Direct', 'kbroo-studio' ),
				),
			),
			'motion_fx_mouseTrack_speed'     => $track + $speed( 1 ),
			'motion_fx_tilt_effect'          => $on + array(
				'type'    => 'switcher',
				'label'   => __( '3D tilt', 'kbroo-studio' ),
				'default' => '',
			),
			'motion_fx_tilt_direction'       => $tilt + array(
				'type'    => 'select',
				'label'   => __( 'Direction', 'kbroo-studio' ),
				'default' => '',
				'options' => array(
					''         => __( 'Direct', 'kbroo-studio' ),
					'negative' => __( 'Opposite', 'kbroo-studio' ),
				),
			),
			'motion_fx_tilt_speed'           => $tilt + $speed( 4 ),
		);
	}

	/**
	 * The data-kbroo-mouse value for an element's mouse effects, or '' when
	 * it has none. The editor leaves them out, so the canvas stays still.
	 */
	public static function mouse_data( array $settings ): string {
		if ( 'yes' !== ( $settings['motion_fx_motion_fx_mouse'] ?? '' ) ) {
			return '';
		}
		$data = array();
		foreach ( array( 'track' => 'motion_fx_mouseTrack', 'tilt' => 'motion_fx_tilt' ) as $name => $prefix ) {
			if ( 'yes' !== ( $settings[ $prefix . '_effect' ] ?? '' ) ) {
				continue;
			}
			$speed         = $settings[ $prefix . '_speed' ]['size'] ?? '';
			$data[ $name ] = array(
				'speed'   => is_numeric( $speed ) ? max( 0, min( 10, 0 + $speed ) ) : ( 'tilt' === $name ? 4 : 1 ),
				'reverse' => 'negative' === ( $settings[ $prefix . '_direction' ] ?? '' ),
			);
		}
		return $data ? (string) wp_json_encode( $data ) : '';
	}

	/**
	 * Scrolling effects (Elementor Pro's motion_fx scrolling settings):
	 * the element moves up or down (vertical scroll) or sideways
	 * (horizontal scroll) as it passes through the screen. frontend.js
	 * reads them from data-kbroo-scroll.
	 */
	public static function scroll_effects( array $motion ): array {
		$on     = array( 'condition' => array( 'motion_fx_motion_fx_scrolling' => 'yes' ) ) + $motion;
		$fields = array(
			'motion_fx_motion_fx_scrolling' => $motion + array(
				'type'        => 'switcher',
				'label'       => __( 'Scrolling effects', 'kbroo-studio' ),
				'default'     => '',
				'description' => __( 'Move as the page scrolls. Skipped for visitors who ask for reduced motion.', 'kbroo-studio' ),
			),
		);
		$effects = array(
			'translateY' => array(
				__( 'Vertical scroll', 'kbroo-studio' ),
				array(
					''         => __( 'Up', 'kbroo-studio' ),
					'negative' => __( 'Down', 'kbroo-studio' ),
				),
			),
			'translateX' => array(
				__( 'Horizontal scroll', 'kbroo-studio' ),
				array(
					''         => __( 'To the left', 'kbroo-studio' ),
					'negative' => __( 'To the right', 'kbroo-studio' ),
				),
			),
		);
		foreach ( $effects as $name => $effect ) {
			$p     = 'motion_fx_' . $name;
			$shown = array( 'condition' => array( 'motion_fx_motion_fx_scrolling' => 'yes', $p . '_effect' => 'yes' ) ) + $motion;
			$fields[ $p . '_effect' ]        = $on + array(
				'type'    => 'switcher',
				'label'   => $effect[0],
				'default' => '',
			);
			$fields[ $p . '_direction' ]     = $shown + array(
				'type'    => 'select',
				'label'   => __( 'Direction', 'kbroo-studio' ),
				'default' => '',
				'options' => $effect[1],
			);
			$fields[ $p . '_speed' ]         = $shown + array(
				'type'    => 'slider',
				'label'   => __( 'Speed', 'kbroo-studio' ),
				'units'   => array( 'px' ),
				'min'     => 0,
				'max'     => 10,
				'step'    => 0.1,
				'default' => array(
					'unit' => 'px',
					'size' => 4,
				),
			);
			$fields[ $p . '_affectedRange' ] = $shown + array(
				'type'        => 'text',
				'label'       => __( 'Viewport (start-end %)', 'kbroo-studio' ),
				'description' => __( 'Where on the screen it moves, from 0 (entering at the bottom) to 100 (leaving at the top), e.g. 0-100.', 'kbroo-studio' ),
				'default'     => '',
			);
		}
		$fields['motion_fx_devices'] = $on + array(
			'type'    => 'multiselect',
			'label'   => __( 'Apply on', 'kbroo-studio' ),
			'default' => array( 'desktop', 'tablet' ),
			'options' => array(
				'desktop' => __( 'Desktop', 'kbroo-studio' ),
				'tablet'  => __( 'Tablet', 'kbroo-studio' ),
				'mobile'  => __( 'Mobile', 'kbroo-studio' ),
			),
		);
		return $fields;
	}

	/**
	 * The data-kbroo-scroll value for an element's scrolling effects, or ''
	 * when it has none.
	 */
	public static function scroll_data( array $settings ): string {
		if ( 'yes' !== ( $settings['motion_fx_motion_fx_scrolling'] ?? '' ) ) {
			return '';
		}
		$data = array();
		foreach ( array( 'y' => 'motion_fx_translateY', 'x' => 'motion_fx_translateX' ) as $axis => $p ) {
			if ( 'yes' !== ( $settings[ $p . '_effect' ] ?? '' ) ) {
				continue;
			}
			$speed = $settings[ $p . '_speed' ]['size'] ?? '';
			$range = array( 0, 100 );
			if ( preg_match( '/^\s*(\d{1,3})\s*-\s*(\d{1,3})\s*$/', (string) ( $settings[ $p . '_affectedRange' ] ?? '' ), $m ) ) {
				$range = array( min( 100, (int) $m[1] ), min( 100, (int) $m[2] ) );
			}
			$data[ $axis ] = array(
				'speed'   => is_numeric( $speed ) ? max( 0, min( 10, 0 + $speed ) ) : 4,
				'reverse' => 'negative' === ( $settings[ $p . '_direction' ] ?? '' ),
				'range'   => $range[0] < $range[1] ? $range : array( 0, 100 ),
			);
		}
		if ( ! $data ) {
			return '';
		}
		$devices         = $settings['motion_fx_devices'] ?? array( 'desktop', 'tablet' );
		$data['devices'] = array_values( array_intersect( is_array( $devices ) ? $devices : array(), array( 'desktop', 'tablet', 'mobile' ) ) );
		return (string) wp_json_encode( $data );
	}

	/** Entrance animations, by Elementor name. */
	const ENTRANCE_ANIMATIONS = array(
		'fadeIn', 'fadeInUp', 'fadeInDown', 'fadeInLeft', 'fadeInRight',
		'zoomIn', 'zoomInUp', 'zoomInDown', 'zoomInLeft', 'zoomInRight',
		'bounceIn', 'bounceInUp', 'bounceInDown', 'bounceInLeft', 'bounceInRight',
		'slideInUp', 'slideInDown', 'slideInLeft', 'slideInRight',
		'rotateIn', 'rotateInDownLeft', 'rotateInDownRight', 'rotateInUpLeft', 'rotateInUpRight',
		'lightSpeedIn', 'rollIn',
		'bounce', 'flash', 'pulse', 'rubberBand', 'shake', 'headShake', 'swing', 'tada', 'wobble', 'jello',
	);

	/**
	 * The Advanced tab every element has.
	 *
	 * @param string $prefix         '_' for widgets (Elementor's naming), '' for sections and columns.
	 * @param string $spacing_target Selector that margin and padding apply to.
	 * @param array  $padding_default Default padding value, or null for none.
	 */
	public static function advanced( string $prefix, string $spacing_target = '{{WRAPPER}}', $padding_default = null ): array {
		$layout  = array(
			'tab'     => 'advanced',
			'section' => __( 'Layout', 'kbroo-studio' ),
		);
		$padding = $layout + array(
			'type'       => 'dimensions',
			'label'      => __( 'Padding', 'kbroo-studio' ),
			'units'      => array( 'px', '%', 'em', 'rem' ),
			'responsive' => true,
			'selectors'  => array( $spacing_target => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		);
		if ( null !== $padding_default ) {
			$padding['default'] = $padding_default;
		}

		$motion  = array(
			'tab'     => 'advanced',
			'section' => __( 'Motion effects', 'kbroo-studio' ),
		);
		$animate = array( 'condition' => array( $prefix . 'animation!' => '' ) ) + $motion;
		$names   = array( '' => __( 'None', 'kbroo-studio' ) );
		foreach ( self::ENTRANCE_ANIMATIONS as $name ) {
			$names[ $name ] = ucfirst( strtolower( preg_replace( '/([a-z])([A-Z])/', '$1 $2', $name ) ) );
		}

		$visibility = array(
			'tab'     => 'advanced',
			'section' => __( 'Responsive', 'kbroo-studio' ),
			'type'    => 'switcher',
			'default' => '',
		);

		$before = array(
			$prefix . 'margin'      => $layout + array(
				'type'       => 'dimensions',
				'label'      => __( 'Margin', 'kbroo-studio' ),
				'units'      => array( 'px', '%', 'em', 'rem' ),
				'responsive' => true,
				// Columns take margin inside, as Elementor's do, so it never changes their width.
				'selectors'  => array( $spacing_target => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			),
			$prefix . 'padding'     => $padding,
			$prefix . 'element_id'  => $layout + array(
				'type'     => 'text',
				'label'    => __( 'CSS ID', 'kbroo-studio' ),
				'default'  => '',
				'sanitize' => 'id',
			),
			$prefix . 'css_classes' => $layout + array(
				'type'     => 'text',
				'label'    => __( 'CSS classes', 'kbroo-studio' ),
				'default'  => '',
				'sanitize' => 'classes',
			),
			$prefix . 'animation'       => $motion + array(
				'type'        => 'select',
				'label'       => __( 'Entrance animation', 'kbroo-studio' ),
				'default'     => '',
				'options'     => $names,
				'description' => __( 'Plays once when the element scrolls into view.', 'kbroo-studio' ),
			),
			'animation_duration'        => $animate + array(
				'type'    => 'select',
				'label'   => __( 'Animation duration', 'kbroo-studio' ),
				'default' => '',
				'options' => array(
					'slow' => __( 'Slow', 'kbroo-studio' ),
					''     => __( 'Normal', 'kbroo-studio' ),
					'fast' => __( 'Fast', 'kbroo-studio' ),
				),
			),
			$prefix . 'animation_delay' => $animate + array(
				'type'  => 'number',
				'label' => __( 'Animation delay (ms)', 'kbroo-studio' ),
				'min'   => 0,
				'max'   => 10000,
			),
			'hide_desktop'          => $visibility + array( 'label' => __( 'Hide on desktop', 'kbroo-studio' ) ),
			'hide_tablet'           => $visibility + array( 'label' => __( 'Hide on tablet', 'kbroo-studio' ) ),
			'hide_mobile'           => $visibility + array( 'label' => __( 'Hide on mobile', 'kbroo-studio' ) ),
		);

		return array_merge(
			$before,
			self::scroll_effects( $motion ),
			self::mouse_effects( $motion ),
			Visibility::controls(),
			array(
			'custom_css'            => array(
				'tab'         => 'advanced',
				'section'     => __( 'Custom CSS', 'kbroo-studio' ),
				'type'        => 'css',
				'label'       => __( 'CSS for this element', 'kbroo-studio' ),
				'description' => __( 'Write "selector" for this element, e.g. selector a { color: red; }', 'kbroo-studio' ),
				'default'     => '',
			),
			)
		);
	}

	/**
	 * Responsive text alignment.
	 */
	public static function align( string $selector, array $base = array() ): array {
		return $base + array(
			'type'       => 'select',
			'label'      => __( 'Alignment', 'kbroo-studio' ),
			'default'    => '',
			'responsive' => true,
			'options'    => array(
				''        => __( 'Default', 'kbroo-studio' ),
				'left'    => __( 'Left', 'kbroo-studio' ),
				'center'  => __( 'Center', 'kbroo-studio' ),
				'right'   => __( 'Right', 'kbroo-studio' ),
				'justify' => __( 'Justified', 'kbroo-studio' ),
			),
			'selectors'  => array( $selector => 'text-align: {{VALUE}};' ),
		);
	}
}
