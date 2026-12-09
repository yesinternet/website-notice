<?php
/**
 * Updates from GitHub Releases.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * The plugin's `Update URI` header points at its GitHub repository, so WordPress (5.8+) asks the
 * `update_plugins_github.com` filter for updates instead of WordPress.org. This class answers
 * from the repository's latest release (its tag is the version, its website-notice.zip asset the
 * package), cached for 12 hours, a failure for one; shows the release notes under "View
 * details"; and makes sure the update lands in the plugin's own folder. The repository is
 * public: no token, and nothing about the site is sent.
 */
final class Updater {

	public const REPOSITORY = 'yesinternet/website-notice';
	public const SLUG       = 'website-notice';
	public const ASSET      = 'website-notice.zip';
	public const TRANSIENT  = 'website_notice_update';

	private const API       = 'https://api.github.com/repos/' . self::REPOSITORY . '/releases/latest';
	private const RELEASES  = 'https://github.com/' . self::REPOSITORY . '/releases/';
	private const DOWNLOADS = self::RELEASES . 'download/';

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_filter( 'update_plugins_github.com', array( self::class, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( self::class, 'info' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( self::class, 'source' ), 10, 4 );
	}

	/**
	 * The latest release, for core to compare with the installed version. Filters
	 * `update_plugins_github.com`.
	 *
	 * @param mixed  $update      What another filter returned (false by default).
	 * @param array  $plugin_data The plugin's headers.
	 * @param string $plugin_file The plugin's basename.
	 * @return mixed The latest release's data (the installed version without one), or $update for
	 *               other plugins.
	 */
	public static function check( mixed $update, array $plugin_data, string $plugin_file ): mixed {
		if ( plugin_basename( WEBSITE_NOTICE_FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = self::release();
		if ( null === $release ) {
			// No usable release (GitHub down, rate-limited, or nothing to install): the installed
			// version, so core lists the plugin as up to date and keeps its auto-update toggle.
			return array(
				'slug'    => self::SLUG,
				'version' => (string) ( $plugin_data['Version'] ?? WEBSITE_NOTICE_VERSION ),
				'url'     => self::RELEASES,
				'package' => '',
			);
		}
		return array(
			'slug'         => self::SLUG,
			'version'      => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires'     => '' !== $release['requires'] ? $release['requires'] : (string) ( $plugin_data['RequiresWP'] ?? '' ),
			'requires_php' => '' !== $release['requires_php'] ? $release['requires_php'] : (string) ( $plugin_data['RequiresPHP'] ?? '' ),
			'tested'       => $release['tested'],
			'icons'        => array(),
			'banners'      => array(),
		);
	}

	/**
	 * The latest usable release, from the cache or GitHub; null without one.
	 *
	 * @return array{version: string, package: string, url: string, notes: string, published: string, requires: string, requires_php: string, tested: string}|null
	 */
	public static function release(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only: core's "Check again" link.
		if ( ! empty( $_GET['force-check'] ) ) {
			delete_site_transient( self::TRANSIENT );
		}
		$cached = get_site_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? null : $cached;
		}
		$release = self::fetch();
		set_site_transient( self::TRANSIENT, $release ?? array( 'version' => '' ), null === $release ? HOUR_IN_SECONDS : 12 * HOUR_IN_SECONDS );
		return $release;
	}

	/**
	 * A release from GitHub's API response, or null when it can't be installed: a draft, a
	 * pre-release, a tag that isn't x.y.z (a leading v allowed), or no website-notice.zip from
	 * this repository.
	 *
	 * @param array<string, mixed> $json The API's release.
	 * @return array{version: string, package: string, url: string, notes: string, published: string, requires: string, requires_php: string, tested: string}|null
	 */
	public static function parse( array $json ): ?array {
		$version = ltrim( (string) ( $json['tag_name'] ?? '' ), 'vV' );
		if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $version ) || ! empty( $json['draft'] ) || ! empty( $json['prerelease'] ) ) {
			return null;
		}
		$package = '';
		foreach ( (array) ( $json['assets'] ?? array() ) as $asset ) {
			if ( is_array( $asset ) && self::ASSET === ( $asset['name'] ?? '' ) ) {
				$package = (string) ( $asset['browser_download_url'] ?? '' );
				break;
			}
		}
		if ( ! str_starts_with( $package, self::DOWNLOADS ) ) {
			return null;
		}
		$url   = (string) ( $json['html_url'] ?? '' );
		$notes = (string) ( $json['body'] ?? '' );
		return array(
			'version'      => $version,
			'package'      => $package,
			'url'          => str_starts_with( $url, self::RELEASES ) ? $url : self::RELEASES,
			'notes'        => $notes,
			'published'    => (string) ( $json['published_at'] ?? '' ),
			'requires'     => self::requirement( $notes, 'Requires at least' ),
			'requires_php' => self::requirement( $notes, 'Requires PHP' ),
			'tested'       => self::requirement( $notes, 'Tested up to' ),
		);
	}

