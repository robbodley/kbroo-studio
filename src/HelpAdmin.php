<?php
/**
 * Kbroo Studio > Help: a guide to everything the plugin does, in the same
 * layout as the other Kbroo Studio pages. The side panel lists the topics;
 * each topic is a set of cards, with a button to the page it is about.
 * "Everything" shows every topic on one page, as a reminder of what Kbroo
 * Studio can do.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

defined( 'ABSPATH' ) || exit;

final class HelpAdmin {

	/** Admin page slug. */
	const PAGE = 'kbroo-help';

	/** Topic shown when none is picked. */
	const FIRST = 'start';

	/** Topic that shows every topic on one page. */
	const ALL = 'all';

	public function hooks(): void {
		// After the other pages, so it is added last; Admin::order_menu()
		// keeps it at the bottom of the menu.
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
	}

	public static function url( string $topic = '' ): string {
		return admin_url( 'admin.php?page=' . self::PAGE . ( '' !== $topic ? '&topic=' . $topic : '' ) );
	}

	public function menu(): void {
		add_submenu_page(
			Admin::MENU,
			__( 'Kbroo Studio help', 'kbroo-studio' ),
			__( 'Help', 'kbroo-studio' ),
			'edit_pages',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	public function render(): void {
		$topics = self::topics();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Picks a topic to show.
		$current = sanitize_key( wp_unslash( $_GET['topic'] ?? '' ) );
		if ( self::ALL !== $current && ! isset( $topics[ $current ] ) ) {
			$current = self::FIRST;
		}

		AdminUi::open(
			__( 'Help', 'kbroo-studio' ),
			__( 'How to use Kbroo Studio, and a reminder of everything it can do. Pick a topic on the left, or Everything to see them all on one page.', 'kbroo-studio' ),
			array(
				array( __( 'Overview', 'kbroo-studio' ), Admin::url() ),
				array( __( 'Release notes', 'kbroo-studio' ), 'https://github.com/robbodley/kbroo-studio/releases' ),
			),
			'help'
		);

		$nav = array(
			array( 'heading' => __( 'Topics', 'kbroo-studio' ) ),
			array(
				'label'   => __( 'Everything', 'kbroo-studio' ),
				'url'     => self::url( self::ALL ),
				'icon'    => 'dashicons-book',
				'current' => self::ALL === $current,
			),
		);
		foreach ( $topics as $slug => $topic ) {
			if ( ! empty( $topic['group'] ) ) {
				$nav[] = array( 'heading' => $topic['group'] );
			}
			$nav[] = array(
				'label'   => $topic['label'],
				'url'     => self::url( $slug ),
				'icon'    => $topic['icon'],
				'current' => $slug === $current,
			);
		}
		AdminUi::nav( $nav, __( 'Help topics', 'kbroo-studio' ) );

		if ( self::ALL === $current ) {
			foreach ( $topics as $topic ) {
				$this->topic( $topic );
			}
		} else {
			$this->topic( $topics[ $current ] );
		}

		printf(
			'<p class="kbroo-ui__help-version">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: plugin version. */
					__( 'This guide is for Kbroo Studio %s. It changes with each update.', 'kbroo-studio' ),
					KBROO_STUDIO_VERSION
				)
			)
		);
		AdminUi::close();
	}

	/** One topic: its heading, a line about it and its cards. */
	private function topic( array $topic ): void {
		AdminUi::title( $topic['label'] );
		if ( ! empty( $topic['intro'] ) ) {
			echo '<p class="kbroo-ui__help-intro">' . wp_kses( $topic['intro'], self::tags() ) . '</p>';
		}
		echo '<div class="kbroo-ui__grid kbroo-ui__grid--help">';
		foreach ( $topic['cards'] as $card ) {
			$body = '';
			if ( ! empty( $card['text'] ) ) {
				$body .= '<p>' . wp_kses( $card['text'], self::tags() ) . '</p>';
			}
			if ( ! empty( $card['points'] ) ) {
				$body .= '<ul class="kbroo-ui__help-list">';
				foreach ( $card['points'] as $point ) {
					$body .= '<li>' . wp_kses( $point, self::tags() ) . '</li>';
				}
				$body .= '</ul>';
			}
			$foot = '';
			if ( ! empty( $card['link'] ) ) {
				$foot = '<span class="kbroo-ui__foot-text"></span><a class="button" href="' . esc_url( $card['link'][1] ) . '">' . esc_html( $card['link'][0] ) . '</a>';
			}
			AdminUi::card(
				array(
					'title' => $card['title'],
					'body'  => $body,
					'foot'  => $foot,
				)
			);
		}
		echo '</div>';
	}

	/** HTML allowed in the guide's text. */
	private static function tags(): array {
		return array(
			'strong' => array(),
			'em'     => array(),
			'code'   => array(),
			'kbd'    => array(),
		);
	}

	/**
	 * The guide, by topic. Each topic has a label, a dashicon, an optional
	 * group (a heading above it in the side panel), an intro and cards; each
	 * card a title, text, points and a link [ label, url ].
	 */
	public static function topics(): array {
		$builder   = ThemeBuilderAdmin::url();
		$templates = TemplatesAdmin::url();
		$new_page  = wp_nonce_url( admin_url( 'admin-post.php?action=' . Admin::NEW_PAGE . '&post_type=page' ), Admin::NEW_PAGE );

		$topics = array(
			'start'     => array(
				'group' => __( 'Getting started', 'kbroo-studio' ),
				'label' => __( 'Getting started', 'kbroo-studio' ),
				'icon'  => 'dashicons-flag',
				'intro' => __( 'Kbroo Studio is a visual, drag-and-drop page builder. You build pages, posts and your site\'s header, footer and other parts in a full-screen editor, and see them as visitors will.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'The Kbroo Studio menu', 'kbroo-studio' ),
						'text'   => __( 'Every page under the menu has the same layout: a side panel to move around, and cards with live previews.', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Overview</strong>: your pages and posts built with Kbroo Studio, Site styles and Updates.', 'kbroo-studio' ),
							__( '<strong>Theme builder</strong>: your site\'s parts, such as the header, footer, single post and archive templates.', 'kbroo-studio' ),
							__( '<strong>Templates</strong>: saved sections and pages to build pages from.', 'kbroo-studio' ),
							__( '<strong>Form messages</strong>: messages sent through your forms.', 'kbroo-studio' ),
							__( '<strong>Move from Elementor</strong>: shown only while the Elementor plugin is active.', 'kbroo-studio' ),
							__( '<strong>Help</strong>: this guide.', 'kbroo-studio' ),
						),
						'link'   => array( __( 'Open the Overview', 'kbroo-studio' ), Admin::url() ),
					),
					array(
						'title'  => __( 'Open a page in the editor', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>New page</strong> on the Overview opens a blank page in the editor.', 'kbroo-studio' ),
							__( '<strong>Edit with Kbroo Studio</strong> in the block editor\'s sidebar (Summary panel), or under the title in the classic editor.', 'kbroo-studio' ),
							__( 'The <strong>Edit with Kbroo Studio</strong> link under each page in the Pages and Posts lists.', 'kbroo-studio' ),
							__( 'The <strong>Edit with Kbroo Studio</strong> link in the admin bar when you view a page on the site.', 'kbroo-studio' ),
						),
						'link'   => array( __( 'Start a new page', 'kbroo-studio' ), $new_page ),
					),
					array(
						'title'  => __( 'Pages built with Kbroo Studio in the WordPress editors', 'kbroo-studio' ),
						'text'   => __( 'Once a page is built with Kbroo Studio, the classic and block editors show a <em>Built with Kbroo Studio</em> notice and an Edit button in place of the page\'s text. That text is only a backup copy, so editing it there would change nothing.', 'kbroo-studio' ),
						'points' => array(
							__( 'The title, the other boxes and the sidebar settings still work there.', 'kbroo-studio' ),
							__( 'Saving there, or an autosave, leaves the page\'s layout as it is.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Kbroo Hello theme', 'kbroo-studio' ),
						'text'   => __( 'A near-blank theme made to go with Kbroo Studio, like Hello is for Elementor. It shows builder pages edge to edge with no theme title, and has Kbroo Canvas and Kbroo Full Width page templates. Kbroo Studio works with other themes too, classic or block.', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Appearance > Customize > Kbroo Hello</strong> can hide the theme\'s header, footer or stylesheet.', 'kbroo-studio' ),
							__( 'It updates from the same releases as the plugin (see Updates).', 'kbroo-studio' ),
						),
					),
				),
			),
			'editor'    => array(
				'group' => __( 'Building pages', 'kbroo-studio' ),
				'label' => __( 'The editor', 'kbroo-studio' ),
				'icon'  => 'dashicons-edit-large',
				'intro' => __( 'The widgets panel is on the left and your page on the right. Click anything on the page to edit its settings in the panel.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Building a layout', 'kbroo-studio' ),
						'text'   => __( 'Pages are made of sections (with columns) and flexbox containers. Both can hold widgets, inner sections and more containers, nested to any depth.', 'kbroo-studio' ),
						'points' => array(
							__( 'Drag a widget from the left panel into a column, or between sections to start a new one. Clicking a widget adds it after the selected element.', 'kbroo-studio' ),
							__( '<strong>Add section</strong> offers column structures: 100, 50/50, 33/33/33, 66/33, 33/66 and 25x4.', 'kbroo-studio' ),
							__( 'Hover toolbars duplicate, delete and add columns; drag sections and containers by their move handle.', 'kbroo-studio' ),
							__( 'Click the page title in the top bar to rename the page or template.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Settings tabs', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Content</strong>: what the element shows, such as text, images, links and list items.', 'kbroo-studio' ),
							__( '<strong>Style</strong>: colours, fonts, borders, shadows and backgrounds.', 'kbroo-studio' ),
							__( '<strong>Advanced</strong>: margin, padding, width and position, motion effects, show and hide, hide on devices, CSS ID and classes, and custom CSS.', 'kbroo-studio' ),
							__( 'Lists such as slides, icons and form fields are edited item by item: add, open, reorder, duplicate or remove each one.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Desktop, tablet and mobile', 'kbroo-studio' ),
						'text'   => __( 'The device buttons in the top bar preview tablet and mobile widths.', 'kbroo-studio' ),
						'points' => array(
							__( 'Settings with a device icon are saved per device. A blank tablet or mobile value uses the bigger screen\'s.', 'kbroo-studio' ),
							__( '<strong>Hide on desktop / tablet / mobile</strong> (Advanced). Hidden elements show faded in the editor.', 'kbroo-studio' ),
							__( 'Sections can reverse their columns on tablets or phones.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'The top bar', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Templates</strong> (folder icon): save the page as a template, or insert one.', 'kbroo-studio' ),
							__( '<strong>Navigator</strong> (list icon): the page as a tree. Click to select, drag to reorder, double-click to rename.', 'kbroo-studio' ),
							__( '<strong>Revisions</strong> (clock icon): every save is kept. Click one to preview it, then restore it (it can be undone) and save.', 'kbroo-studio' ),
							__( '<strong>Site styles</strong> (globe icon): site-wide colours, fonts and CSS.', 'kbroo-studio' ),
							__( '<strong>Page settings</strong> (gear icon): title, status, layout and more.', 'kbroo-studio' ),
							__( '<strong>Preview</strong> and <strong>Where it shows</strong> (network icon) on Theme builder templates.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Copy and paste', 'kbroo-studio' ),
						'text'   => __( 'Right-click any element for Duplicate, Copy, Paste, Paste style, Save as template and Delete.', 'kbroo-studio' ),
						'points' => array(
							__( 'Copied elements go on the system clipboard, so they paste into another page, or another site running Kbroo Studio.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Keyboard shortcuts', 'kbroo-studio' ),
						'points' => array(
							__( '<kbd>Ctrl/Cmd+Z</kbd> undoes; <kbd>Ctrl/Cmd+Shift+Z</kbd> or <kbd>Ctrl/Cmd+Y</kbd> redoes.', 'kbroo-studio' ),
							__( '<kbd>Ctrl/Cmd+S</kbd> saves.', 'kbroo-studio' ),
							__( '<kbd>Ctrl/Cmd+C</kbd> and <kbd>Ctrl/Cmd+V</kbd> copy and paste; <kbd>Ctrl/Cmd+Shift+V</kbd> pastes the style only.', 'kbroo-studio' ),
							__( '<kbd>Delete</kbd> removes the selected element; <kbd>Esc</kbd> deselects.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Site header and footer in the editor', 'kbroo-studio' ),
						'text'   => __( 'Pages and posts show the site\'s header and footer around what you build, as they will look on the page: the Theme builder header or footer for this page, or else the theme\'s own, at the width of the device you preview.', 'kbroo-studio' ),
						'points' => array(
							__( 'They can\'t be edited in the page. Hover one to see which it is and open it in the Theme builder, or build one there.', 'kbroo-studio' ),
							__( 'Switch the page layout to <em>Canvas</em> and they disappear straight away.', 'kbroo-studio' ),
						),
						'link'   => array( __( 'Open the Theme builder', 'kbroo-studio' ), $builder ),
					),
				),
			),
			'widgets'   => array(
				'label' => __( 'Widgets', 'kbroo-studio' ),
				'icon'  => 'dashicons-screenoptions',
				'intro' => __( 'Every widget you can drag onto a page, by what it is for.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Basics', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Heading</strong>, <strong>Text</strong>, <strong>Image</strong> and <strong>Button</strong> (with an icon before or after the text).', 'kbroo-studio' ),
							__( '<strong>Spacer</strong>, <strong>Divider</strong> and <strong>Menu anchor</strong> (a spot to link to with #name).', 'kbroo-studio' ),
							__( '<strong>HTML</strong> and <strong>Shortcode</strong> for code and other plugins\' shortcodes.', 'kbroo-studio' ),
							__( 'Buttons and images have hover animations (grow, float, sink, rotate...); images have CSS filters, normal and on hover.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Icons and boxes', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Icon</strong>, <strong>Social icons</strong> and <strong>Icon list</strong> (stacked or in a row, with dividers and links).', 'kbroo-studio' ),
							__( '<strong>Icon box</strong> and <strong>Image box</strong>: an icon or image above, left or right of a title and description.', 'kbroo-studio' ),
							__( 'Icons come from Font Awesome Free, bundled as SVG: pages load only the icons they use. The icon picker searches by name and keyword.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Media', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Video</strong>: YouTube, Vimeo or a Media Library file, with start and end times, autoplay, mute, loop and aspect ratio. With an image overlay nothing loads from YouTube or Vimeo until play is pressed.', 'kbroo-studio' ),
							__( '<strong>Image gallery</strong> (a grid) and <strong>Image carousel</strong> take several images at once.', 'kbroo-studio' ),
							__( 'Images can open in the built-in <strong>lightbox</strong>, with captions, previous/next and keyboard support.', 'kbroo-studio' ),
							__( '<strong>Testimonial carousel</strong>: quotes with names, titles and pictures.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Selling and numbers', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Price table</strong>: heading, price (with sale price and period), features with icons, a button, extra text and a corner ribbon.', 'kbroo-studio' ),
							__( '<strong>Counter</strong>: counts up to a number when it scrolls into view, with a prefix, suffix and title.', 'kbroo-studio' ),
							__( '<strong>Form</strong>: see Forms and messages.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Posts', 'kbroo-studio' ),
						'text'   => __( 'A grid of posts (classic or cards), picked by post type, categories or tags, with order and offset. The editor previews the real posts.', 'kbroo-studio' ),
						'points' => array(
							__( 'Numbered and/or previous/next pages, or a <strong>load more</strong> button (on a click, or as the visitor scrolls).', 'kbroo-studio' ),
							__( 'Source <em>Current archive</em> in archive templates shows that archive\'s posts.', 'kbroo-studio' ),
							__( 'Skin <em>Loop item template</em> draws each post with a loop item from the Theme builder.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Site and WordPress widgets', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Nav menu</strong>: a menu from Appearance > Menus, across or down, with drop-downs and a burger menu (drop-down, side panel or full screen) and a hover pointer.', 'kbroo-studio' ),
							__( '<strong>Site logo</strong> and <strong>Site title</strong>.', 'kbroo-studio' ),
							__( '<strong>Categories</strong>, <strong>Recent posts</strong>, <strong>Search</strong>, and <strong>Sidebar</strong> (a whole widget area from Appearance > Widgets).', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Post widgets for templates', 'kbroo-studio' ),
						'text'   => __( 'These show the post being viewed, for single post, archive and loop item templates. While editing, a recent post stands in.', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Post title</strong>, <strong>Post content</strong>, <strong>Featured image</strong>, <strong>Post excerpt</strong>.', 'kbroo-studio' ),
							__( '<strong>Post info</strong>: author, date, time, comments, categories, tags or custom text.', 'kbroo-studio' ),
							__( '<strong>Author box</strong>, <strong>Post navigation</strong> (previous and next) and <strong>Post comments</strong>.', 'kbroo-studio' ),
							__( '<strong>Archive title</strong>: "Category: News", "Search results for ..." and so on.', 'kbroo-studio' ),
						),
					),
				),
			),
			'style'     => array(
				'label' => __( 'Styling and effects', 'kbroo-studio' ),
				'icon'  => 'dashicons-admin-appearance',
				'intro' => __( 'Ways to make sections, containers and widgets look and move the way you want.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Backgrounds', 'kbroo-studio' ),
						'text'   => __( 'Background, Background on hover and Background overlay: in the Style tab for sections, columns and containers, in Advanced for widgets.', 'kbroo-studio' ),
						'points' => array(
							__( 'A colour, an image (position, size and repeat per device), a two-colour gradient, or for sections and containers a YouTube, Vimeo or MP4 video, or a <strong>slideshow</strong> with an optional slow zoom.', 'kbroo-studio' ),
							__( 'An image can be the <strong>post\'s featured image</strong>, so templates show each post\'s own picture.', 'kbroo-studio' ),
							__( '<em>Fixed</em> holds the image still on computers; phones and tablets scroll it, as they can\'t show fixed backgrounds properly.', 'kbroo-studio' ),
							__( 'The overlay has its own opacity, blend mode and CSS filters.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Shape dividers', 'kbroo-studio' ),
						'text'   => __( '18 shapes (waves, mountains, tilt, zigzag, curve, clouds, arrow...) for the top and bottom edges of sections and containers, with colour, width, height, flip, invert and an option to sit in front of the content.', 'kbroo-studio' ),
					),
					array(
						'title'  => __( 'Motion effects', 'kbroo-studio' ),
						'text'   => __( 'In Advanced > Motion effects. All of them are skipped for visitors who ask their system for reduced motion.', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Entrance animations</strong>: fades, zooms, bounces, slides, rotates and attention seekers, played once as the element scrolls into view, with a duration and delay.', 'kbroo-studio' ),
							__( '<strong>Scrolling effects</strong>: move up, down or sideways while scrolling, with a speed, a viewport range and chosen devices.', 'kbroo-studio' ),
							__( '<strong>Mouse effects</strong>: follow the pointer or tilt towards it (computers only).', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Width and position', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Width</strong>: full, inline (side by side in a column) or custom.', 'kbroo-studio' ),
							__( '<strong>Position in its container</strong>: align self, order, grow or shrink inside a flexbox container.', 'kbroo-studio' ),
							__( '<strong>Position</strong>: absolute (over its column or container) or fixed (on the screen), with offsets and a z-index.', 'kbroo-studio' ),
							__( 'Borders, box shadows and text shadows.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Custom CSS', 'kbroo-studio' ),
						'text'   => __( 'Advanced > Custom CSS adds CSS for one element, where <code>selector</code> stands for that element, for example <code>selector .kbroo-heading { text-transform: uppercase; }</code>. It shows live in the editor. CSS for every page goes in Site styles.', 'kbroo-studio' ),
					),
				),
			),
			'showhide'  => array(
				'label' => __( 'Show and hide', 'kbroo-studio' ),
				'icon'  => 'dashicons-clock',
				'intro' => __( 'Show any section, column, container or widget only at certain times, or only to some visitors. It is in the Advanced tab.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Rules', 'kbroo-studio' ),
						'text'   => __( 'Show it <em>only when</em>, or <em>except when</em>, all the rules you fill in are true:', 'kbroo-studio' ),
						'points' => array(
							__( 'From and until a date and time.', 'kbroo-studio' ),
							__( 'On chosen days of the week.', 'kbroo-studio' ),
							__( 'Between two times each day (a window can run past midnight).', 'kbroo-studio' ),
							__( 'For logged-in or logged-out visitors.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Good to know', 'kbroo-studio' ),
						'points' => array(
							__( 'Times are in the site\'s time zone (Settings > General).', 'kbroo-studio' ),
							__( 'A hidden element is left out of the page entirely.', 'kbroo-studio' ),
							__( 'In the editor it stays visible, faded, with a clock badge.', 'kbroo-studio' ),
							__( 'Pages with rules ask page caches not to keep a copy, so they change on time.', 'kbroo-studio' ),
						),
					),
				),
			),
			'page'      => array(
				'label' => __( 'Page settings and Canvas', 'kbroo-studio' ),
				'icon'  => 'dashicons-admin-settings',
				'intro' => __( 'The gear in the editor\'s top bar, for pages and posts.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Page settings', 'kbroo-studio' ),
						'points' => array(
							__( 'Title, status (draft, pending review, private, published), excerpt, featured image and <em>Allow comments</em>.', 'kbroo-studio' ),
							__( '<strong>Hide title</strong> leaves out the theme\'s title above your layout. Kbroo Hello hides it on builder pages unless you turn this off.', 'kbroo-studio' ),
							__( 'When comments are allowed, they show under the content at a readable width.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Page layout', 'kbroo-studio' ),
						'text'   => __( 'All three work with any theme, classic or block.', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Default</strong>: the theme\'s own template.', 'kbroo-studio' ),
							__( '<strong>Full width</strong>: the site header and footer, and your content edge to edge with no theme title.', 'kbroo-studio' ),
							__( '<strong>Canvas</strong>: a blank page with no header, footer or title. Good for landing pages. Canvas pages never use Theme builder templates.', 'kbroo-studio' ),
						),
					),
				),
			),
			'styles'    => array(
				'label' => __( 'Site styles', 'kbroo-studio' ),
				'icon'  => 'dashicons-art',
				'intro' => __( 'Colours, fonts and CSS shared by every page. Open them with the globe icon in the editor, or from Overview > Site styles.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Global colours and fonts', 'kbroo-studio' ),
						'points' => array(
							__( 'Link any colour setting to a global with its globe button, and any typography section to a global font.', 'kbroo-studio' ),
							__( 'Change a global and every page linked to it changes too.', 'kbroo-studio' ),
							__( 'Google Fonts are loaded only for the fonts a page uses.', 'kbroo-studio' ),
							__( 'Only administrators (the <code>edit_theme_options</code> capability) can change them.', 'kbroo-studio' ),
						),
						'link'   => array( __( 'Open Site styles', 'kbroo-studio' ), Admin::url( 'styles' ) ),
					),
					array(
						'title' => __( 'Site-wide CSS', 'kbroo-studio' ),
						'text'  => __( 'CSS added to every page built with Kbroo Studio. Elementor\'s site-wide custom CSS is imported here when you move from Elementor.', 'kbroo-studio' ),
					),
				),
			),
			'templates' => array(
				'group' => __( 'Templates and your site', 'kbroo-studio' ),
				'label' => __( 'Templates', 'kbroo-studio' ),
				'icon'  => 'dashicons-layout',
				'intro' => __( 'Saved sections and pages to build pages from. They never show on the site by themselves.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Save and insert', 'kbroo-studio' ),
						'points' => array(
							__( 'Save the whole page with the folder icon in the top bar, or right-click a section or container and choose <em>Save as template</em>.', 'kbroo-studio' ),
							__( 'Search and filter templates, and insert one with a click: it goes at the end of the page, and can be undone.', 'kbroo-studio' ),
							__( 'An inserted template is a copy: changing the template later leaves pages alone.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Kbroo Studio > Templates', 'kbroo-studio' ),
						'points' => array(
							__( 'Every template as a preview card, by type.', 'kbroo-studio' ),
							__( '<em>New section</em> and <em>New page template</em> start one from scratch.', 'kbroo-studio' ),
							__( '<em>List view</em> opens WordPress\'s own list for searching and bulk actions.', 'kbroo-studio' ),
							__( 'The <strong>Preview</strong> button in the editor opens a section or page template on its own.', 'kbroo-studio' ),
						),
						'link'   => array( __( 'Open Templates', 'kbroo-studio' ), $templates ),
					),
					array(
						'title'  => __( 'Bin, export and import', 'kbroo-studio' ),
						'text'   => __( 'The same on the Templates and Theme builder pages:', 'kbroo-studio' ),
						'points' => array(
							__( 'A card\'s <strong>bin icon</strong> moves it to the <strong>Bin</strong> (in the side panel), where it can be restored as it was or deleted for good. The notice after moving one has <em>Undo</em>.', 'kbroo-studio' ),
							__( 'A card\'s <strong>download icon</strong> exports it as a .json file; <strong>Export all</strong> downloads them all in one file.', 'kbroo-studio' ),
							__( '<strong>Import .json</strong> adds templates from a Kbroo Studio export (from this site or another) or a template exported from Elementor.', 'kbroo-studio' ),
						),
					),
				),
			),
			'theme'     => array(
				'label' => __( 'Theme builder', 'kbroo-studio' ),
				'icon'  => 'dashicons-admin-site-alt3',
				'intro' => __( 'Your site\'s parts in one place: headers, footers and the templates for posts, pages, archives, search results and the 404 page. Each one is built in the editor like any page.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'The Theme builder page', 'kbroo-studio' ),
						'points' => array(
							__( 'Pick a type on the left: Header, Footer, Single post, Single page, Archive, Search results, Loop item or Error 404.', 'kbroo-studio' ),
							__( 'Each template is a live preview card, with a green dot when it is showing on the site and <strong>Instances</strong> saying where it shows.', 'kbroo-studio' ),
							__( '<strong>Edit</strong>, <strong>Edit conditions</strong>, <strong>Switch on / off</strong>, export and bin on each card. <em>Add new ...</em> starts one.', 'kbroo-studio' ),
							__( 'Imported templates keep where they show but start switched off, so the site doesn\'t change until you switch them on.', 'kbroo-studio' ),
						),
						'link'   => array( __( 'Open the Theme builder', 'kbroo-studio' ), $builder ),
					),
					array(
						'title'  => __( 'Where it shows', 'kbroo-studio' ),
						'text'   => __( 'The network icon in the editor\'s top bar sets a template\'s display conditions, with exceptions.', 'kbroo-studio' ),
						'points' => array(
							__( 'Headers and footers: the entire site, the front page, all pages, all posts, the blog and archives, the 404 page, or chosen pages and posts.', 'kbroo-studio' ),
							__( 'Where several fit a page, the most specific wins: a chosen post beats a category, which beats all posts.', 'kbroo-studio' ),
							__( 'A header can stick to the top while scrolling.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Preview a template', 'kbroo-studio' ),
						'text'   => __( 'The <strong>Preview</strong> button in the top bar saves the template and opens it on a real page of the kind it is for, in place of what shows there now. Only you see it, even while it is switched off.', 'kbroo-studio' ),
						'points' => array(
							__( 'Header or footer: on the home page.', 'kbroo-studio' ),
							__( 'Single post: on a recent post. Archive: on the blog page. Search results: on a search. 404: on a missing page.', 'kbroo-studio' ),
							__( 'Where its conditions name a page, post, category, tag or author, the preview uses that.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Header and footer', 'kbroo-studio' ),
						'text'   => __( 'Build them with the Nav menu, Site logo and Site title widgets. They replace the theme\'s own header and footer, in classic themes and block themes.', 'kbroo-studio' ),
					),
					array(
						'title'  => __( 'Single post and page', 'kbroo-studio' ),
						'text'   => __( 'Design how posts and pages look around their content with the post widgets (Post title, Post content, Featured image, Post info...). Shows on all posts and pages, all posts, all pages, the front page, other post types such as products, or chosen posts, pages, categories, tags or authors.', 'kbroo-studio' ),
					),
					array(
						'title'  => __( 'Archive, search results and 404', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Archive</strong>: the blog page, categories, tags and search results. Add a Posts widget with the source <em>Current archive</em>; Settings > Reading sets how many per page.', 'kbroo-studio' ),
							__( '<strong>Search results</strong> beats an archive template on searches.', 'kbroo-studio' ),
							__( '<strong>Error 404</strong> replaces the theme\'s page not found page.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Loop items', 'kbroo-studio' ),
						'text'   => __( 'One card of a posts grid, designed with the post widgets on a canvas about one grid cell wide. In a Posts widget choose the skin <em>Loop item template</em> and pick it.', 'kbroo-studio' ),
					),
				),
			),
			'forms'     => array(
				'label' => __( 'Forms and messages', 'kbroo-studio' ),
				'icon'  => 'dashicons-email-alt',
				'intro' => __( 'The Form widget builds contact forms, and every message is kept under Kbroo Studio > Form messages.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Form widget', 'kbroo-studio' ),
						'points' => array(
							__( 'Fields: text, email, textarea, phone, number, URL, date, time, select, radio, checkboxes, acceptance and hidden.', 'kbroo-studio' ),
							__( 'Each message is emailed to the site admin address unless the form names another, with Reply-To set to the sender.', 'kbroo-studio' ),
							__( 'A <strong>second email</strong>, such as a confirmation to <code>[field id="email"]</code>, and its own message for when sending fails.', 'kbroo-studio' ),
							__( 'Forms send without reloading the page, and still work with JavaScript off.', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Spam protection', 'kbroo-studio' ),
						'text'   => __( 'Built in, with no outside service: a hidden trap field, a minimum time before sending, and a limit of 5 messages per visitor in 10 minutes.', 'kbroo-studio' ),
					),
					array(
						'title'  => __( 'Form messages', 'kbroo-studio' ),
						'text'   => __( 'Messages by the page they were sent from. <em>List view</em> opens WordPress\'s own list for bulk deleting. Developers can hook <code>kbroo_studio_form_submitted</code>.', 'kbroo-studio' ),
						'link'   => array( __( 'Open Form messages', 'kbroo-studio' ), FormsAdmin::url() ),
					),
				),
			),
			'elementor' => array(
				'group' => __( 'Site', 'kbroo-studio' ),
				'label' => __( 'Move from Elementor', 'kbroo-studio' ),
				'icon'  => 'dashicons-migrate',
				'intro' => __( 'Kbroo Studio > Move from Elementor, shown while the Elementor plugin is active. Elementor\'s data is never changed or deleted.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'The four steps', 'kbroo-studio' ),
						'points' => array(
							__( '<strong>Import colours and fonts</strong> from Elementor\'s Site Settings, keeping their ids so converted pages stay linked.', 'kbroo-studio' ),
							__( '<strong>Convert</strong> each page, or use the <em>Convert to Kbroo Studio</em> link and bulk action in the Pages and Posts lists.', 'kbroo-studio' ),
							__( '<strong>Saved templates</strong>: Elementor\'s page, section and container templates and Pro theme builder templates convert into Kbroo Studio\'s. Theme templates arrive switched off.', 'kbroo-studio' ),
							__( '<strong>Switch back to Elementor</strong> at any time, and <em>Switch to Kbroo Studio</em> again.', 'kbroo-studio' ),
						),
						'link'   => Elementor\Migration::elementor_active() ? array( __( 'Open Move from Elementor', 'kbroo-studio' ), admin_url( 'admin.php?page=' . Elementor\Migration::PAGE ) ) : array(),
					),
					array(
						'title'  => __( 'What converts', 'kbroo-studio' ),
						'points' => array(
							__( 'Sections, inner sections, columns, containers and the widgets Kbroo Studio has, with their settings.', 'kbroo-studio' ),
							__( 'Elementor\'s atomic elements (Div block, Flexbox, Heading, Paragraph, Button, Image, Divider, YouTube); their styles become custom CSS.', 'kbroo-studio' ),
							__( 'Widgets Kbroo Studio doesn\'t have become fallback blocks that still show. The report lists them, and any settings not carried over.', 'kbroo-studio' ),
							__( 'Hide title and the page layout (Elementor Canvas becomes Canvas, Full Width becomes Full width).', 'kbroo-studio' ),
						),
					),
					array(
						'title'  => __( 'Good to know', 'kbroo-studio' ),
						'points' => array(
							__( 'Opening an unconverted Elementor page in the editor converts it on the spot; nothing changes until you save.', 'kbroo-studio' ),
							__( 'Pages converted before an update that adds settings can be converted again to pick them up.', 'kbroo-studio' ),
							__( 'With Elementor switched off, this page and its links are hidden; converted pages keep working.', 'kbroo-studio' ),
						),
					),
				),
			),
			'updates'   => array(
				'label' => __( 'Updates', 'kbroo-studio' ),
				'icon'  => 'dashicons-update',
				'intro' => __( 'Kbroo Studio and the Kbroo Hello theme update themselves from GitHub releases, like plugins from WordPress.org.', 'kbroo-studio' ),
				'cards' => array(
					array(
						'title'  => __( 'Getting updates', 'kbroo-studio' ),
						'points' => array(
							__( 'New versions show on <strong>Dashboard > Updates</strong> and the Plugins screen, with release notes under <em>View details</em>.', 'kbroo-studio' ),
							__( '<strong>Enable auto-updates</strong> on the Plugins screen installs new versions in the background.', 'kbroo-studio' ),
							__( '<strong>Check for updates</strong> on Overview > Updates asks GitHub straight away and offers Update buttons. Otherwise GitHub is asked every few hours.', 'kbroo-studio' ),
							__( 'If the plugin and theme need newer versions of each other, admins see a notice.', 'kbroo-studio' ),
						),
						'link'   => array( __( 'Open Updates', 'kbroo-studio' ), Admin::url( 'updates' ) ),
					),
					array(
						'title'  => __( 'Installing on another site', 'kbroo-studio' ),
						'text'   => __( 'Download <code>kbroo-studio.zip</code> (and <code>kbroo-hello-&lt;version&gt;.zip</code> for the theme) from the latest release, then upload it in Plugins > Add New Plugin > Upload Plugin. Needs WordPress 6.2+ and PHP 7.4+.', 'kbroo-studio' ),
					),
				),
			),
		);

		if ( ! Elementor\Migration::elementor_active() ) {
			$topics['elementor']['intro'] .= ' ' . __( 'Elementor is not active on this site, so the page is hidden.', 'kbroo-studio' );
		}
		return $topics;
	}
}
