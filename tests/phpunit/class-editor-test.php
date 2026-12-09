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
 * No block editor for messages; a help line under the name.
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

		$this->assertStringContainsString( 'Only bold, italic, links and text colour are shown', $help );

		ob_start();
		Editor::help( get_post( self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );
		$this->assertSame( '', (string) ob_get_clean() );
	}
}
