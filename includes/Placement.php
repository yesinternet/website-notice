<?php
/**
 * Where the bar appears.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

/**
 * Automatic placement at the top of <body> (wp_body_open), unless the settings say "only where
 * I place it"; the [website_notice] shortcode and the website_notice() template tag in either
 * mode. Each renders the block, so the bar is the same everywhere and printed once.
 */
final class Placement {

	public const SHORTCODE = 'website_notice';

	/**
	 * The localStorage key and the <html> class of a closed bar (bar.js uses both).
	 */
	public const DISMISSED = 'website-notice-dismissed';

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'wp_body_open', array( self::class, 'body_open' ), 5 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_head', array( self::class, 'dismiss_script' ), 1 );
		add_action(
			'init',
			static function (): void {
				add_shortcode( self::SHORTCODE, array( self::class, 'shortcode' ) );
			}
		);
	}

	/**
	 * The bar's HTML, rendered as a block: the server processes its directives and enqueues its
	 * assets the same way wherever it is.
	 */
	public static function render(): string {
		return do_blocks( '<!-- wp:website-notice/bar /-->' );
	}

	/**
	 * Prints the bar at the top of <body>, when placement is automatic. Runs on `wp_body_open`.
	 */
	public static function body_open(): void {
		if ( 'auto' === Settings::get( 'placement' ) ) {
			echo self::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The block's HTML, escaped as it is built.
		}
	}

	/**
	 * The [website_notice] shortcode.
	 */
	public static function shortcode(): string {
		return self::render();
	}

	/**
	 * Puts the bar's style in <head> when a message shows: in a classic theme the bar is
	 * printed after <head>, and its style must not arrive late. Runs on `wp_enqueue_scripts`.
	 */
	public static function enqueue(): void {
		if ( Messages::active() ) {
			Block::enqueue_style();
		}
	}

	/**
	 * When visitors may close the bar: a tiny script at the top of <head> that hides a bar the
	 * visitor closed before it is painted, as long as the messages haven't changed. Runs on
	 * `wp_head`, first.
	 */
	public static function dismiss_script(): void {
		if ( ! Settings::get( 'dismissible' ) ) {
			return;
		}
		$messages = Messages::active();
		if ( ! $messages ) {
			return;
		}
		wp_print_inline_script_tag(
			sprintf(
				'try{if(localStorage.getItem(%1$s)===%2$s){document.documentElement.classList.add(%1$s)}}catch(e){}',
				wp_json_encode( self::DISMISSED ),
				wp_json_encode( Messages::key( $messages ) )
			),
			array( 'id' => 'website-notice-dismissed' )
		);
	}
}
