<?php
/**
 * Starts every part of the plugin.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

/**
 * Wires each class's hooks. Runs on `plugins_loaded`.
 */
final class Plugin {

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		PostType::init();
		Settings::init();
		Block::init();
		Placement::init();
		Admin\Fields::init();
		Admin\Editor::init();
		Admin\SettingsPage::init();
		Updater::init();
		add_action( 'init', array( self::class, 'load_textdomain' ) );
	}

	/**
	 * The plugin's own translations in languages/ (it isn't on WordPress.org, so there are no
	 * language packs). Runs on `init`.
	 */
	public static function load_textdomain(): void {
		load_plugin_textdomain( 'website-notice', false, dirname( plugin_basename( WEBSITE_NOTICE_FILE ) ) . '/languages' );
	}
}
