<?php
/**
 * The message's editor: WordPress's classic editor, with only the buttons the bar shows.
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
 * coloured, underlined or struck-through text (Messages::html()), so the editor offers only
 * those, and the help line says so.
 */
final class Editor {

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_filter( 'use_block_editor_for_post_type', array( self::class, 'block_editor' ), 10, 2 );
		add_action( 'edit_form_after_title', array( self::class, 'help' ) );
		add_filter( 'wp_editor_settings', array( self::class, 'settings' ), 10, 2 );
	}

	/**
	 * A message's editor: no media or full screen, one row of buttons, and a Text tab with bold, italic and
	 * link (its strikethrough writes <del>, which the bar drops). Filters `wp_editor_settings`.
	 *
	 * @param array<string, mixed> $settings  The editor's settings.
	 * @param string               $editor_id The editor's ID.
	 * @return array<string, mixed>
	 */
	public static function settings( array $settings, string $editor_id ): array {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( 'content' !== $editor_id || ! $screen || PostType::NAME !== $screen->post_type ) {
			return $settings;
		}
		$settings['media_buttons']    = false;
		$settings['drag_drop_upload'] = false;
		// No full-screen writing, which adds a button to the Text tab.
		$settings['_content_editor_dfw'] = false;
		$settings['tinymce']             = array(
			'toolbar1' => 'bold,italic,underline,strikethrough,forecolor,link',
			'toolbar2' => '',
			'toolbar3' => '',
			'toolbar4' => '',
		);
		$settings['quicktags']           = array( 'buttons' => 'strong,em,link' );
		return $settings;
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
			esc_html__( 'The message, as shown in the bar, on one line. Only bold, italic, underline, strikethrough, links and text colour are shown; images, headings and lists are left out.', 'website-notice' )
		);
	}
}
