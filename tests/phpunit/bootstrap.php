<?php
/**
 * PHPUnit bootstrap: the WordPress test library of wp-env's tests site, then the plugin.
 * Run the tests with `npm run test:php`.
 *
 * @package WebsiteNotice
 */

$website_notice_tests_dir = getenv( 'WP_TESTS_DIR' ) ? getenv( 'WP_TESTS_DIR' ) : '/wordpress-phpunit';
if ( ! is_readable( $website_notice_tests_dir . '/includes/functions.php' ) ) {
	echo 'The WordPress test library is missing. Run the tests with `npm run test:php`.' . PHP_EOL;
	exit( 1 );
}

require_once dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once $website_notice_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require dirname( __DIR__, 2 ) . '/website-notice.php';
	}
);

require $website_notice_tests_dir . '/includes/bootstrap.php';
