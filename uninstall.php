<?php
/**
 * Runs when the plugin is deleted from the Plugins screen (Uninstall).
 *
 * @package WebsiteNotice
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/PostType.php';
require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/Updater.php';
require_once __DIR__ . '/includes/Uninstall.php';

\WebsiteNotice\Uninstall::run();
