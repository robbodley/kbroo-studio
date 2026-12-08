# Kbroo Studio

A visual, drag-and-drop page builder plugin for WordPress.

## Status

In progress towards v1. Done so far: full-screen editor, sections and columns, inner sections and flexbox containers (nested any depth), widgets (Heading, Text, Image, Button, Spacer, Divider, HTML, Shortcode, Menu anchor, Icon, Social icons, Testimonial carousel, Posts, Form, Icon list, Icon box, Image box, Video, Image gallery, Image carousel, Counter, Price table), backgrounds (colour, image per device, gradient, video, slideshow, hover) and background overlays, entrance animations, hover effects, scrolling effects (vertical and horizontal) and mouse effects (track and 3D tilt), box and text shadows, absolute and fixed positions, inline and custom-width widgets, shape dividers, custom CSS per element and site-wide, a Kbroo Studio admin menu, a template library, a header and footer builder (with Nav menu, Site logo and Site title widgets), a theme builder: blog archive, search results, single post, single page, 404 and loop item templates with display conditions (with Archive title, Post title, Post content, Featured image, Post excerpt, Post info, Author box, Post navigation, Post comments, WordPress widgets and a Sidebar widget), show and hide by date, day, time or login, updates from GitHub releases, copy and paste between pages, JSON layout storage, front-end rendering, undo/redo, Content/Style/Advanced settings tabs, desktop/tablet/mobile settings, the Navigator, revision history, page settings (hide title, full width and canvas layouts, comments, status, excerpt, featured image), and global colours and fonts.

## Moving from Elementor

**Kbroo Studio > Move from Elementor** in the WordPress admin menu (shown while the Elementor plugin is active):

1. **Import colours and fonts** copies Elementor's Site Settings (global colours and fonts) into Kbroo Studio's, keeping their ids so converted pages stay linked to them. Fonts the pages use are added from Google Fonts.
2. **Convert** each page (or use the *Convert to Kbroo Studio* row and bulk actions in the Pages list). Sections, inner sections, columns, containers and the widgets Kbroo Studio has keep their settings; widgets it does not have yet become fallback blocks that still show (live while Elementor is active, otherwise as they looked when converted). The report lists those blocks and any settings not carried over yet. The page's *Hide title* and page layout carry over too (Elementor Canvas becomes Canvas, Elementor Full Width becomes Full width); Elementor's own page template is left as it was.
3. **Saved templates**: Elementor's saved page, section and container templates, and Elementor Pro theme builder templates (headers, footers, single post and page, archive, search results, 404 and loop items), convert into Kbroo Studio's template library (one at a time or all at once). Converting again replaces the copy; Elementor's templates are left as they are. Theme templates keep their display conditions but arrive switched off, so the site does not change until you check them and switch them on (and turn Elementor's off).
4. **Switch back to Elementor** at any time. Elementor's data is never changed or deleted; switching back only turns the Kbroo Studio version off, and *Switch to Kbroo Studio* turns it on again.

Besides classic sections, columns and containers, Elementor's newer atomic elements (Div block, Flexbox, Heading, Paragraph, Button, Image, Divider, YouTube) convert too: their styles become the element's custom CSS. The report names the widget or element each setting that did not carry over came from. Pages converted before a Kbroo Studio update that adds settings can be converted again to pick them up.

Opening an unconverted Elementor page in the Kbroo Studio editor converts it on the spot; nothing changes until you save. Exported Elementor template files (.json) import into the template library.

## Install

