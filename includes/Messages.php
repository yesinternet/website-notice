<?php
/**
 * The bar's messages: which show today, and their HTML.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

use DateTimeImmutable;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * A message shows when it is published, switched on ("Active"), has some text, and today is
 * between its optional dates, both included, in the site's time zone. A message is its
 * content, cleaned to one line of bold, italic, struck-through, links and coloured text.
 */
final class Messages {

	/**
	 * At most this many messages: the bar isn't meant for more.
	 */
	public const LIMIT = 20;

	/**
	 * What a message keeps of its HTML.
	 */
	private const TAGS = array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'strong' => array(),
		'em'     => array(),
		'b'      => array(),
		'i'      => array(),
		// Struck through: the classic editor's Strikethrough writes <del>.
		'del'    => array(),
		's'      => array(),
		'span'   => array(
			'class' => true,
			'style' => true,
		),
	);

	/**
	 * What a span keeps of its style: the classic editor's text colour, background colour and
	 * underline, and a font size typed in the Code tab.
	 */
	private const STYLES = array( 'color', 'background-color', 'text-decoration', 'font-size' );

	/**
	 * The messages to show today, by their order field, then newest first.
	 *
	 * @param DateTimeImmutable|null $now The moment to check (tests); default now.
	 * @return WP_Post[]
	 */
	public static function active( ?DateTimeImmutable $now = null ): array {
		$posts = get_posts(
			array(
				'post_type'      => PostType::NAME,
				'post_status'    => 'publish',
				// Every switched-on message: the dates are checked below, then the limit.
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A handful of messages.
				'meta_query'     => array(
					array(
						'key'   => PostType::ACTIVE,
						'value' => '1',
					),
				),
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
					'ID'         => 'DESC',
				),
			)
		);
		$shown = array_filter( $posts, fn ( WP_Post $post ): bool => self::shows( $post, $now ) );
		return array_slice( array_values( $shown ), 0, self::LIMIT );
	}

	/**
	 * Whether a message shows today. Also for the admin list.
	 *
	 * @param WP_Post                $post A message.
	 * @param DateTimeImmutable|null $now  The moment to check (tests); default now.
	 */
	public static function shows( WP_Post $post, ?DateTimeImmutable $now = null ): bool {
		$today = ( $now ?? new DateTimeImmutable() )->setTimezone( wp_timezone() )->format( 'Y-m-d' );
		$start = (string) get_post_meta( $post->ID, PostType::START, true );
		$end   = (string) get_post_meta( $post->ID, PostType::END, true );
		return 'publish' === $post->post_status
			&& '' !== trim( self::text( $post ), " \t\n\r\0\x0B\u{00A0}" )
			&& rest_sanitize_boolean( get_post_meta( $post->ID, PostType::ACTIVE, true ) )
			&& ( '' === $start || $start <= $today )
			&& ( '' === $end || $today <= $end );
	}

	/**
	 * A message as one line of HTML: bold, italic, struck-through text, links on safe addresses
	 * (WordPress's allowed protocols) and spans with a class, colour, underline or font size;
	 * every other tag dropped, a script or style with its code; paragraphs and line breaks as
	 * spaces.
	 *
	 * @param WP_Post $post The message.
	 */
	public static function html( WP_Post $post ): string {
		// A script or style goes with its code, even closed as `</script >` or not at all (older
		// kses would leave the code as text).
		$html = (string) preg_replace( '@<(script|style)\\b[^>]*>.*?(</\\1\\s*>|$)@si', '', $post->post_content );
		$html = (string) preg_replace( '@</p>|<br\s*/?>@i', ' ', $html );
		$html = wp_kses( $html, self::TAGS );
		$html = (string) preg_replace_callback(
			'/<span\b([^>]*)>/i',
			static fn ( array $found ): string => self::span( $found[1] ),
			$html
		);
		return trim( (string) preg_replace( '/\s+/u', ' ', $html ) );
	}

	/**
	 * A message as plain text, entities decoded: for the admin list.
	 *
	 * @param WP_Post $post The message.
	 */
	public static function text( WP_Post $post ): string {
		return html_entity_decode( wp_strip_all_tags( self::html( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * A short key for a set of messages: it changes when a message is added, removed or edited.
	 * The close button remembers it, so the bar returns when the messages change.
	 *
	 * @param WP_Post[] $posts The messages.
	 */
	public static function key( array $posts ): string {
		$parts = array_map( fn ( WP_Post $post ): string => $post->ID . ':' . $post->post_modified_gmt, $posts );
		return substr( md5( implode( '|', $parts ) ), 0, 12 );
	}

	/**
	 * A span rebuilt from its cleaned class and style; kses has left it no other attribute.
	 *
	 * @param string $attributes The span's attributes, as kses left them.
	 */
	private static function span( string $attributes ): string {
		$found = wp_kses_hair( $attributes, wp_allowed_protocols() );
		$span  = '<span';
		foreach ( array( 'class', 'style' ) as $name ) {
			$value = html_entity_decode( (string) ( $found[ $name ]['value'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$value = 'class' === $name ? self::span_class( $value ) : self::span_style( $value );
			if ( '' !== $value ) {
				$span .= ' ' . $name . '="' . esc_attr( $value ) . '"';
			}
		}
		return $span . '>';
	}

	/**
	 * A span's class names, each cleaned (sanitize_html_class()); "" when none is left.
	 *
	 * @param string $classes The class attribute's value.
	 */
	private static function span_class( string $classes ): string {
		$names = preg_split( '/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY );
		$names = array_map( 'sanitize_html_class', false === $names ? array() : $names );
		return implode( ' ', array_filter( $names, static fn ( string $name ): bool => '' !== $name ) );
	}

	/**
	 * A span's style, cut down to the allowed properties ("" when none is left). kses has already
	 * removed anything unsafe (safecss_filter_attr()).
	 *
	 * @param string $css The style attribute's value.
	 */
	private static function span_style( string $css ): string {
		$kept = array();
		foreach ( explode( ';', $css ) as $declaration ) {
			$parts = explode( ':', $declaration, 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$property = strtolower( trim( $parts[0] ) );
			$value    = trim( $parts[1] );
			if ( '' !== $value && in_array( $property, self::STYLES, true ) ) {
				$kept[] = $property . ': ' . $value;
			}
		}
		return implode( '; ', $kept );
	}
}
