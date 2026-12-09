# Website Notice Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build Website Notice, a theme-agnostic WordPress announcement-bar plugin (messages as posts; one as text, several as an accessible slider) that updates itself from GitHub Releases.

**Architecture:** One dynamic, interactive block (`website-notice/bar`) renders the bar everywhere: automatic placement at `wp_body_open`, the `[website_notice]` shortcode and the `website_notice()` template tag all call `do_blocks()` on it, so the server's directive processing and asset loading are the same in block and classic themes. Small single-purpose classes in `includes/` (one per file, own autoloader, no Composer at runtime). The slider is the Evathlon promo bar's Interactivity API store, renamed; a tiny plain script keeps a height variable and the close button.

**Tech Stack:** PHP 8.1+, WordPress 6.8+ (Interactivity API, script modules, Settings API, classic editor), `@wordpress/scripts` (build, ESLint, Stylelint), `@wordpress/env` (wp-env), PHPUnit 9.6 + WordPress test library, Playwright + `@wordpress/e2e-test-utils-playwright` + `@axe-core/playwright`, GitHub Actions.

**Spec:** `docs/superpowers/specs/2026-12-09-website-notice-design.md`. Reference implementation (read only, never edit): `/home/vaskou/projects/evathlon/wp-content/plugins/evathlon-core/` (`includes/Promos.php`, `includes/Blocks/PromoBar.php`, `src/blocks/promo-bar/`, `includes/Admin/PromoFields.php`, `includes/Admin/PromoEditor.php`, `tests/phpunit/class-promo*-test.php`) and `/home/vaskou/projects/evathlon/wp-content/tests/e2e/promo-bar.spec.ts`.

## Global Constraints

- Plugin root: `/home/vaskou/projects/wordpress.local/wp-content/plugins/website-notice` (git repo, branch `main`). Every path below is relative to it.
- Name "Website Notice"; slug and text domain `website-notice`; PHP namespace `WebsiteNotice`; prefix `website_notice_`; post type `website_notice`; block `website-notice/bar`; CSS classes `website-notice__…`; CSS custom properties `--website-notice-…`.
- Requires at least WordPress 6.8; Requires PHP 8.1 (no syntax newer than 8.1; PHPCompatibility `testVersion 8.1-`).
- WordPress Coding Standards, long `array()` syntax, tabs; one class per file in `includes/`, file named after the class (`WebsiteNotice\Admin\Fields` → `includes/Admin/Fields.php`); no Composer at runtime.
- Every user-facing string in English through `__()`/`esc_html__()`… with text domain `website-notice`.
- Output HTML of a message: only `a` (href, target, rel), `strong`, `em`, `b`, `i`, `span` (style limited to `color`, `background-color`, `text-decoration`); one line.
- WCAG 2.2 AA: targets ≥ 24 × 24 CSS px, visible focus, labels, reduced motion; no layout shift.
- Update source: public GitHub repo `yesinternet/website-notice`, release asset `website-notice.zip`; no token; no site details sent to GitHub.
- Not on WordPress.org for now; keep code to its guidelines (only the updater and `Update URI` header deviate).
- Commits end with the line `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Commands: PHP tests run inside wp-env (`npm run test:php`), so `npm run env:start` must be running (Docker). PHP tests need `build/` (`npm run build`) because the block registers from `build/bar/block.json`.

## Review Focus

1. **Classic themes' global button and link styles** (Twenty Twenty-One styles `button` and focused links with high-specificity selectors): the bar's buttons must stay transparent and ≥ 24 px, and a focused link's text must stay readable (no theme background painted under it). Pinned in Task 7 (`single.spec.ts` "focused link stays readable", `slider.spec.ts` "targets").
2. **Odd settings input** (a non-array, unknown keys, a partial update from the REST API, an unchecked checkbox): previous values are kept, unknown keys dropped, a partial update changes only what it names. Pinned in Task 3.
3. **GitHub unavailable or rate-limited** (HTTP 403, timeout, a pre-release or a `v1.2.0-beta` tag): no error on the Plugins screen, no update offered, and GitHub not asked again for an hour. Pinned in Task 11.
4. **Site time zone set as a UTC offset** (`gmt_offset` without `timezone_string`): "today" is still the site's date. Pinned in Task 4.
5. **Plugin installed in a folder not named `website-notice`** (e.g. GitHub's "Download ZIP" gives `website-notice-main/`): an update must land in the folder the plugin is installed in, or WordPress would deactivate it. Pinned in Task 11 (`source()` renames to the installed folder, not a fixed name).

## Where the plan refines the spec

Each was found while checking core's code during planning; the spec's intent is unchanged.

- **Front-end assets are enqueued by `Block::render()`**, not by `block.json`: core enqueues a block's `style`, `viewScript` and `viewScriptModule` on every render, even an empty one. `Placement::enqueue()` also puts the style in `<head>` when a message shows, so a classic theme's bar (printed after `<head>`) is never unstyled.
- **The update lands in the folder the plugin is installed in** (`dirname( plugin_basename() )`), not always `website-notice/` (Review Focus 5).
- **Core compares versions itself** for `Update URI` plugins (`wp-includes/update.php`): `Updater::check()` returns the latest release and core files it under "update" or "up to date".
- **`--website-notice-height` is unset when there is no bar** (no script is loaded then); it is `0px` once a visitor closes the bar. The README tells themes to use `var(--website-notice-height, 0px)`.
- **The version script is `npm run set-version -- x.y.z`** (`npm run version` would clash with npm's own `version` lifecycle script).
- **Uninstall logic lives in `includes/Uninstall.php`** (testable); `uninstall.php` only calls it. **The zip's contents come from `package.json` `files`** (used by `wp-scripts plugin-zip`) instead of `.distignore`.
- **`Settings` is also in the REST API** (administrators only), which the browser tests use to change settings.

## File map

```
website-notice.php            Headers (incl. Update URI), constants, autoloader, functions.php, Plugin::init
functions.php                 Template tag website_notice()
uninstall.php                 Calls Uninstall::run()
includes/Plugin.php           Wires every class's init() and loads the text domain
includes/PostType.php         website_notice post type, its meta, title placeholder, updated messages
includes/Settings.php         website_notice_settings option: defaults, validation, sanitising, REST schema, contrast, CSS
includes/Messages.php         Which messages show today; HTML cleaning; dismiss key
includes/Icons.php            Inline SVGs
includes/Block.php            Registers website-notice/bar; render for 0 / 1 / several; print once; asset enqueueing
includes/Placement.php        wp_body_open, shortcode, head enqueue, dismiss head script
includes/Admin/Fields.php     "Message settings" box, save, list columns
includes/Admin/Editor.php     Classic editor for the type, help line
includes/Admin/SettingsPage.php  Website Notice → Settings page
includes/Updater.php          Updates from GitHub Releases
includes/Uninstall.php        Cleanup logic (testable)
src/bar/block.json  index.js  style.css  view.js  bar.js
tests/phpunit/bootstrap.php + class-*-test.php
tests/e2e/global-setup.ts  utils.ts  *.spec.ts
tests/js/release.test.mjs
bin/set-version.mjs  bin/release.mjs
languages/website-notice.pot  website-notice-el.po/.mo  website-notice-el-*.json
.wp-env.json composer.json package.json phpcs.xml.dist phpunit.xml.dist playwright.config.ts
.gitignore .editorconfig .github/workflows/ci.yml .github/workflows/release.yml
readme.txt README.md CHANGELOG.md
```

---

### Task 1: Scaffold, tooling and the plugin's bootstrap

**Files:**
- Create: `.gitignore`, `.editorconfig`, `composer.json`, `package.json`, `phpcs.xml.dist`, `phpunit.xml.dist`, `.wp-env.json`, `website-notice.php`, `includes/Plugin.php`, `tests/phpunit/bootstrap.php`
- Test: `tests/phpunit/class-plugin-test.php`

**Interfaces:**
- Produces: constants `WEBSITE_NOTICE_VERSION` (`'0.1.0'`), `WEBSITE_NOTICE_FILE`, `WEBSITE_NOTICE_DIR` (trailing slash); `WebsiteNotice\Plugin::init(): void` (hooked on `plugins_loaded`) and `Plugin::load_textdomain(): void` (on `init`). Later tasks add one `X::init();` line each to `Plugin::init()`.

- [ ] **Step 1: Write the tooling files**

`.gitignore`:

```
/node_modules/
/vendor/
/build/
/website-notice.zip
/test-results/
/playwright-report/
/artifacts/
/.cache/
```

`.editorconfig`:

```
root = true

[*]
charset = utf-8
end_of_line = lf
insert_final_newline = true
trim_trailing_whitespace = true
indent_style = tab

[*.{yml,yaml}]
indent_style = space
indent_size = 2

[*.md]
trim_trailing_whitespace = false
```

`composer.json`:

```json
{
	"name": "yesinternet/website-notice",
	"description": "Development tools for the Website Notice plugin. Nothing here ships.",
	"type": "wordpress-plugin",
	"license": "GPL-2.0-or-later",
	"require-dev": {
		"phpcompatibility/phpcompatibility-wp": "^2.1.8",
		"phpunit/phpunit": "^9.6",
		"wp-coding-standards/wpcs": "^3.4",
		"yoast/phpunit-polyfills": "^4.0"
	},
	"config": {
		"platform": {
			"php": "8.1"
		},
		"allow-plugins": {
			"dealerdirect/phpcodesniffer-composer-installer": true
		}
	},
	"scripts": {
		"lint": "phpcs",
		"fix": "phpcbf"
	}
}
```

`package.json`:

```json
{
	"name": "website-notice",
	"version": "0.1.0",
	"private": true,
	"description": "An accessible announcement bar above the site's header, for any WordPress theme.",
	"license": "GPL-2.0-or-later",
	"scripts": {
		"build": "wp-scripts build --experimental-modules",
		"start": "wp-scripts start --experimental-modules",
		"env:start": "wp-env start",
		"env:stop": "wp-env stop",
		"lint:php": "composer run lint",
		"lint:js": "wp-scripts lint-js src tests bin playwright.config.ts",
		"lint:css": "wp-scripts lint-style \"src/**/*.css\"",
		"lint": "npm run lint:php && npm run lint:js && npm run lint:css",
		"test:php": "wp-env run tests-cli --env-cwd=wp-content/plugins/website-notice vendor/bin/phpunit",
		"test:e2e": "playwright test",
		"test:js": "node --test tests/js/",
		"make-pot": "wp-env run cli --env-cwd=wp-content/plugins/website-notice wp i18n make-pot . languages/website-notice.pot --exclude=node_modules,vendor,tests,src,bin,artifacts",
		"plugin-zip": "wp-scripts plugin-zip",
		"set-version": "node bin/set-version.mjs"
	},
	"devDependencies": {
		"@axe-core/playwright": "4.13.0",
		"@playwright/test": "1.63.0",
		"@wordpress/block-editor": "20.2.0",
		"@wordpress/blocks": "17.3.0",
		"@wordpress/components": "45.1.0",
		"@wordpress/e2e-test-utils-playwright": "2.1.0",
		"@wordpress/env": "12.3.0",
		"@wordpress/i18n": "7.3.0",
		"@wordpress/interactivity": "6.56.0",
		"@wordpress/scripts": "36.0.0",
		"@wordpress/server-side-render": "7.3.0",
		"typescript": "6.0.3"
	}
}
```

(The `@wordpress/*` packages used by `src/` are externals at build time; they are installed only so ESLint can resolve the imports.)

`phpcs.xml.dist`:

```xml
<?xml version="1.0"?>
<ruleset name="Website Notice">
	<description>WordPress Coding Standards for Website Notice.</description>

	<file>.</file>
	<exclude-pattern>/vendor/*</exclude-pattern>
	<exclude-pattern>/node_modules/*</exclude-pattern>
	<exclude-pattern>/build/*</exclude-pattern>
	<exclude-pattern>/artifacts/*</exclude-pattern>

	<arg name="extensions" value="php"/>
	<arg name="colors"/>
	<arg value="sp"/>

	<config name="testVersion" value="8.1-"/>
	<config name="minimum_wp_version" value="6.8"/>

	<rule ref="WordPress"/>
	<rule ref="PHPCompatibilityWP"/>

	<rule ref="WordPress.WP.I18n">
		<properties>
			<property name="text_domain" type="array">
				<element value="website-notice"/>
			</property>
		</properties>
	</rule>

	<rule ref="WordPress.NamingConventions.PrefixAllGlobals">
		<properties>
			<property name="prefixes" type="array">
				<element value="website_notice"/>
				<element value="WebsiteNotice"/>
			</property>
		</properties>
	</rule>

	<!-- Classes are named after their file (includes/Admin/Fields.php), not class-*.php. -->
	<rule ref="WordPress.Files.FileName">
		<exclude-pattern>/includes/*</exclude-pattern>
	</rule>
</ruleset>
```

`phpunit.xml.dist`:

```xml
<?xml version="1.0"?>
<phpunit
	bootstrap="tests/phpunit/bootstrap.php"
	colors="true"
	beStrictAboutTestsThatDoNotTestAnything="true"
	convertDeprecationsToExceptions="true"
>
	<testsuites>
		<testsuite name="website-notice">
			<directory prefix="class-" suffix="-test.php">tests/phpunit</directory>
		</testsuite>
	</testsuites>
</phpunit>
```

`.wp-env.json` (Twenty Twenty-Five ships with core; Twenty Twenty-One is downloaded):

```json
{
	"core": null,
	"phpVersion": "8.1",
	"plugins": [ "." ],
	"themes": [ "https://downloads.wordpress.org/theme/twentytwentyone.zip" ],
	"config": {
		"WP_DEBUG": true,
		"SCRIPT_DEBUG": false
	}
}
```

`tests/phpunit/bootstrap.php`:

```php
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
```

- [ ] **Step 2: Install the tools and start wp-env**

Run:

```bash
composer install
npm install
npx playwright install chromium
npm run env:start
```

Expected: wp-env prints `WordPress development site started at http://localhost:8888` and `WordPress test site started at http://localhost:8889`. (Docker must be running.)

- [ ] **Step 3: Write the failing test**

`tests/phpunit/class-plugin-test.php`:

```php
<?php
/**
 * The plugin's file, constants and loading.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Plugin;
use WP_UnitTestCase;

/**
 * Plugin headers and bootstrap.
 */
final class Plugin_Test extends WP_UnitTestCase {

	/**
	 * The constants every class uses.
	 */
	public function test_constants(): void {
		$this->assertSame( '0.1.0', WEBSITE_NOTICE_VERSION );
		$this->assertFileExists( WEBSITE_NOTICE_FILE );
		$this->assertStringEndsWith( '/', WEBSITE_NOTICE_DIR );
	}

	/**
	 * The headers WordPress reads: requirements, text domain and the update source.
	 */
	public function test_headers(): void {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$data = get_plugin_data( WEBSITE_NOTICE_FILE, false, false );

		$this->assertSame( 'Website Notice', $data['Name'] );
		$this->assertSame( '0.1.0', $data['Version'] );
		$this->assertSame( '6.8', $data['RequiresWP'] );
		$this->assertSame( '8.1', $data['RequiresPHP'] );
		$this->assertSame( 'website-notice', $data['TextDomain'] );
		$this->assertSame( '/languages', $data['DomainPath'] );
		$this->assertSame( 'https://github.com/yesinternet/website-notice', $data['UpdateURI'] );
	}

	/**
	 * The plugin starts on plugins_loaded and loads its translations on init.
	 */
	public function test_hooks(): void {
		$this->assertSame( 10, has_action( 'plugins_loaded', array( Plugin::class, 'init' ) ) );
		$this->assertSame( 10, has_action( 'init', array( Plugin::class, 'load_textdomain' ) ) );
	}
}
```

- [ ] **Step 4: Run it to make sure it fails**

Run: `npm run test:php`
Expected: FAIL. PHP warns that `website-notice.php` can't be opened (the bootstrap requires it), so the run stops with an error.

- [ ] **Step 5: Write the plugin file and `Plugin`**

`website-notice.php`:

```php
<?php
/**
 * Plugin Name:       Website Notice
 * Plugin URI:        https://github.com/yesinternet/website-notice
 * Description:       An accessible announcement bar above the site's header, for any theme: one message as text, several as a slider.
 * Version:           0.1.0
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

define( 'WEBSITE_NOTICE_VERSION', '0.1.0' );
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

add_action( 'plugins_loaded', array( Plugin::class, 'init' ) );
```

`includes/Plugin.php`:

```php
<?php
/**
 * Starts every part of the plugin.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

/**
 * Wires each class's hooks. Runs on `plugins_loaded`.
 */
final class Plugin {

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'load_textdomain' ) );
	}

	/**
	 * The plugin's own translations in languages/ (it isn't on WordPress.org, so there are no
	 * language packs). Runs on `init`.
	 */
	public static function load_textdomain(): void {
		load_plugin_textdomain( 'website-notice', false, dirname( plugin_basename( WEBSITE_NOTICE_FILE ) ) . '/languages' );
	}
}
```

- [ ] **Step 6: Run the tests and the linter**

Run: `npm run test:php`
Expected: PASS (3 tests).

Run: `npm run lint:php`
Expected: no errors.

- [ ] **Step 7: Commit**

```bash
git add .gitignore .editorconfig composer.json composer.lock package.json package-lock.json phpcs.xml.dist phpunit.xml.dist .wp-env.json website-notice.php includes/Plugin.php tests/phpunit/bootstrap.php tests/phpunit/class-plugin-test.php
git commit -m "Scaffold the plugin, tooling and test environment

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 2: The `website_notice` post type and its meta

**Files:**
- Create: `includes/PostType.php`
- Modify: `includes/Plugin.php` (add `PostType::init();` as the first line of `init()`)
- Test: `tests/phpunit/class-post-type-test.php`

**Interfaces:**
- Produces: `WebsiteNotice\PostType` with constants `NAME = 'website_notice'`, `ACTIVE = 'website_notice_active'`, `START = 'website_notice_start'`, `END = 'website_notice_end'`; `PostType::init(): void`, `PostType::register(): void` (on `init`), `PostType::sanitize_date( mixed $value ): string` (`'Y-m-d'` or `''`), `PostType::title_placeholder( string $placeholder, \WP_Post $post ): string`, `PostType::updated_messages( array $messages ): array`.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-post-type-test.php`:

```php
<?php
/**
 * The message post type and its fields (PostType).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\PostType;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Registration, meta, sanitising and labels.
 */
final class Post_Type_Test extends WP_UnitTestCase {

	/**
	 * Private (no front-end page), in the admin and the REST API, with an order field.
	 */
	public function test_registered_private_with_admin_and_rest(): void {
		$type = get_post_type_object( PostType::NAME );

		$this->assertNotNull( $type );
		$this->assertFalse( $type->public );
		$this->assertFalse( $type->publicly_queryable );
		$this->assertTrue( $type->exclude_from_search );
		$this->assertTrue( $type->show_ui );
		$this->assertTrue( $type->show_in_rest );
		$this->assertSame( PostType::NAME, $type->rest_base );
		$this->assertFalse( $type->has_archive );
		$this->assertFalse( $type->rewrite );
		$this->assertFalse( $type->query_var );
		$this->assertSame( 'dashicons-megaphone', $type->menu_icon );
		$this->assertSame( 'Website Notice', $type->labels->menu_name );
		foreach ( array( 'title', 'editor', 'page-attributes', 'custom-fields' ) as $feature ) {
			$this->assertTrue( post_type_supports( PostType::NAME, $feature ), $feature );
		}
	}

	/**
	 * The three fields, in the REST API.
	 */
	public function test_meta_registered_in_rest(): void {
		$keys = get_registered_meta_keys( 'post', PostType::NAME );

		$this->assertSame( 'boolean', $keys[ PostType::ACTIVE ]['type'] );
		$this->assertSame( 'string', $keys[ PostType::START ]['type'] );
		$this->assertSame( 'string', $keys[ PostType::END ]['type'] );
		foreach ( array( PostType::ACTIVE, PostType::START, PostType::END ) as $key ) {
			$this->assertTrue( (bool) $keys[ $key ]['show_in_rest'], $key );
			$this->assertTrue( $keys[ $key ]['single'], $key );
		}
	}

	/**
	 * Dates are stored as YYYY-MM-DD or not at all.
	 */
	public function test_dates_are_sanitised(): void {
		$this->assertSame( '2026-10-01', PostType::sanitize_date( '2026-10-01' ) );
		$this->assertSame( '2026-10-01', PostType::sanitize_date( ' 2026-10-01 ' ) );
		$this->assertSame( '', PostType::sanitize_date( '2026-02-30' ) );
		$this->assertSame( '', PostType::sanitize_date( 'tomorrow' ) );
		$this->assertSame( '', PostType::sanitize_date( '1/10/2026' ) );
		$this->assertSame( '', PostType::sanitize_date( array( '2026-10-01' ) ) );

		$id = self::factory()->post->create( array( 'post_type' => PostType::NAME ) );
		update_post_meta( $id, PostType::START, '2026-13-01' );
		$this->assertSame( '', get_post_meta( $id, PostType::START, true ) );
	}

