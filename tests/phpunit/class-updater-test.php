<?php
/**
 * Updates from GitHub Releases (Updater).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Updater;
use WP_Error;
use WP_UnitTestCase;

/**
 * GitHub is never called: pre_http_request answers for it.
 */
final class Updater_Test extends WP_UnitTestCase {

	/**
	 * The installed version in these tests, whatever the plugin's own is: releases are newer.
	 */
	private const INSTALLED = '0.1.0';

	/**
	 * How many times "GitHub" was asked.
	 *
	 * @var int
	 */
	private int $calls = 0;

	/**
	 * No cached release, no "Check again".
	 */
	public function set_up(): void {
		parent::set_up();
		delete_site_transient( Updater::TRANSIENT );
		unset( $_GET['force-check'] );
		$this->calls = 0;
	}

	/**
	 * Clean up.
	 */
	public function tear_down(): void {
		unset( $_GET['force-check'] );
		parent::tear_down();
	}

	/**
	 * The filters core calls.
	 */
	public function test_hooks(): void {
		$this->assertSame( 10, has_filter( 'update_plugins_github.com', array( Updater::class, 'check' ) ) );
		$this->assertSame( 10, has_filter( 'plugins_api', array( Updater::class, 'info' ) ) );
		$this->assertSame( 10, has_filter( 'upgrader_source_selection', array( Updater::class, 'source' ) ) );
	}

	/**
	 * A newer release: its version, zip and requirements; cached for the next check.
	 */
	public function test_a_newer_release(): void {
		$this->github( 200, $this->release() );
		$update = $this->check();

		$this->assertSame( 'website-notice', $update['slug'] );
		$this->assertSame( '0.2.0', $update['version'] );
		$this->assertSame( 'https://github.com/yesinternet/website-notice/releases/download/v0.2.0/website-notice.zip', $update['package'] );
		$this->assertSame( 'https://github.com/yesinternet/website-notice/releases/tag/v0.2.0', $update['url'] );
		$this->assertSame( '6.8', $update['requires'] );
		$this->assertSame( '8.1', $update['requires_php'] );
		$this->assertSame( '7.2', $update['tested'] );

		$this->check();
		$this->assertSame( 1, $this->calls, 'The second check uses the cache.' );
	}

	/**
	 * The installed version: returned too, so core lists the plugin as up to date (with its
	 * auto-update controls).
	 */
	public function test_the_same_version(): void {
		$this->github( 200, $this->release( 'v0.1.0' ) );

		$this->assertSame( '0.1.0', $this->check()['version'] );
	}

	/**
	 * Requirements missing from the release notes come from the plugin's own headers.
	 */
	public function test_requirements_fall_back_to_the_headers(): void {
		$this->github( 200, array( 'body' => 'Just fixes.' ) + $this->release() );
		$update = $this->check();

		$this->assertSame( '6.8', $update['requires'] );
		$this->assertSame( '8.1', $update['requires_php'] );
		$this->assertSame( '', $update['tested'] );
	}

	/**
	 * Review Focus 3: GitHub refuses or fails: no update (the plugin stays listed as up to date,
	 * with its auto-update toggle), and no new request for an hour.
	 */
	public function test_github_unavailable(): void {
		$this->github( 403, array( 'message' => 'API rate limit exceeded' ) );

		$this->assert_up_to_date( $this->check() );
		$this->assert_up_to_date( $this->check() );
		$this->assertSame( 1, $this->calls );
		$timeout = (int) get_option( '_site_transient_timeout_' . Updater::TRANSIENT ) - time();
		$this->assertLessThanOrEqual( HOUR_IN_SECONDS, $timeout );
		$this->assertGreaterThan( HOUR_IN_SECONDS - 60, $timeout );
	}

	/**
	 * A network error: no update.
	 */
	public function test_network_error(): void {
		add_filter(
			'pre_http_request',
			function () {
				++$this->calls;
				return new WP_Error( 'http_request_failed', 'timeout' );
			}
		);

		$this->assert_up_to_date( $this->check() );
	}

	/**
	 * Releases that can't be installed are ignored.
	 *
	 * @dataProvider unusable_releases
	 *
	 * @param array $changes What differs from a good release.
	 */
	public function test_unusable_releases( array $changes ): void {
		$this->github( 200, $changes + $this->release() );

		$this->assert_up_to_date( $this->check() );
	}

	/**
	 * Releases without a usable version or zip.
	 *
	 * @return array<string, array{0: array}>
	 */
	public static function unusable_releases(): array {
		return array(
			'no zip'           => array( array( 'assets' => array() ) ),
			'another zip'      => array(
				array(
					'assets' => array(
						array(
							'name'                 => 'source.zip',
							'browser_download_url' => 'https://github.com/yesinternet/website-notice/releases/download/v0.2.0/source.zip',
						),
					),
				),
			),
			'zip off the repo' => array(
				array(
					'assets' => array(
						array(
							'name'                 => 'website-notice.zip',
							'browser_download_url' => 'https://example.com/website-notice.zip',
						),
					),
				),
			),
			'beta tag'         => array( array( 'tag_name' => 'v0.2.0-beta' ) ),
			'pre-release'      => array( array( 'prerelease' => true ) ),
			'draft'            => array( array( 'draft' => true ) ),
		);
	}

	/**
	 * Bad JSON: no update.
	 */
	public function test_bad_json(): void {
		$this->github( 200, null, '{not json' );

		$this->assert_up_to_date( $this->check() );
	}

	/**
	 * "Check again" asks GitHub again.
	 */
	public function test_check_again_skips_the_cache(): void {
		$this->github( 200, $this->release() );
		$this->check();
		$_GET['force-check'] = '1';
		$this->check();

		$this->assertSame( 2, $this->calls );
	}

