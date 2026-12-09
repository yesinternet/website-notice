<?php
/**
 * The message post type and its fields.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

use DateTimeImmutable;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Messages are posts of a private type: no front-end page, but in the admin and the REST API.
 * The title is only a name for the admin list; the message is the content. Their fields:
 * "Active" and optional start and end dates.
 */
final class PostType {

	public const NAME   = 'website_notice';
	public const ACTIVE = 'website_notice_active';
	public const START  = 'website_notice_start';
	public const END    = 'website_notice_end';

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_filter( 'enter_title_here', array( self::class, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( self::class, 'updated_messages' ) );
	}

	/**
	 * Registers the type and its fields. Runs on `init`.
	 */
	public static function register(): void {
		register_post_type(
			self::NAME,
			array(
				'labels'                => self::labels(),
				'public'                => false,
				'publicly_queryable'    => false,
				'exclude_from_search'   => true,
				'show_ui'               => true,
				'show_in_menu'          => true,
				'show_in_admin_bar'     => false,
				'show_in_nav_menus'     => false,
				'show_in_rest'          => true,
				'rest_base'             => self::NAME,
				// Only those who manage messages read them there: no early look at a sale.
				'rest_controller_class' => RestController::class,
				'menu_icon'             => 'dashicons-megaphone',
				// A message shows on every page: managed with the page capabilities, which
				// Editors and Administrators have and Authors and Contributors don't.
				'capability_type'       => 'page',
				'map_meta_cap'          => true,
				'hierarchical'          => false,
				// custom-fields: the REST API shows registered meta only with it.
				'supports'              => array( 'title', 'editor', 'page-attributes', 'custom-fields' ),
				'has_archive'           => false,
				'rewrite'               => false,
				'query_var'             => false,
				'delete_with_user'      => false,
			)
		);

		$auth = static fn ( $allowed, $meta_key, $post_id ): bool => current_user_can( 'edit_post', (int) $post_id );
		register_post_meta(
			self::NAME,
			self::ACTIVE,
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => $auth,
			)
		);
		foreach ( array( self::START, self::END ) as $key ) {
			register_post_meta(
				self::NAME,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => array( self::class, 'sanitize_date' ),
					'auth_callback'     => $auth,
				)
			);
		}
	}

	/**
	 * A date as YYYY-MM-DD, or "" when it isn't a real one.
	 *
	 * @param mixed $value The submitted value.
	 */
	public static function sanitize_date( mixed $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
		return $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
	}

	/**
	 * "Name (only in this list)" in a message's title field. Filters `enter_title_here`.
	 *
	 * @param string  $placeholder The placeholder.
	 * @param WP_Post $post        The post being edited.
	 */
	public static function title_placeholder( string $placeholder, WP_Post $post ): string {
		return self::NAME === $post->post_type ? __( 'Name (only in this list)', 'website-notice' ) : $placeholder;
	}

	/**
	 * The edit screen's notices, without links to a page messages don't have. Filters
	 * `post_updated_messages`.
	 *
	 * @param array<string, array<int, string|false>> $messages Post type => notices by number.
	 * @return array<string, array<int, string|false>>
	 */
	public static function updated_messages( array $messages ): array {
		$messages[ self::NAME ] = array(
			0  => '',
			1  => __( 'Message updated.', 'website-notice' ),
			2  => __( 'Message updated.', 'website-notice' ),
			3  => __( 'Message updated.', 'website-notice' ),
			4  => __( 'Message updated.', 'website-notice' ),
			5  => false,
			6  => __( 'Message published.', 'website-notice' ),
			7  => __( 'Message saved.', 'website-notice' ),
			8  => __( 'Message submitted.', 'website-notice' ),
			9  => __( 'Message scheduled.', 'website-notice' ),
			10 => __( 'Message draft updated.', 'website-notice' ),
		);
		return $messages;
	}

	/**
	 * The type's labels. The menu says "Website Notice"; its items are messages.
	 *
	 * @return array<string, string>
	 */
	private static function labels(): array {
		return array(
			'name'                   => __( 'Messages', 'website-notice' ),
			'singular_name'          => __( 'Message', 'website-notice' ),
			'menu_name'              => __( 'Website Notice', 'website-notice' ),
			'all_items'              => __( 'Messages', 'website-notice' ),
			'add_new'                => __( 'Add New Message', 'website-notice' ),
			'add_new_item'           => __( 'Add New Message', 'website-notice' ),
			'edit_item'              => __( 'Edit Message', 'website-notice' ),
			'new_item'               => __( 'New Message', 'website-notice' ),
			'view_item'              => __( 'View Message', 'website-notice' ),
			'search_items'           => __( 'Search Messages', 'website-notice' ),
			'not_found'              => __( 'No messages found.', 'website-notice' ),
			'not_found_in_trash'     => __( 'No messages found in Trash.', 'website-notice' ),
			'item_published'         => __( 'Message published.', 'website-notice' ),
			'item_updated'           => __( 'Message updated.', 'website-notice' ),
			'item_scheduled'         => __( 'Message scheduled.', 'website-notice' ),
			'item_reverted_to_draft' => __( 'Message reverted to draft.', 'website-notice' ),
		);
	}
}
