<?php
/**
 * Where the bar appears (Placement, website_notice()).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Block;
use WebsiteNotice\Messages;
use WebsiteNotice\Placement;
use WebsiteNotice\PostType;
use WebsiteNotice\Settings;
use WP_UnitTestCase;

/**
 * Automatic and manual placement, the shortcode, the template tag, print once, head assets.
 */
final class Placement_Test extends WP_UnitTestCase {

	/**
	 * One message switched on, nothing printed yet, default settings.
	 */
	public function set_up(): void {
		parent::set_up();
		Block::reset();
		delete_option( Settings::OPTION );
		wp_dequeue_style( Block::STYLE );
		self::factory()->post->create(
			array(
				'post_type'    => PostType::NAME,
				'post_content' => 'Free delivery this week',
				'meta_input'   => array( PostType::ACTIVE => true ),
			)
		);
	}

	/**
	 * The hooks and the shortcode.
	 */
	public function test_hooks(): void {
		$this->assertSame( 5, has_action( 'wp_body_open', array( Placement::class, 'body_open' ) ) );
		$this->assertSame( 10, has_action( 'wp_enqueue_scripts', array( Placement::class, 'enqueue' ) ) );
		$this->assertSame( 1, has_action( 'wp_head', array( Placement::class, 'dismiss_script' ) ) );
		$this->assertTrue( shortcode_exists( Placement::SHORTCODE ) );
		$this->assertTrue( function_exists( 'website_notice' ) );
	}

	/**
	 * Automatic: the bar at the top of <body>.
	 */
	public function test_automatic_prints_at_body_open(): void {
		$this->assertStringContainsString( 'Free delivery this week', $this->capture( 'body_open' ) );
	}

	/**
	 * Manual: nothing at the top of <body>.
	 */
	public function test_manual_prints_nothing_at_body_open(): void {
		update_option( Settings::OPTION, array( 'placement' => 'manual' ) );

		$this->assertSame( '', $this->capture( 'body_open' ) );
	}

	/**
	 * The shortcode and the template tag print the bar in either mode.
	 */
	public function test_shortcode_and_template_tag(): void {
		update_option( Settings::OPTION, array( 'placement' => 'manual' ) );
		$this->assertStringContainsString( 'Free delivery this week', do_shortcode( '[website_notice]' ) );

		Block::reset();
		ob_start();
		website_notice();
		$this->assertStringContainsString( 'Free delivery this week', (string) ob_get_clean() );
	}

	/**
	 * A classic theme: automatic output first, then a shortcode prints nothing.
	 */
	public function test_never_twice_after_body_open(): void {
		$this->assertNotSame( '', $this->capture( 'body_open' ) );
		$this->assertSame( '', do_shortcode( '[website_notice]' ) );
	}

	/**
	 * A block theme: the block in the header template renders before wp_body_open, which then
	 * prints nothing.
	 */
	public function test_never_twice_after_the_block(): void {
		$this->assertNotSame( '', do_blocks( '<!-- wp:website-notice/bar /-->' ) );
		$this->assertSame( '', $this->capture( 'body_open' ) );
	}

	/**
	 * The style goes in <head> when a message shows, so a bar printed after <head> (classic
	 * themes) is never unstyled.
	 */
	public function test_style_in_head_only_with_messages(): void {
		Placement::enqueue();
		$this->assertTrue( wp_style_is( Block::STYLE, 'enqueued' ) );

		wp_dequeue_style( Block::STYLE );
		foreach ( get_posts( array( 'post_type' => PostType::NAME ) ) as $post ) {
			wp_delete_post( $post->ID, true );
		}
		Placement::enqueue();
		$this->assertFalse( wp_style_is( Block::STYLE, 'enqueued' ) );
	}

	/**
	 * The dismiss script: only with the close button on and a message showing; it compares the
	 * stored key with today's.
	 */
	public function test_dismiss_script(): void {
		$this->assertSame( '', $this->capture( 'dismiss_script' ) );

		update_option( Settings::OPTION, array( 'dismissible' => true ) );
		$script = $this->capture( 'dismiss_script' );
		$this->assertStringContainsString( '<script', $script );
		$this->assertStringContainsString( 'localStorage.getItem("website-notice-dismissed")', $script );
		$this->assertStringContainsString( '"' . Messages::key( Messages::active() ) . '"', $script );
		$this->assertStringContainsString( 'classList.add("website-notice-dismissed")', $script );

		foreach ( get_posts( array( 'post_type' => PostType::NAME ) ) as $post ) {
			wp_delete_post( $post->ID, true );
		}
		$this->assertSame( '', $this->capture( 'dismiss_script' ) );
	}

	/**
	 * What one of Placement's printing methods prints.
	 *
	 * @param string $method body_open or dismiss_script.
	 */
	private function capture( string $method ): string {
		ob_start();
		Placement::$method();
		return (string) ob_get_clean();
	}
}