Download `kbroo-studio.zip` from the [latest release](https://github.com/robbodley/kbroo-studio/releases/latest) and upload it in **Plugins > Add New Plugin > Upload Plugin**, then activate **Kbroo Studio**. (Or copy this folder to `wp-content/plugins/kbroo-studio`.) There is no build step: the editor is plain JavaScript and CSS.

### Updates

Kbroo Studio updates itself from this repository's GitHub releases, like any plugin from WordPress.org: when a newer release is out, it shows on **Dashboard > Updates** and the Plugins screen (with its release notes under *View details*), and **Enable auto-updates** on the Plugins screen installs new versions in the background. The Kbroo Studio overview page shows the installed plugin and theme versions, and its *Check for updates* button asks GitHub straight away and offers *Update Kbroo Studio* and *Update Kbroo Hello* buttons when newer versions are out (WordPress itself is not checked or updated from there). Otherwise GitHub is asked at most every few hours.

Sites running 0.1.0 have no updater yet, so update those once by hand (upload the 0.2.0 zip; WordPress offers to replace the installed version). From 0.2.0 on, updates arrive by themselves.

The **Kbroo Hello** theme updates the same way, from the same releases (see [theme/README.md](theme/README.md)). The plugin and theme each name the oldest version of the other they work with; if one is too old, admins see a notice asking them to update it.

![An update from GitHub on the Plugins screen](docs/screenshots/update-available.png)

### Making a release

Releases happen by themselves when `main` gets a new version:

1. Changes are merged to `main` as usual, without changing the version. Nothing is released.
2. When a batch is ready, a small pull request raises the version: in `kbroo-studio.php`, both the `Version:` header and `KBROO_STUDIO_VERSION`. If the theme changed, also its version in `theme/kbroo-hello/style.css`, `KBROO_HELLO_VERSION` in its `functions.php` and `Stable tag` in its `readme.txt` (all three the same; the theme's version doesn't have to match the plugin's, but a theme change always goes out with a new plugin version). If one now needs the other's newer version, raise `KBROO_STUDIO_MIN_HELLO` or `KBROO_HELLO_MIN_STUDIO`.
3. Merging it runs the *Release* workflow: it checks the versions, builds `kbroo-studio.zip` (the plugin, without the docs and starter theme) and `kbroo-hello-<version>.zip` (the theme) with `bin/build-zip.sh`, and publishes release `v<version>` with both attached and notes listing the merged pull requests. Sites then offer the updates; a theme update is offered only when the theme's version went up.

If the versions don't match, the workflow fails and nothing is released. A failed release can be retried from the Actions tab (*Release > Run workflow*). Publishing a release by hand on GitHub still works too: its zips are attached when it is published.

Requires WordPress 6.2+ and PHP 7.4+.

## Using it

Kbroo Studio has its own menu in the WordPress admin sidebar: **Overview**, **Theme builder**, **Templates**, **Form messages**, **Move from Elementor** (while the Elementor plugin is active) and **Help**. Every page under it has the same layout as the Theme builder: the title with its buttons and a line saying what the page is for, a side panel to move around the page (with counts), and white cards with live previews.

- **Overview**: the pages and posts built with Kbroo Studio as preview cards (filter by pages, posts or drafts), tiles linking to the site parts showing, templates, form messages and Elementor pages still to move over, **Site styles** (the global colours, fonts and CSS, with a button to edit them) and **Updates**. **New page** opens a blank page in the editor.
- **Templates**: saved sections and pages as preview cards, by type. *List view* opens WordPress's own list for searching, bulk actions and the trash.
- **Form messages**: messages sent through forms, by the page they were sent from. New messages are marked *New* until opened, and a blue count beside Form messages (and Kbroo Studio) in the sidebar shows how many are unread. **reCAPTCHA** holds the Google reCAPTCHA keys forms can use (version 3, invisible, or version 2, the tick box). *List view* opens WordPress's own list for bulk deleting.
- **Help**: a guide to everything Kbroo Studio does, by topic (getting started, the editor, widgets, styling and effects, show and hide, page settings and Canvas, site styles, templates, the Theme builder, forms, moving from Elementor and updates), with *Everything* to read it all on one page. Each topic links to the page it is about.
- **Move from Elementor**: its four steps in the side panel. When Elementor is switched off, this page, the *Convert to Kbroo Studio* and *Switch back to Elementor* links and the bulk action in the Pages and Posts lists are hidden; converted pages keep working, and everything comes back when Elementor is switched on again.

![The Kbroo Studio admin menu and Overview page](docs/screenshots/admin-menu.png)
![Kbroo Studio > Help](docs/screenshots/help.png)

Open a page or post with any of these:

- **Edit with Kbroo Studio** in the block editor sidebar (Summary panel) or under the title in the classic editor
- the **Edit with Kbroo Studio** row link in the Pages / Posts lists
- the **Edit with Kbroo Studio** admin bar link on the front end

Once a page is built with Kbroo Studio, the WordPress editors (classic and block) show a *Built with Kbroo Studio* notice and the button in place of the page's text, since that text is only a backup copy and editing it there would change nothing. The title and the other boxes and sidebar settings still work, and saving there (or an autosave) leaves the page's content as it is.

![The classic editor on a Kbroo Studio page](docs/screenshots/classic-editor-builder.png)

In the editor:

- Drag a widget from the left panel into a column, or between sections to start a new one. Clicking a widget adds it after the selected element.
- **Add section** offers column structures (100, 50/50, 33/33/33, 66/33, 33/66, 25x4).
- Click any section, container, column or widget (or the name tab on its hover toolbar) to edit its settings in the Content, Style and Advanced tabs. Hover toolbars duplicate, delete, add columns, and drag sections and containers (move handle). Container toolbars sit centred on the top edge, and only one shows at a time when containers are nested.
- The device buttons in the top bar preview tablet and mobile widths. Settings marked with a device icon are saved per device: a blank tablet or mobile value inherits from the larger screen.
- **Backgrounds**: sections, columns and containers have Background, Background on hover and Background overlay settings in the Style tab (widgets have them in Advanced). A background is a colour or image (image, position, size and repeat can differ per device), a two-colour gradient, or, for sections and containers, a YouTube, Vimeo or MP4 video. An image background's *Image source* can be the post's featured image, so a single post template's or loop item's banner shows each post's own picture (the chosen image shows for posts without one; Elementor's featured image dynamic tag on a background converts to this). A *Fixed* attachment holds the image still on computers only: phones and tablets can't show fixed backgrounds properly (iPhones blow the image up to the height of the whole page), so there it scrolls with the element, as in Elementor. The overlay sits between the background and the content, with its own opacity and blend mode, and can change on hover.
- Advanced has margin, padding, CSS ID and classes, **Motion effects** (an entrance animation such as fade in up, played once when the element scrolls into view, with a duration and delay), and hide on desktop / tablet / mobile. Hidden elements show faded in the editor. Animations are skipped for visitors who ask their system for reduced motion.
- **Show and hide** (Advanced tab, any section, column, container or widget): show it *only when*, or *except when*, the rules you fill in are all true: from and until a date and time, on chosen days of the week, between two times each day (a window can run past midnight), and for logged-in or logged-out visitors. Times are in the site's time zone. A hidden element is left out of the page entirely. In the editor it stays visible, faded, and every element with rules has a clock badge. Pages with rules ask page caches (WP Super Cache, W3 Total Cache, WP Rocket...) not to keep a copy, so they change on time. Premium Addons' Display Conditions convert where they match (date range, date, days, time range, login status); others are listed in the report and the element stays always shown.

![Show and hide rules, with hidden elements faded in the editor](docs/screenshots/show-hide.png)
- **Icons** come from Font Awesome Free (solid, regular and brands), bundled with the plugin as SVG: pages load only the icons they use, with no icon font or outside request. The icon picker searches by name and keyword.
- Lists such as slides and social icons are edited item by item in the panel: add, open, reorder, duplicate or remove each one.
- **Posts** shows a grid of posts (classic or cards), picked by post type, categories or tags to include or leave out, order and offset, with numbered and/or previous/next pages, or a load more button (on a click, or as the visitor scrolls) that adds the next posts in place. The editor previews the real posts.
- **Form** builds a contact form from fields (text, email, textarea, phone, number, URL, date, time, select, radio, checkboxes, acceptance, hidden). Each message is emailed (to the site admin address unless the form names another, with Reply-To set to the sender) and saved under Kbroo Studio > **Form messages**. Spam protection is built in with no outside service: a hidden trap field, a minimum time before sending, and a limit of 5 messages per visitor in 10 minutes. For more, turn on Google reCAPTCHA per form under *Spam protection* once its keys are added under Form messages > reCAPTCHA; each message is then checked with Google before it is sent. Forms send without reloading the page and still work with JavaScript off. Developers can hook `kbroo_studio_form_submitted`.

![A converted Elementor form showing a field error](docs/screenshots/form-errors.png)
![Saved form messages](docs/screenshots/form-messages.png)

- **Layout of widgets** (Advanced tab): *Width* can be full, inline (as wide as the content, so inline widgets sit side by side in a column, lined up by the column's *Horizontal align*) or custom. *Position in its container* sets align self, order and grow or shrink for widgets and containers inside a flexbox container. Widgets also have their own border and box shadow.
- **Counter** counts up from a starting to an ending number when it scrolls into view, with a prefix, suffix, thousands separator and a title above, below or beside it. The page shows the final number without JavaScript.
- **Background slideshow** (sections and containers): fades through Media Library images, with an optional slow zoom (Ken Burns).
- **Mouse effects** (Advanced > Motion effects): an element follows the pointer or tilts towards it, on computers only, and not for visitors who ask for reduced motion.
- **Scrolling effects** (Advanced > Motion effects): an element moves up, down or sideways as it passes through the screen, with a speed and a viewport range, on the devices you pick, and not for visitors who ask for reduced motion. **Entrance animations** include Elementor's fades, zooms, bounces, slides, rotates, light speed, roll and attention seekers (bounce, pulse, tada...).
- **Position** (Advanced > Position, widgets): absolute (over its column or container) or fixed (on the screen), moved from the left or right and top or bottom, with a z-index.
- **Price table** shows a heading, a price (currency before or after, the cents raised, a crossed-out sale price, the period below or beside), a list of features with icons and dividers, a button, extra text and a corner ribbon.
- **Buttons** (and a form's submit button) can have an icon before or after the text; buttons, images and headings can have a shadow. Sections can **reverse their columns** on tablets or phones, and a background overlay can have CSS filters.
- **Form** can send a **second email** (for example a confirmation to the sender, sent to `[field id="email"]`) and has its own message for when the email fails.
- **Nav menu** has a *Menu name* for screen readers and a hover *Pointer* (underline, overline, double line, frame or background).
- **Icon box** and **Image box** put an icon or image above, left or right of a title and description, with an optional link. **Icon list** shows items with icons, stacked or in a row, with optional dividers and links.
- **Video** plays YouTube, Vimeo or a file from the Media Library, with start and end times, autoplay, mute, loop and aspect ratio. With an **image overlay**, nothing loads from YouTube or Vimeo until the visitor presses play; YouTube uses its privacy-enhanced (no-cookie) address by default.
- **Image gallery** (a grid) and **Image carousel** take several Media Library images at once. Images can open in a built-in **lightbox** with captions, previous/next and keyboard support.

![Icon boxes, image box, icon lists, videos, gallery and carousel converted from Elementor](docs/screenshots/boxes-media-frontend.png)

- **Shape dividers**: sections and containers can have a shape (waves, mountains, tilt, zigzag, curve, clouds, arrow and more, 18 in all) on their top and bottom edges, with colour, width, height, flip, invert, and an option to sit in front of the content.
- **Custom CSS** (Advanced tab): CSS for one element, where `selector` stands for that element, e.g. `selector .kbroo-heading { text-transform: uppercase; }`. It shows live in the editor.

![Shape dividers and custom CSS converted from Elementor](docs/screenshots/shape-dividers.png)

- **Templates** (folder icon in the top bar, or the Templates button under the page): save the whole page, or right-click a section or container and choose *Save as template*. Templates are sections or pages; search and filter them and insert one with a click (it goes at the end of the page and can be undone). An inserted template is a copy, so changing the template later leaves pages alone. Templates are listed under Kbroo Studio > **Templates** as preview cards, where *New section* and *New page template* start one from scratch in the editor; they never show on the site by themselves.
- Click the page title in the top bar to rename the page or template.
- **Theme builder** (Kbroo Studio > Theme builder): your site's parts in one place, apart from the Templates library of sections and pages you build pages from. Pick a type on the left (Header, Footer, Single post, Single page, Archive, Search results, Loop item, Error 404) to see each one as a live preview card, with a green dot when it is showing on the site, **Instances** (where it shows, such as *Entire site* or *All posts*), **Edit**, **Edit conditions** (opens the editor at *Where this template shows*) and **Switch on / off**. *Add new ...* starts one of that type. Each card's download icon exports it as a .json file and its bin icon moves it to the **Bin** (in the side panel), where it can be restored as it was or deleted for good; the notice after moving one has *Undo*. **Export all** downloads every site part in one file, and **Import .json** adds templates from a Kbroo Studio export (from this site or another) or a template exported from Elementor. Imported site parts keep where they show but start switched off, so the site does not change until you switch them on. The **Templates** page has the same Bin, Export and Import for sections and pages.
- **Header and footer**: in the Theme builder, *Add new header* or *Add new footer* opens one in the editor. Build it like any page; the **Nav menu** (a WordPress menu from Appearance > Menus, across or down, with drop-down submenus and a burger menu on tablets or phones, or always: it opens as a drop-down, a side panel or a full-screen menu, with its own button icon, close icon, colours, fonts, spacing, dividers and shade), **Site logo** and **Site title** widgets are made for it. The **Where it shows** button (the network icon in the top bar) sets where it shows: the entire site, the front page, all pages, all posts, the blog and archives, the 404 page, or chosen pages and posts, with exceptions. It can be switched off, and a header can stick to the top while scrolling. Where several fit a page, the most specific wins. It replaces the theme's own header or footer in classic themes (via `get_header` / `get_footer`) and in block themes (the header and footer template parts).

- **Preview a template**: the **Preview** button in the editor's top bar saves the template and opens it on a real page of your site of the kind it is for, in place of what shows there now: a header or footer on the home page, a single post template on a recent post, an archive template on the blog page, a search results template on a search, the 404 template on a missing page. Where its conditions name a page, post, category, tag or author, the preview uses that. The template shows even while switched off or before its conditions cover that page, and only to you. Section and page templates, and loop items, open on their own.

- **Blog archive**: *Add new archive* in the Theme builder designs the blog page, category and tag pages and search results. Put a **Posts** widget in it with the source *Current archive*: it shows that archive's posts with WordPress's paging (Settings > Reading sets how many per page). **Archive title** shows "Category: News", "Search results for ..." and so on. Where it shows: all archives, the blog page, categories, tags or search results, with exceptions; the most specific wins, so a category template can sit beside a general one. The theme's header and footer (or Kbroo Studio's) stay around it, in classic and block themes.
- **WordPress widgets**: **Categories** (list or drop-down, with post counts), **Recent posts** (with dates) and **Search** work in any page or template, and **Sidebar** shows a whole widget area from Appearance > Widgets. Elementor's WordPress widgets convert with their settings.

![A Kbroo Studio header with a drop-down submenu](docs/screenshots/site-header.png)
![The same header on a phone, with the menu open](docs/screenshots/site-phone.png)
![Where a header shows](docs/screenshots/site-display.png)

![A blog archive template with posts, categories and recent posts](docs/screenshots/blog-archive.png)
![Where a blog archive shows](docs/screenshots/archive-display.png)
- **Single post and page templates**: *Add new single post* (or *single page*) in the Theme builder designs how posts and pages look, around their content. The **Post title**, **Post content**, **Featured image**, **Post excerpt**, **Post info** (author, date, time, comments, categories or tags, custom text, each with an icon or the author's picture), **Author box**, **Post navigation** (previous and next post) and **Post comments** widgets show the post being viewed; while editing, a recent post (or page) stands in so you see real content. Where it shows: all posts and pages, all posts, all pages, the front page, other public post types (such as products), or chosen posts, pages, categories, tags or authors, with exceptions. The most specific wins: a chosen post beats a category, which beats all posts. Canvas pages never use one.
- **Search results** and **404** templates: a Search results template beats an archive template on search results; a 404 template replaces the theme's page not found page.

![A single post template on the site](docs/screenshots/single-post-frontend.png)
![Where a single post template shows](docs/screenshots/single-template-editor.png)
- **Loop items**: *Add new loop item* in the Theme builder designs one card of a posts grid with the same widgets (Featured image, Post title, Post info, Post excerpt...), on a canvas about one grid cell wide. In a **Posts** widget choose the skin *Loop item template* and pick it: each post is drawn with it, with the grid's columns, gaps, query and pagination. It works in archive templates too (source *Current archive*). Elementor Pro Loop grids convert to this, and find their loop item once it is converted too.

![A posts grid drawn with a loop item template](docs/screenshots/loop-item-grid.png)
![Choosing a loop item template in the Posts widget](docs/screenshots/loop-item-editor.png)

![Saving a container as a template, with the library below](docs/screenshots/templates-panel.png)
![Kbroo Studio > Templates](docs/screenshots/templates-list.png)

- Buttons and images have a **hover animation** (grow, float, sink, rotate...), and images have CSS filters (brightness, contrast, saturation, blur, hue), normal and on hover.
- **Copy and paste**: right-click any element for Duplicate, Copy, Paste, Paste style and Delete, or use Ctrl+C / Ctrl+V (Ctrl+Shift+V pastes style only). Copied elements go on the system clipboard, so they paste into another page or another site running Kbroo Studio.
- **Page settings** (gear in the top bar, pages and posts): the title, status (draft, pending review, private, published), excerpt, featured image and *Allow comments*, plus:
  - **Hide title** leaves out the theme's title above your layout. Kbroo Hello hides it on builder pages unless you turn this off; other themes show it unless you turn it on (it is then hidden with CSS on `h1.entry-title`, changeable with the `kbroo_studio_hide_title_selector` filter).
  - **Page layout**: *Default* (the theme's own template), *Full width* (the site header and footer, Kbroo Studio's or the theme's, and the content edge to edge with no theme title) or *Canvas* (a blank page: no header, footer or title). Both work with any theme, classic or block.
  - When comments are allowed, they show under the content at a readable width (with Kbroo Hello, and in the Full width and Canvas layouts).
- **Site header and footer in the editor**: pages and posts show the site's header and footer around what you build, as they will look on the page: the Theme builder header or footer that applies to this page, or else the theme's own, at the width of the device you preview. They are not editable in the page; hover one to see which it is and open it in the Theme builder (or build one there). Switch the page layout to *Canvas* and they disappear straight away, and come back when you switch away from it.
- **Navigator** (list icon in the top bar): the page as a tree. Click to select, drag to reorder (widgets between columns, columns between sections), double-click to rename.
- **Revisions** (clock icon): every save is a WordPress revision with the layout attached. Click one to preview it read-only, then restore it (undoable) and save.
- **Site colours, fonts and CSS** (globe icon): site-wide colours and font presets, and CSS added to every page built with Kbroo Studio (Elementor's site-wide custom CSS is imported here). Link any colour setting to a global with its globe button, and any typography section to a global font. Changing a global restyles every page that links to it. Editing them needs the `edit_theme_options` capability. Google Fonts are loaded only for fonts a page uses.
- `Ctrl/Cmd+Z` undoes, `Ctrl/Cmd+Shift+Z` or `Ctrl/Cmd+Y` redoes, `Ctrl/Cmd+S` saves, `Delete` removes the selected element, `Esc` deselects.

## How it works

| Piece | Where |
| --- | --- |
| Bootstrap, autoloader | `kbroo-studio.php`, `src/Plugin.php` |
| Editor route `post.php?post=ID&action=kbroo_edit` and launchers | `src/Editor.php`, `templates/editor.php`, `assets/js/launcher.js` |
| Editor app (canvas, drag and drop, settings panel, saving) | `assets/js/editor.js`, `assets/css/editor.css` |
| Site header and footer around the page in the editor | `src/EditorFrame.php`, `templates/editor-frame.php` |
| Layout schema, control schema and sanitizing | `src/Layout.php`, `src/Controls.php`, `src/ControlGroups.php` |
| CSS generated from settings (PHP and JS twins) | `src/Css.php`, `assets/js/css.js` |
| Save endpoint `POST /wp-json/kbroo/v1/documents/<id>` | `src/Rest.php` |
| Widgets (PHP render + JS preview) | `src/Widgets/*`, `assets/js/widgets.js` |
| Global colours and fonts, font list | `src/Globals.php`, `src/Fonts.php` |
| Revisions | `src/Revisions.php` |
| Template library (`kbroo_template` posts, `GET/POST /wp-json/kbroo/v1/templates`) | `src/Templates.php` |
| Admin menu and Overview | `src/Admin.php` |
| Shared admin page layout (side panel, cards, previews) | `src/AdminUi.php`, `assets/css/admin.css` |
| Templates and Form messages admin pages | `src/TemplatesAdmin.php`, `src/FormsAdmin.php` |
| Help page (the guide's text lives here; update it with new features) | `src/HelpAdmin.php` |
| Template bin, .json export and import | `src/TemplateFiles.php` |
| Shape dividers | `src/ShapeDividers.php` |
| Theme builder: header, footer, archive, search results, single and 404 templates (display rules, replacing the theme's) | `src/ThemeBuilder.php`, `src/ThemeBuilderAdmin.php` (the Theme builder admin page), `templates/site-header.php`, `templates/site-footer.php`, `templates/site-template.php` |
| Dynamic post widgets (Post title, content, featured image, info...) | `src/Widgets/DynamicPost.php`, `src/Widgets/Post*.php`, `src/Widgets/AuthorBox.php` |
| Show and hide rules | `src/Visibility.php` |
| Updates from GitHub releases, release zips | `src/Updater.php`, `theme/kbroo-hello/inc/updater.php`, `bin/build-zip.sh`, `.github/workflows/release.yml` |
| Front-end rendering | `src/Renderer.php`, `src/Frontend.php`, `assets/css/frontend.css` |

The layout is stored as JSON in the `_kbroo_data` post meta, and `_kbroo_edit_mode = builder` marks a page as built with Kbroo Studio. The tree follows Elementor's: the page holds sections and containers, sections hold columns, columns hold widgets, inner sections and containers, and containers hold widgets and containers (see `Layout::allowed_children()`):

```json
{
  "version": 1,
  "elements": [
    { "id": "a1b2c3d", "elType": "section", "settings": { "background_color": "#f5f3ff" },
      "elements": [
        { "id": "e4f5a6b", "elType": "column", "settings": { "_inline_size": 100 },
          "elements": [
            { "id": "c7d8e9f", "elType": "widget", "widgetType": "heading",
              "settings": { "title": "Hello", "header_size": "h1",
                            "typography_font_size": { "unit": "px", "size": 56 },
                            "typography_font_size_mobile": { "unit": "px", "size": 32 } } }
          ] } ] } ]
}
```

Setting names and value shapes follow Elementor's (`title`, `header_size`, `_inline_size`, `typography_font_size`, `_padding`, `hide_mobile`, ...), so Elementor data converts with little mapping. Responsive settings store tablet and mobile values as `<key>_tablet` and `<key>_mobile`.

Styling is never inlined: each control declares CSS `selectors`, and the renderer turns the settings into one `<style>` block per page, with tablet (max 1024px) and mobile (max 767px) values in media queries. Only validated values reach the CSS (hex colors, numbers, units and options from fixed lists).

Every save is sanitized server side against each element's control definitions (unknown widgets and settings are dropped, HTML goes through `wp_kses_post`). A rendered HTML copy is also written to `post_content`, so the content survives if the plugin is deactivated. On the front end, `the_content` is replaced with the rendered layout for builder pages.

### Adding a widget

1. Subclass `KbrooStudio\Widgets\Widget` (name, title, icon, `widget_controls()`, `render()`), and register it on the `kbroo_studio_register_widgets` action. The Advanced tab is added automatically; `ControlGroups` has typography, border, background and alignment sets.
2. Register a matching preview with `KbrooStudio.registerWidget( name, settings => html )` in a script that loads after `kbroo-widgets` in the editor. Or return true from `server_preview()` and the editor shows HTML rendered by your PHP `render()` instead (used by the Shortcode widget). Server previews also bring the stylesheets plugins enqueue for that output on the front end (on `wp_enqueue_scripts` or from inside a shortcode), so a gallery or form from another plugin looks the same in the editor as on the page. The theme's own styles are left out so they can't restyle the editor; the `kbroo_studio_preview_style_handles` filter changes which stylesheets are added.

Global colours and fonts are stored in the `kbroo_global_styles` option in the shape of Elementor's kit (`colors` / `typography` lists with `_id` and `title`). Elements link to them through Elementor's `__globals__` setting, e.g. `"__globals__": { "title_color": "globals/colors?id=primary" }`, and the CSS uses `var(--kbroo-global-color-primary)`.

Hooks: `kbroo_studio_fonts` (filter), `kbroo_studio_post_types` (filter), `kbroo_studio_register_widgets` (action), `kbroo_studio_render` (filter).

## Credits

Icons: [Font Awesome Free](https://fontawesome.com) 6.7.2, CC BY 4.0 (see `data/icons/FONT-AWESOME-LICENSE.txt`).