	/**
	 * An editor saves the fields through the REST API; a subscriber can't.
	 */
	public function test_rest_saves_meta_for_editors_only(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$request = new WP_REST_Request( 'POST', '/wp/v2/' . PostType::NAME );
		$request->set_body_params(
			array(
				'title'   => 'Sale',
				'content' => 'Sale today',
				'status'  => 'publish',
				'meta'    => array(
					PostType::ACTIVE => true,
					PostType::START  => '2026-10-01',
				),
			)
		);
		$response = rest_do_request( $request );

		$this->assertSame( 201, $response->get_status() );
		$id = $response->get_data()['id'];
		$this->assertTrue( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );
		$this->assertSame( '2026-10-01', get_post_meta( $id, PostType::START, true ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( 403, rest_do_request( $request )->get_status() );
	}

	/**
	 * The title is only a name for the admin list.
	 */
	public function test_title_placeholder(): void {
		$message = get_post( self::factory()->post->create( array( 'post_type' => PostType::NAME ) ) );
		$post    = get_post( self::factory()->post->create() );

		$this->assertSame( 'Name (only in this list)', apply_filters( 'enter_title_here', 'Add title', $message ) );
		$this->assertSame( 'Add title', apply_filters( 'enter_title_here', 'Add title', $post ) );
	}

	/**
	 * The edit screen's notices speak of messages and link to no front-end page.
	 */
	public function test_updated_messages(): void {
		$messages = apply_filters( 'post_updated_messages', array() );

		$this->assertSame( 'Message updated.', $messages[ PostType::NAME ][1] );
		$this->assertSame( 'Message published.', $messages[ PostType::NAME ][6] );
		foreach ( $messages[ PostType::NAME ] as $text ) {
			$this->assertStringNotContainsString( '<a ', (string) $text );
		}
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Post_Type_Test`
Expected: FAIL with `Class "WebsiteNotice\PostType" not found`.

- [ ] **Step 3: Write `PostType`**

`includes/PostType.php`:

```php
<?php
/**
 * The message post type and its fields.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

use DateTimeImmutable;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Messages are posts of a private type: no front-end page, but in the admin and the REST API.
 * The title is only a name for the admin list; the message is the content. Their fields:
 * "Active" and optional start and end dates.
 */
final class PostType {

	public const NAME   = 'website_notice';
	public const ACTIVE = 'website_notice_active';
	public const START  = 'website_notice_start';
	public const END    = 'website_notice_end';

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_filter( 'enter_title_here', array( self::class, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( self::class, 'updated_messages' ) );
	}

	/**
	 * Registers the type and its fields. Runs on `init`.
	 */
	public static function register(): void {
		register_post_type(
			self::NAME,
			array(
				'labels'              => self::labels(),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_admin_bar'   => false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => true,
				'rest_base'           => self::NAME,
				'menu_icon'           => 'dashicons-megaphone',
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'hierarchical'        => false,
				// custom-fields: the REST API shows registered meta only with it.
				'supports'            => array( 'title', 'editor', 'page-attributes', 'custom-fields' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'delete_with_user'    => false,
			)
		);

		$auth = static fn ( $allowed, $meta_key, $post_id ): bool => current_user_can( 'edit_post', (int) $post_id );
		register_post_meta(
			self::NAME,
			self::ACTIVE,
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => $auth,
			)
		);
		foreach ( array( self::START, self::END ) as $key ) {
			register_post_meta(
				self::NAME,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => array( self::class, 'sanitize_date' ),
					'auth_callback'     => $auth,
				)
			);
		}
	}

	/**
	 * A date as YYYY-MM-DD, or "" when it isn't a real one.
	 *
	 * @param mixed $value The submitted value.
	 */
	public static function sanitize_date( mixed $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
		return $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
	}

	/**
	 * "Name (only in this list)" in a message's title field. Filters `enter_title_here`.
	 *
	 * @param string  $placeholder The placeholder.
	 * @param WP_Post $post        The post being edited.
	 */
	public static function title_placeholder( string $placeholder, WP_Post $post ): string {
		return self::NAME === $post->post_type ? __( 'Name (only in this list)', 'website-notice' ) : $placeholder;
	}

	/**
	 * The edit screen's notices, without links to a page messages don't have. Filters
	 * `post_updated_messages`.
	 *
	 * @param array<string, array<int, string|false>> $messages Post type => notices by number.
	 * @return array<string, array<int, string|false>>
	 */
	public static function updated_messages( array $messages ): array {
		$messages[ self::NAME ] = array(
			0  => '',
			1  => __( 'Message updated.', 'website-notice' ),
			2  => __( 'Message updated.', 'website-notice' ),
			3  => __( 'Message updated.', 'website-notice' ),
			4  => __( 'Message updated.', 'website-notice' ),
			5  => false,
			6  => __( 'Message published.', 'website-notice' ),
			7  => __( 'Message saved.', 'website-notice' ),
			8  => __( 'Message submitted.', 'website-notice' ),
			9  => __( 'Message scheduled.', 'website-notice' ),
			10 => __( 'Message draft updated.', 'website-notice' ),
		);
		return $messages;
	}

	/**
	 * The type's labels. The menu says "Website Notice"; its items are messages.
	 *
	 * @return array<string, string>
	 */
	private static function labels(): array {
		return array(
			'name'                  => __( 'Messages', 'website-notice' ),
			'singular_name'         => __( 'Message', 'website-notice' ),
			'menu_name'             => __( 'Website Notice', 'website-notice' ),
			'all_items'             => __( 'Messages', 'website-notice' ),
			'add_new'               => __( 'Add New Message', 'website-notice' ),
			'add_new_item'          => __( 'Add New Message', 'website-notice' ),
			'edit_item'             => __( 'Edit Message', 'website-notice' ),
			'new_item'              => __( 'New Message', 'website-notice' ),
			'view_item'             => __( 'View Message', 'website-notice' ),
			'search_items'          => __( 'Search Messages', 'website-notice' ),
			'not_found'             => __( 'No messages found.', 'website-notice' ),
			'not_found_in_trash'    => __( 'No messages found in Trash.', 'website-notice' ),
			'item_published'        => __( 'Message published.', 'website-notice' ),
			'item_updated'          => __( 'Message updated.', 'website-notice' ),
			'item_scheduled'        => __( 'Message scheduled.', 'website-notice' ),
			'item_reverted_to_draft' => __( 'Message reverted to draft.', 'website-notice' ),
		);
	}
}
```

Modify `includes/Plugin.php` `init()`:

```php
	public static function init(): void {
		PostType::init();
		add_action( 'init', array( self::class, 'load_textdomain' ) );
	}
```

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php` (run `composer run fix` first if PHPCS only reports alignment of the `labels` array).
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Commit**

```bash
git add includes/PostType.php includes/Plugin.php tests/phpunit/class-post-type-test.php
git commit -m "Add the website_notice post type and its fields

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 3: Settings (one option, sanitising, REST, contrast, CSS)

**Files:**
- Create: `includes/Settings.php`
- Modify: `includes/Plugin.php` (add `Settings::init();` after `PostType::init();`)
- Test: `tests/phpunit/class-settings-test.php`

**Interfaces:**
- Produces: `WebsiteNotice\Settings` with constants `OPTION = 'website_notice_settings'`, `GROUP = 'website_notice'`, `SECONDS_MIN = 3`, `SECONDS_MAX = 60`, `SIZES = array( 'small' => '0.875em', 'normal' => '1em', 'large' => '1.125em' )`; methods `init(): void`, `register(): void` (on `init`), `defaults(): array`, `all(): array` (validated values, defaults filled in), `get( string $key ): mixed`, `validate( string $key, mixed $value ): mixed` (`null` when invalid), `sanitize( mixed $input ): array` (the `register_setting` callback), `labels(): array` (key → field label), `contrast_ratio( string $foreground, string $background ): float`, `css(): string`.
- Keys and defaults: `seconds` 4 (int), `placement` `'auto'`, `background` `'#1e1e1e'`, `color` `'#ffffff'`, `align` `'center'`, `size` `'normal'`, `dismissible` false, `delete_on_uninstall` false.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-settings-test.php`:

```php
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
	 * add_settings_error() and get_settings_errors() live in the admin's includes.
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
		$GLOBALS['wp_settings_errors'] = array();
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
				'size'                => 'normal',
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
		$this->assertSame( 'large', Settings::validate( 'size', 'large' ) );
		$this->assertNull( Settings::validate( 'size', 'huge' ) );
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
		$GLOBALS['wp_settings_errors'] = array();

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
			':where(.wp-block-website-notice-bar){--website-notice-bg:#1e1e1e;--website-notice-color:#ffffff;--website-notice-font-size:1em;--website-notice-align:center}',
			Settings::css()
		);
		update_option(
			Settings::OPTION,
			array(
				'size'  => 'large',
				'align' => 'start',
			)
		);
		$this->assertStringContainsString( '--website-notice-font-size:1.125em', Settings::css() );
		$this->assertStringContainsString( '--website-notice-align:start', Settings::css() );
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
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Settings_Test`
Expected: FAIL with `Class "WebsiteNotice\Settings" not found`.

- [ ] **Step 3: Write `Settings`**

`includes/Settings.php`:

```php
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
```

Modify `includes/Plugin.php` `init()` to call `PostType::init();` then `Settings::init();`.

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php`
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Commit**

```bash
git add includes/Settings.php includes/Plugin.php tests/phpunit/class-settings-test.php
git commit -m "Add the settings option with validation, REST schema and contrast check

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 4: Which messages show today (`Messages`)

**Files:**
- Create: `includes/Messages.php`
- Test: `tests/phpunit/class-messages-test.php`

**Interfaces:**
- Consumes: `PostType::NAME`, `PostType::ACTIVE`, `PostType::START`, `PostType::END`.
- Produces: `WebsiteNotice\Messages` with `LIMIT = 20`; `active( ?\DateTimeImmutable $now = null ): \WP_Post[]`; `shows( \WP_Post $post, ?\DateTimeImmutable $now = null ): bool`; `html( \WP_Post $post ): string`; `text( \WP_Post $post ): string`; `key( \WP_Post[] $posts ): string` (12 hex characters).

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-messages-test.php` (ported from Evathlon's `class-promos-test.php` and the cleaning cases of `class-promo-bar-test.php`, without Polylang):

```php
<?php
/**
 * Which messages show today, and their HTML (Messages).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use DateTimeImmutable;
use DateTimeZone;
use WebsiteNotice\Messages;
use WebsiteNotice\PostType;
use WP_Post;
use WP_UnitTestCase;

/**
 * Status, switch, dates in the site's time zone, order, limit, cleaning, key.
 */
final class Messages_Test extends WP_UnitTestCase {

	/**
	 * A site in Athens (UTC+3 in October).
	 */
	public function set_up(): void {
		parent::set_up();
		update_option( 'timezone_string', 'Europe/Athens' );
	}

	/**
	 * Only messages that are published and switched on.
	 */
	public function test_only_published_messages_switched_on(): void {
		$this->message( 'On' );
		$this->message( 'Off', array( PostType::ACTIVE => false ) );
		$this->message( 'Draft', array(), array( 'post_status' => 'draft' ) );

		$this->assertSame( array( 'On' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * Dates are optional, and both are included.
	 */
	public function test_dates_are_optional_and_included(): void {
		$this->message( 'No dates' );
		$this->message( 'Starts today', array( PostType::START => '2026-10-15' ) );
		$this->message( 'Ends today', array( PostType::END => '2026-10-15' ) );
		$this->message(
			'Within',
			array(
				PostType::START => '2026-10-01',
				PostType::END   => '2026-10-31',
			)
		);
		$this->message( 'Starts tomorrow', array( PostType::START => '2026-10-16' ) );
		$this->message( 'Ended yesterday', array( PostType::END => '2026-10-14' ) );
		$this->message(
			'End before start',
			array(
				PostType::START => '2026-10-20',
				PostType::END   => '2026-10-10',
			)
		);

		$this->assertEqualsCanonicalizing( array( 'No dates', 'Starts today', 'Ends today', 'Within' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * "Today" is the site's date: 22:30 UTC on 15 October is already the 16th in Athens.
	 */
	public function test_today_is_the_sites_date(): void {
		$this->message( 'Ends on the 15th', array( PostType::END => '2026-10-15' ) );

		$this->assertSame( array(), Messages::active( new DateTimeImmutable( '2026-10-15 22:30:00', new DateTimeZone( 'UTC' ) ) ) );
	}

	/**
	 * Review Focus 4: a time zone set as a UTC offset works the same.
	 */
	public function test_today_with_a_utc_offset(): void {
		update_option( 'timezone_string', '' );
		update_option( 'gmt_offset', 3 );
		$this->message( 'Ends on the 15th', array( PostType::END => '2026-10-15' ) );

		$this->assertSame( array(), Messages::active( new DateTimeImmutable( '2026-10-15 22:30:00', new DateTimeZone( 'UTC' ) ) ) );
		$this->assertCount( 1, Messages::active( new DateTimeImmutable( '2026-10-15 20:30:00', new DateTimeZone( 'UTC' ) ) ) );
	}

	/**
	 * By the order field, then newest first.
	 */
	public function test_by_the_order_field_then_newest_first(): void {
		$this->message( 'Second', array(), array( 'menu_order' => 2 ) );
		$this->message( 'First', array(), array( 'menu_order' => 1 ) );
		$this->message(
			'Third, older',
			array(),
			array(
				'menu_order' => 3,
				'post_date'  => '2026-01-01 10:00:00',
			)
		);
		$this->message(
			'Third, newer',
			array(),
			array(
				'menu_order' => 3,
				'post_date'  => '2026-02-01 10:00:00',
			)
		);

		$this->assertSame( array( 'First', 'Second', 'Third, newer', 'Third, older' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * At most twenty.
	 */
	public function test_at_most_twenty(): void {
		for ( $i = 0; $i < 21; $i++ ) {
			$this->message( "Message $i" );
		}

		$this->assertCount( Messages::LIMIT, Messages::active( $this->now() ) );
	}

	/**
	 * A message without text doesn't show; the text, not the name, is the message.
	 */
	public function test_a_message_without_text_doesnt_show(): void {
		$this->message( 'Text' );
		$this->message( 'Empty', array(), array( 'post_content' => '' ) );
		$this->message( 'Only tags', array(), array( 'post_content' => '<p> <br> </p><img src="x.png" alt="">' ) );
		$this->message( 'Only a space', array(), array( 'post_content' => '<p>&nbsp;</p>' ) );

		$this->assertSame( array( 'Text' ), $this->titles( Messages::active( $this->now() ) ) );
	}

	/**
	 * shows() answers for one message, for the admin list.
	 */
	public function test_shows(): void {
		$on  = get_post( $this->message( 'On' ) );
		$off = get_post( $this->message( 'Off', array( PostType::ACTIVE => false ) ) );

		$this->assertTrue( Messages::shows( $on, $this->now() ) );
		$this->assertFalse( Messages::shows( $off, $this->now() ) );
	}

	/**
	 * The message as inline HTML and as plain text.
	 */
	public function test_the_message_as_html_and_text(): void {
		$post = get_post( $this->message( 'Name', array(), array( 'post_content' => "<p>Sale &amp; <strong>more</strong>:</p>\n<p><a href=\"/contact/\">call</a> or <a href=\"/en/\">read</a></p>" ) ) );

		$this->assertSame( 'Sale &amp; <strong>more</strong>: <a href="/contact/">call</a> or <a href="/en/">read</a>', Messages::html( $post ) );
		$this->assertSame( 'Sale & more: call or read', Messages::text( $post ) );
	}

	/**
	 * Cleaning: only bold, italic, links on safe addresses and coloured spans survive; script and
	 * style go with their code.
	 */
	public function test_html_is_cleaned(): void {
		kses_remove_filters();
		$post = get_post(
			$this->message(
				'Name',
				array(),
				array( 'post_content' => '<h2>Sale</h2> &amp; <strong>more</strong><script>alert(1)</script><style>p{}</style> <img src=x onerror=alert(2)><em>today</em> <a href="javascript:alert(3)" onclick="alert(4)">now</a> <a href="https://example.com/" target="_blank" rel="noopener">site</a> <ul><li>list</li></ul>' )
			)
		);
		$html = Messages::html( $post );

		$this->assertStringContainsString( 'Sale &amp; <strong>more</strong> <em>today</em>', $html );
		$this->assertStringContainsString( '<a href="https://example.com/" target="_blank" rel="noopener">site</a>', $html );
		$this->assertStringContainsString( 'list', $html );
		foreach ( array( '<h2', '<script', 'alert(1)', 'p{}', '<img', 'onerror', 'javascript:', 'onclick', '<ul', '<li' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $html, $gone );
		}
	}

	/**
	 * Spans keep only their colour, background colour and underline.
	 */
	public function test_span_styles_are_limited(): void {
		$post = get_post( $this->message( 'Name', array(), array( 'post_content' => '<span style="color: #ff0000; font-size: 40px; text-decoration: underline;">red</span> <span style="font-size: 40px">big</span> <span style="background-color: #00ff00" class="x">green</span>' ) ) );

		$this->assertSame( '<span style="color: #ff0000; text-decoration: underline">red</span> <span>big</span> <span style="background-color: #00ff00">green</span>', Messages::html( $post ) );
	}

	/**
	 * Paragraphs and line breaks become spaces: the bar is one line.
	 */
	public function test_message_is_one_line(): void {
		$post = get_post( $this->message( 'Name', array(), array( 'post_content' => "<p>Line one</p>\n\n<p>Line<br>two</p>\nthree" ) ) );

		$this->assertSame( 'Line one Line two three', Messages::html( $post ) );
	}

	/**
	 * The dismiss key changes when the set of messages, or one of them, changes.
	 */
	public function test_key(): void {
		$first  = get_post( $this->message( 'First' ) );
		$second = get_post( $this->message( 'Second' ) );
		$key    = Messages::key( array( $first, $second ) );

		$this->assertMatchesRegularExpression( '/^[0-9a-f]{12}$/', $key );
		$this->assertSame( $key, Messages::key( array( $first, $second ) ) );
		$this->assertNotSame( $key, Messages::key( array( $first ) ) );
		$first->post_modified_gmt = '2030-01-01 00:00:00';
		$this->assertNotSame( $key, Messages::key( array( $first, $second ) ) );
	}

	/**
	 * Noon on 15 October 2026 in Athens.
	 */
	private function now(): DateTimeImmutable {
		return new DateTimeImmutable( '2026-10-15 12:00:00', new DateTimeZone( 'Europe/Athens' ) );
	}

	/**
	 * A published message, switched on unless $meta says otherwise; its text is its name unless
	 * $fields says otherwise.
	 *
	 * @param string $title  The message's name.
	 * @param array  $meta   Field => value.
	 * @param array  $fields More post fields.
	 * @return int Its ID.
	 */
	private function message( string $title, array $meta = array(), array $fields = array() ): int {
		return self::factory()->post->create(
			$fields + array(
				'post_type'    => PostType::NAME,
				'post_title'   => $title,
				'post_content' => $title,
				'meta_input'   => $meta + array( PostType::ACTIVE => true ),
			)
		);
	}

	/**
	 * The messages' titles, in order.
	 *
	 * @param WP_Post[] $posts The messages.
	 * @return string[]
	 */
	private function titles( array $posts ): array {
		return array_map( fn ( WP_Post $post ): string => $post->post_title, $posts );
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Messages_Test`
Expected: FAIL with `Class "WebsiteNotice\Messages" not found`.

- [ ] **Step 3: Write `Messages`**

`includes/Messages.php`:

```php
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
 * content, cleaned to one line of bold, italic, links and coloured text.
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
		'span'   => array( 'style' => true ),
	);

	/**
	 * What a span keeps of its style: the classic editor's text colour, background colour and
	 * underline.
	 */
	private const STYLES = array( 'color', 'background-color', 'text-decoration' );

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
				'posts_per_page' => self::LIMIT,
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
		return array_values( array_filter( $posts, fn ( WP_Post $post ): bool => self::shows( $post, $now ) ) );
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
	 * A message as one line of HTML: bold, italic, links on safe addresses (WordPress's allowed
	 * protocols) and spans with a colour or underline; every other tag dropped, a script or style
	 * with its code; paragraphs and line breaks as spaces.
	 *
	 * @param WP_Post $post The message.
	 */
	public static function html( WP_Post $post ): string {
		$html = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $post->post_content );
		$html = (string) preg_replace( '@</p>|<br\s*/?>@i', ' ', $html );
		$html = wp_kses( $html, self::TAGS );
		$html = (string) preg_replace_callback(
			'/<span style="([^"]*)">/i',
			static function ( array $match ): string {
				$style = self::span_style( html_entity_decode( $match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				return '' === $style ? '<span>' : '<span style="' . esc_attr( $style ) . '">';
			},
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
```

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php`
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Commit**

```bash
git add includes/Messages.php tests/phpunit/class-messages-test.php
git commit -m "Add Messages: which messages show today and their cleaned HTML

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---
### Task 5: The block: registration, render, icons, styles and editor preview

**Files:**
- Create: `src/bar/block.json`, `src/bar/index.js`, `src/bar/style.css`, `includes/Icons.php`, `includes/Block.php`
- Modify: `includes/Plugin.php` (add `Block::init();` after `Settings::init();`)
- Test: `tests/phpunit/class-block-test.php`

**Interfaces:**
- Consumes: `Messages::active()`, `Messages::html()`, `Messages::key()`, `Settings::get()`, `Settings::css()`.
- Produces: `WebsiteNotice\Icons::svg( string $name ): string` (names `previous`, `next`, `pause`, `play`, `close`; unknown → `''`). `WebsiteNotice\Block` with constants `NAME = 'website-notice/bar'`, `STYLE = 'website-notice-bar-style'`, `EDITOR_STYLE = 'website-notice-bar-editor-style'`, `EDITOR_SCRIPT = 'website-notice-bar-editor-script'`, `SCRIPT = 'website-notice-bar-view-script'`, `MODULE = 'website-notice-bar-view-script-module'`; methods `init(): void`, `register(): void` (on `init`), `render(): string`, `enqueue_style(): void`, `reset(): void` (tests: forget that the bar was printed). Markup classes used by Task 7's scripts: wrapper `wp-block-website-notice-bar` (+ `is-slider`, `is-ready`, `has-text-align-{center|start}`, attribute `data-website-notice-key`), `website-notice__slides`, `website-notice__slide` (+ `is-current`), `website-notice__message`, `website-notice__text`, `website-notice__controls`, `website-notice__button` (+ `website-notice__button--rotation`), `website-notice__close`, `website-notice__sr-only`, `website-notice__icon`. Interactivity store `website-notice`, context keys `current, count, interval, stopped, hovered, focused, reduced, ready, index`, state `pauseLabel, playLabel, isCurrent, live, rotationLabel`, actions `previous, next, toggle, hover, unhover, focus, blur`, callback `start`.

Handles come from `block.json` (`generate_block_asset_handle()`: `{name with / as -}-{field}`). Core enqueues a block's `style`, `viewScript` and `viewScriptModule` on every render, even an empty one, so `register()` empties those lists on the block type and `render()` enqueues what the bar needs. The editor gets the styles through `editorStyle` (the same file).

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-block-test.php` (ported from Evathlon's `class-promo-bar-test.php`):

```php
<?php
/**
 * The bar block (Block, Icons).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Block;
use WebsiteNotice\Icons;
use WebsiteNotice\Messages;
use WebsiteNotice\PostType;
use WebsiteNotice\Settings;
use WP_Block_Type_Registry;
use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

/**
 * None, one and several messages, rendered as the page renders them.
 */
final class Block_Test extends WP_UnitTestCase {

	/**
	 * Each test starts with nothing printed or enqueued and default settings.
	 */
	public function set_up(): void {
		parent::set_up();
		Block::reset();
		delete_option( Settings::OPTION );
		wp_dequeue_script_module( Block::MODULE );
		wp_dequeue_script( Block::SCRIPT );
		wp_dequeue_style( Block::STYLE );
	}

	/**
	 * Registered from build/, without core's automatic front-end assets.
	 */
	public function test_registered(): void {
		$type = WP_Block_Type_Registry::get_instance()->get_registered( Block::NAME );

		$this->assertNotNull( $type );
		$this->assertSame( array(), $type->style_handles );
		$this->assertSame( array(), $type->view_script_handles );
		$this->assertSame( array(), $type->view_script_module_ids );
		$this->assertContains( Block::EDITOR_STYLE, $type->editor_style_handles );
		$this->assertTrue( wp_style_is( Block::STYLE, 'registered' ) );
	}

	/**
	 * No message today: no bar and nothing loaded.
	 */
	public function test_no_message_no_bar(): void {
		$this->assertSame( '', $this->bar() );
		$this->assertFalse( wp_style_is( Block::STYLE, 'enqueued' ) );
		$this->assertFalse( wp_script_is( Block::SCRIPT, 'enqueued' ) );
		$this->assertNotContains( Block::MODULE, wp_script_modules()->get_queue() );
	}

	/**
	 * One message: its text as written, its links inside it; no slider and no Interactivity
	 * module; the style and the small script. The title is only a name for the admin list.
	 */
	public function test_one_message_is_plain_text(): void {
		$this->message( 'POWER OFFER until August. <a href="/contact/">Get it now!</a>', 0, 'Summer offer' );
		$html = $this->bar();

		$tags = new WP_HTML_Tag_Processor( $html );
		$tags->next_tag();
		$this->assertSame( 'DIV', $tags->get_tag() );
		$this->assertTrue( $tags->has_class( 'wp-block-website-notice-bar' ) );
		$this->assertTrue( $tags->has_class( 'has-text-align-center' ) );
		$this->assertStringContainsString( '<p class="website-notice__message"><span class="website-notice__text">POWER OFFER until August. <a href="/contact/">Get it now!</a></span></p></div>', $html );
		$this->assertStringNotContainsString( 'Summer offer', $html );
		$this->assertStringNotContainsString( 'website-notice__close', $html );
		$this->assertTrue( wp_style_is( Block::STYLE, 'enqueued' ) );
		$this->assertTrue( wp_script_is( Block::SCRIPT, 'enqueued' ) );
		$this->assertNotContains( Block::MODULE, wp_script_modules()->get_queue() );
	}

	/**
	 * Several messages: a named slider, its first message current on the server, rotating
	 * silently, with its buttons and its module.
	 */
	public function test_several_messages_are_a_slider_showing_the_first(): void {
		$this->message( 'First', 1 );
		$this->message( 'Second <a href="/schedule/">schedule</a>', 2 );
		$html = $this->bar();

		$this->assertMatchesRegularExpression( '/^<section [^>]*aria-roledescription="carousel"/', $html );
		$this->assertMatchesRegularExpression( '/^<section [^>]*aria-label="Announcements"/', $html );
		$this->assertMatchesRegularExpression( '/^<section [^>]*class="[^"]*\bis-slider\b/', $html );
		$this->assertStringContainsString( 'aria-label="1 of 2"', $html );
		$this->assertStringContainsString( 'aria-label="2 of 2"', $html );
		$this->assertSame( 2, substr_count( $html, 'role="group" aria-roledescription="message"' ) );
		$this->assertSame( 1, substr_count( $html, 'website-notice__slide is-current' ) );
		$this->assertMatchesRegularExpression( '#class="website-notice__slide is-current"[^>]*><p class="website-notice__message"><span class="website-notice__text">First</span>#', $html );
		$this->assertStringContainsString( '<div class="website-notice__slides" aria-live="off"', $html );
		$this->assertStringContainsString( '<span class="website-notice__sr-only">Previous message</span>', $html );
		$this->assertStringContainsString( '<span class="website-notice__sr-only">Next message</span>', $html );
		$this->assertMatchesRegularExpression( '#<span class="website-notice__sr-only"[^>]*>Pause the messages</span>#', $html );
		$this->assertStringContainsString( '<span class="website-notice__text">Second <a href="/schedule/">schedule</a></span>', $html );
		$this->assertStringContainsString( '"interval":4000', $html );
		$this->assertSame( 4, substr_count( $html, 'aria-hidden="true" focusable="false"' ), 'previous, pause, play and next' );
		// Every message is painted from the start (a rotation would otherwise be a late LCP),
		// the hidden ones inert: out of screen readers, focus and clicks.
		preg_match_all( '#<div [^>]*class="website-notice__slide[ "][^>]*>#', $html, $slides );
		$this->assertCount( 2, $slides[0] );
		$this->assertStringNotContainsString( ' inert', $slides[0][0] );
		$this->assertMatchesRegularExpression( '#\sinert[\s>=]#', $slides[0][1] );
		$this->assertStringContainsString( 'data-wp-bind--inert="!state.isCurrent"', $slides[0][1] );
		$this->assertContains( Block::MODULE, wp_script_modules()->get_queue() );
	}

	/**
	 * The slider's interval comes from the settings.
	 */
	public function test_the_interval_comes_from_the_settings(): void {
		$this->message( 'First', 1 );
		$this->message( 'Second', 2 );
		update_option( Settings::OPTION, array( 'seconds' => 10 ) );

		$this->assertStringContainsString( '"interval":10000', $this->bar() );
	}

	/**
	 * The bar is printed once per page, wherever it is asked for first.
	 */
	public function test_printed_once(): void {
		$this->message( 'Once' );

		$this->assertNotSame( '', $this->bar() );
		$this->assertSame( '', $this->bar() );
	}

	/**
	 * With the close button on: the button, and the key it remembers.
	 */
	public function test_close_button_when_dismissible(): void {
		$this->message( 'First', 1 );
		update_option( Settings::OPTION, array( 'dismissible' => true ) );
		$html = $this->bar();

		$this->assertStringContainsString( '<button type="button" class="website-notice__close">', $html );
		$this->assertStringContainsString( '<span class="website-notice__sr-only">Close announcements</span>', $html );
		$tags = new WP_HTML_Tag_Processor( $html );
		$tags->next_tag();
		$this->assertSame( Messages::key( Messages::active() ), $tags->get_attribute( 'data-website-notice-key' ) );
	}

	/**
	 * The slider has the close button too, after its controls.
	 */
	public function test_slider_close_button(): void {
		$this->message( 'First', 1 );
		$this->message( 'Second', 2 );
		update_option( Settings::OPTION, array( 'dismissible' => true ) );

		$this->assertMatchesRegularExpression( '#Next message</span></button><button type="button" class="website-notice__close">#', $this->bar() );
	}

	/**
	 * The alignment setting is a class on the bar.
	 */
	public function test_alignment_class(): void {
		$this->message( 'Start' );
		update_option( Settings::OPTION, array( 'align' => 'start' ) );

		$tags = new WP_HTML_Tag_Processor( $this->bar() );
		$tags->next_tag();
		$this->assertTrue( $tags->has_class( 'has-text-align-start' ) );
	}

	/**
	 * enqueue_style() adds the settings' custom properties to the style, once.
	 */
	public function test_enqueue_style_adds_the_custom_properties(): void {
		Block::enqueue_style();
		Block::enqueue_style();

		$this->assertTrue( wp_style_is( Block::STYLE, 'enqueued' ) );
		$after = (array) wp_styles()->get_data( Block::STYLE, 'after' );
		$this->assertContains( Settings::css(), $after );
	}

	/**
	 * The icons: decorative inline SVGs.
	 */
	public function test_icons(): void {
		foreach ( array( 'previous', 'next', 'pause', 'play', 'close' ) as $name ) {
			$this->assertMatchesRegularExpression( '#^<svg class="website-notice__icon"[^>]* aria-hidden="true" focusable="false">.+</svg>$#', Icons::svg( $name ), $name );
		}
		$this->assertSame( '', Icons::svg( 'unknown' ) );
	}

	/**
	 * The block, rendered as a page renders it.
	 */
	private function bar(): string {
		return do_blocks( '<!-- wp:website-notice/bar /-->' );
	}

	/**
	 * A message switched on, without dates.
	 *
	 * @param string $text  The message (its content).
	 * @param int    $order Its order field.
	 * @param string $name  Its name (the title).
	 * @return int Its ID.
	 */
	private function message( string $text, int $order = 0, string $name = 'A message' ): int {
		return self::factory()->post->create(
			array(
				'post_type'    => PostType::NAME,
				'post_title'   => $name,
				'post_content' => $text,
				'menu_order'   => $order,
				'meta_input'   => array( PostType::ACTIVE => true ),
			)
		);
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Block_Test`
Expected: FAIL with `Class "WebsiteNotice\Block" not found`.

- [ ] **Step 3: Write the block's source files**

`src/bar/block.json` (Task 7 adds `viewScript` and `viewScriptModule`):

```json
{
	"$schema": "https://schemas.wp.org/trunk/block.json",
	"apiVersion": 3,
	"name": "website-notice/bar",
	"title": "Website Notice",
	"category": "theme",
	"icon": "megaphone",
	"description": "The announcements switched on for today: one as text, several as a slider.",
	"keywords": [ "announcement", "notice", "promo", "bar" ],
	"textdomain": "website-notice",
	"supports": {
		"html": false,
		"reusable": false,
		"multiple": false,
		"interactivity": true
	},
	"editorScript": "file:./index.js",
	"editorStyle": "file:./style-index.css",
	"style": "file:./style-index.css"
}
```

`src/bar/index.js`:

```js
/**
 * The bar in the editor: the server's render, or a placeholder when no message shows today.
 */
import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import { Placeholder } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import './style.css';

/**
 * Shown in place of the bar when no message is switched on for today.
 *
 * @return {Element} The placeholder.
 */
function NoMessage() {
	return (
		<Placeholder
			icon="megaphone"
			label={ __( 'Website Notice', 'website-notice' ) }
			instructions={ __( 'No message is shown today.', 'website-notice' ) }
		>
			<a href="edit.php?post_type=website_notice">
				{ __( 'Edit the messages', 'website-notice' ) }
			</a>
		</Placeholder>
	);
}

/**
 * The block's editor view.
 *
 * @return {Element} The preview.
 */
function Edit() {
	return (
		<div { ...useBlockProps() }>
			<ServerSideRender
				block={ metadata.name }
				EmptyResponsePlaceholder={ NoMessage }
			/>
		</div>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
```

`src/bar/style.css` (ported from Evathlon's `style.css`, theme variables replaced):

```css
/*
 * Website Notice. Every value a theme may want to change is a custom property,
 * declared with :where() (no specificity), so any theme rule wins. The
 * settings page's values are printed after this file the same way.
 */
:where(.wp-block-website-notice-bar) {
	--website-notice-bg: #1e1e1e;
	--website-notice-color: #fff;
	--website-notice-font-size: 1em;
	--website-notice-align: center;
}

.wp-block-website-notice-bar {
	display: flex;
	align-items: center;
	gap: 0.5em;
	box-sizing: border-box;
	width: 100%;
	margin: 0;
	padding: 0.25em 1em;
	background-color: var(--website-notice-bg);
	color: var(--website-notice-color);
	font-family: inherit;
	font-size: var(--website-notice-font-size);
	line-height: 1.4;
	text-align: var(--website-notice-align);
}

.wp-block-website-notice-bar .website-notice__message {
	flex: 1;
	min-width: 0;
	margin: 0;
	font-size: inherit;
	line-height: inherit;
}

/* Aligned to the top, so the line is exactly as tall as the text. */
.website-notice__text {
	display: inline-block;
	padding-block: 0.25em;
	vertical-align: top;
}

/*
 * Links are the text's colour, so always underlined (WCAG 1.4.1). Padding
 * makes them at least 24 px tall to tap (WCAG 2.5.8): on an inline box it
 * adds to the box, not to the line.
 */
.wp-block-website-notice-bar .website-notice__text a {
	padding-block: max(0px, calc((24px - 1em) / 2));
	color: inherit;
	text-decoration: underline;
}

/*
 * Some classic themes (Twenty Twenty-One) paint a light background behind a
 * focused link, which would hide the bar's light text. The repeated classes
 * outweigh such theme rules.
 */
.wp-block-website-notice-bar.wp-block-website-notice-bar .website-notice__text.website-notice__text a:focus {
	background: transparent;
	color: inherit;
}

/*
 * Every message sits in the same grid cell, so the tallest sets the bar's
 * height and changing messages never moves the page. The hidden ones are
 * painted, but unseen: at 0.001 no pixel changes, while at 0 the browser
 * wouldn't paint them, and a message first painted when it rotates in counts
 * as a late Largest Contentful Paint. They're inert (the block's render).
 */
.website-notice__slides {
	display: grid;
	flex: 1;
	min-width: 0;
}

.website-notice__slide {
	grid-area: 1 / 1;
	opacity: 0.001;
	transition: opacity 0.4s;
}

.website-notice__slide.is-current {
	opacity: 1;
}

.website-notice__controls {
	display: flex;
	flex: none;
	gap: 0.25em;
}

/* Until the scripts run, the buttons hold their place but can't be used. */
.wp-block-website-notice-bar.is-slider:not(.is-ready) .website-notice__controls,
.wp-block-website-notice-bar:not([data-website-notice-ready]) .website-notice__close {
	visibility: hidden;
}

/*
 * At least 24 px to tap. The repeated classes outweigh classic themes' global
 * button styles (background, border, padding).
 */
.wp-block-website-notice-bar.wp-block-website-notice-bar .website-notice__button.website-notice__button,
.wp-block-website-notice-bar.wp-block-website-notice-bar .website-notice__close.website-notice__close {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	box-sizing: border-box;
	width: 1.5em;
	min-width: 24px;
	height: 1.5em;
	min-height: 24px;
	margin: 0;
	padding: 0;
	border: 0;
	border-radius: 2px;
	background: none;
	box-shadow: none;
	color: inherit;
	font: inherit;
	line-height: 1;
	text-decoration: none;
	cursor: pointer;
}

.website-notice__icon {
	width: 1em;
	height: 1em;
}

.wp-block-website-notice-bar :focus-visible {
	outline: 2px solid currentcolor;
	outline-offset: 2px;
}

.website-notice__sr-only {
	position: absolute;
	width: 1px;
	height: 1px;
	margin: -1px;
	padding: 0;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
	border: 0;
}

/* Hidden before paint by the head script when the visitor closed the bar. */
.website-notice-dismissed .wp-block-website-notice-bar {
	display: none;
}

/*
 * On wide screens a centred message sits in the middle of the bar: an empty
 * column balances the buttons.
 */
@media (min-width: 64em) {

	.wp-block-website-notice-bar.is-slider {
		display: grid;
		grid-template-columns: 1fr auto 1fr;
	}

	.wp-block-website-notice-bar.is-slider .website-notice__slides {
		grid-column: 2;
	}

	.wp-block-website-notice-bar.is-slider .website-notice__controls {
		grid-column: 3;
		justify-self: end;
	}

	.wp-block-website-notice-bar.is-slider.has-text-align-start {
		grid-template-columns: 1fr auto;
	}

	.wp-block-website-notice-bar.is-slider.has-text-align-start .website-notice__slides {
		grid-column: 1;
	}

	.wp-block-website-notice-bar.is-slider.has-text-align-start .website-notice__controls {
		grid-column: 2;
	}
}

@media (prefers-reduced-motion: reduce) {

	.website-notice__slide {
		transition: none;
	}

	/*
	 * Nothing rotates, so there's nothing to pause: previous and next stay.
	 * As heavy as the button rule above, and after it, so it wins.
	 */
	.wp-block-website-notice-bar.wp-block-website-notice-bar .website-notice__button.website-notice__button--rotation {
		display: none;
	}
}
```

- [ ] **Step 4: Build**

Run: `npm run build`
Expected: `build/bar/` contains `block.json`, `index.js`, `index.asset.php`, `style-index.css`, `index.css` (editor-only styles, may be empty or absent).

- [ ] **Step 5: Write `Icons` and `Block`**

`includes/Icons.php`:

```php
<?php
/**
 * The bar's icons.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

/**
 * Five small inline SVGs in the text's colour. They are decorative: each button has its own
 * label for screen readers.
 */
final class Icons {

	/**
	 * Each icon's drawing, on a 24 × 24 grid.
	 */
	private const PATHS = array(
		'previous' => '<path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'next'     => '<path d="M9 18l6-6-6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'pause'    => '<path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/>',
		'play'     => '<path d="M8 5v14l11-7z" fill="currentColor"/>',
		'close'    => '<path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
	);

	/**
	 * An icon, or "" for an unknown name.
	 *
	 * @param string $name previous, next, pause, play or close.
	 */
	public static function svg( string $name ): string {
		if ( ! isset( self::PATHS[ $name ] ) ) {
			return '';
		}
		return '<svg class="website-notice__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">' . self::PATHS[ $name ] . '</svg>';
	}
}
```

`includes/Block.php` (the slider's markup and state ported from Evathlon's `Blocks/PromoBar.php`):

```php
<?php
/**
 * The bar block: the one renderer for every placement.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * The messages switched on for today: none, no bar; one, its text; several, a slider that
 * moves on every few seconds (view.js, on the Interactivity API). The server renders the first
 * message as current, so the bar has its final size before any script runs: every message sits
 * in the same grid cell, and the tallest sets the height. Printed once per page.
 */
final class Block {

	public const NAME          = 'website-notice/bar';
	public const STYLE         = 'website-notice-bar-style';
	public const EDITOR_STYLE  = 'website-notice-bar-editor-style';
	public const EDITOR_SCRIPT = 'website-notice-bar-editor-script';
	public const SCRIPT        = 'website-notice-bar-view-script';
	public const MODULE        = 'website-notice-bar-view-script-module';

	/**
	 * The Interactivity API store's namespace (view.js).
	 */
	private const STORE = 'website-notice';

	/**
	 * Whether the bar has been printed in this request.
	 *
	 * @var bool
	 */
	private static bool $printed = false;

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
	}

	/**
	 * Registers the block from build/bar. Core would enqueue its style and scripts on every
	 * render, even an empty one: render() enqueues what the bar needs instead. Runs on `init`.
	 */
	public static function register(): void {
		$type = register_block_type( WEBSITE_NOTICE_DIR . 'build/bar', array( 'render_callback' => array( self::class, 'render' ) ) );
		if ( ! $type ) {
			return;
		}
		$type->style_handles          = array();
		$type->view_script_handles    = array();
		$type->view_script_module_ids = array();
		wp_add_inline_style( self::EDITOR_STYLE, Settings::css() );
		wp_set_script_translations( self::EDITOR_SCRIPT, 'website-notice', WEBSITE_NOTICE_DIR . 'languages' );
	}

	/**
	 * Forgets that the bar was printed (tests).
	 */
	public static function reset(): void {
		self::$printed = false;
	}

	/**
	 * Enqueues the bar's style with the settings' custom properties, once.
	 */
	public static function enqueue_style(): void {
		if ( wp_style_is( self::STYLE, 'enqueued' ) ) {
			return;
		}
		wp_add_inline_style( self::STYLE, Settings::css() );
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * The block's HTML; "" without a message today, or when the bar is already on the page.
	 */
	public static function render(): string {
		if ( self::$printed ) {
			return '';
		}
		$messages = Messages::active();
		if ( ! $messages ) {
			return '';
		}
		self::$printed = true;
		self::enqueue_style();
		wp_enqueue_script( self::SCRIPT );

		$wrapper = array( 'class' => 'has-text-align-' . Settings::get( 'align' ) );
		$close   = '';
		if ( Settings::get( 'dismissible' ) ) {
			$wrapper['data-website-notice-key'] = Messages::key( $messages );
			$close                              = self::close();
		}
		if ( 1 === count( $messages ) ) {
			return sprintf(
				'<div %1$s><p class="website-notice__message">%2$s</p>%3$s</div>',
				get_block_wrapper_attributes( $wrapper ),
				self::message( $messages[0] ),
				$close
			);
		}
		return self::slider( $messages, $wrapper, $close );
	}

	/**
	 * Two messages or more: the slider, its first message current.
	 *
	 * @param WP_Post[]             $messages The messages, in order.
	 * @param array<string, string> $wrapper  Attributes for the bar.
	 * @param string                $close    The close button, or "".
	 */
	private static function slider( array $messages, array $wrapper, string $close ): string {
		wp_enqueue_script_module( self::MODULE );
		$pause = __( 'Pause the messages', 'website-notice' );
		$play  = __( 'Play the messages', 'website-notice' );
		// The same state as view.js, for the server's render.
		wp_interactivity_state(
			self::STORE,
			array(
				'pauseLabel'    => $pause,
				'playLabel'     => $play,
				'isCurrent'     => static function (): bool {
					$context = wp_interactivity_get_context();
					return $context['index'] === $context['current'];
				},
				'live'          => static fn (): string => self::rotating( wp_interactivity_get_context() ) ? 'off' : 'polite',
				'rotationLabel' => static fn (): string => empty( wp_interactivity_get_context()['stopped'] ) ? $pause : $play,
			)
		);
		$count  = count( $messages );
		$slides = '';
		foreach ( array_values( $messages ) as $index => $message ) {
			$slides .= sprintf(
				'<div class="website-notice__slide" role="group" aria-roledescription="%1$s" aria-label="%2$s" %3$s data-wp-class--is-current="state.isCurrent" data-wp-bind--inert="!state.isCurrent"><p class="website-notice__message">%4$s</p></div>',
				esc_attr_x( 'message', 'slide role description', 'website-notice' ),
				/* translators: 1: the message's number, 2: how many messages there are. */
				esc_attr( sprintf( __( '%1$d of %2$d', 'website-notice' ), $index + 1, $count ) ),
				wp_interactivity_data_wp_context( array( 'index' => $index ) ),
				self::message( $message )
			);
		}
		$controls = sprintf(
			'<div class="website-notice__controls">'
				. '<button type="button" class="website-notice__button" data-wp-on--click="actions.previous">%1$s<span class="website-notice__sr-only">%2$s</span></button>'
				. '<button type="button" class="website-notice__button website-notice__button--rotation" data-wp-on--click="actions.toggle"><span data-wp-bind--hidden="context.stopped">%3$s</span><span hidden data-wp-bind--hidden="!context.stopped">%4$s</span><span class="website-notice__sr-only" data-wp-text="state.rotationLabel">%5$s</span></button>'
				. '<button type="button" class="website-notice__button" data-wp-on--click="actions.next">%6$s<span class="website-notice__sr-only">%7$s</span></button>'
				. '%8$s</div>',
			Icons::svg( 'previous' ),
			esc_html__( 'Previous message', 'website-notice' ),
			Icons::svg( 'pause' ),
			Icons::svg( 'play' ),
			esc_html( $pause ),
			Icons::svg( 'next' ),
			esc_html__( 'Next message', 'website-notice' ),
			$close
		);
		$wrapper['class']               .= ' is-slider';
		$wrapper['aria-roledescription'] = _x( 'carousel', 'role description', 'website-notice' );
		$wrapper['aria-label']           = __( 'Announcements', 'website-notice' );
		return sprintf(
			'<section %1$s data-wp-interactive="%2$s" %3$s data-wp-init="callbacks.start" data-wp-class--is-ready="context.ready" data-wp-on--mouseenter="actions.hover" data-wp-on--mouseleave="actions.unhover" data-wp-on--focusin="actions.focus" data-wp-on--focusout="actions.blur"><div class="website-notice__slides" aria-live="off" data-wp-bind--aria-live="state.live">%4$s</div>%5$s</section>',
			get_block_wrapper_attributes( $wrapper ),
			esc_attr( self::STORE ),
			wp_interactivity_data_wp_context(
				array(
					'current'  => 0,
					'count'    => $count,
					// Milliseconds each message shows while the slider rotates.
					'interval' => (int) Settings::get( 'seconds' ) * 1000,
					'stopped'  => false,
					'hovered'  => false,
					'focused'  => false,
					'reduced'  => false,
					'ready'    => false,
				)
			),
			$slides,
			$controls
		);
	}

	/**
	 * The close button. bar.js makes it work and shows it.
	 */
	private static function close(): string {
		return sprintf(
			'<button type="button" class="website-notice__close">%1$s<span class="website-notice__sr-only">%2$s</span></button>',
			Icons::svg( 'close' ),
			esc_html__( 'Close announcements', 'website-notice' )
		);
	}

	/**
	 * Whether the slider rotates: not stopped with its button, not hovered, no focus inside, and
	 * motion allowed. view.js has the same rule.
	 *
	 * @param array<string, mixed> $context The slider's context.
	 */
	private static function rotating( array $context ): bool {
		return empty( $context['stopped'] ) && empty( $context['hovered'] ) && empty( $context['focused'] ) && empty( $context['reduced'] );
	}

	/**
	 * A message's text, with its own links.
	 *
	 * @param WP_Post $message The message.
	 */
	private static function message( WP_Post $message ): string {
		return '<span class="website-notice__text">' . Messages::html( $message ) . '</span>';
	}
}
```

Modify `includes/Plugin.php` `init()` to call `PostType::init();`, `Settings::init();`, `Block::init();`.

- [ ] **Step 6: Run the tests and the linters**

Run: `npm run test:php` then `npm run lint`
Expected: PASS; PHPCS, ESLint and Stylelint clean. If Stylelint reports `selector-max-specificity` or similar for the repeated-class selectors, add `/* stylelint-disable-next-line selector-max-specificity -- Outweighs classic themes' global styles. */` above each; do not lower the specificity.

- [ ] **Step 7: Commit**

```bash
git add src/bar/block.json src/bar/index.js src/bar/style.css includes/Icons.php includes/Block.php includes/Plugin.php tests/phpunit/class-block-test.php
git commit -m "Add the website-notice/bar block: render, icons, styles and editor preview

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 6: Placement: automatic, shortcode, template tag, head assets

**Files:**
- Create: `includes/Placement.php`, `functions.php`
- Modify: `website-notice.php` (require `functions.php`), `includes/Plugin.php` (add `Placement::init();` after `Block::init();`)
- Test: `tests/phpunit/class-placement-test.php`

**Interfaces:**
- Consumes: `Block::render()` (through `do_blocks`), `Block::enqueue_style()`, `Block::reset()`, `Messages::active()`, `Messages::key()`, `Settings::get()`.
- Produces: `WebsiteNotice\Placement` with `SHORTCODE = 'website_notice'`, `DISMISSED = 'website-notice-dismissed'` (the `localStorage` key and the `<html>` class; bar.js uses both); methods `init(): void`, `render(): string`, `body_open(): void`, `shortcode(): string`, `enqueue(): void`, `dismiss_script(): void`. Global function `website_notice(): void`.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-placement-test.php`:

```php
<?php
/**
 * Where the bar appears (Placement, website_notice()).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Block;
use WebsiteNotice\Messages;
use WebsiteNotice\Placement;
use WebsiteNotice\PostType;
use WebsiteNotice\Settings;
use WP_UnitTestCase;

/**
 * Automatic and manual placement, the shortcode, the template tag, print once, head assets.
 */
final class Placement_Test extends WP_UnitTestCase {

	/**
	 * One message switched on, nothing printed yet, default settings.
	 */
	public function set_up(): void {
		parent::set_up();
		Block::reset();
		delete_option( Settings::OPTION );
		wp_dequeue_style( Block::STYLE );
		self::factory()->post->create(
			array(
				'post_type'    => PostType::NAME,
				'post_content' => 'Free delivery this week',
				'meta_input'   => array( PostType::ACTIVE => true ),
			)
		);
	}

	/**
	 * The hooks and the shortcode.
	 */
	public function test_hooks(): void {
		$this->assertSame( 5, has_action( 'wp_body_open', array( Placement::class, 'body_open' ) ) );
		$this->assertSame( 10, has_action( 'wp_enqueue_scripts', array( Placement::class, 'enqueue' ) ) );
		$this->assertSame( 1, has_action( 'wp_head', array( Placement::class, 'dismiss_script' ) ) );
		$this->assertTrue( shortcode_exists( Placement::SHORTCODE ) );
		$this->assertTrue( function_exists( 'website_notice' ) );
	}

	/**
	 * Automatic: the bar at the top of <body>.
	 */
	public function test_automatic_prints_at_body_open(): void {
		$this->assertStringContainsString( 'Free delivery this week', $this->capture( 'body_open' ) );
	}

	/**
	 * Manual: nothing at the top of <body>.
	 */
	public function test_manual_prints_nothing_at_body_open(): void {
		update_option( Settings::OPTION, array( 'placement' => 'manual' ) );

		$this->assertSame( '', $this->capture( 'body_open' ) );
	}

	/**
	 * The shortcode and the template tag print the bar in either mode.
	 */
	public function test_shortcode_and_template_tag(): void {
		update_option( Settings::OPTION, array( 'placement' => 'manual' ) );
		$this->assertStringContainsString( 'Free delivery this week', do_shortcode( '[website_notice]' ) );

		Block::reset();
		ob_start();
		website_notice();
		$this->assertStringContainsString( 'Free delivery this week', (string) ob_get_clean() );
	}

	/**
	 * A classic theme: automatic output first, then a shortcode prints nothing.
	 */
	public function test_never_twice_after_body_open(): void {
		$this->assertNotSame( '', $this->capture( 'body_open' ) );
		$this->assertSame( '', do_shortcode( '[website_notice]' ) );
	}

	/**
	 * A block theme: the block in the header template renders before wp_body_open, which then
	 * prints nothing.
	 */
	public function test_never_twice_after_the_block(): void {
		$this->assertNotSame( '', do_blocks( '<!-- wp:website-notice/bar /-->' ) );
		$this->assertSame( '', $this->capture( 'body_open' ) );
	}

	/**
	 * The style goes in <head> when a message shows, so a bar printed after <head> (classic
	 * themes) is never unstyled.
	 */
	public function test_style_in_head_only_with_messages(): void {
		Placement::enqueue();
		$this->assertTrue( wp_style_is( Block::STYLE, 'enqueued' ) );

		wp_dequeue_style( Block::STYLE );
		foreach ( get_posts( array( 'post_type' => PostType::NAME ) ) as $post ) {
			wp_delete_post( $post->ID, true );
		}
		Placement::enqueue();
		$this->assertFalse( wp_style_is( Block::STYLE, 'enqueued' ) );
	}

	/**
	 * The dismiss script: only with the close button on and a message showing; it compares the
	 * stored key with today's.
	 */
	public function test_dismiss_script(): void {
		$this->assertSame( '', $this->capture( 'dismiss_script' ) );

		update_option( Settings::OPTION, array( 'dismissible' => true ) );
		$script = $this->capture( 'dismiss_script' );
		$this->assertStringContainsString( '<script', $script );
		$this->assertStringContainsString( 'localStorage.getItem("website-notice-dismissed")', $script );
		$this->assertStringContainsString( '"' . Messages::key( Messages::active() ) . '"', $script );
		$this->assertStringContainsString( 'classList.add("website-notice-dismissed")', $script );

		foreach ( get_posts( array( 'post_type' => PostType::NAME ) ) as $post ) {
			wp_delete_post( $post->ID, true );
		}
		$this->assertSame( '', $this->capture( 'dismiss_script' ) );
	}

	/**
	 * What one of Placement's printing methods prints.
	 *
	 * @param string $method body_open or dismiss_script.
	 */
	private function capture( string $method ): string {
		ob_start();
		Placement::$method();
		return (string) ob_get_clean();
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Placement_Test`
Expected: FAIL with `Class "WebsiteNotice\Placement" not found`.

- [ ] **Step 3: Write `Placement` and the template tag**

`includes/Placement.php`:

```php
<?php
/**
 * Where the bar appears.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

defined( 'ABSPATH' ) || exit;

/**
 * Automatic placement at the top of <body> (wp_body_open), unless the settings say "only where
 * I place it"; the [website_notice] shortcode and the website_notice() template tag in either
 * mode. Each renders the block, so the bar is the same everywhere and printed once.
 */
final class Placement {

	public const SHORTCODE = 'website_notice';

	/**
	 * The localStorage key and the <html> class of a closed bar (bar.js uses both).
	 */
	public const DISMISSED = 'website-notice-dismissed';

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'wp_body_open', array( self::class, 'body_open' ), 5 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_head', array( self::class, 'dismiss_script' ), 1 );
		add_action(
			'init',
			static function (): void {
				add_shortcode( self::SHORTCODE, array( self::class, 'shortcode' ) );
			}
		);
	}

	/**
	 * The bar's HTML, rendered as a block: the server processes its directives and enqueues its
	 * assets the same way wherever it is.
	 */
	public static function render(): string {
		return do_blocks( '<!-- wp:website-notice/bar /-->' );
	}

	/**
	 * Prints the bar at the top of <body>, when placement is automatic. Runs on `wp_body_open`.
	 */
	public static function body_open(): void {
		if ( 'auto' === Settings::get( 'placement' ) ) {
			echo self::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The block's HTML, escaped as it is built.
		}
	}

	/**
	 * The [website_notice] shortcode.
	 */
	public static function shortcode(): string {
		return self::render();
	}

	/**
	 * Puts the bar's style in <head> when a message shows: in a classic theme the bar is
	 * printed after <head>, and its style must not arrive late. Runs on `wp_enqueue_scripts`.
	 */
	public static function enqueue(): void {
		if ( Messages::active() ) {
			Block::enqueue_style();
		}
	}

	/**
	 * When visitors may close the bar: a tiny script at the top of <head> that hides a bar the
	 * visitor closed before it is painted, as long as the messages haven't changed. Runs on
	 * `wp_head`, first.
	 */
	public static function dismiss_script(): void {
		if ( ! Settings::get( 'dismissible' ) ) {
			return;
		}
		$messages = Messages::active();
		if ( ! $messages ) {
			return;
		}
		wp_print_inline_script_tag(
			sprintf(
				'try{if(localStorage.getItem(%1$s)===%2$s){document.documentElement.classList.add(%1$s)}}catch(e){}',
				wp_json_encode( self::DISMISSED ),
				wp_json_encode( Messages::key( $messages ) )
			),
			array( 'id' => 'website-notice-dismissed' )
		);
	}
}
```

`functions.php`:

```php
<?php
/**
 * The template tag, for themes that never call wp_body_open().
 *
 * @package WebsiteNotice
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'website_notice' ) ) {
	/**
	 * Prints the bar here: `<?php if ( function_exists( 'website_notice' ) ) { website_notice(); } ?>`
	 * right after `<body>` in a theme's header.php. Prints nothing without a message, or when
	 * the bar is already on the page.
	 */
	function website_notice(): void {
		echo \WebsiteNotice\Placement::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The block's HTML, escaped as it is built.
	}
}
```

Modify `website-notice.php`: add after the `spl_autoload_register( … );` call:

```php
require WEBSITE_NOTICE_DIR . 'functions.php';
```

Modify `includes/Plugin.php` `init()` to call `PostType::init();`, `Settings::init();`, `Block::init();`, `Placement::init();`.

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php`
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Commit**

```bash
git add includes/Placement.php functions.php website-notice.php includes/Plugin.php tests/phpunit/class-placement-test.php
git commit -m "Add placement: automatic, shortcode, template tag and head assets

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 7: Front-end scripts (slider, height, close) and browser tests on both themes

**Files:**
- Create: `playwright.config.ts`, `tests/e2e/global-setup.ts`, `tests/e2e/utils.ts`, `tests/e2e/single.spec.ts`, `tests/e2e/slider.spec.ts`, `tests/e2e/dismiss.spec.ts`, `tests/e2e/placement.spec.ts`, `src/bar/view.js`, `src/bar/bar.js`
- Modify: `src/bar/block.json` (add `viewScript`, `viewScriptModule`)

**Interfaces:**
- Consumes: the markup, classes, store and context of Task 5; `Placement::DISMISSED` (`'website-notice-dismissed'`); the REST routes `/wp/v2/website_notice` (meta `website_notice_active`, `website_notice_start`, `website_notice_end`) and `/wp/v2/settings` (`website_notice_settings`).
- Produces: `--website-notice-height` on `<html>` (bar.js); `data-website-notice-ready` on the bar (bar.js); the Interactivity store `website-notice` (view.js).

- [ ] **Step 1: Write the Playwright set-up**

`playwright.config.ts`:

```ts
/**
 * Browser tests (Playwright + axe) against wp-env's tests site, once with a block theme and once
 * with a classic one. Start the site with `npm run env:start`; run with `npm run test:e2e`.
 * Themes are site-wide, so the tests run one at a time.
 */
import path from 'node:path';
import { defineConfig } from '@playwright/test';

process.env.WP_BASE_URL ??= 'http://localhost:8889';
process.env.WP_USERNAME ??= 'admin';
process.env.WP_PASSWORD ??= 'password';
process.env.STORAGE_STATE_PATH ??= path.join(
	process.cwd(),
	'artifacts/storage-states/admin.json'
);

export default defineConfig( {
	testDir: 'tests/e2e',
	globalSetup: './tests/e2e/global-setup.ts',
	fullyParallel: false,
	workers: 1,
	forbidOnly: !! process.env.CI,
	retries: 0,
	reporter: process.env.CI ? 'github' : 'list',
	outputDir: 'artifacts/test-results',
	use: {
		baseURL: process.env.WP_BASE_URL,
		storageState: process.env.STORAGE_STATE_PATH,
		trace: 'retain-on-failure',
	},
	projects: [
		{ name: 'block-theme', metadata: { theme: 'twentytwentyfive' } },
		{ name: 'classic-theme', metadata: { theme: 'twentytwentyone' } },
	],
} );
```

`tests/e2e/global-setup.ts`:

```ts
/**
 * Logs in once and saves the session, for the REST requests that set up each test.
 */
import { request, type FullConfig } from '@playwright/test';
import { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

export default async function globalSetup(
	config: FullConfig
): Promise< void > {
	const { baseURL, storageState } = config.projects[ 0 ].use;
	const storageStatePath =
		typeof storageState === 'string' ? storageState : undefined;
	const requestContext = await request.newContext( { baseURL } );
	const requestUtils = new RequestUtils( requestContext, {
		storageStatePath,
	} );
	await requestUtils.setupRest();
	await requestContext.dispose();
}
```

`tests/e2e/utils.ts`:

```ts
/**
 * Helpers for the bar's browser tests: site set-up through the REST API, Playwright's clock
 * with the Interactivity API, layout shifts and axe.
 */
import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, type TestInfo } from '@playwright/test';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

export const BAR = '.wp-block-website-notice-bar';

/** A visitor: not logged in. */
export const VISITOR = { cookies: [], origins: [] };

export const DEFAULTS = {
	seconds: 4,
	placement: 'auto',
	background: '#1e1e1e',
	color: '#ffffff',
	align: 'center',
	size: 'normal',
	dismissible: false,
	delete_on_uninstall: false,
};

type Settings = Partial< typeof DEFAULTS >;

/**
 * The theme the current project runs with.
 *
 * @param testInfo The test.
 */
export const themeOf = ( testInfo: TestInfo ): string =>
	testInfo.project.metadata.theme as string;

/**
 * The project's theme, no messages, pages or edited template parts, and these settings.
 *
 * @param requestUtils REST helpers.
 * @param theme        The theme's slug.
 * @param settings     Settings other than the defaults.
 */
export async function resetSite(
	requestUtils: RequestUtils,
	theme: string,
	settings: Settings = {}
): Promise< void > {
	await requestUtils.activateTheme( theme );
	await deleteMessages( requestUtils );
	await requestUtils.deleteAllPages();
	await requestUtils.deleteAllTemplates( 'wp_template_part' );
	await setSettings( requestUtils, settings );
}

/**
 * Saves the settings: the defaults with these changes.
 *
 * @param requestUtils REST helpers.
 * @param settings     Settings other than the defaults.
 */
export async function setSettings(
	requestUtils: RequestUtils,
	settings: Settings = {}
): Promise< void > {
	await requestUtils.rest( {
		method: 'POST',
		path: '/wp/v2/settings',
		data: { website_notice_settings: { ...DEFAULTS, ...settings } },
	} );
}

/**
 * A published message, switched on unless told otherwise.
 *
 * @param requestUtils    REST helpers.
 * @param content         The message.
 * @param options         Its fields.
 * @param options.order   Its order field.
 * @param options.active  Whether it is switched on.
 * @param options.start   Its start date, YYYY-MM-DD.
 * @param options.end     Its end date, YYYY-MM-DD.
 * @return Its ID.
 */
export async function createMessage(
	requestUtils: RequestUtils,
	content: string,
	{ order = 0, active = true, start = '', end = '' } = {}
): Promise< number > {
	const post = await requestUtils.rest< { id: number } >( {
		method: 'POST',
		path: '/wp/v2/website_notice',
		data: {
			title: 'Message',
			content,
			status: 'publish',
			menu_order: order,
			meta: {
				website_notice_active: active,
				website_notice_start: start,
				website_notice_end: end,
			},
		},
	} );
	return post.id;
}

/**
 * Deletes every message for good.
 *
 * @param requestUtils REST helpers.
 */
export async function deleteMessages(
	requestUtils: RequestUtils
): Promise< void > {
	const posts = await requestUtils.rest< { id: number }[] >( {
		path: '/wp/v2/website_notice',
		params: { per_page: 100, status: 'publish,draft,trash' },
	} );
	for ( const post of posts ) {
		await requestUtils.rest( {
			method: 'DELETE',
			path: `/wp/v2/website_notice/${ post.id }`,
			params: { force: true },
		} );
	}
}

/**
 * Opens a page on Playwright's clock, with the pointer away from the bar, and waits until the
 * slider runs. The clock's stand-in `performance` has no navigation entry, which the
 * Interactivity runtime reads to know the page has loaded, so the real one is kept.
 *
 * @param page The page.
 * @param path Its path.
 */
export async function openOnClock( page: Page, path = '/' ): Promise< void > {
	type Entries = Performance[ 'getEntriesByType' ];
	await page.addInitScript( () => {
		( window as unknown as { wnEntries: Entries } ).wnEntries =
			performance.getEntriesByType.bind( performance );
	} );
	await page.clock.install();
	await page.addInitScript( () => {
		performance.getEntriesByType = (
			window as unknown as { wnEntries: Entries }
		 ).wnEntries;
	} );
	await page.goto( path );
	await page.mouse.move( 10, 500 );
	const bar = page.locator( BAR );
	for ( let step = 0; step < 50; step++ ) {
		if (
			await bar.evaluate( ( element ) =>
				element.classList.contains( 'is-ready' )
			)
		) {
			break;
		}
		await page.clock.runFor( 100 );
	}
	await expect( bar ).toHaveClass( /\bis-ready\b/ );
}

/**
 * Starts recording layout shifts (not caused by the visitor's input) before the page loads.
 * Read the total with `layoutShift()`.
 *
 * @param page The page.
 */
export async function recordLayoutShifts( page: Page ): Promise< void > {
	await page.addInitScript( () => {
		const win = window as unknown as { wnShift: number };
		win.wnShift = 0;
		new PerformanceObserver( ( list ) => {
			for ( const entry of list.getEntries() as unknown as {
				value: number;
				hadRecentInput: boolean;
			}[] ) {
				if ( ! entry.hadRecentInput ) {
					win.wnShift += entry.value;
				}
			}
		} ).observe( { type: 'layout-shift', buffered: true } );
	} );
}

/**
 * The layout shift recorded since the page loaded.
 *
 * @param page The page.
 */
export const layoutShift = ( page: Page ): Promise< number > =>
	page.evaluate(
		() => ( window as unknown as { wnShift: number } ).wnShift
	);

/**
 * --website-notice-height on <html>, as written ("" when unset).
 *
 * @param page The page.
 */
export const heightVariable = ( page: Page ): Promise< string > =>
	page.evaluate( () =>
		getComputedStyle( document.documentElement )
			.getPropertyValue( '--website-notice-height' )
			.trim()
	);

/**
 * Fails on any WCAG 2.0–2.2 A/AA violation in the bar.
 *
 * @param page The page.
 */
export async function expectNoAxeViolations( page: Page ): Promise< void > {
	const { violations } = await new AxeBuilder( { page } )
		.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
		.include( BAR )
		.analyze();
	expect( violations ).toEqual( [] );
}
```

- [ ] **Step 2: Write the failing browser tests**

`tests/e2e/single.spec.ts`:

```ts
/**
 * No message: no bar. One message: plain text, its link underlined and tall enough to tap, the
 * height variable right, readable focus, no axe violations.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import {
	BAR,
	VISITOR,
	createMessage,
	expectNoAxeViolations,
	heightVariable,
	resetSite,
	themeOf,
} from './utils';

test.use( { storageState: VISITOR } );

test.describe( 'no message', () => {
	test.beforeAll( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		await createMessage( requestUtils, 'Switched off', { active: false } );
	} );

	test( 'no bar, no variable', async ( { page } ) => {
		await page.goto( '/' );
		await expect( page.locator( BAR ) ).toHaveCount( 0 );
		expect( await heightVariable( page ) ).toBe( '' );
	} );
} );

test.describe( 'one message', () => {
	test.beforeAll( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		await createMessage(
			requestUtils,
			'One message, long enough to wrap onto a second line on a narrow phone screen, <a href="/">read more</a>'
		);
	} );

	test( 'plain text, no slider', async ( { page } ) => {
		await page.goto( '/' );
		const bar = page.locator( BAR );
		await expect( bar ).toHaveCount( 1 );
		await expect( bar ).toContainText( /^One message, long enough/ );
		await expect(
			page.getByRole( 'region', { name: 'Announcements' } )
		).toHaveCount( 0 );
		await expect( bar.getByRole( 'button' ) ).toHaveCount( 0 );
	} );

	test( 'the link is underlined and at least 24 px tall', async ( {
		page,
	} ) => {
		await page.goto( '/' );
		const link = page.locator( BAR ).getByRole( 'link', {
			name: 'read more',
		} );
		await expect( link ).toHaveCSS( 'text-decoration-line', 'underline' );
		const box = await link.boundingBox();
		expect( box!.height ).toBeGreaterThanOrEqual( 24 );
	} );

	test( 'Review Focus 1: a focused link stays readable', async ( {
		page,
	} ) => {
		await page.goto( '/' );
		const bar = page.locator( BAR );
		const link = bar.getByRole( 'link', { name: 'read more' } );
		await link.focus();
		const colours = await link.evaluate( ( element ) => ( {
			background: getComputedStyle( element ).backgroundColor,
			color: getComputedStyle( element ).color,
			barColor: getComputedStyle(
				element.closest( '.wp-block-website-notice-bar' )!
			).color,
		} ) );
		expect( colours.background ).toBe( 'rgba(0, 0, 0, 0)' );
		expect( colours.color ).toBe( colours.barColor );
	} );

	test( 'the height variable follows the bar', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 800 } );
		await page.goto( '/' );
		const bar = page.locator( BAR );
		await expect( bar ).toHaveAttribute( 'data-website-notice-ready', '' );
		const wide = ( await bar.boundingBox() )!.height;
		expect( parseFloat( await heightVariable( page ) ) ).toBeCloseTo(
			wide,
			0
		);

		await page.setViewportSize( { width: 320, height: 800 } );
		await expect
			.poll( async () => parseFloat( await heightVariable( page ) ) )
			.toBeGreaterThan( wide );
		const narrow = ( await bar.boundingBox() )!.height;
		expect( parseFloat( await heightVariable( page ) ) ).toBeCloseTo(
			narrow,
			0
		);
	} );

	test( 'axe', async ( { page } ) => {
		await page.goto( '/' );
		await expectNoAxeViolations( page );
	} );
} );
```

`tests/e2e/slider.spec.ts` (ported from Evathlon's `promo-bar.spec.ts`):

```ts
/**
 * Two messages: the slider rotates every 4 seconds and stops on hover, on keyboard focus, with
 * its pause button and with reduced motion; a message the visitor moved to gets a full turn; a
 * change is announced only after the visitor's action; nothing shifts. Time runs on
 * Playwright's clock.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import {
	BAR,
	VISITOR,
	createMessage,
	expectNoAxeViolations,
	layoutShift,
	openOnClock,
	recordLayoutShifts,
	resetSite,
	themeOf,
} from './utils';

// The default seconds per message.
const INTERVAL = 4000;
const FIRST = /^First message/;
const SECOND = /^Second message/;

test.use( { storageState: VISITOR } );

test.beforeAll( async ( { requestUtils }, testInfo ) => {
	await resetSite( requestUtils, themeOf( testInfo ) );
	await createMessage(
		requestUtils,
		'First message, <a href="/">with a link</a>',
		{ order: 1 }
	);
	await createMessage( requestUtils, 'Second message', { order: 2 } );
} );

test( 'the first message, then the next one', async ( { page } ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await expect( current ).toHaveText( FIRST );
	await expect( current ).toBeVisible();
	// The next message is painted but unseen (a rotation isn't a late LCP), and inert.
	const next = bar.locator( '.website-notice__slide:not(.is-current)' );
	await expect( next ).toHaveAttribute( 'inert', '' );
	expect(
		Number(
			await next.evaluate( ( slide ) => getComputedStyle( slide ).opacity )
		)
	).toBeLessThan( 0.01 );
	await expect( current ).not.toHaveAttribute( 'inert' );
	await expect( bar.locator( '.website-notice__slides' ) ).toHaveAttribute(
		'aria-live',
		'off'
	);
	await page.clock.runFor( INTERVAL - 1000 );
	await expect( current ).toHaveText( FIRST );
	await page.clock.runFor( 1500 );
	await expect( current ).toHaveText( SECOND );
	await expect( next ).toHaveText( FIRST );
	await expect( next ).toHaveAttribute( 'inert', '' );
	await page.clock.runFor( INTERVAL );
	await expect( current ).toHaveText( FIRST );
} );

test( 'it stops while the pointer is over it', async ( { page } ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await bar.hover();
	await page.clock.runFor( INTERVAL * 3 );
	await expect( current ).toHaveText( FIRST );
	await page.mouse.move( 10, 500 );
	await page.clock.runFor( INTERVAL + 500 );
	await expect( current ).toHaveText( SECOND );
} );

test( 'by keyboard: focus stops it; next and previous are announced', async ( {
	page,
} ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await bar.getByRole( 'button', { name: 'Next message' } ).focus();
	await page.keyboard.press( 'Enter' );
	await expect( current ).toHaveText( SECOND );
	await expect( bar.locator( '.website-notice__slides' ) ).toHaveAttribute(
		'aria-live',
		'polite'
	);
	await page.clock.runFor( INTERVAL * 3 );
	await expect( current ).toHaveText( SECOND );
	await page.keyboard.press( 'Shift+Tab' );
	await page.keyboard.press( 'Shift+Tab' );
	await expect(
		bar.getByRole( 'button', { name: 'Previous message' } )
	).toBeFocused();
	await page.keyboard.press( 'Enter' );
	await expect( current ).toHaveText( FIRST );
} );

test( 'the pause button stops it until it is pressed again', async ( {
	page,
} ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await bar.getByRole( 'button', { name: 'Pause the messages' } ).click();
	await expect(
		bar.getByRole( 'button', { name: 'Play the messages' } )
	).toBeVisible();
	// Pointer and focus leave the bar: only the button holds it now.
	await page.mouse.click( 10, 500 );
	await page.clock.runFor( INTERVAL * 3 );
	await expect( current ).toHaveText( FIRST );
	await expect( bar.locator( '.website-notice__slides' ) ).toHaveAttribute(
		'aria-live',
		'polite'
	);
	await bar.getByRole( 'button', { name: 'Play the messages' } ).click();
	await page.mouse.click( 10, 500 );
	await page.clock.runFor( INTERVAL + 500 );
	await expect( current ).toHaveText( SECOND );
} );

test( 'a message the visitor moved to stays for a full interval', async ( {
	page,
} ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	// Late in the first message's turn, the visitor moves on, then leaves the bar.
	await page.clock.runFor( INTERVAL - 2000 );
	const next = bar.getByRole( 'button', { name: 'Next message' } );
	await next.click();
	await expect( current ).toHaveText( SECOND );
	await next.evaluate( ( button: HTMLElement ) => button.blur() );
	await page.mouse.move( 10, 500 );
	for ( let waited = 500; waited < INTERVAL; waited += 500 ) {
		await page.clock.runFor( 500 );
		await expect( current, `${ waited } ms after leaving` ).toHaveText(
			SECOND
		);
	}
	await page.clock.runFor( 1000 );
	await expect( current ).toHaveText( FIRST );
} );

test( 'with reduced motion: no rotation, previous and next', async ( {
	page,
} ) => {
	await page.emulateMedia( { reducedMotion: 'reduce' } );
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await expect(
		bar.getByRole( 'button', { name: 'Pause the messages' } )
	).toBeHidden();
	await expect( bar.locator( '.website-notice__slides' ) ).toHaveAttribute(
		'aria-live',
		'polite'
	);
	await page.clock.runFor( INTERVAL * 3 );
	await expect( current ).toHaveText( FIRST );
	await bar.getByRole( 'button', { name: 'Next message' } ).click();
	await expect( current ).toHaveText( SECOND );
} );

test( 'Review Focus 1: targets are transparent and at least 24 px', async ( {
	page,
} ) => {
	await openOnClock( page );
	const buttons = page.locator( BAR ).getByRole( 'button' );
	await expect( buttons ).toHaveCount( 3 );
	for ( const button of await buttons.all() ) {
		const box = ( await button.boundingBox() )!;
		expect( box.width ).toBeGreaterThanOrEqual( 24 );
		expect( box.height ).toBeGreaterThanOrEqual( 24 );
		await expect( button ).toHaveCSS(
			'background-color',
			'rgba(0, 0, 0, 0)'
		);
	}
} );

test( 'no layout shift while it loads and rotates', async ( { page } ) => {
	await recordLayoutShifts( page );
	await openOnClock( page );
	const bar = page.locator( BAR );
	const before = await bar.boundingBox();
	await page.clock.runFor( INTERVAL * 2 + 500 );
	await bar.getByRole( 'button', { name: 'Next message' } ).click();
	await page.mouse.move( 10, 500 );
	expect( await bar.boundingBox() ).toEqual( before );
	expect( await layoutShift( page ) ).toBe( 0 );
} );

test( 'axe', async ( { page } ) => {
	await openOnClock( page );
	await expectNoAxeViolations( page );
} );
```

`tests/e2e/dismiss.spec.ts`:

```ts
/**
 * The optional close button: it hides the bar, the bar stays hidden on the next page with no
 * flash, and it comes back when the messages change.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import {
	BAR,
	VISITOR,
	createMessage,
	heightVariable,
	layoutShift,
	recordLayoutShifts,
	resetSite,
	setSettings,
	themeOf,
} from './utils';

test.use( { storageState: VISITOR } );

test.beforeEach( async ( { requestUtils }, testInfo ) => {
	await resetSite( requestUtils, themeOf( testInfo ), { dismissible: true } );
	await createMessage( requestUtils, 'A message you can close' );
} );

test( 'closes, stays closed, returns when the messages change', async ( {
	page,
	requestUtils,
} ) => {
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toHaveAttribute( 'data-website-notice-ready', '' );
	await bar.getByRole( 'button', { name: 'Close announcements' } ).click();
	await expect( bar ).toBeHidden();
	expect( await heightVariable( page ) ).toBe( '0px' );
	expect(
		await page.evaluate(
			() =>
				!! document.activeElement?.closest(
					'.wp-block-website-notice-bar'
				)
		)
	).toBe( false );

	await recordLayoutShifts( page );
	await page.reload();
	await expect( page.locator( 'html' ) ).toHaveClass(
		/\bwebsite-notice-dismissed\b/
	);
	await expect( bar ).toBeHidden();
	expect( await layoutShift( page ) ).toBe( 0 );

	await createMessage( requestUtils, 'A new message' );
	await page.reload();
	await expect( bar ).toBeVisible();
} );

test( 'no close button unless the setting is on', async ( {
	page,
	requestUtils,
} ) => {
	await setSettings( requestUtils, { dismissible: false } );
	await page.goto( '/' );
	await expect(
		page.locator( BAR ).getByRole( 'button', { name: 'Close announcements' } )
	).toHaveCount( 0 );
} );
```

`tests/e2e/placement.spec.ts`:

```ts
/**
 * Placement: the block in a block theme's header with automatic placement prints one bar;
 * manual placement prints the bar only where the shortcode is; the block's editor preview.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import {
	BAR,
	VISITOR,
	createMessage,
	deleteMessages,
	resetSite,
	setSettings,
	themeOf,
} from './utils';

test.describe( 'on the front end', () => {
	test.use( { storageState: VISITOR } );

	test.beforeEach( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		await createMessage( requestUtils, 'A placed message' );
	} );

	test( 'the block in the header, automatic placement: one bar', async ( {
		page,
		requestUtils,
	}, testInfo ) => {
		test.skip(
			themeOf( testInfo ) !== 'twentytwentyfive',
			'Block themes only'
		);
		const path = '/wp/v2/template-parts/twentytwentyfive//header';
		const part = await requestUtils.rest< { content: { raw: string } } >( {
			path,
			params: { context: 'edit' },
		} );
		await requestUtils.rest( {
			method: 'POST',
			path,
			data: {
				content: `<!-- wp:website-notice/bar /-->\n${ part.content.raw }`,
			},
		} );
		await page.goto( '/' );
		await expect( page.locator( BAR ) ).toHaveCount( 1 );
		await expect( page.locator( `header ${ BAR }` ) ).toHaveCount( 1 );
	} );

	test( 'automatic placement: at the top of the page', async ( { page } ) => {
		await page.goto( '/' );
		const first = await page.evaluate(
			() =>
				document.querySelector( '.wp-block-website-notice-bar' )
					?.previousElementSibling?.tagName ?? 'NONE'
		);
		// Only scripts, links or nothing come before the bar in <body>.
		expect( [ 'NONE', 'SCRIPT', 'LINK', 'STYLE' ] ).toContain( first );
	} );

	test( 'manual placement: only where the shortcode is', async ( {
		page,
		requestUtils,
	} ) => {
		await setSettings( requestUtils, { placement: 'manual' } );
		await page.goto( '/' );
		await expect( page.locator( BAR ) ).toHaveCount( 0 );
		const created = ( await requestUtils.createPage( {
			title: 'Shortcode',
			content: '[website_notice]',
			status: 'publish',
		} ) ) as unknown as { link: string };
		await page.goto( created.link );
		await expect( page.locator( BAR ) ).toHaveCount( 1 );
	} );
} );

test( 'the editor shows a placeholder without messages', async ( {
	admin,
	editor,
	requestUtils,
}, testInfo ) => {
	test.skip(
		themeOf( testInfo ) !== 'twentytwentyfive',
		'The editor is the same in both themes'
	);
	await resetSite( requestUtils, themeOf( testInfo ) );
	await deleteMessages( requestUtils );
	await admin.createNewPost();
	await editor.insertBlock( { name: 'website-notice/bar' } );
	await expect(
		editor.canvas.getByText( 'No message is shown today.' )
	).toBeVisible();
} );
```

(Both themes print their skip link after `wp_body_open`, so nothing visible comes before the bar.)

- [ ] **Step 3: Run the browser tests to see them fail**

Run: `npm run build && npm run test:e2e`
Expected: the slider tests FAIL (the bar never gets `is-ready`: there's no `view.js`); the height and close tests FAIL (no `bar.js`). "no bar", "plain text", "underlined", "placement" and "editor placeholder" may already pass.

- [ ] **Step 4: Write the scripts**

`src/bar/view.js` (Evathlon's `view.js`, store renamed):

```js
/**
 * The slider: each message shows for a few seconds. Rotation stops while the pointer is over
 * the bar, while keyboard focus is inside it, after the pause button, and always when the
 * visitor prefers reduced motion. Each message gets a full turn from the moment it shows or the
 * visitor lets go of the bar. While it rotates, changes aren't announced; after the visitor's
 * own action they are (aria-live). WebsiteNotice\Block renders the same state first.
 */
import {
	store,
	getContext,
	getElement,
	withScope,
} from '@wordpress/interactivity';

// How often the slider checks whether the current message's turn is over, in milliseconds.
const TICK = 500;

/**
 * Whether the slider rotates. Block::rotating() has the same rule.
 *
 * @param {Object} context The slider's context.
 * @return {boolean} Whether it rotates.
 */
const rotating = ( context ) =>
	! context.stopped &&
	! context.hovered &&
	! context.focused &&
	! context.reduced;

/**
 * Starts the current message's turn again.
 *
 * @param {Object} context The slider's context.
 */
const restart = ( context ) => {
	context.since = Date.now();
};

/**
 * Shows another message, for a full turn.
 *
 * @param {Object} context The slider's context.
 * @param {number} step    1 for the next message, -1 for the previous one.
 */
const move = ( context, step ) => {
	context.current =
		( context.current + step + context.count ) % context.count;
	restart( context );
};

/**
 * Holds the slider, or lets go of it: either way, the message on show gets a full turn once
 * the slider rotates again.
 *
 * @param {Object}  context The slider's context.
 * @param {string}  reason  "stopped", "hovered", "focused" or "reduced".
 * @param {boolean} value   Whether that reason holds now.
 */
const hold = ( context, reason, value ) => {
	context[ reason ] = value;
	restart( context );
};

const { state } = store( 'website-notice', {
	state: {
		get isCurrent() {
			const context = getContext();
			return context.index === context.current;
		},
		get live() {
			return rotating( getContext() ) ? 'off' : 'polite';
		},
		get rotationLabel() {
			return getContext().stopped ? state.playLabel : state.pauseLabel;
		},
	},
	actions: {
		previous() {
			move( getContext(), -1 );
		},
		next() {
			move( getContext(), 1 );
		},
		toggle() {
			const context = getContext();
			hold( context, 'stopped', ! context.stopped );
		},
		hover() {
			hold( getContext(), 'hovered', true );
		},
		unhover() {
			hold( getContext(), 'hovered', false );
		},
		focus() {
			hold( getContext(), 'focused', true );
		},
		blur( event ) {
			if ( ! getElement().ref.contains( event.relatedTarget ) ) {
				hold( getContext(), 'focused', false );
			}
		},
	},
	callbacks: {
		start() {
			const context = getContext();
			const motion = window.matchMedia(
				'(prefers-reduced-motion: reduce)'
			);
			const onMotion = withScope( ( event ) => {
				hold( context, 'reduced', event.matches );
			} );
			context.reduced = motion.matches;
			restart( context );
			motion.addEventListener( 'change', onMotion );
			const timer = window.setInterval(
				withScope( () => {
					if (
						rotating( context ) &&
						Date.now() - context.since >= context.interval
					) {
						move( context, 1 );
					}
				} ),
				TICK
			);
			context.ready = true;
			// The runtime calls this when the bar leaves the page.
			return () => {
				window.clearInterval( timer );
				motion.removeEventListener( 'change', onMotion );
			};
		},
	},
} );
```

`src/bar/bar.js`:

```js
/**
 * Keeps --website-notice-height on <html> equal to the bar's height (0px once it is closed), so
 * a theme can offset a sticky header, and makes the close button work: the bar stays closed in
 * this browser until the messages change (their key, set by the server). Loaded wherever the
 * bar is printed.
 */
( () => {
	const DISMISSED = 'website-notice-dismissed';
	const root = document.documentElement;
	const bar = document.querySelector( '.wp-block-website-notice-bar' );
	const setHeight = ( pixels ) =>
		root.style.setProperty( '--website-notice-height', `${ pixels }px` );

	if ( ! bar || root.classList.contains( DISMISSED ) ) {
		setHeight( 0 );
		return;
	}

	const measure = () => setHeight( bar.getBoundingClientRect().height );
	measure();
	new window.ResizeObserver( measure ).observe( bar );

	const close = bar.querySelector( '.website-notice__close' );
	if ( close ) {
		close.addEventListener( 'click', () => {
			try {
				window.localStorage.setItem(
					DISMISSED,
					bar.dataset.websiteNoticeKey || ''
				);
			} catch {
				// Storage blocked: the bar is closed for this page only.
			}
			// Focus moves to the next thing the visitor can use after the bar.
			const focusable = [
				...document.querySelectorAll(
					'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
				),
			].find(
				( element ) =>
					// eslint-disable-next-line no-bitwise
					bar.compareDocumentPosition( element ) &
						window.Node.DOCUMENT_POSITION_FOLLOWING &&
					! bar.contains( element ) &&
					element.getClientRects().length > 0
			);
			root.classList.add( DISMISSED );
			setHeight( 0 );
			if ( focusable ) {
				focusable.focus();
			} else {
				document.body.setAttribute( 'tabindex', '-1' );
				document.body.focus();
			}
		} );
	}

	bar.setAttribute( 'data-website-notice-ready', '' );
} )();
```

Modify `src/bar/block.json`: add after the `"style"` line (add a comma after it):

```json
	"viewScript": "file:./bar.js",
	"viewScriptModule": "file:./view.js"
```

- [ ] **Step 5: Build and run every test**

Run: `npm run build && npm run test:php && npm run test:e2e`
Expected: all PASS in both projects (`block-theme`, `classic-theme`). If Twenty Twenty-One fails "Review Focus 1" (a theme background or border on the buttons or focused link), raise the selector in `src/bar/style.css` (the repeated-class rules) until it wins; never change the test's expectation.

- [ ] **Step 6: Lint**

Run: `npm run lint`
Expected: clean.

- [ ] **Step 7: Commit**

```bash
git add playwright.config.ts tests/e2e src/bar/view.js src/bar/bar.js src/bar/block.json src/bar/style.css
git commit -m "Add the slider, height variable and close button, with browser tests on both themes

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---
### Task 8: The message's settings box and the list columns (`Admin\Fields`)

**Files:**
- Create: `includes/Admin/Fields.php`
- Modify: `includes/Plugin.php` (add `Admin\Fields::init();` after `Placement::init();`)
- Test: `tests/phpunit/class-fields-test.php`

**Interfaces:**
- Consumes: `PostType::NAME`, `PostType::ACTIVE`, `PostType::START`, `PostType::END`, `Messages::text()`, `Messages::shows()`.
- Produces: `WebsiteNotice\Admin\Fields` with `NONCE = 'website_notice_fields'`; `init(): void`, `add_box(): void`, `render( \WP_Post $post ): void`, `save( int $post_id ): void`, `columns( array $columns ): array`, `column( string $column, int $post_id ): void`. Form field names: `website_notice_active`, `website_notice_start`, `website_notice_end`. Column keys: `website_notice_message`, `website_notice_shown`.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-fields-test.php` (ported from Evathlon's `class-promo-fields-test.php`):

```php
<?php
/**
 * The message's settings box and the list's columns (Admin\Fields).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Admin\Fields;
use WebsiteNotice\PostType;
use WP_UnitTestCase;

/**
 * The box, saving it, and the two columns.
 */
final class Fields_Test extends WP_UnitTestCase {

	/**
	 * Meta boxes and list tables live in the admin's includes.
	 */
	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/template.php';
	}

	/**
	 * A site in Athens with day/month/year dates; no form submitted.
	 */
	public function set_up(): void {
		parent::set_up();
		update_option( 'timezone_string', 'Europe/Athens' );
		update_option( 'date_format', 'j/n/Y' );
		$_POST = array();
	}

	/**
	 * Clean up the form.
	 */
	public function tear_down(): void {
		$_POST = array();
		parent::tear_down();
	}

	/**
	 * The box replaces WordPress's Custom Fields box.
	 */
	public function test_box_replaces_custom_fields(): void {
		global $wp_meta_boxes;
		add_meta_box( 'postcustom', 'Custom Fields', '__return_null', PostType::NAME, 'normal' );
		Fields::add_box();

		$this->assertArrayHasKey( 'website-notice-fields', $wp_meta_boxes[ PostType::NAME ]['normal']['high'] );
		$this->assertFalse( $wp_meta_boxes[ PostType::NAME ]['normal']['default']['postcustom'] );
	}

	/**
	 * The box: Active, From, Until, with labels and help naming the site's time zone.
	 */
	public function test_box_shows_the_fields(): void {
		$id   = $this->message(
			array(
				PostType::ACTIVE => true,
				PostType::START  => '2026-10-01',
			)
		);
		$html = $this->box( $id );

		$this->assertMatchesRegularExpression( '#<input type="checkbox" id="website-notice-active" name="website_notice_active" value="1"[^>]*checked#', $html );
		$this->assertStringContainsString( '<label for="website-notice-active">Active</label>', $html );
		$this->assertStringContainsString( 'name="website_notice_start" value="2026-10-01"', $html );
		$this->assertStringContainsString( 'name="website_notice_end" value=""', $html );
		$this->assertStringContainsString( 'Europe/Athens', $html );
		$this->assertStringContainsString( 'name="' . Fields::NONCE . '"', $html );
		$this->assertStringNotContainsString( 'notice-warning', $html );
	}

	/**
	 * A warning when the end date is before the start date.
	 */
	public function test_box_warns_when_the_end_is_before_the_start(): void {
		$id = $this->message(
			array(
				PostType::START => '2026-10-20',
				PostType::END   => '2026-10-10',
			)
		);

		$this->assertStringContainsString( 'notice-warning', $this->box( $id ) );
	}

	/**
	 * Saving with a valid nonce by someone who may edit the message.
	 */
	public function test_save(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id    = $this->message();
		$_POST = array(
			Fields::NONCE           => wp_create_nonce( Fields::NONCE ),
			'website_notice_active' => '1',
			'website_notice_start'  => '2026-10-01',
			'website_notice_end'    => 'next week',
		);
		Fields::save( $id );

		$this->assertTrue( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );
		$this->assertSame( '2026-10-01', get_post_meta( $id, PostType::START, true ) );
		$this->assertSame( '', get_post_meta( $id, PostType::END, true ) );

		$_POST = array( Fields::NONCE => wp_create_nonce( Fields::NONCE ) );
		Fields::save( $id );
		$this->assertFalse( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );
	}

	/**
	 * Nothing is saved without the nonce, or by someone who may not edit the message.
	 */
	public function test_no_save_without_nonce_or_permission(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id    = $this->message();
		$_POST = array( 'website_notice_active' => '1' );
		Fields::save( $id );
		$this->assertFalse( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$_POST = array(
			Fields::NONCE           => wp_create_nonce( Fields::NONCE ),
			'website_notice_active' => '1',
		);
		Fields::save( $id );
		$this->assertFalse( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );
	}

	/**
	 * "Message" after the name, "Shown today" before the date.
	 */
	public function test_columns(): void {
		$columns = Fields::columns(
			array(
				'cb'    => '<input type="checkbox">',
				'title' => 'Title',
				'date'  => 'Date',
			)
		);

		$this->assertSame( array( 'cb', 'title', 'website_notice_message', 'website_notice_shown', 'date' ), array_keys( $columns ) );
		$this->assertSame( 'Message', $columns['website_notice_message'] );
		$this->assertSame( 'Shown today', $columns['website_notice_shown'] );
	}

	/**
	 * The message as plain text; Yes or No, then its dates in the site's format.
	 */
	public function test_column_content(): void {
		$id = $this->message( array( PostType::ACTIVE => true ), '<p>Sale &amp; <strong>more</strong></p>' );
		$this->assertSame( 'Sale &amp; more', $this->column( 'website_notice_message', $id ) );
		$this->assertSame( 'Yes', $this->column( 'website_notice_shown', $id ) );

		update_post_meta( $id, PostType::START, '2020-10-01' );
		$this->assertSame( 'Yes<br><span class="description">From 1/10/2020</span>', $this->column( 'website_notice_shown', $id ) );

		update_post_meta( $id, PostType::END, '2020-10-31' );
		$this->assertSame( 'No<br><span class="description">1/10/2020 – 31/10/2020</span>', $this->column( 'website_notice_shown', $id ) );

		delete_post_meta( $id, PostType::START );
		$this->assertSame( 'No<br><span class="description">Until 31/10/2020</span>', $this->column( 'website_notice_shown', $id ) );
	}

	/**
	 * A message.
	 *
	 * @param array  $meta    Field => value.
	 * @param string $content Its content.
	 * @return int Its ID.
	 */
	private function message( array $meta = array(), string $content = 'A message' ): int {
		return self::factory()->post->create(
			array(
				'post_type'    => PostType::NAME,
				'post_content' => $content,
				'meta_input'   => $meta,
			)
		);
	}

	/**
	 * The box's HTML.
	 *
	 * @param int $id The message.
	 */
	private function box( int $id ): string {
		ob_start();
		Fields::render( get_post( $id ) );
		return (string) ob_get_clean();
	}

	/**
	 * A column's HTML.
	 *
	 * @param string $column The column.
	 * @param int    $id     The message.
	 */
	private function column( string $column, int $id ): string {
		ob_start();
		Fields::column( $column, $id );
		return (string) ob_get_clean();
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Fields_Test`
Expected: FAIL with `Class "WebsiteNotice\Admin\Fields" not found`.

- [ ] **Step 3: Write `Admin\Fields`**

`includes/Admin/Fields.php` (Evathlon's `PromoFields`, renamed; dates in the site's format):

```php
<?php
/**
 * The message's settings box, and the list's "Message" and "Shown today" columns.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Admin;

use DateTimeImmutable;
use WebsiteNotice\Messages;
use WebsiteNotice\PostType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Under the message: Active and the optional dates. Each value is cleaned by its field's own
 * sanitising (PostType).
 */
final class Fields {

	/**
	 * The nonce's action and field name.
	 */
	public const NONCE = 'website_notice_fields';

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_action( 'add_meta_boxes_' . PostType::NAME, array( self::class, 'add_box' ) );
		add_action( 'save_post_' . PostType::NAME, array( self::class, 'save' ) );
		add_filter( 'manage_' . PostType::NAME . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . PostType::NAME . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
	}

	/**
	 * Adds the box under the message, in place of WordPress's "Custom Fields" box: that one
	 * would show the raw fields and save them too. Runs on `add_meta_boxes_website_notice`.
	 */
	public static function add_box(): void {
		remove_meta_box( 'postcustom', PostType::NAME, 'normal' );
		add_meta_box( 'website-notice-fields', __( 'Message settings', 'website-notice' ), array( self::class, 'render' ), PostType::NAME, 'normal', 'high' );
	}

	/**
	 * The box: Active and the dates, each with its label and help.
	 *
	 * @param WP_Post $post The message.
	 */
	public static function render( WP_Post $post ): void {
		$start = (string) get_post_meta( $post->ID, PostType::START, true );
		$end   = (string) get_post_meta( $post->ID, PostType::END, true );
		wp_nonce_field( self::NONCE, self::NONCE );
		printf(
			'<p><input type="checkbox" id="website-notice-active" name="website_notice_active" value="1" aria-describedby="website-notice-active-help"%1$s> <label for="website-notice-active">%2$s</label></p><p class="description" id="website-notice-active-help">%3$s</p>',
			checked( rest_sanitize_boolean( get_post_meta( $post->ID, PostType::ACTIVE, true ) ), true, false ),
			esc_html__( 'Active', 'website-notice' ),
			esc_html__( 'Shown in the bar while active and between its dates.', 'website-notice' )
		);
		printf(
			'<p><label for="website-notice-start">%1$s</label><br><input type="date" id="website-notice-start" name="website_notice_start" value="%2$s" aria-describedby="website-notice-dates-help"></p><p><label for="website-notice-end">%3$s</label><br><input type="date" id="website-notice-end" name="website_notice_end" value="%4$s" aria-describedby="website-notice-dates-help"></p><p class="description" id="website-notice-dates-help">%5$s</p>',
			esc_html__( 'From (optional)', 'website-notice' ),
			esc_attr( $start ),
			esc_html__( 'Until (optional)', 'website-notice' ),
			esc_attr( $end ),
			/* translators: %s: the site's time zone, e.g. Europe/Athens or UTC+3. */
			esc_html( sprintf( __( 'Empty: no limit. The message shows on both dates, in the site’s time zone (%s).', 'website-notice' ), wp_timezone_string() ) )
		);
		if ( '' !== $start && '' !== $end && $end < $start ) {
			printf( '<div class="notice notice-warning inline"><p>%s</p></div>', esc_html__( 'The end date is before the start date: the message won’t show.', 'website-notice' ) );
		}
	}

	/**
	 * Saves the box's fields. Runs on `save_post_website_notice`.
	 *
	 * @param int $post_id The message.
	 */
	public static function save( int $post_id ): void {
		$nonce = isset( $_POST[ self::NONCE ] ) ? sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked above; each field's own sanitising cleans it (PostType).
		$field = static fn ( string $key ): mixed => isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		update_post_meta( $post_id, PostType::ACTIVE, ! empty( $field( 'website_notice_active' ) ) );
		update_post_meta( $post_id, PostType::START, $field( 'website_notice_start' ) );
		update_post_meta( $post_id, PostType::END, $field( 'website_notice_end' ) );
	}

	/**
	 * Adds "Message" after the name and "Shown today" before the date. Filters
	 * `manage_website_notice_posts_columns`.
	 *
	 * @param array<string, string> $columns Column key => heading.
	 * @return array<string, string>
	 */
	public static function columns( array $columns ): array {
		$columns = self::insert( $columns, 'title', 1, array( 'website_notice_message' => __( 'Message', 'website-notice' ) ) );
		return self::insert( $columns, 'date', 0, array( 'website_notice_shown' => __( 'Shown today', 'website-notice' ) ) );
	}

	/**
	 * The message as plain text; "Yes" or "No", then the dates. Runs on
	 * `manage_website_notice_posts_custom_column`.
	 *
	 * @param string $column  The column's key.
	 * @param int    $post_id The message.
	 */
	public static function column( string $column, int $post_id ): void {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( 'website_notice_message' === $column ) {
			echo esc_html( Messages::text( $post ) );
			return;
		}
		if ( 'website_notice_shown' !== $column ) {
			return;
		}
		$dates = self::dates( $post_id );
		printf(
			'%1$s%2$s',
			esc_html( Messages::shows( $post ) ? __( 'Yes', 'website-notice' ) : __( 'No', 'website-notice' ) ),
			'' === $dates ? '' : '<br><span class="description">' . esc_html( $dates ) . '</span>'
		);
	}

	/**
	 * Columns put next to another one, or at the end without it.
	 *
	 * @param array<string, string> $columns Column key => heading.
	 * @param string                $key     The column to put them next to.
	 * @param int                   $after   0: before it, 1: after it.
	 * @param array<string, string> $added   The columns to put in.
	 * @return array<string, string>
	 */
	private static function insert( array $columns, string $key, int $after, array $added ): array {
		$at = array_search( $key, array_keys( $columns ), true );
		if ( false === $at ) {
			return $columns + $added;
		}
		return array_slice( $columns, 0, $at + $after, true ) + $added + array_slice( $columns, $at + $after, null, true );
	}

	/**
	 * A message's dates for the list: "1/10/2026 – 31/10/2026", "From …", "Until …", or "".
	 *
	 * @param int $post_id The message.
	 */
	private static function dates( int $post_id ): string {
		$start = self::date( (string) get_post_meta( $post_id, PostType::START, true ) );
		$end   = self::date( (string) get_post_meta( $post_id, PostType::END, true ) );
		if ( '' !== $start && '' !== $end ) {
			/* translators: 1: start date, 2: end date. */
			return sprintf( __( '%1$s – %2$s', 'website-notice' ), $start, $end );
		}
		if ( '' !== $start ) {
			/* translators: %s: a date. */
			return sprintf( __( 'From %s', 'website-notice' ), $start );
		}
		if ( '' !== $end ) {
			/* translators: %s: a date. */
			return sprintf( __( 'Until %s', 'website-notice' ), $end );
		}
		return '';
	}

	/**
	 * A stored date in the site's date format; "" for "".
	 *
	 * @param string $date YYYY-MM-DD.
	 */
	private static function date( string $date ): string {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $parsed ? (string) wp_date( (string) get_option( 'date_format' ), $parsed->getTimestamp(), wp_timezone() ) : '';
	}
}
```

Modify `includes/Plugin.php`: add `Admin\Fields::init();` after `Placement::init();`.

Note on `test_column_content`: the column prints `esc_html()` output, so the text `Sale & more` is printed as `Sale &amp; more` (the assertion expects that).

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php`
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Commit**

```bash
git add includes/Admin/Fields.php includes/Plugin.php tests/phpunit/class-fields-test.php
git commit -m "Add the message settings box and the list columns

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 9: The classic editor for messages (`Admin\Editor`)

**Files:**
- Create: `includes/Admin/Editor.php`
- Modify: `includes/Plugin.php` (add `Admin\Editor::init();` after `Admin\Fields::init();`)
- Test: `tests/phpunit/class-editor-test.php`

**Interfaces:**
- Consumes: `PostType::NAME`.
- Produces: `WebsiteNotice\Admin\Editor::init(): void`, `block_editor( bool $use_block_editor, string $post_type ): bool`, `help( \WP_Post $post ): void`.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-editor-test.php`:

```php
<?php
/**
 * The classic editor for messages (Admin\Editor).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Admin\Editor;
use WebsiteNotice\PostType;
use WP_UnitTestCase;

/**
 * No block editor for messages; a help line under the name.
 */
final class Editor_Test extends WP_UnitTestCase {

	/**
	 * Messages use the classic editor; other types keep theirs.
	 */
	public function test_block_editor_off_for_messages_only(): void {
		$this->assertFalse( apply_filters( 'use_block_editor_for_post_type', true, PostType::NAME ) );
		$this->assertTrue( apply_filters( 'use_block_editor_for_post_type', true, 'post' ) );
	}

	/**
	 * The help line says what shows in the bar, only on a message's screen.
	 */
	public function test_help_only_for_messages(): void {
		ob_start();
		Editor::help( get_post( self::factory()->post->create( array( 'post_type' => PostType::NAME ) ) ) );
		$help = (string) ob_get_clean();

		$this->assertStringContainsString( 'Only bold, italic, links and text colour are shown', $help );

		ob_start();
		Editor::help( get_post( self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );
		$this->assertSame( '', (string) ob_get_clean() );
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Editor_Test`
Expected: FAIL: `test_block_editor_off_for_messages_only` with `Failed asserting that true is false`, `test_help_only_for_messages` with `Class "WebsiteNotice\Admin\Editor" not found`.

- [ ] **Step 3: Write `Admin\Editor`**

`includes/Admin/Editor.php`:

```php
<?php
/**
 * The message's editor: WordPress's classic editor, with all its buttons.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Admin;

use WebsiteNotice\PostType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Messages are written in the classic editor: the type is in the REST API, so without this the
 * block editor would open. Whatever is written, the bar keeps only bold, italic, links and
 * coloured text (Messages::html()); the help line says so.
 */
final class Editor {

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function init(): void {
		add_filter( 'use_block_editor_for_post_type', array( self::class, 'block_editor' ), 10, 2 );
		add_action( 'edit_form_after_title', array( self::class, 'help' ) );
	}

	/**
	 * No block editor for messages. Filters `use_block_editor_for_post_type`.
	 *
	 * @param bool   $use_block_editor Whether the post type uses the block editor.
	 * @param string $post_type        The post type.
	 */
	public static function block_editor( bool $use_block_editor, string $post_type ): bool {
		return PostType::NAME === $post_type ? false : $use_block_editor;
	}

	/**
	 * Under the name: what the editor below is for, and what shows. Runs on
	 * `edit_form_after_title`.
	 *
	 * @param WP_Post $post The post being edited.
	 */
	public static function help( WP_Post $post ): void {
		if ( PostType::NAME !== $post->post_type ) {
			return;
		}
		printf(
			'<p class="description" id="website-notice-message-help">%s</p>',
			esc_html__( 'The message, as shown in the bar, on one line. Only bold, italic, links and text colour are shown; images, headings and lists are left out.', 'website-notice' )
		);
	}
}
```

Modify `includes/Plugin.php`: add `Admin\Editor::init();` after `Admin\Fields::init();`.

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php`
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Commit**

```bash
git add includes/Admin/Editor.php includes/Plugin.php tests/phpunit/class-editor-test.php
git commit -m "Use the classic editor for messages, with a help line

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 10: The settings page (`Admin\SettingsPage`)

**Files:**
- Create: `includes/Admin/SettingsPage.php`
- Modify: `includes/Plugin.php` (add `Admin\SettingsPage::init();` after `Admin\Editor::init();`)
- Test: `tests/phpunit/class-settings-page-test.php`

**Interfaces:**
- Consumes: `Settings::OPTION`, `Settings::GROUP`, `Settings::SECONDS_MIN`, `Settings::SECONDS_MAX`, `Settings::all()`, `Settings::labels()`, `Settings::contrast_ratio()`, `PostType::NAME`.
- Produces: `WebsiteNotice\Admin\SettingsPage` with `SLUG = 'website-notice-settings'`, `SECTION = 'website_notice_main'`, `PARENT = 'edit.php?post_type=website_notice'`; `init(): void`, `add_page(): void`, `add_page_hook(): string` (the hook suffix from `add_submenu_page()`, adding the page first if needed), `fields(): void`, `render(): void`, `field( array $args ): void`, `assets( string $hook ): void`, `links( array $links ): array`, `url(): string`.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-settings-page-test.php`:

```php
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
		$this->assertStringContainsString( '[website_notice]', $html );
		$this->assertStringContainsString( 'website_notice();', $html );
		// An unchecked checkbox sends nothing: the hidden 0 makes "off" a real value.
		$this->assertStringContainsString( '<input type="hidden" name="website_notice_settings[dismissible]" value="0">', $html );
		$this->assertStringContainsString( '<input type="hidden" name="website_notice_settings[delete_on_uninstall]" value="0">', $html );
		$this->assertStringNotContainsString( 'contrast ratio', $html );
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
		wp_dequeue_script( 'wp-color-picker' );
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

		$this->assertStringContainsString( SettingsPage::url(), $links[0] );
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
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Settings_Page_Test`
Expected: FAIL with `Class "WebsiteNotice\Admin\SettingsPage" not found`.

- [ ] **Step 3: Write `Admin\SettingsPage`**

`includes/Admin/SettingsPage.php`:

```php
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
```

Note: the test asserts `name="website_notice_settings[background]" value="#1e1e1e"` but the field prints `id` before `name`; the asserted substring is still contiguous (`name="…" value="…"`). Likewise the seconds regex matches the printed order `type, id, name, value, min, max`.

Modify `includes/Plugin.php`: add `Admin\SettingsPage::init();` after `Admin\Editor::init();`.

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php`
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Check it by eye**

Run: `npx wp-env run cli wp post create --post_type=website_notice --post_status=publish --post_title=Test --post_content='Hello <a href="/">there</a>' --meta_input='{"website_notice_active":true}'`
Open `http://localhost:8888/wp-admin/edit.php?post_type=website_notice&page=website-notice-settings` (admin / password): the fields show, the colour pickers work, saving keeps values, an invalid seconds value shows an error, and `http://localhost:8888/` shows the bar.

- [ ] **Step 6: Commit**

```bash
git add includes/Admin/SettingsPage.php includes/Plugin.php tests/phpunit/class-settings-page-test.php
git commit -m "Add the settings page

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 11: Updates from GitHub Releases (`Updater`)

**Files:**
- Create: `includes/Updater.php`
- Modify: `includes/Plugin.php` (add `Updater::init();` after `Admin\SettingsPage::init();`)
- Test: `tests/phpunit/class-updater-test.php`

**Interfaces:**
- Produces: `WebsiteNotice\Updater` with `REPOSITORY = 'yesinternet/website-notice'`, `SLUG = 'website-notice'`, `ASSET = 'website-notice.zip'`, `TRANSIENT = 'website_notice_update'`; `init(): void`; `check( mixed $update, array $plugin_data, string $plugin_file ): mixed` (filter `update_plugins_github.com`; core compares the returned `version` with the installed one and files it under `response` or `no_update`); `release(): ?array` (keys `version, package, url, notes, published, requires, requires_php, tested`); `parse( array $json ): ?array`; `info( mixed $result, string $action, mixed $args ): mixed` (filter `plugins_api`); `source( mixed $source, string $remote_source, mixed $upgrader, array $hook_extra = array() ): mixed` (filter `upgrader_source_selection`); `markdown( string $markdown ): string`. Uninstall (Task 12) deletes `TRANSIENT`.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-updater-test.php`:

```php
<?php
/**
 * Updates from GitHub Releases (Updater).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\Updater;
use WP_Error;
use WP_UnitTestCase;

/**
 * GitHub is never called: pre_http_request answers for it.
 */
final class Updater_Test extends WP_UnitTestCase {

	/**
	 * How many times "GitHub" was asked.
	 *
	 * @var int
	 */
	private int $calls = 0;

	/**
	 * No cached release, no "Check again".
	 */
	public function set_up(): void {
		parent::set_up();
		delete_site_transient( Updater::TRANSIENT );
		unset( $_GET['force-check'] );
		$this->calls = 0;
	}

	/**
	 * Clean up.
	 */
	public function tear_down(): void {
		unset( $_GET['force-check'] );
		parent::tear_down();
	}

	/**
	 * The filters core calls.
	 */
	public function test_hooks(): void {
		$this->assertSame( 10, has_filter( 'update_plugins_github.com', array( Updater::class, 'check' ) ) );
		$this->assertSame( 10, has_filter( 'plugins_api', array( Updater::class, 'info' ) ) );
		$this->assertSame( 10, has_filter( 'upgrader_source_selection', array( Updater::class, 'source' ) ) );
	}

	/**
	 * A newer release: its version, zip and requirements; cached for the next check.
	 */
	public function test_a_newer_release(): void {
		$this->github( 200, $this->release() );
		$update = $this->check();

		$this->assertSame( 'website-notice', $update['slug'] );
		$this->assertSame( '0.2.0', $update['version'] );
		$this->assertSame( 'https://github.com/yesinternet/website-notice/releases/download/v0.2.0/website-notice.zip', $update['package'] );
		$this->assertSame( 'https://github.com/yesinternet/website-notice/releases/tag/v0.2.0', $update['url'] );
		$this->assertSame( '6.8', $update['requires'] );
		$this->assertSame( '8.1', $update['requires_php'] );
		$this->assertSame( '7.2', $update['tested'] );

		$this->check();
		$this->assertSame( 1, $this->calls, 'The second check uses the cache.' );
	}

	/**
	 * The installed version: returned too, so core lists the plugin as up to date (with its
	 * auto-update controls).
	 */
	public function test_the_same_version(): void {
		$this->github( 200, $this->release( 'v0.1.0' ) );

		$this->assertSame( '0.1.0', $this->check()['version'] );
	}

	/**
	 * Requirements missing from the release notes come from the plugin's own headers.
	 */
	public function test_requirements_fall_back_to_the_headers(): void {
		$this->github( 200, array( 'body' => 'Just fixes.' ) + $this->release() );
		$update = $this->check();

		$this->assertSame( '6.8', $update['requires'] );
		$this->assertSame( '8.1', $update['requires_php'] );
		$this->assertSame( '', $update['tested'] );
	}

	/**
	 * Review Focus 3: GitHub refuses or fails: no update, and no new request for an hour.
	 */
	public function test_github_unavailable(): void {
		$this->github( 403, array( 'message' => 'API rate limit exceeded' ) );

		$this->assertFalse( $this->check() );
		$this->assertFalse( $this->check() );
		$this->assertSame( 1, $this->calls );
		$timeout = (int) get_option( '_site_transient_timeout_' . Updater::TRANSIENT ) - time();
		$this->assertLessThanOrEqual( HOUR_IN_SECONDS, $timeout );
		$this->assertGreaterThan( HOUR_IN_SECONDS - 60, $timeout );
	}

	/**
	 * A network error: no update.
	 */
	public function test_network_error(): void {
		add_filter(
			'pre_http_request',
			function () {
				++$this->calls;
				return new WP_Error( 'http_request_failed', 'timeout' );
			}
		);

		$this->assertFalse( $this->check() );
	}

	/**
	 * Releases that can't be installed are ignored.
	 *
	 * @dataProvider unusable_releases
	 *
	 * @param array $changes What differs from a good release.
	 */
	public function test_unusable_releases( array $changes ): void {
		$this->github( 200, $changes + $this->release() );

		$this->assertFalse( $this->check() );
	}

	/**
	 * Releases without a usable version or zip.
	 *
	 * @return array<string, array{0: array}>
	 */
	public static function unusable_releases(): array {
		return array(
			'no zip'           => array( array( 'assets' => array() ) ),
			'another zip'      => array( array( 'assets' => array( array( 'name' => 'source.zip', 'browser_download_url' => 'https://github.com/yesinternet/website-notice/releases/download/v0.2.0/source.zip' ) ) ) ),
			'zip off the repo' => array( array( 'assets' => array( array( 'name' => 'website-notice.zip', 'browser_download_url' => 'https://example.com/website-notice.zip' ) ) ) ),
			'beta tag'         => array( array( 'tag_name' => 'v0.2.0-beta' ) ),
			'pre-release'      => array( array( 'prerelease' => true ) ),
			'draft'            => array( array( 'draft' => true ) ),
		);
	}

	/**
	 * Bad JSON: no update.
	 */
	public function test_bad_json(): void {
		$this->github( 200, null, '{not json' );

		$this->assertFalse( $this->check() );
	}

	/**
	 * "Check again" asks GitHub again.
	 */
	public function test_check_again_skips_the_cache(): void {
		$this->github( 200, $this->release() );
		$this->check();
		$_GET['force-check'] = '1';
		$this->check();

		$this->assertSame( 2, $this->calls );
	}

	/**
	 * Other plugins' updates are left alone.
	 */
	public function test_other_plugins_untouched(): void {
		$this->assertSame( 'theirs', Updater::check( 'theirs', array(), 'hello.php' ) );
		$this->assertSame( 0, $this->calls );
	}

	/**
	 * "View details": the release, its notes as the changelog, cleaned.
	 */
	public function test_plugin_information(): void {
		$this->github( 200, array( 'body' => "## Changes\n\n- Something **new**\n- [Docs](https://example.com/) and [bad](javascript:alert(1))\n\nRequires at least: 6.8" ) + $this->release() );
		$info = Updater::info( false, 'plugin_information', (object) array( 'slug' => 'website-notice' ) );

		$this->assertSame( 'Website Notice', $info->name );
		$this->assertSame( '0.2.0', $info->version );
		$this->assertSame( 'https://github.com/yesinternet/website-notice/releases/download/v0.2.0/website-notice.zip', $info->download_link );
		$this->assertStringContainsString( '<h4>Changes</h4>', $info->sections['changelog'] );
		$this->assertStringContainsString( '<li>Something <strong>new</strong></li>', $info->sections['changelog'] );
		$this->assertStringContainsString( '<a href="https://example.com/">Docs</a>', $info->sections['changelog'] );
		$this->assertStringNotContainsString( 'javascript', $info->sections['changelog'] );
	}

	/**
	 * Other plugins' details are left alone.
	 */
	public function test_other_plugin_information_untouched(): void {
		$this->assertSame( 'theirs', Updater::info( 'theirs', 'plugin_information', (object) array( 'slug' => 'akismet' ) ) );
		$this->assertSame( 'theirs', Updater::info( 'theirs', 'query_plugins', (object) array() ) );
	}

	/**
	 * Review Focus 5: the unzipped folder is renamed to the folder the plugin is installed in.
	 */
	public function test_source_renamed_to_the_installed_folder(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		$remote = trailingslashit( get_temp_dir() ) . 'wn-' . wp_generate_password( 8, false );
		wp_mkdir_p( $remote . '/website-notice-0.2.0' );
		$ours = plugin_basename( WEBSITE_NOTICE_FILE );

		$source = Updater::source( $remote . '/website-notice-0.2.0/', $remote, null, array( 'plugin' => $ours ) );

		$this->assertSame( $remote . '/' . dirname( $ours ) . '/', $source );
		$this->assertDirectoryExists( $source );
		$this->assertSame( $source, Updater::source( $source, $remote, null, array( 'plugin' => $ours ) ) );
		$this->assertSame( '/tmp/x/', Updater::source( '/tmp/x/', '/tmp', null, array( 'plugin' => 'akismet/akismet.php' ) ) );
		global $wp_filesystem;
		$wp_filesystem->rmdir( $remote, true );
	}

	/**
	 * A good release, as GitHub's API returns it.
	 *
	 * @param string $tag The tag.
	 * @return array<string, mixed>
	 */
	private function release( string $tag = 'v0.2.0' ): array {
		return array(
			'tag_name'     => $tag,
			'draft'        => false,
			'prerelease'   => false,
			'html_url'     => 'https://github.com/yesinternet/website-notice/releases/tag/' . $tag,
			'published_at' => '2026-12-20T10:00:00Z',
			'body'         => "## Changes\n\n- Something new\n\nRequires at least: 6.8\nRequires PHP: 8.1\nTested up to: 7.2",
			'assets'       => array(
				array(
					'name'                 => 'website-notice.zip',
					'browser_download_url' => 'https://github.com/yesinternet/website-notice/releases/download/' . $tag . '/website-notice.zip',
				),
			),
		);
	}

	/**
	 * Answers requests to GitHub's API with this response, counting them.
	 *
	 * @param int         $code HTTP status.
	 * @param array|null  $json The body, as JSON.
	 * @param string|null $raw  The body as is, instead.
	 */
	private function github( int $code, ?array $json, ?string $raw = null ): void {
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) use ( $code, $json, $raw ) {
				if ( 'https://api.github.com/repos/yesinternet/website-notice/releases/latest' !== $url ) {
					return $pre;
				}
				++$this->calls;
				return array(
					'headers'  => array(),
					'body'     => $raw ?? wp_json_encode( $json ),
					'response' => array(
						'code'    => $code,
						'message' => '',
					),
					'cookies'  => array(),
				);
			},
			10,
			3
		);
	}

	/**
	 * Core's question for this plugin.
	 *
	 * @return mixed
	 */
	private function check(): mixed {
		return Updater::check(
			false,
			array(
				'Version'     => WEBSITE_NOTICE_VERSION,
				'RequiresWP'  => '6.8',
				'RequiresPHP' => '8.1',
			),
			plugin_basename( WEBSITE_NOTICE_FILE )
		);
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Updater_Test`
Expected: FAIL with `Class "WebsiteNotice\Updater" not found`.

- [ ] **Step 3: Write `Updater`**

`includes/Updater.php`:

```php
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
	 * @return mixed The update's data, false without one, or $update for other plugins.
	 */
	public static function check( mixed $update, array $plugin_data, string $plugin_file ): mixed {
		if ( plugin_basename( WEBSITE_NOTICE_FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = self::release();
		if ( null === $release ) {
			return false;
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
			return $result;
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
			static function ( array $match ): string {
				$url = esc_url( html_entity_decode( $match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				return '' === $url ? $match[1] : '<a href="' . $url . '">' . $match[1] . '</a>';
			},
			$text
		);
	}
}
```

Modify `includes/Plugin.php`: add `Updater::init();` after `Admin\SettingsPage::init();`.

Note: `[bad](javascript:alert(1))` — the link pattern stops at the first `)`, so the URL is `javascript:alert(1`, `esc_url()` returns `''`, and the text `bad` stays without a link; the trailing `)` stays as text. The test only asserts that `javascript` is gone, which holds.

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php`
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Commit**

```bash
git add includes/Updater.php includes/Plugin.php tests/phpunit/class-updater-test.php
git commit -m "Update the plugin from GitHub Releases

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 12: Uninstall

**Files:**
- Create: `includes/Uninstall.php`, `uninstall.php`
- Test: `tests/phpunit/class-uninstall-test.php`

**Interfaces:**
- Consumes: `PostType::NAME`, `Settings::OPTION`, `Updater::TRANSIENT`.
- Produces: `WebsiteNotice\Uninstall::run(): void`.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-uninstall-test.php`:

```php
<?php
/**
 * Deleting the plugin (Uninstall, uninstall.php).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\PostType;
use WebsiteNotice\Settings;
use WebsiteNotice\Uninstall;
use WebsiteNotice\Updater;
use WP_UnitTestCase;

/**
 * The option and the update cache always go; the messages only when the setting says so.
 */
final class Uninstall_Test extends WP_UnitTestCase {

	/**
	 * By default the messages stay.
	 */
	public function test_keeps_messages_by_default(): void {
		$id = $this->message( 'publish' );
		update_option( Settings::OPTION, array( 'seconds' => 10 ) );
		set_site_transient( Updater::TRANSIENT, array( 'version' => '0.2.0' ) );

		Uninstall::run();

		$this->assertFalse( get_option( Settings::OPTION ) );
		$this->assertFalse( get_site_transient( Updater::TRANSIENT ) );
		$this->assertNotNull( get_post( $id ) );
	}

	/**
	 * With the setting on, every message goes, in any status, with its fields; other posts stay.
	 */
	public function test_deletes_messages_when_asked(): void {
		$ids  = array( $this->message( 'publish' ), $this->message( 'draft' ), $this->message( 'trash' ) );
		$post = self::factory()->post->create();
		update_option( Settings::OPTION, array( 'delete_on_uninstall' => true ) );

		Uninstall::run();

		foreach ( $ids as $id ) {
			$this->assertNull( get_post( $id ), "Message $id" );
			$this->assertSame( array(), get_post_meta( $id ) );
		}
		$this->assertNotNull( get_post( $post ) );
		$this->assertFalse( get_option( Settings::OPTION ) );
	}

	/**
	 * uninstall.php runs only when WordPress uninstalls the plugin, and calls Uninstall::run().
	 */
	public function test_uninstall_file(): void {
		$file = (string) file_get_contents( dirname( __DIR__, 2 ) . '/uninstall.php' );

		$this->assertStringContainsString( "defined( 'WP_UNINSTALL_PLUGIN' ) || exit;", $file );
		$this->assertStringContainsString( '\WebsiteNotice\Uninstall::run();', $file );
	}

	/**
	 * A message with a field.
	 *
	 * @param string $status Its status.
	 * @return int Its ID.
	 */
	private function message( string $status ): int {
		return self::factory()->post->create(
			array(
				'post_type'   => PostType::NAME,
				'post_status' => $status,
				'meta_input'  => array( PostType::ACTIVE => true ),
			)
		);
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Uninstall_Test`
Expected: FAIL with `Class "WebsiteNotice\Uninstall" not found`.

- [ ] **Step 3: Write `Uninstall` and `uninstall.php`**

`includes/Uninstall.php`:

```php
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
```

`uninstall.php`:

```php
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
```

- [ ] **Step 4: Run the tests and the linter**

Run: `npm run test:php` then `npm run lint:php`
Expected: PASS; no PHPCS errors.

- [ ] **Step 5: Try it for real**

Run:

```bash
npx wp-env run cli wp option update website_notice_settings '{"delete_on_uninstall":true}' --format=json
npx wp-env run cli wp plugin deactivate website-notice
npx wp-env run cli wp plugin uninstall website-notice --skip-delete
npx wp-env run cli wp post list --post_type=website_notice --post_status=any --format=count
npx wp-env run cli wp option get website_notice_settings
npx wp-env run cli wp plugin activate website-notice
```

Expected: the count is `0`; `option get` fails with "Could not get 'website_notice_settings' option"; the plugin activates again (`--skip-delete` keeps the files).

- [ ] **Step 6: Commit**

```bash
git add includes/Uninstall.php uninstall.php tests/phpunit/class-uninstall-test.php
git commit -m "Clean up on uninstall: settings, update cache and optionally messages

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---
### Task 13: Translations (`.pot`, Greek)

**Files:**
- Create: `languages/website-notice.pot`, `languages/website-notice-el.po`, `languages/website-notice-el.mo`, `languages/website-notice-el.l10n.php`, `languages/website-notice-el-{md5}.json` (generated)
- Test: `tests/phpunit/class-translations-test.php`

**Interfaces:**
- Consumes: every string from Tasks 1–12, `Block::EDITOR_SCRIPT` translations path (`WEBSITE_NOTICE_DIR . 'languages'`), `Plugin::load_textdomain()`.

- [ ] **Step 1: Write the failing test**

`tests/phpunit/class-translations-test.php`:

```php
<?php
/**
 * The plugin's translations (languages/).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use PO;
use WP_UnitTestCase;

/**
 * Greek is complete and loads, for PHP and for the editor's script.
 */
final class Translations_Test extends WP_UnitTestCase {

	/**
	 * Every string in the template has a Greek translation.
	 */
	public function test_every_string_is_translated_into_greek(): void {
		require_once ABSPATH . WPINC . '/pomo/po.php';
		$pot = new PO();
		$this->assertTrue( $pot->import_from_file( WEBSITE_NOTICE_DIR . 'languages/website-notice.pot' ) );
		$greek = new PO();
		$this->assertTrue( $greek->import_from_file( WEBSITE_NOTICE_DIR . 'languages/website-notice-el.po' ) );

		$this->assertNotEmpty( $pot->entries );
		foreach ( $pot->entries as $key => $entry ) {
			$this->assertArrayHasKey( $key, $greek->entries, $entry->singular );
			$this->assertNotSame( '', (string) ( $greek->entries[ $key ]->translations[0] ?? '' ), $entry->singular );
		}
	}

	/**
	 * The compiled Greek strings load.
	 */
	public function test_greek_loads(): void {
		$this->assertTrue( load_textdomain( 'website-notice', WEBSITE_NOTICE_DIR . 'languages/website-notice-el.mo' ) );
		$this->assertSame( 'Ανακοινώσεις', __( 'Announcements', 'website-notice' ) );
		$this->assertSame( 'Επόμενο μήνυμα', __( 'Next message', 'website-notice' ) );
		unload_textdomain( 'website-notice' );
	}

	/**
	 * The editor script's Greek strings exist, under the name WordPress looks for.
	 */
	public function test_editor_script_translations(): void {
		$file = WEBSITE_NOTICE_DIR . 'languages/website-notice-el-' . md5( 'build/bar/index.js' ) . '.json';

		$this->assertFileExists( $file );
		$this->assertStringContainsString( 'Κανένα μήνυμα δεν εμφανίζεται σήμερα.', (string) file_get_contents( $file ) );
	}
}
```

- [ ] **Step 2: Run it to make sure it fails**

Run: `npm run test:php -- --filter Translations_Test`
Expected: FAIL (`import_from_file` returns false: the files don't exist).

- [ ] **Step 3: Generate the template**

Run: `npm run build && npm run make-pot`
Expected: `languages/website-notice.pot` lists the strings of `includes/`, `functions.php`, `website-notice.php` (header), `build/bar/block.json` (title, description, keywords) and `build/bar/index.js`.

- [ ] **Step 4: Write the Greek translation**

Copy the template and translate it:

```bash
cp languages/website-notice.pot languages/website-notice-el.po
```

In `languages/website-notice-el.po`, set the header lines `"Language: el\n"`, `"Plural-Forms: nplurals=2; plural=(n != 1);\n"`, `"Content-Type: text/plain; charset=UTF-8\n"`, and fill every `msgstr` from this table (for strings with a `msgctxt`, the context is in brackets). Keep placeholders (`%s`, `%1$d`, `%1$s`) exactly.

| msgid | msgstr |
|---|---|
| Website Notice | Website Notice |
| https://github.com/yesinternet/website-notice | https://github.com/yesinternet/website-notice |
| An accessible announcement bar above the site's header, for any theme: one message as text, several as a slider. | Μια προσβάσιμη μπάρα ανακοινώσεων πάνω από την κεφαλίδα του ιστότοπου, για κάθε θέμα: ένα μήνυμα ως κείμενο, περισσότερα εναλλάξ. |
| YES Internet | YES Internet |
| https://yesinternet.gr/ | https://yesinternet.gr/ |
| Messages | Μηνύματα |
| Message | Μήνυμα |
| Add New Message | Προσθήκη μηνύματος |
| Edit Message | Επεξεργασία μηνύματος |
| New Message | Νέο μήνυμα |
| View Message | Προβολή μηνύματος |
| Search Messages | Αναζήτηση μηνυμάτων |
| No messages found. | Δεν βρέθηκαν μηνύματα. |
| No messages found in Trash. | Δεν βρέθηκαν μηνύματα στα διαγραμμένα. |
| Message published. | Το μήνυμα δημοσιεύτηκε. |
| Message updated. | Το μήνυμα ενημερώθηκε. |
| Message scheduled. | Το μήνυμα προγραμματίστηκε. |
| Message reverted to draft. | Το μήνυμα επέστρεψε σε πρόχειρο. |
| Message saved. | Το μήνυμα αποθηκεύτηκε. |
| Message submitted. | Το μήνυμα υποβλήθηκε. |
| Message draft updated. | Το πρόχειρο του μηνύματος ενημερώθηκε. |
| Name (only in this list) | Όνομα (μόνο σε αυτή τη λίστα) |
| Seconds per message | Δευτερόλεπτα ανά μήνυμα |
| Placement | Θέση |
| Background colour | Χρώμα φόντου |
| Text colour | Χρώμα κειμένου |
| Alignment | Στοίχιση |
| Font size | Μέγεθος γραμμάτων |
| Close button | Κουμπί κλεισίματος |
| Uninstall | Απεγκατάσταση |
| %s: that value isn’t allowed, so the previous one was kept. | %s: αυτή η τιμή δεν επιτρέπεται, οπότε κρατήθηκε η προηγούμενη. |
| The text and background colours have a contrast ratio below 4.5:1, so some visitors may not be able to read the bar. | Τα χρώματα κειμένου και φόντου έχουν λόγο αντίθεσης κάτω από 4,5:1, οπότε κάποιοι επισκέπτες μπορεί να μη διαβάζουν τη μπάρα. |
| Pause the messages | Παύση μηνυμάτων |
| Play the messages | Συνέχεια μηνυμάτων |
| message [slide role description] | μήνυμα |
| %1$d of %2$d | %1$d από %2$d |
| Previous message | Προηγούμενο μήνυμα |
| Next message | Επόμενο μήνυμα |
| carousel [role description] | καρουζέλ |
| Announcements | Ανακοινώσεις |
| Close announcements | Κλείσιμο ανακοινώσεων |
| Message settings | Ρυθμίσεις μηνύματος |
| Active | Ενεργό |
| Shown in the bar while active and between its dates. | Εμφανίζεται στη μπάρα όσο είναι ενεργό και μέσα στις ημερομηνίες του. |
| From (optional) | Από (προαιρετικά) |
| Until (optional) | Έως (προαιρετικά) |
| Empty: no limit. The message shows on both dates, in the site’s time zone (%s). | Κενό: χωρίς όριο. Το μήνυμα εμφανίζεται και τις δύο ημερομηνίες, στη ζώνη ώρας του ιστότοπου (%s). |
| The end date is before the start date: the message won’t show. | Η ημερομηνία λήξης είναι πριν από την ημερομηνία έναρξης: το μήνυμα δεν θα εμφανιστεί. |
| Shown today | Εμφανίζεται σήμερα |
| Yes | Ναι |
| No | Όχι |
| %1$s – %2$s | %1$s – %2$s |
| From %s | Από %s |
| Until %s | Έως %s |
| The message, as shown in the bar, on one line. Only bold, italic, links and text colour are shown; images, headings and lists are left out. | Το μήνυμα, όπως εμφανίζεται στη μπάρα, σε μία γραμμή. Εμφανίζονται μόνο έντονα, πλάγια, σύνδεσμοι και χρώμα κειμένου· εικόνες, επικεφαλίδες και λίστες παραλείπονται. |
| Website Notice settings | Ρυθμίσεις Website Notice |
| Settings | Ρυθμίσεις |
| How long each message shows when there are several, from %1$d to %2$d seconds. | Πόση ώρα εμφανίζεται κάθε μήνυμα όταν είναι περισσότερα από ένα, από %1$d έως %2$d δευτερόλεπτα. |
| At the top of every page | Στην κορυφή κάθε σελίδας |
| Works with any theme that calls wp_body_open(), as almost all do. If the bar is also placed as a block, it shows only once. | Λειτουργεί με κάθε θέμα που καλεί τη wp_body_open(), όπως σχεδόν όλα. Αν η μπάρα έχει τοποθετηθεί και ως μπλοκ, εμφανίζεται μόνο μία φορά. |
| Only where I place it | Μόνο όπου την τοποθετώ |
| Block themes: add the Website Notice block to the header in Appearance → Editor. Classic themes: add %1$s to a page, or %2$s to a template. | Θέματα μπλοκ: προσθέστε το μπλοκ Website Notice στην κεφαλίδα, από Εμφάνιση → Επεξεργαστής. Κλασικά θέματα: προσθέστε το %1$s σε μια σελίδα ή το %2$s σε ένα πρότυπο. |
| Centre | Κέντρο |
| Start | Αρχή |
| Small | Μικρό |
| Normal | Κανονικό |
| Large | Μεγάλο |
| Let visitors close the bar | Οι επισκέπτες μπορούν να κλείνουν τη μπάρα |
| Remembered in their browser until the messages change. | Το θυμάται ο φυλλομετρητής τους μέχρι να αλλάξουν τα μηνύματα. |
| Delete all messages when the plugin is deleted | Διαγραφή όλων των μηνυμάτων όταν διαγράφεται το πρόσθετο |
| The settings are always deleted. | Οι ρυθμίσεις διαγράφονται πάντα. |
| The update could not be moved into the plugin’s folder. | Η ενημέρωση δεν μπόρεσε να μεταφερθεί στον φάκελο του πρόσθετου. |
| No message is shown today. | Κανένα μήνυμα δεν εμφανίζεται σήμερα. |
| Edit the messages | Επεξεργασία μηνυμάτων |
| The announcements switched on for today: one as text, several as a slider. | Οι ανακοινώσεις που είναι ενεργές σήμερα: μία ως κείμενο, περισσότερες εναλλάξ. |
| announcement [block keyword] | ανακοίνωση |
| notice [block keyword] | ειδοποίηση |
| promo [block keyword] | προσφορά |
| bar [block keyword] | μπάρα |

If the template has a string not in this table (a later change), translate it in the same plain style; the test fails until every string has a translation.

- [ ] **Step 5: Compile**

Run:

```bash
npx wp-env run cli --env-cwd=wp-content/plugins/website-notice wp i18n make-mo languages
npx wp-env run cli --env-cwd=wp-content/plugins/website-notice wp i18n make-php languages
npx wp-env run cli --env-cwd=wp-content/plugins/website-notice wp i18n make-json languages --no-purge
```

Expected: `website-notice-el.mo`, `website-notice-el.l10n.php` and `website-notice-el-<md5 of build/bar/index.js>.json` in `languages/`.

- [ ] **Step 6: Run the tests**

Run: `npm run test:php`
Expected: PASS.

- [ ] **Step 7: Check it by eye**

Run: `npx wp-env run cli wp language core install el --activate`
Open `http://localhost:8888/wp-admin/edit.php?post_type=website_notice` (admin / password): the menu, columns and settings page are in Greek; the front page's slider buttons say "Επόμενο μήνυμα" to a screen reader (inspect the hidden text). Then switch back: `npx wp-env run cli wp site switch-language en_US`.

- [ ] **Step 8: Commit**

```bash
git add languages tests/phpunit/class-translations-test.php
git commit -m "Add the translation template and the Greek translation

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 14: Release tooling, CI and documentation

**Files:**
- Create: `bin/set-version.mjs`, `bin/release.mjs`, `tests/js/release.test.mjs`, `.github/workflows/ci.yml`, `.github/workflows/release.yml`, `readme.txt`, `README.md`, `CHANGELOG.md`
- Modify: `package.json` (add `files`)

**Interfaces:**
- Produces: `bin/release.mjs` exports `versions( dir ): { header, constant, readme, package }`, `check( tag, dir ): string` (throws on a mismatch), `notes( version, dir ): string`; CLI `node bin/release.mjs check v1.2.0` and `node bin/release.mjs notes 1.2.0`. `bin/set-version.mjs` exports `setVersion( version, dir ): void`; CLI `npm run set-version -- 1.2.0` (also runs `npm version` for `package.json` and its lock). The release notes end with `Requires at least: …`, `Requires PHP: …`, `Tested up to: …` lines, which `Updater::parse()` reads.

- [ ] **Step 1: Write the failing script tests**

`tests/js/release.test.mjs`:

```js
/**
 * The release scripts: versions must agree with the tag; the notes come from CHANGELOG.md and
 * end with the requirements the updater reads.
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { check, notes, versions } from '../../bin/release.mjs';
import { setVersion } from '../../bin/set-version.mjs';

/**
 * A plugin folder with its four version strings at 0.1.0.
 *
 * @return {string} Its path.
 */
function fixture() {
	const dir = mkdtempSync( path.join( tmpdir(), 'wn-release-' ) );
	writeFileSync(
		path.join( dir, 'website-notice.php' ),
		"<?php\n/**\n * Plugin Name:       Website Notice\n * Version:           0.1.0\n * Requires at least: 6.8\n * Requires PHP:      8.1\n */\ndefine( 'WEBSITE_NOTICE_VERSION', '0.1.0' );\n"
	);
	writeFileSync(
		path.join( dir, 'readme.txt' ),
		'=== Website Notice ===\nTested up to: 7.2\nStable tag: 0.1.0\n'
	);
	writeFileSync(
		path.join( dir, 'package.json' ),
		'{\n\t"name": "website-notice",\n\t"version": "0.1.0"\n}\n'
	);
	writeFileSync(
		path.join( dir, 'CHANGELOG.md' ),
		'# Changelog\n\n## 0.2.0\n\n- Something new\n\n## 0.1.0\n\n- First release\n'
	);
	return dir;
}

test( 'versions are read from the four places', () => {
	assert.deepEqual( versions( fixture() ), {
		header: '0.1.0',
		constant: '0.1.0',
		readme: '0.1.0',
		package: '0.1.0',
	} );
} );

test( 'check accepts a matching tag, with or without v', () => {
	const dir = fixture();
	assert.equal( check( 'v0.1.0', dir ), '0.1.0' );
	assert.equal( check( '0.1.0', dir ), '0.1.0' );
} );

test( 'check names every place that disagrees', () => {
	assert.throws(
		() => check( 'v0.2.0', fixture() ),
		/header: 0\.1\.0, constant: 0\.1\.0, readme: 0\.1\.0, package: 0\.1\.0/
	);
} );

test( 'setVersion updates the plugin file and readme.txt', () => {
	const dir = fixture();
	setVersion( '0.2.0', dir );
	const found = versions( dir );
	assert.equal( found.header, '0.2.0' );
	assert.equal( found.constant, '0.2.0' );
	assert.equal( found.readme, '0.2.0' );
	assert.throws( () => setVersion( '0.2', dir ), /Not a version/ );
} );

test( 'notes: the version’s section, then the requirements', () => {
	assert.equal(
		notes( '0.2.0', fixture() ),
		'- Something new\n\nRequires at least: 6.8\nRequires PHP: 8.1\nTested up to: 7.2\n'
	);
	assert.throws( () => notes( '9.9.9', fixture() ), /no "## 9\.9\.9" section/ );
} );
```

- [ ] **Step 2: Run them to make sure they fail**

Run: `npm run test:js`
Expected: FAIL with `Cannot find module '.../bin/release.mjs'`.

- [ ] **Step 3: Write the scripts**

`bin/release.mjs`:

```js
#!/usr/bin/env node
/**
 * Release helpers for .github/workflows/release.yml:
 *   node bin/release.mjs check v1.2.0   fails unless every version in the plugin is 1.2.0
 *   node bin/release.mjs notes 1.2.0    prints the release notes: CHANGELOG.md's section, then
 *                                        the requirements (read by WebsiteNotice\Updater)
 */
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve( path.dirname( fileURLToPath( import.meta.url ) ), '..' );

const read = ( dir, file ) => readFileSync( path.join( dir, file ), 'utf8' );

/**
 * A "Name: value" header's value.
 *
 * @param {string} text The file.
 * @param {string} name The header.
 * @return {string|undefined} Its value.
 */
const header = ( text, name ) =>
	text.match( new RegExp( `^[ \\t/*#@]*${ name }:[ \\t]*(.+?)[ \\t]*$`, 'mi' ) )?.[ 1 ];

/**
 * The version in each place it is written.
 *
 * @param {string} dir The plugin's folder.
 * @return {{header: string, constant: string, readme: string, package: string}} The versions.
 */
export function versions( dir = ROOT ) {
	const plugin = read( dir, 'website-notice.php' );
	return {
		header: header( plugin, 'Version' ),
		constant: plugin.match(
			/define\( 'WEBSITE_NOTICE_VERSION', '([^']+)' \);/
		)?.[ 1 ],
		readme: header( read( dir, 'readme.txt' ), 'Stable tag' ),
		package: JSON.parse( read( dir, 'package.json' ) ).version,
	};
}

/**
 * Checks that every version matches the tag.
 *
 * @param {string} tag The tag, e.g. v1.2.0.
 * @param {string} dir The plugin's folder.
 * @return {string} The version.
 */
export function check( tag, dir = ROOT ) {
	const wanted = String( tag ).replace( /^v/, '' );
	const wrong = Object.entries( versions( dir ) )
		.filter( ( [ , value ] ) => value !== wanted )
		.map( ( [ where, value ] ) => `${ where }: ${ value }` );
	if ( wrong.length ) {
		throw new Error( `The tag says ${ wanted }, but ${ wrong.join( ', ' ) }.` );
	}
	return wanted;
}

/**
 * The release notes for a version.
 *
 * @param {string} version The version, e.g. 1.2.0.
 * @param {string} dir     The plugin's folder.
 * @return {string} Markdown.
 */
export function notes( version, dir = ROOT ) {
	const lines = read( dir, 'CHANGELOG.md' ).split( '\n' );
	const start = lines.findIndex( ( line ) => line.trim() === `## ${ version }` );
	if ( start < 0 ) {
		throw new Error( `CHANGELOG.md has no "## ${ version }" section.` );
	}
	const rest = lines.slice( start + 1 );
	const end = rest.findIndex( ( line ) => line.startsWith( '## ' ) );
	const body = ( end < 0 ? rest : rest.slice( 0, end ) ).join( '\n' ).trim();
	const plugin = read( dir, 'website-notice.php' );
	return [
		body,
		'',
		`Requires at least: ${ header( plugin, 'Requires at least' ) }`,
		`Requires PHP: ${ header( plugin, 'Requires PHP' ) }`,
		`Tested up to: ${ header( read( dir, 'readme.txt' ), 'Tested up to' ) }`,
		'',
	].join( '\n' );
}

if ( process.argv[ 1 ] === fileURLToPath( import.meta.url ) ) {
	const [ command, value ] = process.argv.slice( 2 );
	try {
		if ( command === 'check' ) {
			process.stdout.write( `Version ${ check( value ) } everywhere.\n` );
		} else if ( command === 'notes' ) {
			process.stdout.write( notes( value ) );
		} else {
			throw new Error( 'Usage: release.mjs check <tag> | notes <version>' );
		}
	} catch ( error ) {
		process.stderr.write( `${ error.message }\n` );
		process.exit( 1 );
	}
}
```

`bin/set-version.mjs`:

```js
#!/usr/bin/env node
/**
 * Sets the plugin's version everywhere it is written: `npm run set-version -- 1.2.0` changes the
 * plugin header, WEBSITE_NOTICE_VERSION, readme.txt's Stable tag, and (through `npm version`)
 * package.json and its lock.
 */
import { execFileSync } from 'node:child_process';
import { readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve( path.dirname( fileURLToPath( import.meta.url ) ), '..' );

/**
 * Replaces a version in a file, failing if it isn't there.
 *
 * @param {string} dir         The plugin's folder.
 * @param {string} file        The file.
 * @param {RegExp} pattern     Where the version is.
 * @param {string} replacement The new text.
 */
function replace( dir, file, pattern, replacement ) {
	const target = path.join( dir, file );
	const before = readFileSync( target, 'utf8' );
	if ( ! pattern.test( before ) ) {
		throw new Error( `${ file }: no version found.` );
	}
	writeFileSync( target, before.replace( pattern, replacement ) );
}

/**
 * Sets the version in the plugin file and readme.txt.
 *
 * @param {string} version x.y.z.
 * @param {string} dir     The plugin's folder.
 */
export function setVersion( version, dir = ROOT ) {
	if ( ! /^\d+\.\d+\.\d+$/.test( String( version ) ) ) {
		throw new Error( `Not a version: ${ version }` );
	}
	replace( dir, 'website-notice.php', /^( \* Version:\s+)\S+$/m, `$1${ version }` );
	replace(
		dir,
		'website-notice.php',
		/(define\( 'WEBSITE_NOTICE_VERSION', ')[^']+(' \);)/,
		`$1${ version }$2`
	);
	replace( dir, 'readme.txt', /^(Stable tag:\s*)\S+$/m, `$1${ version }` );
}

if ( process.argv[ 1 ] === fileURLToPath( import.meta.url ) ) {
	const version = process.argv[ 2 ];
	try {
		setVersion( version );
		execFileSync(
			'npm',
			[ 'version', version, '--no-git-tag-version', '--allow-same-version' ],
			{ cwd: ROOT, stdio: 'inherit' }
		);
		process.stdout.write( `Version ${ version } set. Add its CHANGELOG.md section next.\n` );
	} catch ( error ) {
		process.stderr.write( `${ error.message }\n` );
		process.exit( 1 );
	}
}
```

- [ ] **Step 4: Write `readme.txt`, `CHANGELOG.md` and `README.md`**

`readme.txt`:

```
=== Website Notice ===
Contributors: yesinternet
Tags: announcement, notice bar, top bar, promo bar, banner
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An accessible announcement bar above your site's header, for block and classic themes.

== Description ==

Write short messages (bold, italic, links and text colour), switch them on, and give them optional start and end dates. The bar above your header shows today's messages: one as text, several as a slider.

* Works with any theme: automatic at the top of every page, or only where you place the Website Notice block, the `[website_notice]` shortcode or the `website_notice()` template tag.
* Accessible (WCAG 2.2 AA): pause, previous and next buttons, stops on hover and focus, no movement with reduced motion, screen-reader labels, 24 px targets.
* No layout shift: the bar has its final size before any script runs.
* Colours, alignment and font size in Settings, as CSS custom properties a theme can override.
* Optional close button, remembered until the messages change.
* `--website-notice-height` on `<html>` for sticky headers.
* Updates from GitHub releases, from the Plugins screen.

== Installation ==

1. Download `website-notice.zip` from the latest release at https://github.com/yesinternet/website-notice/releases.
2. Plugins → Add New → Upload Plugin, choose the zip, then Activate.
3. Website Notice → Add New Message: write the message, tick Active, publish.

== Frequently Asked Questions ==

= The bar doesn't show =

Check that the message is published, Active, within its dates (in the site's time zone), and has some text. Website Notice → Messages shows "Shown today" for each. If Placement is "Only where I place it", add the block, shortcode or template tag.

= How do I keep a sticky header below the bar? =

Use `var(--website-notice-height, 0px)`. See README.md on GitHub.

== Changelog ==

= 0.1.0 =
* First release.
```

`CHANGELOG.md`:

```markdown
# Changelog

## 0.1.0

- First release: messages with optional dates, shown as text or an accessible slider; automatic placement for any theme, a block, a shortcode and a template tag; colours, alignment and font size; an optional close button; updates from GitHub releases; Greek translation.
```

`README.md`:

~~~markdown
# Website Notice

An accessible announcement bar above a WordPress site's header, for **any theme**, block or classic. Messages are written in the admin; today's messages show as text (one) or a slider (several).

Requires WordPress 6.8+ and PHP 8.1+. Updates come from this repository's GitHub releases.

## Install and update

1. Download `website-notice.zip` from the [latest release](https://github.com/yesinternet/website-notice/releases/latest).
2. In WordPress: Plugins → Add New → Upload Plugin → choose the zip → Activate.

New releases then appear on Dashboard → Updates and the Plugins screen like any other plugin update (auto-updates work too). WordPress checks every 12 hours; "Check again" on Dashboard → Updates checks at once.

## Messages

Website Notice → Add New Message. The title is only a name for the list; the message is the text in the editor. Only **bold**, *italic*, links and text colour reach the bar, on one line.

A message shows when it is **published**, **Active**, has some text, and today is between its optional **From** and **Until** dates (both included, in the site's time zone). The list's "Shown today" column says which ones show. Order: the Order field (Page Attributes), then newest first; at most 20.

## Placement

Settings → **Placement**:

- **At the top of every page** (default): printed at `wp_body_open`, which block themes and almost all classic themes call.
- **Only where I place it**:
  - Block themes: Appearance → Editor → the Header template part → add the **Website Notice** block.
  - Classic themes: `[website_notice]` in content, or in a template:

    ```php
    <?php if ( function_exists( 'website_notice' ) ) { website_notice(); } ?>
    ```

    Use the template tag right after `<body>` in themes that don't call `wp_body_open()`.

The bar is printed once per page: if the block is in the header and placement is automatic, only the block's bar shows.

## Appearance

Settings → Background colour, Text colour, Alignment, Font size. They are CSS custom properties with no specificity, so a theme can override any of them:

```css
.wp-block-website-notice-bar {
	--website-notice-bg: #0b3d91;
	--website-notice-color: #fff;
	--website-notice-font-size: 0.9375em;
	--website-notice-align: start;
}
```

The bar inherits the theme's font. Links take the text's colour and are always underlined.

## Sticky headers

While the bar shows, `<html>` has `--website-notice-height` (its height in px, kept right as it changes; `0px` once a visitor closes it; unset without a bar). Always give a fallback:

```css
/* A fixed header that sits below the bar. */
.site-header {
	position: fixed;
	top: var(--website-notice-height, 0px);
}

/* In-page links land below both. */
html {
	scroll-padding-top: calc(var(--website-notice-height, 0px) + 4rem);
}
```

## Close button

Settings → "Let visitors close the bar". A closed bar stays closed in that browser until the messages change (a message added, removed or edited).

## Development

```bash
composer install && npm install
npm run env:start          # wp-env: http://localhost:8888 (dev), :8889 (tests); admin / password
npm run build
npm run lint               # PHPCS, ESLint, Stylelint
npm run test:php           # PHPUnit in wp-env
npm run test:e2e           # Playwright + axe, Twenty Twenty-Five and Twenty Twenty-One
npm run test:js            # release scripts
npm run make-pot           # languages/website-notice.pot
```

## Releasing

```bash
npm run set-version -- 1.2.0
```

Add a `## 1.2.0` section to `CHANGELOG.md`, commit, then tag and push:

```bash
git tag v1.2.0 && git push origin main v1.2.0
```

The Release workflow checks the versions agree, runs the linters and tests, builds `website-notice.zip` (one `website-notice/` folder) and publishes the GitHub release with the changelog section and the requirements as its notes. Sites see it within 12 hours.

## License

GPL-2.0-or-later.
~~~

Modify `package.json`: add after `"license"`:

```json
	"files": [
		"website-notice.php",
		"functions.php",
		"uninstall.php",
		"includes",
		"build",
		"languages",
		"readme.txt",
		"CHANGELOG.md"
	],
```

- [ ] **Step 5: Write the workflows**

`.github/workflows/ci.yml`:

```yaml
name: CI

on:
  push:
    branches: [ main ]
  pull_request:

jobs:
  lint:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.1'
          tools: composer
      - uses: actions/setup-node@v4
        with:
          node-version: 22
          cache: npm
      - run: composer install --no-progress
      - run: npm ci
      - run: npm run build
      - run: npm run lint
      - run: npm run test:js

  php:
    runs-on: ubuntu-latest
    strategy:
      fail-fast: false
      matrix:
        include:
          - php: '8.1'
            core: 'WordPress/WordPress#6.8'
          - php: '8.4'
            core: ''
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.1'
          tools: composer
      - uses: actions/setup-node@v4
        with:
          node-version: 22
          cache: npm
      - run: echo "WP_ENV_PHP_VERSION=${{ matrix.php }}" >> "$GITHUB_ENV"
      - if: matrix.core != ''
        run: echo "WP_ENV_CORE=${{ matrix.core }}" >> "$GITHUB_ENV"
      - run: composer install --no-progress
      - run: npm ci
      - run: npm run build
      - run: npm run env:start
      - run: npm run test:php

  e2e:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with:
          node-version: 22
          cache: npm
      - run: npm ci
      - run: npx playwright install --with-deps chromium
      - run: npm run build
      - run: npm run env:start
      - run: npm run test:e2e
      - if: failure()
        uses: actions/upload-artifact@v4
        with:
          name: playwright
          path: artifacts/test-results
```

`.github/workflows/release.yml`:

```yaml
name: Release

on:
  push:
    tags: [ 'v*' ]

permissions:
  contents: write

jobs:
  release:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.1'
          tools: composer
      - uses: actions/setup-node@v4
        with:
          node-version: 22
          cache: npm
      - name: The tag matches every version in the plugin
        run: node bin/release.mjs check "$GITHUB_REF_NAME"
      - run: composer install --no-progress
      - run: npm ci
      - run: npm run build
      - run: npm run lint
      - run: npm run test:js
      - run: npm run env:start
      - run: npm run test:php
      - run: npm run plugin-zip
      - name: The zip holds one website-notice/ folder with the built block and no dev files
        run: |
          test "$(unzip -Z1 website-notice.zip | cut -d/ -f1 | sort -u)" = "website-notice"
          unzip -Z1 website-notice.zip | grep -qx 'website-notice/build/bar/block.json'
          unzip -Z1 website-notice.zip | grep -qx 'website-notice/website-notice.php'
          ! unzip -Z1 website-notice.zip | grep -E '^website-notice/(node_modules|vendor|tests|src|bin)/'
      - run: node bin/release.mjs notes "${GITHUB_REF_NAME#v}" > notes.md
      - name: Publish the release
        run: gh release create "$GITHUB_REF_NAME" website-notice.zip --title "Website Notice ${GITHUB_REF_NAME#v}" --notes-file notes.md
        env:
          GH_TOKEN: ${{ github.token }}
```

- [ ] **Step 6: Run the checks**

Run:

```bash
npm run test:js
npm run lint
npm run build && npm run plugin-zip
unzip -Z1 website-notice.zip | cut -d/ -f1 | sort -u
node bin/release.mjs check v0.1.0
node bin/release.mjs notes 0.1.0
rm website-notice.zip
```

Expected: tests PASS; lint clean; the zip's only top-level entry is `website-notice`; `Version 0.1.0 everywhere.`; the notes print the 0.1.0 section followed by the three requirement lines.

- [ ] **Step 7: Commit**

```bash
git add bin tests/js .github readme.txt README.md CHANGELOG.md package.json
git commit -m "Add release scripts, CI and release workflows, readme and docs

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 15: Final verification

**Files:** none new (fixes only, if something fails).

- [ ] **Step 1: Every check on the latest WordPress and PHP 8.1**

Run:

```bash
npm run build
npm run lint
npm run test:js
npm run test:php
npm run test:e2e
```

Expected: all PASS / clean, both Playwright projects.

- [ ] **Step 2: PHPUnit on the minimums (WordPress 6.8, PHP 8.1) and on PHP 8.4**

Run:

```bash
WP_ENV_CORE=WordPress/WordPress#6.8 npx wp-env start --update
npm run test:php
WP_ENV_PHP_VERSION=8.4 npx wp-env start --update
npm run test:php
npx wp-env start --update
```

Expected: PASS on each; the last command returns wp-env to `.wp-env.json` (latest WordPress, PHP 8.1).

- [ ] **Step 3: Plugin Check**

Run:

```bash
npx wp-env run cli wp plugin install plugin-check --activate
npx wp-env run cli wp plugin check website-notice --exclude-directories=node_modules,vendor,tests,src,bin,artifacts --exclude-files=composer.json,composer.lock,package.json,package-lock.json,phpcs.xml.dist,phpunit.xml.dist,playwright.config.ts,.wp-env.json
```

Expected: no errors except the updater findings expected by the spec (§3.10): the `Update URI` header and the plugin-updater detection. Fix anything else (escaping, i18n, prefixing). Record the expected findings in the commit message if any fix is made.

- [ ] **Step 4: Try it on the DDEV site**

This folder is already in the DDEV site's plugins. Run:

```bash
ddev wp plugin activate website-notice
ddev wp post create --post_type=website_notice --post_status=publish --post_title=One --post_content='First <a href="/">message</a>' --meta_input='{"website_notice_active":true}'
ddev wp post create --post_type=website_notice --post_status=publish --post_title=Two --post_content='Second message' --meta_input='{"website_notice_active":true}'
```

(Run `ddev` from `/home/vaskou/projects/wordpress.local`.) Open the site with Twenty Twenty-Five: the slider shows at the top, rotates every 4 s, pauses on hover. Then delete the two test messages (`ddev wp post delete <ids> --force`).

- [ ] **Step 5: Commit any fixes**

```bash
git add -A
git commit -m "Fix findings from the final verification

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

(Skip if nothing changed.)

After this task the plugin is done as the spec defines it. Publishing (creating the GitHub repository `yesinternet/website-notice`, pushing, tagging `v0.1.0`) is a separate step for the user to approve.
