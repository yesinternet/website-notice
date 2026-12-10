<?php
/**
 * The bar block (Block, Icons).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Block;
use WebsiteNotice\Icons;
use WebsiteNotice\Messages;
use WebsiteNotice\PostType;
use WebsiteNotice\Settings;
use WP_Block_Type_Registry;
use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

/**
 * None, one and several messages, rendered as the page renders them.
 */
final class Block_Test extends WP_UnitTestCase {

	/**
	 * Each test starts with nothing printed or enqueued and default settings.
	 */
	public function set_up(): void {
		parent::set_up();
		Block::reset();
		delete_option( Settings::OPTION );
		wp_dequeue_script_module( Block::MODULE );
		wp_dequeue_script( Block::SCRIPT );
		wp_dequeue_style( Block::STYLE );
	}

	/**
	 * Registered from build/, without core's automatic front-end assets.
	 */
	public function test_registered(): void {
		$type = WP_Block_Type_Registry::get_instance()->get_registered( Block::NAME );

		$this->assertNotNull( $type );
		$this->assertSame( array(), $type->style_handles );
		$this->assertSame( array(), $type->view_script_handles );
		$this->assertSame( array(), $type->view_script_module_ids );
		$this->assertContains( Block::EDITOR_STYLE, $type->editor_style_handles );
		$this->assertTrue( wp_style_is( Block::STYLE, 'registered' ) );
	}

	/**
	 * No message today: no bar and nothing loaded.
	 */
	public function test_no_message_no_bar(): void {
		$this->assertSame( '', $this->bar() );
		$this->assertFalse( wp_style_is( Block::STYLE, 'enqueued' ) );
		$this->assertFalse( wp_script_is( Block::SCRIPT, 'enqueued' ) );
		$this->assertFalse( $this->module_enqueued() );
	}

	/**
	 * One message: its text as written, its links inside it; no slider and no Interactivity
	 * module; the style and the small script. The title is only a name for the admin list.
	 */
	public function test_one_message_is_plain_text(): void {
		$this->message( 'POWER OFFER until August. <a href="/contact/">Get it now!</a>', 0, 'Summer offer' );
		$html = $this->bar();

		$tags = new WP_HTML_Tag_Processor( $html );
		$tags->next_tag();
		$this->assertSame( 'DIV', $tags->get_tag() );
		$this->assertTrue( $tags->has_class( 'wp-block-website-notice-bar' ) );
		$this->assertTrue( $tags->has_class( 'has-text-align-center' ) );
		$this->assertStringContainsString( '<p class="website-notice__message"><span class="website-notice__text">POWER OFFER until August. <a href="/contact/">Get it now!</a></span></p></div>', $html );
		$this->assertStringNotContainsString( 'Summer offer', $html );
		$this->assertStringNotContainsString( 'website-notice__close', $html );
		$this->assertTrue( wp_style_is( Block::STYLE, 'enqueued' ) );
		$this->assertTrue( wp_script_is( Block::SCRIPT, 'enqueued' ) );
		$this->assertFalse( $this->module_enqueued() );
	}

