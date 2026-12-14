<?php
/**
 * The message's settings box and the list's columns (Admin\Fields).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Admin\Fields;
use WebsiteNotice\PostType;
use WP_UnitTestCase;

/**
 * The box, saving it, and the two columns.
 */
final class Fields_Test extends WP_UnitTestCase {

	/**
	 * Meta boxes and list tables live in the admin's includes.
	 */
	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/template.php';
	}

	/**
	 * A site in Athens with day/month/year dates; no form submitted.
	 */
	public function set_up(): void {
		parent::set_up();
		update_option( 'timezone_string', 'Europe/Athens' );
		update_option( 'date_format', 'j/n/Y' );
		$_POST = array();
	}

	/**
	 * Clean up the form.
	 */
	public function tear_down(): void {
		$_POST = array();
		parent::tear_down();
	}

	/**
	 * The box sits in the sidebar, below Publish, and replaces WordPress's Custom Fields box.
	 */
	public function test_box_replaces_custom_fields(): void {
		global $wp_meta_boxes;
		// As WordPress adds them before the plugin's: Publish, then Post Attributes.
		add_meta_box( 'submitdiv', 'Publish', '__return_null', PostType::NAME, 'side', 'core' );
		add_meta_box( 'pageparentdiv', 'Post Attributes', '__return_null', PostType::NAME, 'side', 'core' );
		add_meta_box( 'postcustom', 'Custom Fields', '__return_null', PostType::NAME, 'normal' );
		Fields::add_box();

		$this->assertSame( array( 'submitdiv', 'website-notice-fields', 'pageparentdiv' ), array_keys( $wp_meta_boxes[ PostType::NAME ]['side']['core'] ) );
		foreach ( $wp_meta_boxes[ PostType::NAME ]['normal'] as $boxes ) {
			$this->assertArrayNotHasKey( 'website-notice-fields', $boxes );
		}
		$this->assertFalse( $wp_meta_boxes[ PostType::NAME ]['normal']['default']['postcustom'] );
	}

	/**
	 * The box: Active, From, Until, with labels and help naming the site's time zone.
	 */
	public function test_box_shows_the_fields(): void {
		$id   = $this->message(
			array(
				PostType::ACTIVE => true,
				PostType::START  => '2026-10-01',
			)
		);
		$html = $this->box( $id );

		$this->assertMatchesRegularExpression( '#<input type="checkbox" id="website-notice-active" name="website_notice_active" value="1"[^>]*checked#', $html );
		$this->assertStringContainsString( '<label for="website-notice-active">Active</label>', $html );
		$this->assertStringContainsString( 'name="website_notice_start" value="2026-10-01"', $html );
		$this->assertStringContainsString( 'name="website_notice_end" value=""', $html );
		$this->assertStringContainsString( 'Europe/Athens', $html );
		$this->assertStringContainsString( 'name="' . Fields::NONCE . '"', $html );
		$this->assertStringNotContainsString( 'notice-warning', $html );
	}

	/**
	 * A warning when the end date is before the start date.
	 */
	public function test_box_warns_when_the_end_is_before_the_start(): void {
		$id = $this->message(
			array(
				PostType::START => '2026-10-20',
				PostType::END   => '2026-10-10',
			)
		);

		$this->assertStringContainsString( 'notice-warning', $this->box( $id ) );
	}

	/**
	 * Saving with a valid nonce by someone who may edit the message.
	 */
	public function test_save(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id    = $this->message();
		$_POST = array(
			Fields::NONCE           => wp_create_nonce( Fields::NONCE ),
			'website_notice_active' => '1',
			'website_notice_start'  => '2026-10-01',
			'website_notice_end'    => 'next week',
		);
		Fields::save( $id );

		$this->assertTrue( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );
		$this->assertSame( '2026-10-01', get_post_meta( $id, PostType::START, true ) );
		$this->assertSame( '', get_post_meta( $id, PostType::END, true ) );

		$_POST = array( Fields::NONCE => wp_create_nonce( Fields::NONCE ) );
		Fields::save( $id );
		$this->assertFalse( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );
	}

	/**
	 * Nothing is saved without the nonce, or by someone who may not edit the message.
	 */
	public function test_no_save_without_nonce_or_permission(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id    = $this->message();
		$_POST = array( 'website_notice_active' => '1' );
		Fields::save( $id );
		$this->assertFalse( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$_POST = array(
			Fields::NONCE           => wp_create_nonce( Fields::NONCE ),
			'website_notice_active' => '1',
		);
		Fields::save( $id );
		$this->assertFalse( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );
	}

	/**
	 * "Message" after the name, "Shown today" before the date.
	 */
	public function test_columns(): void {
		$columns = Fields::columns(
			array(
				'cb'    => '<input type="checkbox">',
				'title' => 'Title',
				'date'  => 'Date',
			)
		);

		$this->assertSame( array( 'cb', 'title', 'website_notice_message', 'website_notice_shown', 'date' ), array_keys( $columns ) );
		$this->assertSame( 'Message', $columns['website_notice_message'] );
		$this->assertSame( 'Shown today', $columns['website_notice_shown'] );
	}

	/**
	 * The message as plain text; Yes or No, then its dates in the site's format.
	 */
	public function test_column_content(): void {
		$id = $this->message( array( PostType::ACTIVE => true ), '<p>Sale &amp; <strong>more</strong></p>' );
		$this->assertSame( 'Sale &amp; more', $this->column( 'website_notice_message', $id ) );
		$this->assertSame( 'Yes', $this->column( 'website_notice_shown', $id ) );

		update_post_meta( $id, PostType::START, '2020-10-01' );
		$this->assertSame( 'Yes<br><span class="description">From 1/10/2020</span>', $this->column( 'website_notice_shown', $id ) );

		update_post_meta( $id, PostType::END, '2020-10-31' );
		$this->assertSame( 'No<br><span class="description">1/10/2020 – 31/10/2020</span>', $this->column( 'website_notice_shown', $id ) );

		delete_post_meta( $id, PostType::START );
		$this->assertSame( 'No<br><span class="description">Until 31/10/2020</span>', $this->column( 'website_notice_shown', $id ) );
	}

	/**
	 * A message.
	 *
	 * @param array  $meta    Field => value.
	 * @param string $content Its content.
	 * @return int Its ID.
	 */
	private function message( array $meta = array(), string $content = 'A message' ): int {
		return self::factory()->post->create(
			array(
				'post_type'    => PostType::NAME,
				'post_content' => $content,
				'meta_input'   => $meta,
			)
		);
	}

	/**
	 * The box's HTML.
	 *
	 * @param int $id The message.
	 */
	private function box( int $id ): string {
		ob_start();
		Fields::render( get_post( $id ) );
		return (string) ob_get_clean();
	}

	/**
	 * A column's HTML.
	 *
	 * @param string $column The column.
	 * @param int    $id     The message.
	 */
	private function column( string $column, int $id ): string {
		ob_start();
		Fields::column( $column, $id );
		return (string) ob_get_clean();
	}
}
