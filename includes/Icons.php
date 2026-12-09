<?php
/**
 * The bar's icons.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

/**
 * Five small inline SVGs in the text's colour. They are decorative: each button has its own
 * label for screen readers.
 */
final class Icons {

	/**
	 * Each icon's drawing, on a 24 × 24 grid.
	 */
	private const PATHS = array(
		'previous' => '<path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'next'     => '<path d="M9 18l6-6-6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'pause'    => '<path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/>',
		'play'     => '<path d="M8 5v14l11-7z" fill="currentColor"/>',
		'close'    => '<path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
	);

	/**
	 * An icon, or "" for an unknown name.
	 *
	 * @param string $name previous, next, pause, play or close.
	 */
	public static function svg( string $name ): string {
		if ( ! isset( self::PATHS[ $name ] ) ) {
			return '';
		}
		return '<svg class="website-notice__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">' . self::PATHS[ $name ] . '</svg>';
	}
}
