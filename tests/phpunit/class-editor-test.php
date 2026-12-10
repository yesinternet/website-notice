<?php
/**
 * The classic editor for messages (Admin\Editor).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Admin\Editor;
use WebsiteNotice\PostType;
use WP_UnitTestCase;

/**
 * No block editor for messages; only the buttons whose formatting the bar shows; a help line
 * under the name.
 */
final class Editor_Test extends WP_UnitTestCase {

	/**
	 * Messages use the classic editor; other types keep theirs.
	 */
	public function test_block_editor_off_for_messages_only(): void {
		$this->assertFalse( apply_filters( 'use_block_editor_for_post_type', true, PostType::NAME ) );
		$this->assertTrue( apply_filters( 'use_block_editor_for_post_type', true, 'post' ) );
	}

	/**
	 * The help line says what shows in the bar, only on a message's screen.
	 */
	public function test_help_only_for_messages(): void {
		ob_start();
		Editor::help( get_post( self::factory()->post->create( array( 'post_type' => PostType::NAME ) ) ) );
		$help = (string) ob_get_clean();

		$this->assertStringContainsString( 'are shown', $help );

		ob_start();
		Editor::help( get_post( self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );
		$this->assertSame( '', (string) ob_get_clean() );
	}

	/**
	 * Back to the front end after each test.
	 */
	public function tear_down(): void {
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * On a message's screen the editor has one row of the buttons the bar shows, no media,
	 * and a Text tab with bold, italic and link.
	 */
	public function test_only_the_buttons_the_bar_shows(): void {
		set_current_screen( PostType::NAME );
		$settings = apply_filters( 'wp_editor_settings', array( 'media_buttons' => true ), 'content' );

		$this->assertFalse( $settings['media_buttons'] );
		$this->assertFalse( $settings['drag_drop_upload'] );
		$this->assertFalse( $settings['_content_editor_dfw'] );
		$this->assertSame( 'bold,italic,underline,strikethrough,forecolor,link', $settings['tinymce']['toolbar1'] );
		$this->assertSame( '', $settings['tinymce']['toolbar2'] );
		$this->assertSame( 'strong,em,link,del', $settings['quicktags']['buttons'] );
	}

	/**
	 * Posts, pages and other editors on a message's screen keep their buttons.
	 */
	public function test_other_editors_keep_their_buttons(): void {
		$settings = array( 'media_buttons' => true );

		set_current_screen( 'page' );
		$this->assertSame( $settings, apply_filters( 'wp_editor_settings', $settings, 'content' ) );

		set_current_screen( PostType::NAME );
		$this->assertSame( $settings, apply_filters( 'wp_editor_settings', $settings, 'excerpt' ) );

		set_current_screen( 'front' );
		$this->assertSame( $settings, apply_filters( 'wp_editor_settings', $settings, 'content' ) );
	}

	/**
	 * The help line names what the toolbar offers.
	 */
	public function test_help_names_the_buttons(): void {
		ob_start();
		Editor::help( get_post( self::factory()->post->create( array( 'post_type' => PostType::NAME ) ) ) );

		$this->assertStringContainsString( 'Only bold, italic, underline, strikethrough, links and text colour are shown', (string) ob_get_clean() );
	}
}
