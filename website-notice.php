<?php
/**
 * Plugin Name:       Website Notice
 * Plugin URI:        https://github.com/yesinternet/website-notice
 * Description:       An accessible announcement bar above the site's header, for any theme: one message as text, several as a slider.
 * Version:           0.2.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Author:            YES Internet
 * Author URI:        https://yesinternet.gr/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       website-notice
 * Domain Path:       /languages
 * Update URI:        https://github.com/yesinternet/website-notice
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

define( 'WEBSITE_NOTICE_VERSION', '0.2.0' );
define( 'WEBSITE_NOTICE_FILE', __FILE__ );
define( 'WEBSITE_NOTICE_DIR', plugin_dir_path( __FILE__ ) );

/*
 * Classes live in includes/, one per file, named after the class
 * (WebsiteNotice\Admin\Fields → includes/Admin/Fields.php). No Composer at runtime.
 */
spl_autoload_register(
	static function ( string $class_name ): void {
		if ( ! str_starts_with( $class_name, __NAMESPACE__ . '\\' ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( __NAMESPACE__ ) + 1 );
		$file     = WEBSITE_NOTICE_DIR . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

require WEBSITE_NOTICE_DIR . 'functions.php';

add_action( 'plugins_loaded', array( Plugin::class, 'init' ) );