	/**
	 * Several messages: a named slider, its first message current on the server, rotating
	 * silently, with its buttons and its module.
	 */
	public function test_several_messages_are_a_slider_showing_the_first(): void {
		$this->message( 'First', 1 );
		$this->message( 'Second <a href="/schedule/">schedule</a>', 2 );
		$html = $this->bar();

		$this->assertMatchesRegularExpression( '/^<section [^>]*aria-roledescription="carousel"/', $html );
		$this->assertMatchesRegularExpression( '/^<section [^>]*aria-label="Announcements"/', $html );
		$this->assertMatchesRegularExpression( '/^<section [^>]*class="[^"]*\bis-slider\b/', $html );
		$this->assertStringContainsString( 'aria-label="1 of 2"', $html );
		$this->assertStringContainsString( 'aria-label="2 of 2"', $html );
		$this->assertSame( 2, substr_count( $html, 'role="group" aria-roledescription="message"' ) );
		$this->assertSame( 1, substr_count( $html, 'website-notice__slide is-current' ) );
		$this->assertMatchesRegularExpression( '#class="website-notice__slide is-current"[^>]*><p class="website-notice__message"><span class="website-notice__text">First</span>#', $html );
		$this->assertStringContainsString( '<div class="website-notice__slides" aria-live="off"', $html );
		$this->assertStringContainsString( '<span class="website-notice__sr-only">Previous message</span>', $html );
		$this->assertStringContainsString( '<span class="website-notice__sr-only">Next message</span>', $html );
		$this->assertMatchesRegularExpression( '#<span class="website-notice__sr-only"[^>]*>Pause the messages</span>#', $html );
		$this->assertStringContainsString( '<span class="website-notice__text">Second <a href="/schedule/">schedule</a></span>', $html );
		$this->assertStringContainsString( '"interval":4000', $html );
		$this->assertSame( 4, substr_count( $html, 'aria-hidden="true" focusable="false"' ), 'previous, pause, play and next' );
		// Every message is painted from the start (a rotation would otherwise be a late LCP),
		// the hidden ones inert: out of screen readers, focus and clicks.
		preg_match_all( '#<div [^>]*class="website-notice__slide[ "][^>]*>#', $html, $slides );
		$this->assertCount( 2, $slides[0] );
		$this->assertStringNotContainsString( ' inert', $slides[0][0] );
		$this->assertMatchesRegularExpression( '#\sinert[\s>=]#', $slides[0][1] );
		$this->assertStringContainsString( 'data-wp-bind--inert="!state.isCurrent"', $slides[0][1] );
		$this->assertTrue( $this->module_enqueued() );
	}

	/**
	 * The slider's interval comes from the settings.
	 */
	public function test_the_interval_comes_from_the_settings(): void {
		$this->message( 'First', 1 );
		$this->message( 'Second', 2 );
		update_option( Settings::OPTION, array( 'seconds' => 10 ) );

		$this->assertStringContainsString( '"interval":10000', $this->bar() );
	}

	/**
	 * The bar is printed once per page, wherever it is asked for first.
	 */
	public function test_printed_once(): void {
		$this->message( 'Once' );

		$this->assertNotSame( '', $this->bar() );
		$this->assertSame( '', $this->bar() );
	}

	/**
	 * With the close button on: the button, and the key it remembers.
	 */
	public function test_close_button_when_dismissible(): void {
		$this->message( 'First', 1 );
		update_option( Settings::OPTION, array( 'dismissible' => true ) );
		$html = $this->bar();

		$this->assertStringContainsString( '<button type="button" class="website-notice__close">', $html );
		$this->assertStringContainsString( '<span class="website-notice__sr-only">Close announcements</span>', $html );
		$tags = new WP_HTML_Tag_Processor( $html );
		$tags->next_tag();
		$this->assertSame( Messages::key( Messages::active() ), $tags->get_attribute( 'data-website-notice-key' ) );
	}

	/**
	 * The slider has the close button too, after its controls.
	 */
	public function test_slider_close_button(): void {
		$this->message( 'First', 1 );
		$this->message( 'Second', 2 );
		update_option( Settings::OPTION, array( 'dismissible' => true ) );

		$this->assertMatchesRegularExpression( '#Next message</span></button><button type="button" class="website-notice__close">#', $this->bar() );
	}

	/**
	 * The alignment setting is a class on the bar.
	 */
	public function test_alignment_class(): void {
		$this->message( 'Start' );
		update_option( Settings::OPTION, array( 'align' => 'start' ) );

		$tags = new WP_HTML_Tag_Processor( $this->bar() );
		$tags->next_tag();
		$this->assertTrue( $tags->has_class( 'has-text-align-start' ) );
	}

