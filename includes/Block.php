<?php
/**
 * The bar block: the one renderer for every placement.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * The messages switched on for today: none, no bar; one, its text; several, a slider that
 * moves on every few seconds (view.js, on the Interactivity API). The server renders the first
 * message as current, so the bar has its final size before any script runs: every message sits
 * in the same grid cell, and the tallest sets the height. Printed once per page.
 */
final class Block {

	public const NAME          = 'website-notice/bar';
	public const STYLE         = 'website-notice-bar-style';
	public const EDITOR_STYLE  = 'website-notice-bar-editor-style';
	public const EDITOR_SCRIPT = 'website-notice-bar-editor-script';
	public const SCRIPT        = 'website-notice-bar-view-script';
	public const MODULE        = 'website-notice-bar-view-script-module';

	/**
	 * The Interactivity API store's namespace (view.js).
	 */
	private const STORE = 'website-notice';

	/**
	 * Whether the bar has been printed in this request.
	 *
	 * @var bool
	 */
	private static bool $printed = false;

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'admin_notices', array( self::class, 'admin_notice' ) );
	}

	/**
	 * Tells administrators when the built block is missing. Runs on `admin_notices`.
	 */
	public static function admin_notice(): void {
		echo self::build_notice( WEBSITE_NOTICE_DIR . 'build/bar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as it is built.
	}

	/**
	 * A notice when the block's built files aren't in $dir, for those who manage plugins; "" when
	 * all is well. GitHub's "Download ZIP" holds the source only: without build/ there's no bar.
	 *
	 * @param string $dir The folder with the built block.json.
	 */
	public static function build_notice( string $dir ): string {
		if ( is_readable( $dir . '/block.json' ) || ! current_user_can( 'activate_plugins' ) ) {
			return '';
		}
		return sprintf(
			'<div class="notice notice-error"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Website Notice can’t show the bar: its built files are missing. Install the plugin from the website-notice.zip of a release, not from GitHub’s “Download ZIP”.', 'website-notice' ),
			esc_url( 'https://github.com/yesinternet/website-notice/releases/latest' ),
			esc_html__( 'Get the latest release', 'website-notice' )
		);
	}

	/**
	 * Registers the block from build/bar. Core would enqueue its style and scripts on every
	 * render, even an empty one: render() enqueues what the bar needs instead. Runs on `init`.
	 */
	public static function register(): void {
		$type = register_block_type( WEBSITE_NOTICE_DIR . 'build/bar', array( 'render_callback' => array( self::class, 'render' ) ) );
		if ( ! $type ) {
			return;
		}
		$type->style_handles          = array();
		$type->view_script_handles    = array();
		$type->view_script_module_ids = array();
		wp_add_inline_style( self::EDITOR_STYLE, Settings::css() );
		wp_set_script_translations( self::EDITOR_SCRIPT, 'website-notice', WEBSITE_NOTICE_DIR . 'languages' );
	}

	/**
	 * Forgets that the bar was printed (tests).
	 */
	public static function reset(): void {
		self::$printed = false;
	}

	/**
	 * Enqueues the bar's style with the settings' custom properties, once.
	 */
	public static function enqueue_style(): void {
		if ( wp_style_is( self::STYLE, 'enqueued' ) ) {
			return;
		}
		wp_add_inline_style( self::STYLE, Settings::css() );
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * The block's HTML; "" without a message today, or when the bar is already on the page.
	 */
	public static function render(): string {
		if ( self::$printed ) {
			return '';
		}
		$messages = Messages::active();
		if ( ! $messages ) {
			return '';
		}
		self::$printed = true;
		self::enqueue_style();
		wp_enqueue_script( self::SCRIPT );

		$wrapper = array( 'class' => 'has-text-align-' . Settings::get( 'align' ) );
		if ( Settings::get( 'animate' ) ) {
			// Slides up when closed on every page; slides in on the homepage only.
			$wrapper['class'] .= is_front_page() ? ' is-animated is-entering' : ' is-animated';
		}
		$close = '';
		if ( Settings::get( 'dismissible' ) ) {
			$wrapper['data-website-notice-key'] = Messages::key( $messages );
			$close                              = self::close();
		}
		if ( 1 === count( $messages ) ) {
			return sprintf(
				'<div %1$s><p class="website-notice__message">%2$s</p>%3$s</div>',
				get_block_wrapper_attributes( $wrapper ),
				self::message( $messages[0] ),
				$close
			);
		}
		return self::slider( $messages, $wrapper, $close );
	}

	/**
	 * Two messages or more: the slider, its first message current.
	 *
	 * @param WP_Post[]             $messages The messages, in order.
	 * @param array<string, string> $wrapper  Attributes for the bar.
	 * @param string                $close    The close button, or "".
	 */
	private static function slider( array $messages, array $wrapper, string $close ): string {
		wp_enqueue_script_module( self::MODULE );
		$pause = __( 'Pause the messages', 'website-notice' );
		$play  = __( 'Play the messages', 'website-notice' );
		// The same state as view.js, for the server's render.
		wp_interactivity_state(
			self::STORE,
			array(
				'pauseLabel'    => $pause,
				'playLabel'     => $play,
				'isCurrent'     => static function (): bool {
					$context = wp_interactivity_get_context();
					return $context['index'] === $context['current'];
				},
				'live'          => static fn (): string => self::rotating( wp_interactivity_get_context() ) ? 'off' : 'polite',
				'rotationLabel' => static fn (): string => empty( wp_interactivity_get_context()['stopped'] ) ? $pause : $play,
			)
		);
		$count  = count( $messages );
		$slides = '';
		foreach ( array_values( $messages ) as $index => $message ) {
			$slides .= sprintf(
				'<div class="website-notice__slide" role="group" aria-roledescription="%1$s" aria-label="%2$s" %3$s data-wp-class--is-current="state.isCurrent" data-wp-bind--inert="!state.isCurrent"><p class="website-notice__message">%4$s</p></div>',
				esc_attr_x( 'message', 'slide role description', 'website-notice' ),
				/* translators: 1: the message's number, 2: how many messages there are. */
				esc_attr( sprintf( __( '%1$d of %2$d', 'website-notice' ), $index + 1, $count ) ),
				wp_interactivity_data_wp_context( array( 'index' => $index ) ),
				self::message( $message )
			);
		}
		$controls                        = sprintf(
			'<div class="website-notice__controls">'
				. '<button type="button" class="website-notice__button" data-wp-on--click="actions.previous">%1$s<span class="website-notice__sr-only">%2$s</span></button>'
				. '<button type="button" class="website-notice__button website-notice__button--rotation" data-wp-on--click="actions.toggle"><span data-wp-bind--hidden="context.stopped">%3$s</span><span hidden data-wp-bind--hidden="!context.stopped">%4$s</span><span class="website-notice__sr-only" data-wp-text="state.rotationLabel">%5$s</span></button>'
				. '<button type="button" class="website-notice__button" data-wp-on--click="actions.next">%6$s<span class="website-notice__sr-only">%7$s</span></button>'
				. '%8$s</div>',
			Icons::svg( 'previous' ),
			esc_html__( 'Previous message', 'website-notice' ),
			Icons::svg( 'pause' ),
			Icons::svg( 'play' ),
			esc_html( $pause ),
			Icons::svg( 'next' ),
			esc_html__( 'Next message', 'website-notice' ),
			$close
		);
		$wrapper['class']               .= ' is-slider';
		$wrapper['aria-roledescription'] = _x( 'carousel', 'role description', 'website-notice' );
		$wrapper['aria-label']           = __( 'Announcements', 'website-notice' );
		return sprintf(
			'<section %1$s data-wp-interactive="%2$s" %3$s data-wp-init="callbacks.start" data-wp-class--is-ready="context.ready" data-wp-on--mouseenter="actions.hover" data-wp-on--mouseleave="actions.unhover" data-wp-on--focusin="actions.focus" data-wp-on--focusout="actions.blur"><div class="website-notice__slides" aria-live="off" data-wp-bind--aria-live="state.live">%4$s</div>%5$s</section>',
			get_block_wrapper_attributes( $wrapper ),
			esc_attr( self::STORE ),
			wp_interactivity_data_wp_context(
				array(
					'current'  => 0,
					'count'    => $count,
					// Milliseconds each message shows while the slider rotates.
					'interval' => (int) Settings::get( 'seconds' ) * 1000,
					'stopped'  => false,
					'hovered'  => false,
					'focused'  => false,
					'reduced'  => false,
					'ready'    => false,
				)
			),
			$slides,
			$controls
		);
	}

	/**
	 * The close button. bar.js makes it work and shows it.
	 */
	private static function close(): string {
		return sprintf(
			'<button type="button" class="website-notice__close">%1$s<span class="website-notice__sr-only">%2$s</span></button>',
			Icons::svg( 'close' ),
			esc_html__( 'Close announcements', 'website-notice' )
		);
	}

	/**
	 * Whether the slider rotates: not stopped with its button, not hovered, no focus inside, and
	 * motion allowed. view.js has the same rule.
	 *
	 * @param array<string, mixed> $context The slider's context.
	 */
	private static function rotating( array $context ): bool {
		return empty( $context['stopped'] ) && empty( $context['hovered'] ) && empty( $context['focused'] ) && empty( $context['reduced'] );
	}

	/**
	 * A message's text, with its own links.
	 *
	 * @param WP_Post $message The message.
	 */
	private static function message( WP_Post $message ): string {
		return '<span class="website-notice__text">' . Messages::html( $message ) . '</span>';
	}
}
