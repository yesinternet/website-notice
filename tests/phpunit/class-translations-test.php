<?php
/**
 * The plugin's translations (languages/).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use PO;
use WP_UnitTestCase;

/**
 * Greek is complete and loads, for PHP and for the editor's script.
 */
final class Translations_Test extends WP_UnitTestCase {

	/**
	 * Every string in the template has a Greek translation.
	 */
	public function test_every_string_is_translated_into_greek(): void {
		require_once ABSPATH . WPINC . '/pomo/po.php';
		$pot = new PO();
		$this->assertTrue( $pot->import_from_file( WEBSITE_NOTICE_DIR . 'languages/website-notice.pot' ) );
		$greek = new PO();
		$this->assertTrue( $greek->import_from_file( WEBSITE_NOTICE_DIR . 'languages/website-notice-el.po' ) );

		$this->assertNotEmpty( $pot->entries );
		foreach ( $pot->entries as $key => $entry ) {
			$this->assertArrayHasKey( $key, $greek->entries, $entry->singular );
			$this->assertNotSame( '', (string) ( $greek->entries[ $key ]->translations[0] ?? '' ), $entry->singular );
		}
	}

	/**
	 * The compiled Greek strings load.
	 */
	public function test_greek_loads(): void {
		$this->assertTrue( load_textdomain( 'website-notice', WEBSITE_NOTICE_DIR . 'languages/website-notice-el.mo' ) );
		$this->assertSame( 'Ανακοινώσεις', __( 'Announcements', 'website-notice' ) );
		$this->assertSame( 'Επόμενο μήνυμα', __( 'Next message', 'website-notice' ) );
		unload_textdomain( 'website-notice' );
	}

	/**
	 * The editor script's Greek strings exist, under the name WordPress looks for.
	 */
	public function test_editor_script_translations(): void {
		$file = WEBSITE_NOTICE_DIR . 'languages/website-notice-el-' . md5( 'build/bar/index.js' ) . '.json';

		$this->assertFileExists( $file );
		$json = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
		$this->assertSame( array( 'Κανένα μήνυμα δεν εμφανίζεται σήμερα.' ), $json['locale_data']['messages']['No message is shown today.'] );
	}
}
