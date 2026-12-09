<?php
/**
 * Website Notice → Settings.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Admin;

use WebsiteNotice\PostType;
use WebsiteNotice\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The settings page: seconds per message, placement, appearance, the close button and
 * uninstall, saved through the Settings API as one option (Settings::sanitize()).
 */
final class SettingsPage {

	public const SLUG    = 'website-notice-settings';
	public const SECTION = 'website_notice_main';
	public const PARENT  = 'edit.php?post_type=' . PostType::NAME;

	/**
	 * The page's hook suffix, from add_submenu_page().
	 *
	 * @var string
	 */
	private static string $hook = '';

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action( 'admin_init', array( self::class, 'fields' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WEBSITE_NOTICE_FILE ), array( self::class, 'links' ) );
	}

	/**
	 * Adds the page under the messages. Runs on `admin_menu`.
	 */
	public static function add_page(): void {
		self::$hook = (string) add_submenu_page(
			self::PARENT,
			__( 'Website Notice settings', 'website-notice' ),
			__( 'Settings', 'website-notice' ),
			'manage_options',
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * The page's hook suffix, adding the page first if needed.
	 */
	public static function add_page_hook(): string {
		if ( '' === self::$hook ) {
			self::add_page();
		}
		return self::$hook;
	}

	/**
	 * The page's address.
	 */
	public static function url(): string {
		return admin_url( self::PARENT . '&page=' . self::SLUG );
	}

	/**
	 * One section, one field per setting. Runs on `admin_init`.
	 */
	public static function fields(): void {
		add_settings_section( self::SECTION, '', '__return_null', self::SLUG );
		$labels = Settings::labels();
		$types  = array(
			'seconds'             => 'number',
			'placement'           => 'radios',
			'background'          => 'color',
			'color'               => 'color',
			'align'               => 'radios',
			'size'                => 'radios',
			'dismissible'         => 'checkbox',
			'delete_on_uninstall' => 'checkbox',
		);
		foreach ( $types as $key => $type ) {
			$args = array(
				'key'  => $key,
				'type' => $type,
			);
			if ( 'radios' !== $type ) {
				$args['label_for'] = 'website-notice-' . str_replace( '_', '-', $key );
			}
			add_settings_field( $key, esc_html( $labels[ $key ] ), array( self::class, 'field' ), self::SLUG, self::SECTION, $args );
		}
	}

	/**
	 * The page. Its callback from add_submenu_page().
	 */
	public static function render(): void {
		$settings = Settings::all();
		echo '<div class="wrap"><h1>' . esc_html__( 'Website Notice settings', 'website-notice' ) . '</h1>';
		if ( Settings::contrast_ratio( $settings['color'], $settings['background'] ) < 4.5 ) {
			printf( '<div class="notice notice-warning inline"><p>%s</p></div>', esc_html__( 'The text and background colours have a contrast ratio below 4.5:1, so some visitors may not be able to read the bar.', 'website-notice' ) );
		}
		echo '<form action="options.php" method="post">';
		settings_fields( Settings::GROUP );
		do_settings_sections( self::SLUG );
		submit_button();
		echo '</form></div>';
	}

	/**
	 * One field. Its callback from add_settings_field().
	 *
	 * @param array{key: string, type: string} $args The setting and its kind of field.
	 */
	public static function field( array $args ): void {
		$key   = $args['key'];
		$value = Settings::all()[ $key ];
		$name  = Settings::OPTION . '[' . $key . ']';
		$id    = 'website-notice-' . str_replace( '_', '-', $key );
		switch ( $args['type'] ) {
			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="1" class="small-text" aria-describedby="%1$s-help"><p class="description" id="%1$s-help">%6$s</p>',
					esc_attr( $id ),
					esc_attr( $name ),
					(int) $value,
					(int) Settings::SECONDS_MIN,
					(int) Settings::SECONDS_MAX,
					/* translators: 1: the fewest seconds, 2: the most. */
					esc_html( sprintf( __( 'How long each message shows when there are several, from %1$d to %2$d seconds.', 'website-notice' ), Settings::SECONDS_MIN, Settings::SECONDS_MAX ) )
				);
				return;
			case 'color':
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="website-notice-color" data-default-color="%4$s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					esc_attr( (string) Settings::defaults()[ $key ] )
				);
				return;
			case 'checkbox':
				printf(
					'<input type="hidden" name="%1$s" value="0"><input type="checkbox" id="%2$s" name="%1$s" value="1" aria-describedby="%2$s-help"%3$s> <label for="%2$s">%4$s</label><p class="description" id="%2$s-help">%5$s</p>',
					esc_attr( $name ),
					esc_attr( $id ),
					checked( (bool) $value, true, false ),
					esc_html( self::checkbox_labels()[ $key ][0] ),
					esc_html( self::checkbox_labels()[ $key ][1] )
				);
				return;
			case 'radios':
				printf( '<fieldset><legend class="screen-reader-text">%s</legend>', esc_html( Settings::labels()[ $key ] ) );
				foreach ( self::choices()[ $key ] as $choice => $text ) {
					printf(
						'<p><label><input type="radio" name="%1$s" value="%2$s"%3$s> %4$s</label></p>',
						esc_attr( $name ),
						esc_attr( $choice ),
						checked( $value, $choice, false ),
						esc_html( $text[0] )
					);
					if ( '' !== $text[1] ) {
						printf( '<p class="description">%s</p>', wp_kses( $text[1], array( 'code' => array() ) ) );
					}
				}
				echo '</fieldset>';
				return;
		}
	}

	/**
	 * The colour picker, on this page only. Runs on `admin_enqueue_scripts`.
	 *
	 * @param string $hook The current admin page's hook suffix.
	 */
	public static function assets( string $hook ): void {
		if ( '' === self::$hook || self::$hook !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".website-notice-color").wpColorPicker();});' );
	}

	/**
	 * "Settings" first on the plugin's row. Filters `plugin_action_links_{plugin}`.
	 *
	 * @param string[] $links The row's links.
	 * @return string[]
	 */
	public static function links( array $links ): array {
		array_unshift( $links, sprintf( '<a href="%1$s">%2$s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'website-notice' ) ) );
		return $links;
	}

	/**
	 * Each radio choice: its label and an optional description (may contain <code>).
	 *
	 * @return array<string, array<string, array{0: string, 1: string}>>
	 */
	private static function choices(): array {
		return array(
			'placement' => array(
				'auto'   => array(
					__( 'At the top of every page', 'website-notice' ),
					__( 'Works with any theme that calls wp_body_open(), as almost all do. If the bar is also placed as a block, it shows only once.', 'website-notice' ),
				),
				'manual' => array(
					__( 'Only where I place it', 'website-notice' ),
					/* translators: 1: the shortcode, 2: the template tag. */
					sprintf( __( 'Block themes: add the Website Notice block to the header in Appearance → Editor. Classic themes: add %1$s to a page, or %2$s to a template.', 'website-notice' ), '<code>[website_notice]</code>', '<code>&lt;?php website_notice(); ?&gt;</code>' ),
				),
			),
			'align'     => array(
				'center' => array( __( 'Centre', 'website-notice' ), '' ),
				'start'  => array( __( 'Start', 'website-notice' ), '' ),
			),
			'size'      => array(
				'small'  => array( __( 'Small', 'website-notice' ), '' ),
				'normal' => array( __( 'Normal', 'website-notice' ), '' ),
				'large'  => array( __( 'Large', 'website-notice' ), '' ),
			),
		);
	}

	/**
	 * Each checkbox's label and description.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	private static function checkbox_labels(): array {
		return array(
			'dismissible'         => array(
				__( 'Let visitors close the bar', 'website-notice' ),
				__( 'Remembered in their browser until the messages change.', 'website-notice' ),
			),
			'delete_on_uninstall' => array(
				__( 'Delete all messages when the plugin is deleted', 'website-notice' ),
				__( 'The settings are always deleted.', 'website-notice' ),
			),
		);
	}
}
