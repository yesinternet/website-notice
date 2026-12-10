<?php
/**
 * The plugin's settings (Settings).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Settings;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Defaults, validation, sanitising, the REST API, contrast and CSS.
 */
final class Settings_Test extends WP_UnitTestCase {

	/**
	 * The admin's includes hold add_settings_error() and get_settings_errors().
	 */
	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/template.php';
	}

	/**
	 * No saved settings, no saved errors.
	 */
	public function set_up(): void {
		parent::set_up();
		delete_option( Settings::OPTION );
		$GLOBALS['wp_settings_errors'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reset between tests.
	}

	/**
	 * Without a saved option, every value is its default.
	 */
	public function test_defaults(): void {
		$this->assertSame(
			array(
				'seconds'             => 4,
				'placement'           => 'auto',
				'background'          => '#1e1e1e',
				'color'               => '#ffffff',
				'align'               => 'center',
				'font_size'           => 0,
				'line_height'         => 1.0,
				'padding_vertical'    => '',
				'padding_horizontal'  => '',
				'animate'             => false,
				'dismissible'         => false,
				'delete_on_uninstall' => false,
			),
			Settings::all()
		);
		$this->assertSame( 4, Settings::get( 'seconds' ) );
	}

	/**
	 * Each field accepts only its own values.
	 */
	public function test_validate(): void {
		$this->assertSame( 10, Settings::validate( 'seconds', '10' ) );
		$this->assertSame( 60, Settings::validate( 'seconds', 60 ) );
		$this->assertSame( 4, Settings::validate( 'seconds', '' ) );
		$this->assertNull( Settings::validate( 'seconds', '2' ) );
		$this->assertNull( Settings::validate( 'seconds', '61' ) );
		$this->assertNull( Settings::validate( 'seconds', '4.5' ) );
		$this->assertNull( Settings::validate( 'seconds', 'abc' ) );
		$this->assertSame( 'manual', Settings::validate( 'placement', 'manual' ) );
		$this->assertNull( Settings::validate( 'placement', 'footer' ) );
		$this->assertSame( '#aabbcc', Settings::validate( 'background', '#AABBCC' ) );
		$this->assertSame( '#abc', Settings::validate( 'color', ' #ABC ' ) );
		$this->assertNull( Settings::validate( 'color', 'red' ) );
		$this->assertNull( Settings::validate( 'color', '' ) );
		$this->assertSame( 'start', Settings::validate( 'align', 'start' ) );
		$this->assertNull( Settings::validate( 'align', 'right' ) );
		$this->assertSame( 14, Settings::validate( 'font_size', '14' ) );
		$this->assertSame( 40, Settings::validate( 'font_size', 40 ) );
		$this->assertSame( 0, Settings::validate( 'font_size', '' ) );
		$this->assertSame( 0, Settings::validate( 'font_size', '0' ) );
		$this->assertNull( Settings::validate( 'font_size', '9' ) );
		$this->assertNull( Settings::validate( 'font_size', '41' ) );
		$this->assertNull( Settings::validate( 'font_size', '14.5' ) );
		$this->assertNull( Settings::validate( 'font_size', 'large' ) );
		$this->assertSame( 1.0, Settings::validate( 'line_height', '1' ) );
		$this->assertSame( 1.5, Settings::validate( 'line_height', '1.5' ) );
		$this->assertSame( 3.0, Settings::validate( 'line_height', 3 ) );
		$this->assertSame( 1.25, Settings::validate( 'line_height', 1.25 ) );
		$this->assertSame( 1.0, Settings::validate( 'line_height', '' ) );
		$this->assertNull( Settings::validate( 'line_height', '0.9' ) );
		$this->assertNull( Settings::validate( 'line_height', '3.1' ) );
		$this->assertNull( Settings::validate( 'line_height', '1,5' ) );
		$this->assertNull( Settings::validate( 'line_height', 'normal' ) );
		$this->assertSame( '', Settings::validate( 'padding_vertical', '' ) );
		$this->assertSame( '', Settings::validate( 'padding_horizontal', ' ' ) );
		$this->assertSame( 0, Settings::validate( 'padding_vertical', '0' ) );
		$this->assertSame( 12, Settings::validate( 'padding_vertical', '12' ) );
		$this->assertSame( 60, Settings::validate( 'padding_horizontal', 60 ) );
		$this->assertNull( Settings::validate( 'padding_vertical', '61' ) );
		$this->assertNull( Settings::validate( 'padding_vertical', '-1' ) );
		$this->assertNull( Settings::validate( 'padding_horizontal', '4.5' ) );
		$this->assertNull( Settings::validate( 'padding_horizontal', '1em' ) );
		$this->assertTrue( Settings::validate( 'animate', '1' ) );
		$this->assertNull( Settings::validate( 'animate', 'maybe' ) );
		$this->assertNull( Settings::validate( 'size', 'large' ) );
		$this->assertTrue( Settings::validate( 'dismissible', '1' ) );
		$this->assertFalse( Settings::validate( 'dismissible', '0' ) );
		$this->assertTrue( Settings::validate( 'delete_on_uninstall', true ) );
		$this->assertNull( Settings::validate( 'dismissible', 'maybe' ) );
		$this->assertNull( Settings::validate( 'unknown', 'x' ) );
	}

	/**
	 * Saving: valid values are kept, invalid ones leave the previous value and say so,
	 * unknown keys are dropped, and missing keys keep their value (a partial update).
	 */
	public function test_sanitize_keeps_previous_values(): void {
		update_option( Settings::OPTION, array( 'seconds' => 10 ) );
		$GLOBALS['wp_settings_errors'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reset between tests.

		$clean = Settings::sanitize(
			array(
				'seconds'   => '99',
				'placement' => 'manual',
				'evil'      => '<script>',
			)
		);

		$this->assertSame( 10, $clean['seconds'] );
		$this->assertSame( 'manual', $clean['placement'] );
		$this->assertSame( '#1e1e1e', $clean['background'] );
		$this->assertArrayNotHasKey( 'evil', $clean );
		$codes = wp_list_pluck( get_settings_errors( Settings::OPTION ), 'code' );
		$this->assertContains( 'website-notice-seconds', $codes );
	}

	/**
	 * Something that isn't an array changes nothing.
	 */
	public function test_sanitize_ignores_non_arrays(): void {
		update_option( Settings::OPTION, array( 'seconds' => 10 ) );

		$this->assertSame( 10, Settings::sanitize( 'seconds=3' )['seconds'] );
	}

	/**
	 * Low contrast saves, with a warning.
	 */
	public function test_low_contrast_warns(): void {
		$clean = Settings::sanitize(
			array(
				'background' => '#ffffff',
				'color'      => '#777777',
			)
		);

		$this->assertSame( '#777777', $clean['color'] );
		$errors = get_settings_errors( Settings::OPTION );
		$this->assertSame( 'website-notice-contrast', $errors[0]['code'] );
		$this->assertSame( 'warning', $errors[0]['type'] );
	}

	/**
	 * WCAG contrast ratios.
	 */
	public function test_contrast_ratio(): void {
		$this->assertEqualsWithDelta( 21.0, Settings::contrast_ratio( '#ffffff', '#000000' ), 0.01 );
		$this->assertEqualsWithDelta( 21.0, Settings::contrast_ratio( '#000', '#fff' ), 0.01 );
		$this->assertEqualsWithDelta( 4.48, Settings::contrast_ratio( '#777777', '#ffffff' ), 0.01 );
		$this->assertGreaterThan( 16, Settings::contrast_ratio( '#ffffff', '#1e1e1e' ) );
	}

	/**
	 * The appearance as custom properties, with zero specificity so a theme can override them.
	 */
	public function test_css(): void {
		$this->assertSame(
			':where(.wp-block-website-notice-bar){--website-notice-bg:#1e1e1e;--website-notice-color:#ffffff;--website-notice-font-size:1em;--website-notice-line-height:1;--website-notice-padding-block:0.5em;--website-notice-padding-inline:1em;--website-notice-align:center}',
			Settings::css()
		);
		update_option(
			Settings::OPTION,
			array(
				'font_size'          => 14,
				'line_height'        => 1.5,
				'padding_vertical'   => 0,
				'padding_horizontal' => 20,
				'align'              => 'start',
			)
		);
		$this->assertStringContainsString( '--website-notice-font-size:14px', Settings::css() );
		$this->assertStringContainsString( '--website-notice-line-height:1.5', Settings::css() );
		$this->assertStringContainsString( '--website-notice-padding-block:0px;--website-notice-padding-inline:20px', Settings::css() );
		$this->assertStringContainsString( '--website-notice-align:start', Settings::css() );
	}

	/**
	 * Version 0.1.0 saved a named size; it's dropped, so the bar follows the theme's size.
	 */
	public function test_the_old_named_size_reads_as_the_themes_size(): void {
		update_option( Settings::OPTION, array( 'size' => 'large' ) );

		$this->assertSame( 0, Settings::get( 'font_size' ) );
		$this->assertArrayNotHasKey( 'size', Settings::sanitize( array( 'seconds' => 5 ) ) );
		$this->assertStringContainsString( '--website-notice-font-size:1em', Settings::css() );
	}

	/**
	 * A saved value that has since become invalid reads as the default.
	 */
	public function test_invalid_saved_values_read_as_defaults(): void {
		// Written past the sanitize callback, as a bad import or another plugin might.
		remove_all_filters( 'sanitize_option_' . Settings::OPTION );
		update_option( Settings::OPTION, 'not an array' );
		$this->assertSame( 4, Settings::get( 'seconds' ) );

		update_option( Settings::OPTION, array( 'color' => 'javascript:alert(1)' ) );
		$this->assertSame( '#ffffff', Settings::get( 'color' ) );
	}

	/**
	 * In the REST API for administrators; a partial update changes only what it names.
	 */
	public function test_rest_partial_update(): void {
		$this->assertArrayHasKey( Settings::OPTION, get_registered_settings() );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		update_option( Settings::OPTION, array( 'placement' => 'manual' ) );

		$request = new WP_REST_Request( 'POST', '/wp/v2/settings' );
		$request->set_body_params( array( Settings::OPTION => array( 'seconds' => 10 ) ) );
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 10, Settings::get( 'seconds' ) );
		$this->assertSame( 'manual', Settings::get( 'placement' ) );
	}

	/**
	 * Through the REST API a padding is whole pixels or "" (the stylesheet's); anything else is
	 * refused.
	 */
	public function test_rest_padding(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$save = static function ( mixed $padding ): int {
			$request = new WP_REST_Request( 'POST', '/wp/v2/settings' );
			$request->set_body_params( array( Settings::OPTION => array( 'padding_vertical' => $padding ) ) );
			return rest_do_request( $request )->get_status();
		};

		$this->assertSame( 200, $save( 12 ) );
		$this->assertSame( 12, Settings::get( 'padding_vertical' ) );
		$this->assertSame( 200, $save( 0 ) );
		$this->assertSame( 0, Settings::get( 'padding_vertical' ) );
		$this->assertSame( 200, $save( '' ) );
		$this->assertSame( '', Settings::get( 'padding_vertical' ) );
		$this->assertSame( 400, $save( 'abc' ) );
		$this->assertSame( 400, $save( 61 ) );
		$this->assertSame( '', Settings::get( 'padding_vertical' ) );
	}
}
