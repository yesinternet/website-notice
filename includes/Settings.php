<?php
/**
 * The plugin's settings: one option.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

/**
 * Seconds per message, placement, appearance, the close button and uninstall, in the option
 * `website_notice_settings`. Saved values are validated again when read, so a bad value in the
 * database reads as its default.
 */
final class Settings {

	public const OPTION      = 'website_notice_settings';
	public const GROUP       = 'website_notice';
	public const SECONDS_MIN = 3;
	public const SECONDS_MAX = 60;

	/**
	 * Font sizes, relative to the theme's.
	 */
	public const SIZES = array(
		'small'  => '0.875em',
		'normal' => '1em',
		'large'  => '1.125em',
	);

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
	}

	/**
	 * Registers the option for the settings page and the REST API (administrators only).
	 * Runs on `init`.
	 */
	public static function register(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'object',
				'default'           => self::defaults(),
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'seconds'             => array(
								'type'    => 'integer',
								'minimum' => self::SECONDS_MIN,
								'maximum' => self::SECONDS_MAX,
							),
							'placement'           => array(
								'type' => 'string',
								'enum' => array( 'auto', 'manual' ),
							),
							'background'          => array(
								'type'   => 'string',
								'format' => 'hex-color',
							),
							'color'               => array(
								'type'   => 'string',
								'format' => 'hex-color',
							),
							'align'               => array(
								'type' => 'string',
								'enum' => array( 'center', 'start' ),
							),
							'size'                => array(
								'type' => 'string',
								'enum' => array_keys( self::SIZES ),
							),
							'dismissible'         => array( 'type' => 'boolean' ),
							'delete_on_uninstall' => array( 'type' => 'boolean' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Every setting's default. The colours' contrast is about 17:1.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'seconds'             => 4,
			'placement'           => 'auto',
			'background'          => '#1e1e1e',
			'color'               => '#ffffff',
			'align'               => 'center',
			'size'                => 'normal',
			'dismissible'         => false,
			'delete_on_uninstall' => false,
		);
	}

	/**
	 * The settings, each saved value validated again, the rest their defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$clean = self::defaults();
		foreach ( $clean as $key => $default ) {
			if ( array_key_exists( $key, $saved ) ) {
				$value         = self::validate( $key, $saved[ $key ] );
				$clean[ $key ] = null === $value ? $default : $value;
			}
		}
		return $clean;
	}

	/**
	 * One setting.
	 *
	 * @param string $key A key of defaults().
	 */
	public static function get( string $key ): mixed {
		return self::all()[ $key ] ?? null;
	}

	/**
	 * A value for a setting, cleaned, or null when it isn't allowed.
	 *
	 * @param string $key   A key of defaults().
	 * @param mixed  $value The value.
	 */
	public static function validate( string $key, mixed $value ): mixed {
		switch ( $key ) {
			case 'seconds':
				if ( is_string( $value ) && '' === trim( $value ) ) {
					return self::defaults()['seconds'];
				}
				$seconds = filter_var(
					$value,
					FILTER_VALIDATE_INT,
					array(
						'options' => array(
							'min_range' => self::SECONDS_MIN,
							'max_range' => self::SECONDS_MAX,
						),
					)
				);
				return false === $seconds ? null : $seconds;
			case 'placement':
				return in_array( $value, array( 'auto', 'manual' ), true ) ? $value : null;
			case 'background':
			case 'color':
				$color = is_string( $value ) ? sanitize_hex_color( trim( $value ) ) : null;
				return $color ? strtolower( $color ) : null;
			case 'align':
				return in_array( $value, array( 'center', 'start' ), true ) ? $value : null;
			case 'size':
				return is_string( $value ) && isset( self::SIZES[ $value ] ) ? $value : null;
			case 'dismissible':
			case 'delete_on_uninstall':
				if ( is_bool( $value ) ) {
					return $value;
				}
				return in_array( $value, array( '1', '0', 1, 0, 'true', 'false' ), true ) ? rest_sanitize_boolean( $value ) : null;
		}
		return null;
	}

	/**
	 * The option as saved: each submitted value checked; a bad one keeps the previous value and
	 * is reported; keys not submitted keep their value; unknown keys are dropped. Low contrast is
	 * saved, with a warning. The `register_setting()` sanitize callback.
	 *
	 * @param mixed $input The submitted option.
	 * @return array<string, mixed>
	 */
	public static function sanitize( mixed $input ): array {
		$clean = self::all();
		if ( ! is_array( $input ) ) {
			return $clean;
		}
		$labels = self::labels();
		foreach ( array_keys( $clean ) as $key ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$value = self::validate( $key, $input[ $key ] );
			if ( null === $value ) {
				self::error(
					$key,
					/* translators: %s: a setting's label, e.g. "Seconds per message". */
					sprintf( __( '%s: that value isn’t allowed, so the previous one was kept.', 'website-notice' ), $labels[ $key ] )
				);
				continue;
			}
			$clean[ $key ] = $value;
		}
		if ( self::contrast_ratio( $clean['color'], $clean['background'] ) < 4.5 ) {
			self::error( 'contrast', __( 'The text and background colours have a contrast ratio below 4.5:1, so some visitors may not be able to read the bar.', 'website-notice' ), 'warning' );
		}
		return $clean;
	}

	/**
	 * Each setting's label, for the settings page and its errors.
	 *
	 * @return array<string, string>
	 */
	public static function labels(): array {
		return array(
			'seconds'             => __( 'Seconds per message', 'website-notice' ),
			'placement'           => __( 'Placement', 'website-notice' ),
			'background'          => __( 'Background colour', 'website-notice' ),
			'color'               => __( 'Text colour', 'website-notice' ),
			'align'               => __( 'Alignment', 'website-notice' ),
			'size'                => __( 'Font size', 'website-notice' ),
			'dismissible'         => __( 'Close button', 'website-notice' ),
			'delete_on_uninstall' => __( 'Uninstall', 'website-notice' ),
		);
	}

	/**
	 * The WCAG contrast ratio of two hex colours (#rgb or #rrggbb), from 1 to 21.
	 *
	 * @param string $foreground A hex colour.
	 * @param string $background A hex colour.
	 */
	public static function contrast_ratio( string $foreground, string $background ): float {
		$lighter = max( self::luminance( $foreground ), self::luminance( $background ) );
		$darker  = min( self::luminance( $foreground ), self::luminance( $background ) );
		return ( $lighter + 0.05 ) / ( $darker + 0.05 );
	}

	/**
	 * The appearance as custom properties on the bar. :where() gives them no specificity, so a
	 * theme's own rule for the bar always wins.
	 */
	public static function css(): string {
		$settings = self::all();
		return sprintf(
			':where(.wp-block-website-notice-bar){--website-notice-bg:%1$s;--website-notice-color:%2$s;--website-notice-font-size:%3$s;--website-notice-align:%4$s}',
			$settings['background'],
			$settings['color'],
			self::SIZES[ $settings['size'] ],
			$settings['align']
		);
	}

	/**
	 * A colour's relative luminance (WCAG 2).
	 *
	 * @param string $hex A hex colour.
	 */
	private static function luminance( string $hex ): float {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$channel = static function ( string $pair ): float {
			$value = hexdec( $pair ) / 255;
			return $value <= 0.03928 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		};
		return 0.2126 * $channel( substr( $hex, 0, 2 ) ) + 0.7152 * $channel( substr( $hex, 2, 2 ) ) + 0.0722 * $channel( substr( $hex, 4, 2 ) );
	}

	/**
	 * Reports a problem on the settings page, once (WordPress sanitises a new option twice).
	 * Outside the admin (REST requests) there is nowhere to show it.
	 *
	 * @param string $key     The setting, or "contrast".
	 * @param string $message What's wrong.
	 * @param string $type    "error" or "warning".
	 */
	private static function error( string $key, string $message, string $type = 'error' ): void {
		if ( ! function_exists( 'add_settings_error' ) ) {
			return;
		}
		$code = 'website-notice-' . $key;
		if ( in_array( $code, wp_list_pluck( get_settings_errors( self::OPTION ), 'code' ), true ) ) {
			return;
		}
		add_settings_error( self::OPTION, $code, $message, $type );
	}
}
