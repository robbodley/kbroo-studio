<?php
/**
 * The site header and footer of a page, with nothing between them but a
 * marker, for the editor's frames (see EditorFrame). Classic themes.
 *
 * @package KbrooStudio
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div id="<?php echo esc_attr( \KbrooStudio\EditorFrame::SPLIT_ID ); ?>"></div>
<?php
get_footer();
// A theme whose footer leaves out wp_footer() still gets the script.
\KbrooStudio\EditorFrame::print_script();
