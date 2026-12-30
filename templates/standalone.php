<?php
/**
 * Standalone template: a clean, full-screen link page with none of the theme chrome.
 * wp_head() and wp_footer() are kept so analytics, SEO plugins and the favicon still work.
 */
defined( 'ABSPATH' ) || exit;
$lbbc_settings = LBBC_Settings::get();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php
	// Themes often print their own viewport tag; keep exactly one.
	ob_start();
	wp_head();
	echo preg_replace( '/<meta\s+name=["\']viewport["\'][^>]*>\s*/i', '', ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- re-prints WordPress's own wp_head() output with the viewport tag removed.
	?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php echo LBBC_Render::body( $lbbc_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside the renderer. ?>
<?php wp_footer(); ?>
</body>
</html>
