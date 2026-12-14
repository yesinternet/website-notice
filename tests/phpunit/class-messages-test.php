<?php
/**
 * Which messages show today, and their HTML (Messages).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use DateTimeImmutable;
use DateTimeZone;
use WebsiteNotice\Messages;
use WebsiteNotice\PostType;
use WP_Post;
use WP_UnitTestCase;

/**
 * Status, switch, dates in the site's time zone, order, limit, cleaning, key.
 */
final class Messages_Test extends WP_UnitTestCase {

	/**
	 * A site in Athens (UTC+3 in October).
	 */
	public function set_up(): void {
		parent::set_up();
		update_option( 'timezone_string', 'Europe/Athens' );
	}

	/**
	 * Only messages that are published and switched on.
	 */
	public function test_only_published_messages_switched_on(): void {
		$this->message( 'On' );
		$this->message( 'Off', array( PostType::ACTIVE => false ) );
		$this->message( 'Draft', array(), array( 'post_status' => 'draft' ) );

		$this->assertSame( array( 'On' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * Dates are optional, and both are included.
	 */
	public function test_dates_are_optional_and_included(): void {
		$this->message( 'No dates' );
		$this->message( 'Starts today', array( PostType::START => '2026-10-15' ) );
		$this->message( 'Ends today', array( PostType::END => '2026-10-15' ) );
		$this->message(
			'Within',
			array(
				PostType::START => '2026-10-01',
				PostType::END   => '2026-10-31',
			)
		);
		$this->message( 'Starts tomorrow', array( PostType::START => '2026-10-16' ) );
		$this->message( 'Ended yesterday', array( PostType::END => '2026-10-14' ) );
		$this->message(
			'End before start',
			array(
				PostType::START => '2026-10-20',
				PostType::END   => '2026-10-10',
			)
		);

		$this->assertEqualsCanonicalizing( array( 'No dates', 'Starts today', 'Ends today', 'Within' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * "Today" is the site's date: 22:30 UTC on 15 October is already the 16th in Athens.
	 */
	public function test_today_is_the_sites_date(): void {
		$this->message( 'Ends on the 15th', array( PostType::END => '2026-10-15' ) );

		$this->assertSame( array(), Messages::active( new DateTimeImmutable( '2026-10-15 22:30:00', new DateTimeZone( 'UTC' ) ) ) );
	}

	/**
	 * Review Focus 4: a time zone set as a UTC offset works the same.
	 */
	public function test_today_with_a_utc_offset(): void {
		update_option( 'timezone_string', '' );
		update_option( 'gmt_offset', 3 );
		$this->message( 'Ends on the 15th', array( PostType::END => '2026-10-15' ) );

		$this->assertSame( array(), Messages::active( new DateTimeImmutable( '2026-10-15 22:30:00', new DateTimeZone( 'UTC' ) ) ) );
		$this->assertCount( 1, Messages::active( new DateTimeImmutable( '2026-10-15 20:30:00', new DateTimeZone( 'UTC' ) ) ) );
	}

	/**
	 * By the order field, then newest first.
	 */
	public function test_by_the_order_field_then_newest_first(): void {
		$this->message( 'Second', array(), array( 'menu_order' => 2 ) );
		$this->message( 'First', array(), array( 'menu_order' => 1 ) );
		$this->message(
			'Third, older',
			array(),
			array(
				'menu_order' => 3,
				'post_date'  => '2026-01-01 10:00:00',
			)
		);
		$this->message(
			'Third, newer',
			array(),
			array(
				'menu_order' => 3,
				'post_date'  => '2026-02-01 10:00:00',
			)
		);

		$this->assertSame( array( 'First', 'Second', 'Third, newer', 'Third, older' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * At most twenty.
	 */
	public function test_at_most_twenty(): void {
		for ( $i = 0; $i < 21; $i++ ) {
			$this->message( "Message $i" );
		}

		$this->assertCount( Messages::LIMIT, Messages::active( $this->now() ) );
	}

	/**
	 * The limit counts messages that show today: twenty that start later don't hide one that
	 * shows now.
	 */
	public function test_the_limit_counts_only_messages_shown_today(): void {
		for ( $i = 0; $i < 21; $i++ ) {
			$this->message( "Later $i", array( PostType::START => '2026-12-01' ), array( 'menu_order' => 1 ) );
		}
		$this->message( 'Today', array(), array( 'menu_order' => 99 ) );

		$this->assertSame( array( 'Today' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * A message without text doesn't show; the text, not the name, is the message.
	 */
	public function test_a_message_without_text_doesnt_show(): void {
		$this->message( 'Text' );
		$this->message( 'Empty', array(), array( 'post_content' => '' ) );
		$this->message( 'Only tags', array(), array( 'post_content' => '<p> <br> </p><img src="x.png" alt="">' ) );
		$this->message( 'Only a space', array(), array( 'post_content' => '<p>&nbsp;</p>' ) );

		$this->assertSame( array( 'Text' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * The answer for one message, for the admin list: shows().
	 */
	public function test_shows(): void {
		$on  = get_post( $this->message( 'On' ) );
		$off = get_post( $this->message( 'Off', array( PostType::ACTIVE => false ) ) );

		$this->assertTrue( Messages::shows( $on, $this->now() ) );
		$this->assertFalse( Messages::shows( $off, $this->now() ) );
	}

	/**
	 * The message as inline HTML and as plain text.
	 */
	public function test_the_message_as_html_and_text(): void {
		$post = get_post( $this->message( 'Name', array(), array( 'post_content' => "<p>Sale &amp; <strong>more</strong>:</p>\n<p><a href=\"/contact/\">call</a> or <a href=\"/en/\">read</a></p>" ) ) );

		$this->assertSame( 'Sale &amp; <strong>more</strong>: <a href="/contact/">call</a> or <a href="/en/">read</a>', Messages::html( $post ) );
		$this->assertSame( 'Sale & more: call or read', Messages::text( $post ) );
	}

	/**
	 * Cleaning: only bold, italic, links on safe addresses and coloured spans survive; script and
	 * style go with their code.
	 */
	public function test_html_is_cleaned(): void {
		kses_remove_filters();
		$post = get_post(
			$this->message(
				'Name',
				array(),
				array( 'post_content' => '<h2>Sale</h2> &amp; <strong>more</strong><script>alert(1)</script><style>p{}</style> <img src=x onerror=alert(2)><em>today</em> <a href="javascript:alert(3)" onclick="alert(4)">now</a> <a href="https://example.com/" target="_blank" rel="noopener">site</a> <ul><li>list</li></ul>' )
			)
		);
		$html = Messages::html( $post );

		$this->assertStringContainsString( 'Sale &amp; <strong>more</strong> <em>today</em>', $html );
		// Newer kses sorts the attributes; older keeps them as written.
		$this->assertMatchesRegularExpression( '#<a href="https://example\.com/" (target="_blank" rel="noopener"|rel="noopener" target="_blank")>site</a>#', $html );
		$this->assertStringContainsString( 'list', $html );
		foreach ( array( '<h2', '<script', 'alert(1)', 'p{}', '<img', 'onerror', 'javascript:', 'onclick', '<ul', '<li' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $html, $gone );
		}
	}

	/**
	 * Struck-through text stays: the classic editor's Strikethrough writes <del> (and the Text
	 * tab's del button adds a datetime), pasted text often has <s>.
	 */
	public function test_strikethrough_is_kept(): void {
		$post = get_post(
			$this->message(
				'Name',
				array(),
				array( 'post_content' => 'Was <del datetime="2026-12-10T10:00:00+00:00">€50</del>, <s>€45</s>, now €30' )
			)
		);

		$this->assertSame( 'Was <del>€50</del>, <s>€45</s>, now €30', Messages::html( $post ) );
	}

	/**
	 * A script or style closed sloppily, or not at all, still goes with its code: it never shows
	 * as text in the bar.
	 */
	public function test_malformed_script_and_style_go_with_their_code(): void {
		kses_remove_filters();
		$spaced   = get_post( $this->message( 'Name', array(), array( 'post_content' => 'Hello <script>alert(1)</script >there' ) ) );
		$unclosed = get_post( $this->message( 'Name', array(), array( 'post_content' => 'Hi <style>p{color:red}' ) ) );

		$this->assertSame( 'Hello there', Messages::html( $spaced ) );
		$this->assertSame( 'Hi', Messages::html( $unclosed ) );
	}

	/**
	 * Asked again in the same request (head assets, close button, the bar itself), the messages
	 * cost no new query until one of them changes.
	 */
	public function test_asked_again_without_new_queries(): void {
		global $wpdb;
		$this->message( 'First' );
		Messages::active( $this->now() );
		$queries = $wpdb->num_queries;
		Messages::active( $this->now() );

		$this->assertSame( $queries, $wpdb->num_queries );
		$this->message( 'Second' );
		$this->assertCount( 2, Messages::active( $this->now() ) );
	}

	/**
	 * Spans keep their colour, background colour, underline and font size, and their class;
	 * any other style or attribute goes.
	 */
	public function test_span_styles_are_limited(): void {
		$post = get_post( $this->message( 'Name', array(), array( 'post_content' => '<span style="color: #ff0000; font-size: 40px; text-decoration: underline; position: fixed">red</span> <span style="font-size: 1.2em">big</span> <span style="background-color: #00ff00" class="x" id="y" data-z="1">green</span> <span style="width: 100px">plain</span>' ) ) );

		$this->assertSame( '<span style="color: #ff0000; font-size: 40px; text-decoration: underline">red</span> <span style="font-size: 1.2em">big</span> <span class="x" style="background-color: #00ff00">green</span> <span>plain</span>', Messages::html( $post ) );
	}

	/**
	 * Each class name is cleaned (sanitize_html_class()); a class with no valid name left goes.
	 */
	public function test_span_classes_are_cleaned(): void {
		$post = get_post( $this->message( 'Name', array(), array( 'post_content' => "<span class=\"promo big! x\">a</span> <span class=\"  \">b</span> <span class=\"!!!\">c</span> <span class='promo' style='font-size:18px'>d</span>" ) ) );

		$this->assertSame( '<span class="promo big x">a</span> <span>b</span> <span>c</span> <span class="promo" style="font-size: 18px">d</span>', Messages::html( $post ) );
	}

	/**
	 * A class or style can't break out of its attribute, and unsafe CSS still goes.
	 */
	public function test_span_attributes_stay_safe(): void {
		kses_remove_filters();
		$post = get_post( $this->message( 'Name', array(), array( 'post_content' => '<span class="x&quot; onclick=&quot;alert(1)" style="font-size: expression(alert(2)); color: red">a</span>' ) ) );
		$html = Messages::html( $post );

		$this->assertMatchesRegularExpression( '#^<span class="[A-Za-z0-9_ -]+" style="color: red">a</span>$#', $html );
		$this->assertStringNotContainsString( 'alert(', $html );
	}

	/**
	 * Paragraphs and line breaks become spaces: the bar is one line.
	 */
	public function test_message_is_one_line(): void {
		$post = get_post( $this->message( 'Name', array(), array( 'post_content' => "<p>Line one</p>\n\n<p>Line<br>two</p>\nthree" ) ) );

		$this->assertSame( 'Line one Line two three', Messages::html( $post ) );
	}

	/**
	 * The dismiss key changes when the set of messages, or one of them, changes.
	 */
	public function test_key(): void {
		$first  = get_post( $this->message( 'First' ) );
		$second = get_post( $this->message( 'Second' ) );
		$key    = Messages::key( array( $first, $second ) );

		$this->assertMatchesRegularExpression( '/^[0-9a-f]{12}$/', $key );
		$this->assertSame( $key, Messages::key( array( $first, $second ) ) );
		$this->assertNotSame( $key, Messages::key( array( $first ) ) );
		$first->post_modified_gmt = '2030-01-01 00:00:00';
		$this->assertNotSame( $key, Messages::key( array( $first, $second ) ) );
	}

	/**
	 * Noon on 15 October 2026 in Athens.
	 */
	private function now(): DateTimeImmutable {
		return new DateTimeImmutable( '2026-10-15 12:00:00', new DateTimeZone( 'Europe/Athens' ) );
	}

	/**
	 * A published message, switched on unless $meta says otherwise; its text is its name unless
	 * $fields says otherwise.
	 *
	 * @param string $title  The message's name.
	 * @param array  $meta   Field => value.
	 * @param array  $fields More post fields.
	 * @return int Its ID.
	 */
	private function message( string $title, array $meta = array(), array $fields = array() ): int {
		return self::factory()->post->create(
			$fields + array(
				'post_type'    => PostType::NAME,
				'post_title'   => $title,
				'post_content' => $title,
				'meta_input'   => $meta + array( PostType::ACTIVE => true ),
			)
		);
	}

	/**
	 * The messages' titles, in order.
	 *
	 * @param WP_Post[] $posts The messages.
	 * @return string[]
	 */
	private function titles( array $posts ): array {
		return array_map( fn ( WP_Post $post ): string => $post->post_title, $posts );
	}
}
