<?php
/**
 * The message's editor: WordPress's classic editor, with all its buttons.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Admin;

use WebsiteNotice\PostType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Messages are written in the classic editor: the type is in the REST API, so without this the
 * block editor would open. Whatever is written, the bar keeps only bold, italic, links and
 * coloured text (Messages::html()); the help line says so.
 */
final class Editor {

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_filter( 'use_block_editor_for_post_type', array( self::class, 'block_editor' ), 10, 2 );
		add_action( 'edit_form_after_title', array( self::class, 'help' ) );
	}

	/**
	 * No block editor for messages. Filters `use_block_editor_for_post_type`.
	 *
	 * @param bool   $use_block_editor Whether the post type uses the block editor.
	 * @param string $post_type        The post type.
	 */
	public static function block_editor( bool $use_block_editor, string $post_type ): bool {
		return PostType::NAME === $post_type ? false : $use_block_editor;
	}

	/**
	 * Under the name: what the editor below is for, and what shows. Runs on
	 * `edit_form_after_title`.
	 *
	 * @param WP_Post $post The post being edited.
	 */
	public static function help( WP_Post $post ): void {
		if ( PostType::NAME !== $post->post_type ) {
			return;
		}
		printf(
			'<p class="description" id="website-notice-message-help">%s</p>',
			esc_html__( 'The message, as shown in the bar, on one line. Only bold, italic, links and text colour are shown; images, headings and lists are left out.', 'website-notice' )
		);
	}
}
