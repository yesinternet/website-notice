<?php
/**
 * The template tag, for themes that never call wp_body_open().
 *
 * @package WebsiteNotice
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'website_notice' ) ) {
	/**
	 * Prints the bar here: `<?php if ( function_exists( 'website_notice' ) ) { website_notice(); } ?>`
	 * right after `<body>` in a theme's header.php. Prints nothing without a message, or when
	 * the bar is already on the page.
	 */
	function website_notice(): void {
		echo \WebsiteNotice\Placement::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The block's HTML, escaped as it is built.
	}
}
