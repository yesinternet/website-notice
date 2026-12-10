<?php
/**
 * The plugin's file, constants and loading.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Plugin;
use WP_UnitTestCase;

/**
 * Plugin headers and bootstrap.
 */
final class Plugin_Test extends WP_UnitTestCase {

	/**
	 * The constants every class uses.
	 */
	public function test_constants(): void {
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', WEBSITE_NOTICE_VERSION );
		$this->assertFileExists( WEBSITE_NOTICE_FILE );
		$this->assertStringEndsWith( '/', WEBSITE_NOTICE_DIR );
	}

	/**
	 * The headers WordPress reads: requirements, text domain and the update source.
	 */
	public function test_headers(): void {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$data = get_plugin_data( WEBSITE_NOTICE_FILE, false, false );

		$this->assertSame( 'Website Notice', $data['Name'] );
		$this->assertSame( WEBSITE_NOTICE_VERSION, $data['Version'] );
		$this->assertSame( '6.8', $data['RequiresWP'] );
		$this->assertSame( '8.1', $data['RequiresPHP'] );
		$this->assertSame( 'website-notice', $data['TextDomain'] );
		$this->assertSame( '/languages', $data['DomainPath'] );
		$this->assertSame( 'https://github.com/yesinternet/website-notice', $data['UpdateURI'] );
	}

	/**
	 * The plugin starts on plugins_loaded and loads its translations on init.
	 */
	public function test_hooks(): void {
		$this->assertSame( 10, has_action( 'plugins_loaded', array( Plugin::class, 'init' ) ) );
		$this->assertSame( 10, has_action( 'init', array( Plugin::class, 'load_textdomain' ) ) );
	}
}
