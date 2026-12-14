<?php
/**
 * The message's settings box, and the list's "Message" and "Shown today" columns.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Admin;

use DateTimeImmutable;
use WebsiteNotice\Messages;
use WebsiteNotice\PostType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * In the sidebar, below Publish: Active and the optional dates. Each value is cleaned by its field's own
 * sanitising (PostType).
 */
final class Fields {

	/**
	 * The nonce's action and field name.
	 */
	public const NONCE = 'website_notice_fields';

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'add_meta_boxes_' . PostType::NAME, array( self::class, 'add_box' ) );
		add_action( 'save_post_' . PostType::NAME, array( self::class, 'save' ) );
		add_filter( 'manage_' . PostType::NAME . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . PostType::NAME . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
	}

	/**
	 * Adds the box to the sidebar, below Publish, in place of WordPress's "Custom Fields" box:
	 * that one would show the raw fields and save them too. Runs on
	 * `add_meta_boxes_website_notice`.
	 */
	public static function add_box(): void {
		global $wp_meta_boxes;
		remove_meta_box( 'postcustom', PostType::NAME, 'normal' );
		add_meta_box( 'website-notice-fields', __( 'Message settings', 'website-notice' ), array( self::class, 'render' ), PostType::NAME, 'side', 'core' );
		// Publish and Post Attributes come first at this priority: put the box between them.
		$boxes = $wp_meta_boxes[ PostType::NAME ]['side']['core'];
		$box   = array( 'website-notice-fields' => $boxes['website-notice-fields'] );
		unset( $boxes['website-notice-fields'] );
		$wp_meta_boxes[ PostType::NAME ]['side']['core'] = self::insert( $boxes, 'submitdiv', 1, $box ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Only reorders the boxes WordPress registered.
	}

	/**
	 * The box: Active and the dates, each with its label and help.
	 *
	 * @param WP_Post $post The message.
	 */
	public static function render( WP_Post $post ): void {
		$start = (string) get_post_meta( $post->ID, PostType::START, true );
		$end   = (string) get_post_meta( $post->ID, PostType::END, true );
		wp_nonce_field( self::NONCE, self::NONCE );
		printf(
			'<p><input type="checkbox" id="website-notice-active" name="website_notice_active" value="1" aria-describedby="website-notice-active-help"%1$s> <label for="website-notice-active">%2$s</label></p><p class="description" id="website-notice-active-help">%3$s</p>',
			checked( rest_sanitize_boolean( get_post_meta( $post->ID, PostType::ACTIVE, true ) ), true, false ),
			esc_html__( 'Active', 'website-notice' ),
			esc_html__( 'Shown in the bar while active and between its dates.', 'website-notice' )
		);
		printf(
			'<p><label for="website-notice-start">%1$s</label><br><input type="date" id="website-notice-start" name="website_notice_start" value="%2$s" aria-describedby="website-notice-dates-help"></p><p><label for="website-notice-end">%3$s</label><br><input type="date" id="website-notice-end" name="website_notice_end" value="%4$s" aria-describedby="website-notice-dates-help"></p><p class="description" id="website-notice-dates-help">%5$s</p>',
			esc_html__( 'From (optional)', 'website-notice' ),
			esc_attr( $start ),
			esc_html__( 'Until (optional)', 'website-notice' ),
			esc_attr( $end ),
			/* translators: %s: the site's time zone, e.g. Europe/Athens or UTC+3. */
			esc_html( sprintf( __( 'Empty: no limit. The message shows on both dates, in the site’s time zone (%s).', 'website-notice' ), wp_timezone_string() ) )
		);
		if ( '' !== $start && '' !== $end && $end < $start ) {
			printf( '<div class="notice notice-warning inline"><p>%s</p></div>', esc_html__( 'The end date is before the start date: the message won’t show.', 'website-notice' ) );
		}
	}

	/**
	 * Saves the box's fields. Runs on `save_post_website_notice`.
	 *
	 * @param int $post_id The message.
	 */
	public static function save( int $post_id ): void {
		$nonce = isset( $_POST[ self::NONCE ] ) ? sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked above; each field's own sanitising cleans it (PostType).
		$field = static fn ( string $key ): mixed => isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		update_post_meta( $post_id, PostType::ACTIVE, ! empty( $field( 'website_notice_active' ) ) );
		update_post_meta( $post_id, PostType::START, $field( 'website_notice_start' ) );
		update_post_meta( $post_id, PostType::END, $field( 'website_notice_end' ) );
	}

	/**
	 * Adds "Message" after the name and "Shown today" before the date. Filters
	 * `manage_website_notice_posts_columns`.
	 *
	 * @param array<string, string> $columns Column key => heading.
	 * @return array<string, string>
	 */
	public static function columns( array $columns ): array {
		$columns = self::insert( $columns, 'title', 1, array( 'website_notice_message' => __( 'Message', 'website-notice' ) ) );
		return self::insert( $columns, 'date', 0, array( 'website_notice_shown' => __( 'Shown today', 'website-notice' ) ) );
	}

	/**
	 * The message as plain text; "Yes" or "No", then the dates. Runs on
	 * `manage_website_notice_posts_custom_column`.
	 *
	 * @param string $column  The column's key.
	 * @param int    $post_id The message.
	 */
	public static function column( string $column, int $post_id ): void {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( 'website_notice_message' === $column ) {
			echo esc_html( Messages::text( $post ) );
			return;
		}
		if ( 'website_notice_shown' !== $column ) {
			return;
		}
		$dates = self::dates( $post_id );
		printf(
			'%1$s%2$s',
			esc_html( Messages::shows( $post ) ? __( 'Yes', 'website-notice' ) : __( 'No', 'website-notice' ) ),
			'' === $dates ? '' : '<br><span class="description">' . esc_html( $dates ) . '</span>'
		);
	}

	/**
	 * Columns (or boxes) put next to another one, or at the end without it.
	 *
	 * @param array<string, mixed> $columns Column key => heading.
	 * @param string               $key     The column to put them next to.
	 * @param int                  $after   0: before it, 1: after it.
	 * @param array<string, mixed> $added   The columns to put in.
	 * @return array<string, mixed>
	 */
	private static function insert( array $columns, string $key, int $after, array $added ): array {
		$at = array_search( $key, array_keys( $columns ), true );
		if ( false === $at ) {
			return $columns + $added;
		}
		return array_slice( $columns, 0, $at + $after, true ) + $added + array_slice( $columns, $at + $after, null, true );
	}

	/**
	 * A message's dates for the list: "1/10/2026 – 31/10/2026", "From …", "Until …", or "".
	 *
	 * @param int $post_id The message.
	 */
	private static function dates( int $post_id ): string {
		$start = self::date( (string) get_post_meta( $post_id, PostType::START, true ) );
		$end   = self::date( (string) get_post_meta( $post_id, PostType::END, true ) );
		if ( '' !== $start && '' !== $end ) {
			/* translators: 1: start date, 2: end date. */
			return sprintf( __( '%1$s – %2$s', 'website-notice' ), $start, $end );
		}
		if ( '' !== $start ) {
			/* translators: %s: a date. */
			return sprintf( __( 'From %s', 'website-notice' ), $start );
		}
		if ( '' !== $end ) {
			/* translators: %s: a date. */
			return sprintf( __( 'Until %s', 'website-notice' ), $end );
		}
		return '';
	}

	/**
	 * A stored date in the site's date format; "" for "".
	 *
	 * @param string $date YYYY-MM-DD.
	 */
	private static function date( string $date ): string {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $parsed ? (string) wp_date( (string) get_option( 'date_format' ), $parsed->getTimestamp(), wp_timezone() ) : '';
	}
}
