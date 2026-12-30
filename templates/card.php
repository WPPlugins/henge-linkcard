<?php
/**
 * Digital business card template: clean, full-screen, no theme chrome.
 */
defined( 'ABSPATH' ) || exit;
$lbbc_card = LBBC_Cards::current();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php
	ob_start();
	wp_head();
	echo preg_replace( '/<meta\s+name=["\']viewport["\'][^>]*>\s*/i', '', ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- re-prints WordPress's own wp_head() output with the viewport tag removed.
	?>
</head>
<body <?php body_class( 'hlb-card-body' ); ?>>
<?php wp_body_open(); ?>
<?php echo LBBC_Cards::body( $lbbc_card ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the renderer. ?>
<?php wp_footer(); ?>
</body>
</html>