	/**
	 * "View details" for this plugin: the release and its notes. Filters `plugins_api`.
	 *
	 * @param mixed  $result What another filter returned (false by default).
	 * @param string $action The API action.
	 * @param mixed  $args   The request (an object with a slug).
	 * @return mixed
	 */
	public static function info( mixed $result, string $action, mixed $args ): mixed {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || self::SLUG !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		$release = self::release();
		if ( null === $release ) {
			// Not WordPress.org's details for whatever plugin there has the same slug.
			return new WP_Error( 'website_notice_unavailable', __( 'The release details can’t be loaded from GitHub right now. Please try again later.', 'website-notice' ) );
		}
		return (object) array(
			'name'          => 'Website Notice',
			'slug'          => self::SLUG,
			'version'       => $release['version'],
			'author'        => '<a href="https://yesinternet.gr/">YES Internet</a>',
			'homepage'      => 'https://github.com/' . self::REPOSITORY,
			'requires'      => $release['requires'],
			'requires_php'  => $release['requires_php'],
			'tested'        => $release['tested'],
			'last_updated'  => $release['published'],
			'download_link' => $release['package'],
			'sections'      => array( 'changelog' => self::markdown( $release['notes'] ) ),
		);
	}

	/**
	 * Makes the unzipped update's folder the one the plugin is installed in (GitHub's zip may
	 * carry another name; the plugin may be installed under another name). Filters
	 * `upgrader_source_selection`.
	 *
	 * @param mixed  $source        The unzipped folder.
	 * @param string $remote_source The folder it was unzipped into.
	 * @param mixed  $upgrader      The upgrader.
	 * @param array  $hook_extra    What is being upgraded.
	 * @return mixed The folder to install from, or a WP_Error.
	 */
	public static function source( mixed $source, string $remote_source, mixed $upgrader, array $hook_extra = array() ): mixed {
		$ours = plugin_basename( WEBSITE_NOTICE_FILE );
		if ( ! is_string( $source ) || ( $hook_extra['plugin'] ?? '' ) !== $ours ) {
			return $source;
		}
		$wanted = trailingslashit( $remote_source ) . dirname( $ours ) . '/';
		if ( trailingslashit( $source ) === $wanted ) {
			return $source;
		}
		global $wp_filesystem;
		if ( ! $wp_filesystem || ! $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $wanted ), true ) ) {
			return new WP_Error( 'website_notice_folder', __( 'The update could not be moved into the plugin’s folder.', 'website-notice' ) );
		}
		return $wanted;
	}

	/**
	 * Release notes (GitHub Markdown) as safe HTML: headings, lists, paragraphs, bold, code and
	 * links. Headings start at h3 (## → h4) to sit under core's modal title.
	 *
	 * @param string $markdown The notes.
	 */
	public static function markdown( string $markdown ): string {
		$html      = '';
		$list      = false;
		$paragraph = array();
		$flush     = static function () use ( &$html, &$paragraph ): void {
			if ( $paragraph ) {
				$html     .= '<p>' . implode( ' ', $paragraph ) . '</p>';
				$paragraph = array();
			}
		};
		foreach ( (array) preg_split( '/\R/', $markdown ) as $line ) {
			$line = rtrim( (string) $line );
			if ( preg_match( '/^(#{1,6})\s+(.+)$/', $line, $match ) ) {
				$flush();
				if ( $list ) {
					$html .= '</ul>';
					$list  = false;
				}
				$level = min( 6, strlen( $match[1] ) + 2 );
				$html .= "<h{$level}>" . self::inline( $match[2] ) . "</h{$level}>";
				continue;
			}
			if ( preg_match( '/^\s*[-*]\s+(.+)$/', $line, $match ) ) {
				$flush();
				if ( ! $list ) {
					$html .= '<ul>';
					$list  = true;
				}
				$html .= '<li>' . self::inline( $match[1] ) . '</li>';
				continue;
			}
			if ( $list ) {
				$html .= '</ul>';
				$list  = false;
			}
			if ( '' === trim( $line ) ) {
				$flush();
				continue;
			}
			$paragraph[] = self::inline( $line );
		}
		$flush();
		if ( $list ) {
			$html .= '</ul>';
		}
		return wp_kses_post( $html );
	}

	/**
	 * The release from GitHub's API, or null.
	 */
	private static function fetch(): ?array {
		$response = wp_safe_remote_get(
			self::API,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'WebsiteNotice/' . WEBSITE_NOTICE_VERSION,
				),
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}
		$json = json_decode( wp_remote_retrieve_body( $response ), true );
		return is_array( $json ) ? self::parse( $json ) : null;
	}

	/**
	 * A "Label: 1.2" line's version from the release notes, or "".
	 *
	 * @param string $notes The notes.
	 * @param string $label The line's label.
	 */
	private static function requirement( string $notes, string $label ): string {
		return preg_match( '/^' . preg_quote( $label, '/' ) . ':\s*([0-9.]+)\s*$/mi', $notes, $match ) ? $match[1] : '';
	}

	/**
	 * A line's inline Markdown: escaped, then `code`, **bold** and [links](https://…).
	 *
	 * @param string $text One line.
	 */
	private static function inline( string $text ): string {
		$text = esc_html( $text );
		$text = (string) preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
		$text = (string) preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text );
		return (string) preg_replace_callback(
			'/\[([^\]]+)\]\(([^)\s]+)\)/',
			static function ( array $found ): string {
				$url = esc_url( html_entity_decode( $found[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				return '' === $url ? $found[1] : '<a href="' . $url . '">' . $found[1] . '</a>';
			},
			$text
		);
	}
}
