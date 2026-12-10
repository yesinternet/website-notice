<?php
/**
 * The settings page (Admin\SettingsPage).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Admin\SettingsPage;
use WebsiteNotice\Settings;
use WP_UnitTestCase;

/**
 * Menu, fields, form, contrast notice, colour picker and plugin-row link.
 */
final class Settings_Page_Test extends WP_UnitTestCase {

	/**
	 * The admin's page and settings functions.
	 */
	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/template.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	/**
	 * An administrator, default settings.
	 */
	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		delete_option( Settings::OPTION );
	}

	/**
	 * Back to the front end, with its own scripts.
	 */
	public function tear_down(): void {
		set_current_screen( 'front' );
		unset( $GLOBALS['wp_scripts'], $GLOBALS['wp_styles'] );
		parent::tear_down();
	}

	/**
	 * Website Notice → Settings, for those who manage options.
	 */
	public function test_menu(): void {
		global $submenu;
		SettingsPage::add_page();

		$slugs = wp_list_pluck( $submenu[ SettingsPage::PARENT ], 2 );
		$this->assertContains( SettingsPage::SLUG, $slugs );
	}

	/**
	 * One field per setting, each labelled.
	 */
	public function test_fields(): void {
		global $wp_settings_fields;
		SettingsPage::fields();

		$this->assertSame(
			array_keys( Settings::defaults() ),
			array_keys( $wp_settings_fields[ SettingsPage::SLUG ][ SettingsPage::SECTION ] )
		);
	}

	/**
	 * The form posts the option to options.php, with the current values.
	 */
	public function test_form(): void {
		SettingsPage::fields();
		$html = $this->page();

		$this->assertStringContainsString( 'action="options.php"', $html );
		$this->assertStringContainsString( "name='option_page' value='website_notice'", $html );
		$this->assertMatchesRegularExpression( '#<input type="number" id="website-notice-seconds" name="website_notice_settings\[seconds\]" value="4" min="3" max="60"#', $html );
		$this->assertMatchesRegularExpression( '#name="website_notice_settings\[placement\]" value="auto"[^>]*checked#', $html );
		$this->assertStringContainsString( 'name="website_notice_settings[background]" value="#1e1e1e"', $html );
		// Empty: the theme's size.
		$this->assertMatchesRegularExpression( '#<input type="number" id="website-notice-font-size" name="website_notice_settings\[font_size\]" value="" min="10" max="40" step="1"[^>]*> px#', $html );
		$this->assertMatchesRegularExpression( '#<input type="number" id="website-notice-line-height" name="website_notice_settings\[line_height\]" value="1" min="1" max="3" step="0.1"#', $html );
		$this->assertMatchesRegularExpression( '#<input type="number" id="website-notice-padding-vertical" name="website_notice_settings\[padding_vertical\]" value="" min="0" max="60" step="1"[^>]*> px#', $html );
		$this->assertMatchesRegularExpression( '#<input type="number" id="website-notice-padding-horizontal" name="website_notice_settings\[padding_horizontal\]" value="" min="0" max="60" step="1"[^>]*> px#', $html );
		$this->assertStringContainsString( '<input type="hidden" name="website_notice_settings[animate]" value="0">', $html );
		$this->assertStringContainsString( 'Slide in from the top on the homepage', $html );
		$this->assertStringContainsString( '[website_notice]', $html );
		$this->assertStringContainsString( 'website_notice();', $html );
		// An unchecked checkbox sends nothing: the hidden 0 makes "off" a real value.
		$this->assertStringContainsString( '<input type="hidden" name="website_notice_settings[dismissible]" value="0">', $html );
		$this->assertStringContainsString( '<input type="hidden" name="website_notice_settings[delete_on_uninstall]" value="0">', $html );
		$this->assertStringNotContainsString( 'contrast ratio', $html );
	}

	/**
	 * Saved numbers fill their fields.
	 */
	public function test_saved_numbers_fill_the_fields(): void {
		update_option(
			Settings::OPTION,
			array(
				'font_size'        => 14,
				'line_height'      => 1.5,
				'padding_vertical' => 0,
			)
		);
		SettingsPage::fields();
		$html = $this->page();

		$this->assertStringContainsString( 'name="website_notice_settings[font_size]" value="14"', $html );
		$this->assertStringContainsString( 'name="website_notice_settings[line_height]" value="1.5"', $html );
		// 0 is a value, not empty.
		$this->assertStringContainsString( 'name="website_notice_settings[padding_vertical]" value="0"', $html );
		$this->assertStringContainsString( 'name="website_notice_settings[padding_horizontal]" value=""', $html );
	}

	/**
	 * Low contrast in the saved colours shows a warning on the page.
	 */
	public function test_contrast_notice(): void {
		update_option(
			Settings::OPTION,
			array(
				'background' => '#ffffff',
				'color'      => '#777777',
			)
		);
		SettingsPage::fields();

		$this->assertStringContainsString( 'notice-warning', $this->page() );
	}

	/**
	 * The colour picker loads on this page only.
	 */
	public function test_colour_picker_on_this_page_only(): void {
		// WordPress registers the colour picker only in the admin.
		set_current_screen( 'edit-website_notice' );
		unset( $GLOBALS['wp_scripts'], $GLOBALS['wp_styles'] );
		SettingsPage::assets( 'index.php' );
		$this->assertFalse( wp_script_is( 'wp-color-picker', 'enqueued' ) );

		SettingsPage::assets( (string) SettingsPage::add_page_hook() );
		$this->assertTrue( wp_script_is( 'wp-color-picker', 'enqueued' ) );
	}

	/**
	 * "Settings" first on the plugin's row.
	 */
	public function test_plugin_row_link(): void {
		$links = SettingsPage::links( array( 'deactivate' => '<a href="#">Deactivate</a>' ) );

		$this->assertStringContainsString( esc_url( SettingsPage::url() ), $links[0] );
		$this->assertStringContainsString( '>Settings</a>', $links[0] );
		$this->assertSame( 2, count( $links ) );
	}

	/**
	 * The page's HTML.
	 */
	private function page(): string {
		ob_start();
		SettingsPage::render();
		return (string) ob_get_clean();
	}
}