	/**
	 * With the animation on, the bar is marked for it everywhere (it slides up when closed),
	 * and slides in on the homepage only.
	 */
	public function test_slide_in_only_on_the_homepage(): void {
		$this->message( 'Hello' );
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( Settings::OPTION, array( 'animate' => true ) );

		$this->go_to( home_url( '/' ) );
		$tags = new WP_HTML_Tag_Processor( $this->bar() );
		$tags->next_tag();
		$this->assertTrue( $tags->has_class( 'is-animated' ) );
		$this->assertTrue( $tags->has_class( 'is-entering' ) );

		Block::reset();
		$this->go_to( get_permalink( $page ) );
		$tags = new WP_HTML_Tag_Processor( $this->bar() );
		$tags->next_tag();
		$this->assertTrue( $tags->has_class( 'is-animated' ) );
		$this->assertFalse( $tags->has_class( 'is-entering' ) );
	}

	/**
	 * With the animation off (the default), the homepage's bar is still.
	 */
	public function test_no_animation_by_default(): void {
		$this->message( 'First', 1 );
		$this->message( 'Second', 2 );

		$this->go_to( home_url( '/' ) );
		$tags = new WP_HTML_Tag_Processor( $this->bar() );
		$tags->next_tag();
		$this->assertTrue( $tags->has_class( 'is-slider' ) );
		$this->assertFalse( $tags->has_class( 'is-animated' ) );
		$this->assertFalse( $tags->has_class( 'is-entering' ) );
	}

	/**
	 * The style, with the settings' custom properties added once: enqueue_style().
	 */
	public function test_enqueue_style_adds_the_custom_properties(): void {
		Block::enqueue_style();
		Block::enqueue_style();

		$this->assertTrue( wp_style_is( Block::STYLE, 'enqueued' ) );
		$after = (array) wp_styles()->get_data( Block::STYLE, 'after' );
		$this->assertContains( Settings::css(), $after );
	}

	/**
	 * Without its built files (GitHub's "Download ZIP" has none) the plugin can't show the bar:
	 * administrators are told why and where to get the right zip.
	 */
	public function test_notice_when_the_build_is_missing(): void {
		$this->assertSame( 10, has_action( 'admin_notices', array( Block::class, 'admin_notice' ) ) );
		$missing = WEBSITE_NOTICE_DIR . 'no-such-folder';

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$notice = Block::build_notice( $missing );
		$this->assertStringContainsString( 'notice-error', $notice );
		$this->assertStringContainsString( 'https://github.com/yesinternet/website-notice/releases/latest', $notice );
		$this->assertSame( '', Block::build_notice( WEBSITE_NOTICE_DIR . 'build/bar' ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', Block::build_notice( $missing ) );
	}

	/**
	 * The icons: decorative inline SVGs.
	 */
	public function test_icons(): void {
		foreach ( array( 'previous', 'next', 'pause', 'play', 'close' ) as $name ) {
			$this->assertMatchesRegularExpression( '#^<svg class="website-notice__icon"[^>]* aria-hidden="true" focusable="false">.+</svg>$#', Icons::svg( $name ), $name );
		}
		$this->assertSame( '', Icons::svg( 'unknown' ) );
	}

	/**
	 * Whether the slider's module is enqueued. WP_Script_Modules::get_queue() is new in 6.9;
	 * before it, the flag is on the registered module.
	 */
	private function module_enqueued(): bool {
		$modules = wp_script_modules();
		if ( method_exists( $modules, 'get_queue' ) ) {
			return in_array( Block::MODULE, $modules->get_queue(), true );
		}
		$registered = ( new \ReflectionProperty( $modules, 'registered' ) );
		$registered->setAccessible( true );
		return ! empty( $registered->getValue( $modules )[ Block::MODULE ]['enqueue'] );
	}

	/**
	 * The block, rendered as a page renders it.
	 */
	private function bar(): string {
		return do_blocks( '<!-- wp:website-notice/bar /-->' );
	}

	/**
	 * A message switched on, without dates.
	 *
	 * @param string $text  The message (its content).
	 * @param int    $order Its order field.
	 * @param string $name  Its name (the title).
	 * @return int Its ID.
	 */
	private function message( string $text, int $order = 0, string $name = 'A message' ): int {
		return self::factory()->post->create(
			array(
				'post_type'    => PostType::NAME,
				'post_title'   => $name,
				'post_content' => $text,
				'menu_order'   => $order,
				'meta_input'   => array( PostType::ACTIVE => true ),
			)
		);
	}
}
