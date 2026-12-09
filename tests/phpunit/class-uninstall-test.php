<?php
/**
 * Deleting the plugin (Uninstall, uninstall.php).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\PostType;
use WebsiteNotice\Settings;
use WebsiteNotice\Uninstall;
use WebsiteNotice\Updater;
use WP_UnitTestCase;

/**
 * The option and the update cache always go; the messages only when the setting says so.
 */
final class Uninstall_Test extends WP_UnitTestCase {

	/**
	 * By default the messages stay.
	 */
	public function test_keeps_messages_by_default(): void {
		$id = $this->message( 'publish' );
		update_option( Settings::OPTION, array( 'seconds' => 10 ) );
		set_site_transient( Updater::TRANSIENT, array( 'version' => '0.2.0' ) );

		Uninstall::run();

		// An explicit default: the loaded plugin's registered default would hide a deleted option.
		$this->assertFalse( get_option( Settings::OPTION, false ) );
		$this->assertFalse( get_site_transient( Updater::TRANSIENT ) );
		$this->assertNotNull( get_post( $id ) );
	}

	/**
	 * With the setting on, every message goes, in any status, with its fields; other posts stay.
	 */
	public function test_deletes_messages_when_asked(): void {
		$ids  = array( $this->message( 'publish' ), $this->message( 'draft' ), $this->message( 'trash' ) );
		$post = self::factory()->post->create();
		update_option( Settings::OPTION, array( 'delete_on_uninstall' => true ) );

		Uninstall::run();

		foreach ( $ids as $id ) {
			$this->assertNull( get_post( $id ), "Message $id" );
			$this->assertSame( array(), get_post_meta( $id ) );
		}
		$this->assertNotNull( get_post( $post ) );
		// An explicit default: the loaded plugin's registered default would hide a deleted option.
		$this->assertFalse( get_option( Settings::OPTION, false ) );
	}

	/**
	 * The uninstall file runs only when WordPress uninstalls the plugin, and calls Uninstall::run().
	 */
	public function test_uninstall_file(): void {
		$file = (string) file_get_contents( dirname( __DIR__, 2 ) . '/uninstall.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.

		$this->assertStringContainsString( "defined( 'WP_UNINSTALL_PLUGIN' ) || exit;", $file );
		$this->assertStringContainsString( '\WebsiteNotice\Uninstall::run();', $file );
	}

	/**
	 * A message with a field.
	 *
	 * @param string $status Its status.
	 * @return int Its ID.
	 */
	private function message( string $status ): int {
		return self::factory()->post->create(
			array(
				'post_type'   => PostType::NAME,
				'post_status' => $status,
				'meta_input'  => array( PostType::ACTIVE => true ),
			)
		);
	}
}
