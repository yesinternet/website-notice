<?php
/**
 * What deleting the plugin removes.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

/**
 * On every site: the settings always; the messages (any status, with their fields) only when
 * "Delete all messages when the plugin is deleted" is on. Then the update cache.
 */
final class Uninstall {

	/**
	 * Runs from uninstall.php.
	 */
	public static function run(): void {
		if ( is_multisite() ) {
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::site();
				restore_current_blog();
			}
		} else {
			self::site();
		}
		delete_site_transient( Updater::TRANSIENT );
	}

	/**
	 * One site's clean-up. The plugin isn't loaded while it is uninstalled, so the raw option is
	 * read, and the post type is queried by name.
	 */
	private static function site(): void {
		$settings = get_option( Settings::OPTION );
		if ( is_array( $settings ) && ! empty( $settings['delete_on_uninstall'] ) ) {
			$ids = get_posts(
				array(
					'post_type'        => PostType::NAME,
					'post_status'      => array_keys( get_post_stati() ),
					'numberposts'      => -1,
					'fields'           => 'ids',
					'suppress_filters' => true,
				)
			);
			foreach ( $ids as $id ) {
				wp_delete_post( (int) $id, true );
			}
		}
		delete_option( Settings::OPTION );
	}
}