	/**
	 * Other plugins' updates are left alone.
	 */
	public function test_other_plugins_untouched(): void {
		$this->assertSame( 'theirs', Updater::check( 'theirs', array(), 'hello.php' ) );
		$this->assertSame( 0, $this->calls );
	}

	/**
	 * "View details": the release, its notes as the changelog, cleaned.
	 */
	public function test_plugin_information(): void {
		$this->github( 200, array( 'body' => "## Changes\n\n- Something **new**\n- [Docs](https://example.com/) and [bad](javascript:alert(1))\n\nRequires at least: 6.8" ) + $this->release() );
		$info = Updater::info( false, 'plugin_information', (object) array( 'slug' => 'website-notice' ) );

		$this->assertSame( 'Website Notice', $info->name );
		$this->assertSame( '0.2.0', $info->version );
		$this->assertSame( 'https://github.com/yesinternet/website-notice/releases/download/v0.2.0/website-notice.zip', $info->download_link );
		$this->assertStringContainsString( '<h4>Changes</h4>', $info->sections['changelog'] );
		$this->assertStringContainsString( '<li>Something <strong>new</strong></li>', $info->sections['changelog'] );
		$this->assertStringContainsString( '<a href="https://example.com/">Docs</a>', $info->sections['changelog'] );
		$this->assertStringNotContainsString( 'javascript', $info->sections['changelog'] );
	}

	/**
	 * "View details" while GitHub is down: an error of our own, not WordPress.org's details for
	 * some other plugin with the same slug.
	 */
	public function test_plugin_information_while_github_is_down(): void {
		$this->github( 403, array( 'message' => 'API rate limit exceeded' ) );
		$info = Updater::info( false, 'plugin_information', (object) array( 'slug' => 'website-notice' ) );

		$this->assertWPError( $info );
		$this->assertSame( 'website_notice_unavailable', $info->get_error_code() );
	}

	/**
	 * Other plugins' details are left alone.
	 */
	public function test_other_plugin_information_untouched(): void {
		$this->assertSame( 'theirs', Updater::info( 'theirs', 'plugin_information', (object) array( 'slug' => 'akismet' ) ) );
		$this->assertSame( 'theirs', Updater::info( 'theirs', 'query_plugins', (object) array() ) );
	}

	/**
	 * Review Focus 5: the unzipped folder is renamed to the folder the plugin is installed in.
	 */
	public function test_source_renamed_to_the_installed_folder(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		$remote = trailingslashit( get_temp_dir() ) . 'wn-' . wp_generate_password( 8, false );
		wp_mkdir_p( $remote . '/website-notice-0.2.0' );
		$ours = plugin_basename( WEBSITE_NOTICE_FILE );

		$source = Updater::source( $remote . '/website-notice-0.2.0/', $remote, null, array( 'plugin' => $ours ) );

		$this->assertSame( $remote . '/' . dirname( $ours ) . '/', $source );
		$this->assertDirectoryExists( $source );
		$this->assertSame( $source, Updater::source( $source, $remote, null, array( 'plugin' => $ours ) ) );
		$this->assertSame( '/tmp/x/', Updater::source( '/tmp/x/', '/tmp', null, array( 'plugin' => 'akismet/akismet.php' ) ) );
		global $wp_filesystem;
		$wp_filesystem->rmdir( $remote, true );
	}

	/**
	 * No update offered: the installed version and no package, so core lists the plugin under
	 * "no update" and keeps its auto-update toggle.
	 *
	 * @param mixed $update What check() returned.
	 */
	private function assert_up_to_date( mixed $update ): void {
		$this->assertIsArray( $update );
		$this->assertSame( self::INSTALLED, $update['version'] );
		$this->assertSame( '', $update['package'] );
	}

	/**
	 * A good release, as GitHub's API returns it.
	 *
	 * @param string $tag The tag.
	 * @return array<string, mixed>
	 */
	private function release( string $tag = 'v0.2.0' ): array {
		return array(
			'tag_name'     => $tag,
			'draft'        => false,
			'prerelease'   => false,
			'html_url'     => 'https://github.com/yesinternet/website-notice/releases/tag/' . $tag,
			'published_at' => '2026-12-20T10:00:00Z',
			'body'         => "## Changes\n\n- Something new\n\nRequires at least: 6.8\nRequires PHP: 8.1\nTested up to: 7.2",
			'assets'       => array(
				array(
					'name'                 => 'website-notice.zip',
					'browser_download_url' => 'https://github.com/yesinternet/website-notice/releases/download/' . $tag . '/website-notice.zip',
				),
			),
		);
	}

	/**
	 * Answers requests to GitHub's API with this response, counting them.
	 *
	 * @param int         $code HTTP status.
	 * @param array|null  $json The body, as JSON.
	 * @param string|null $raw  The body as is, instead.
	 */
	private function github( int $code, ?array $json, ?string $raw = null ): void {
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) use ( $code, $json, $raw ) {
				if ( 'https://api.github.com/repos/yesinternet/website-notice/releases/latest' !== $url ) {
					return $pre;
				}
				++$this->calls;
				return array(
					'headers'  => array(),
					'body'     => $raw ?? wp_json_encode( $json ),
					'response' => array(
						'code'    => $code,
						'message' => '',
					),
					'cookies'  => array(),
				);
			},
			10,
			3
		);
	}

	/**
	 * Core's question for this plugin.
	 *
	 * @return mixed
	 */
	private function check(): mixed {
		return Updater::check(
			false,
			array(
				'Version'     => self::INSTALLED,
				'RequiresWP'  => '6.8',
				'RequiresPHP' => '8.1',
			),
			plugin_basename( WEBSITE_NOTICE_FILE )
		);
	}
}
