# Website Notice: design

Date: 2026-12-09. Status: awaiting review.

## 1. Purpose

A standalone WordPress plugin that shows an announcement bar above a site's header on **any
theme**, block or classic. It is a generalised copy of the promo bar in Evathlon's
`evathlon-core` plugin (`/home/vaskou/projects/evathlon/wp-content/plugins/evathlon-core`,
read-only reference: `includes/Promos.php`, `includes/Blocks/PromoBar.php`,
`src/blocks/promo-bar/`, `includes/Admin/PromoFields.php`, `includes/Admin/PromoEditor.php`, and
their tests). Never edit the Evathlon repo.

**Done means:** the plugin activates on a fresh site with Twenty Twenty-Five (block) or Twenty
Twenty-One (classic); messages show and rotate as described here; every PHPUnit and Playwright
test passes on both themes; PHPCS, ESLint and Stylelint are clean; Plugin Check reports no errors other than the expected
updater findings (§3.10); a tagged release installs as an update from the site's backend.

## 2. Decisions

| Topic | Decision |
|---|---|
| Name | Website Notice |
| Repo | This folder: `wp-content/plugins/website-notice` (new git repository) |
| Slug / text domain | `website-notice` |
| PHP namespace | `WebsiteNotice` |
| PHP prefix (functions, options, meta, hooks) | `website_notice_` |
| Post type | `website_notice` |
| Block | `website-notice/bar` (wrapper class `wp-block-website-notice-bar`) |
| CSS classes | BEM under `website-notice__…` |
| CSS custom properties | `--website-notice-…` |
| Distribution | Public GitHub repo `github.com/yesinternet/website-notice`; not on WordPress.org for now, but written to its guidelines (`readme.txt`, Plugin Check) so it can be submitted later |
| Updates | From GitHub Releases through the site's backend (Dashboard → Updates, Plugins screen, auto-updates), via core's `Update URI` header and a small built-in `Updater` (§3.10). No third-party library |
| Minimums | WordPress 6.8, PHP 8.1 |
| Rendering | One dynamic, interactive block renders the bar everywhere (approach A) |
| Block-theme placement | Automatic by default; a setting limits it to where the block or shortcode is placed |
| Classic-theme placement | Automatic at `wp_body_open`; for themes that never call it, a documented template tag and shortcode. No JavaScript that moves the bar |
| Appearance settings | Background, text colour, alignment, font size (px), line height, optional slide-in on the homepage. No colour per message |
| Message editor | The full classic editor (untrimmed); block editor off for the type |
| Output HTML | `a` (href, target, rel), `strong`, `em`, `b`, `i`, `del` and `s` (no attributes; the classic editor's Strikethrough writes `del`), `span` (class, each name cleaned with `sanitize_html_class()`; style limited to `color`, `background-color`, `text-decoration`, `font-size`) |
| Dismiss | Optional setting, off by default; remembered in `localStorage` until the messages change |
| Sticky headers | `--website-notice-height` on `<html>` only; no sticky-bar setting |
| Multilingual | None for now (no Polylang/WPML code). The plugin itself is translatable; Greek first |
| Uninstall | Option and update cache always deleted; messages deleted only if a setting says so (off by default) |
| Tests | wp-env; PHPUnit; Playwright + axe on Twenty Twenty-Five and Twenty Twenty-One |

## 3. Architecture

### 3.1 Files

```
website-notice.php            Headers, constants, autoloader, Plugin::init() on plugins_loaded
uninstall.php                 Cleanup (§3.8)
includes/
  Plugin.php                  Wires every class's init()
  PostType.php                Post type + meta registration
  Messages.php                Which messages show today; HTML cleaning
  Settings.php                The option: defaults, getters, sanitising, contrast ratio
  Block.php                   Registers website-notice/bar; render for 0 / 1 / several messages
  Placement.php               wp_body_open (auto), shortcode, template tag, dismiss head script
  Icons.php                   Inline SVGs: previous, next, pause, play, close
  Updater.php                 Updates from GitHub Releases (§3.10)
  Admin/Fields.php            "Message settings" box, save, list columns
  Admin/Editor.php            Classic editor for the type, help note
  Admin/SettingsPage.php      Website Notice → Settings
functions.php                 Global template tag website_notice()
src/bar/
  block.json
  index.js                    Editor: ServerSideRender preview, placeholder
  view.js                     Slider (script module, Interactivity API)
  bar.js                      Height variable + dismiss (plain script)
  style.css
build/                        @wordpress/scripts output (committed in releases, ignored in git)
languages/                    .pot, el .po/.mo, el JSON for JS strings
tests/phpunit/                bootstrap.php, one test class per unit
tests/e2e/                    Playwright specs, fixtures (create/delete messages via REST)
.wp-env.json  composer.json  package.json  phpcs.xml.dist  phpunit.xml.dist
playwright.config.ts  .github/workflows/ci.yml  .github/workflows/release.yml
readme.txt  README.md  CHANGELOG.md  .distignore
```

One class per file; the autoloader maps `WebsiteNotice\Admin\Fields` to `includes/Admin/Fields.php`.
No Composer at runtime: `vendor/` is dev tooling only. WordPress Coding Standards with long
`array()` syntax.

### 3.2 Data

**Post type `website_notice`:** `public => false`, `show_ui => true`, `show_in_rest => true`,
`show_in_menu => true` (menu "Website Notice", dashicon `megaphone`), `supports => title,
editor, page-attributes` (`menu_order` is the Order field), `capability_type => page` (a
message shows on every page, so only Editors and Administrators manage messages; Authors and
Contributors don't see the menu), REST reads need the same capability,
`has_archive => false`, `rewrite => false`, `query_var => false`. Title placeholder: "Name (only
in this list)". The title is a name for the admin list; the message is `post_content`.

**Meta**, registered with `register_post_meta`, `single`, `show_in_rest`, `auth_callback` =
`current_user_can( 'edit_post', $post_id )`:

| Key | Type | Default | Sanitise |
|---|---|---|---|
| `website_notice_active` | boolean | false | `rest_sanitize_boolean` |
| `website_notice_start` | string | `""` | `Y-m-d` that parses exactly, else `""` |
| `website_notice_end` | string | `""` | as above |

**Option `website_notice_settings`** (one array, autoloaded):

| Key | Default | Allowed |
|---|---|---|
| `seconds` | 4 | whole number 3–60 |
| `placement` | `auto` | `auto`, `manual` |
| `background` | `#1e1e1e` | hex colour (`sanitize_hex_color`) |
| `color` | `#ffffff` | hex colour |
| `align` | `center` | `center`, `start` |
| `font_size` | 0 | 0 (the theme's size, `1em`; empty in the form) or whole pixels 10–40 |
| `line_height` | 1.0 | number 1–3, rounded to 2 decimals |
| `padding_vertical` | `""` | `""` (the stylesheet's 0.5em) or whole pixels 0–60 |
| `padding_horizontal` | `""` | `""` (the stylesheet's 1em) or whole pixels 0–60 |
| `animate` | false | boolean: slide in on the homepage, slide up when closed |
| `dismissible` | false | boolean |
| `delete_on_uninstall` | false | boolean |

The default colours have a contrast ratio of about 17:1.

### 3.3 Which messages show (`Messages`)

Ported from Evathlon `Promos`, minus the Polylang parts.

- `active( ?DateTimeImmutable $now = null ): WP_Post[]`: `get_posts` of `website_notice`,
  `publish`, `website_notice_active = 1`, ordered `menu_order ASC, date DESC, ID DESC`, at most
  `LIMIT = 20`, then filtered by `shows()`.
- `shows( WP_Post, ?DateTimeImmutable ): bool`: published, active, `text()` not blank (NBSP counts
  as blank), and today (`wp_timezone()`, `Y-m-d`) within the optional start and end dates, both
  inclusive.
- `html( WP_Post ): string`: remove `script` and `style` elements with their contents; turn `</p>`
  and `<br>` into spaces; `wp_kses` with the allowed tags in §2, and on `span` keep `class` and
  `style` only, then clean each class name with `sanitize_html_class()` and filter the style
  through a small allow-list (`color`, `background-color`, `text-decoration`, `font-size`) with
  `safecss_filter_attr`; links keep only `wp_allowed_protocols()`
  addresses; collapse whitespace; trim. The result is one line.
- `text( WP_Post ): string`: `html()` without tags, entities decoded; used by the admin list.
- `key( WP_Post[] ): string`: the first 12 hex characters of `md5` of the IDs and
  `post_modified_gmt` values; the dismiss key.

### 3.4 The block and its render (`Block`)

`src/bar/block.json`: `apiVersion 3`, `name website-notice/bar`, `title "Website Notice"`,
`category theme`, `icon megaphone`, no attributes, `supports: { html: false, reusable: false,
multiple: false, interactivity: true }`, `editorScript`, `style`, `viewScript` (`bar.js`). The
slider's module is registered separately (`wp_register_script_module`) and enqueued only by the
render for two or more messages.

`render(): string`:

1. If the bar was already printed in this request (static flag), return `""`.
2. `$messages = Messages::active()`. None: return `""` (no markup at all).
3. Set the flag.
4. **One message:** `<div {wrapper attributes}><p class="website-notice__message"><span
   class="website-notice__text">{html}</span></p>{close}</div>`.
5. **Several:** Evathlon's slider markup and Interactivity state, renamed: store
   `website-notice`; a `<section>` with `aria-roledescription="carousel"` and `aria-label`
   "Announcements"; slides `role="group"`, `aria-roledescription` "message", `aria-label` "1 of
   3", `data-wp-bind--inert="!state.isCurrent"`; slides container `aria-live="off"` bound to
   `state.live`; buttons Previous, Pause/Play (label from `state.rotationLabel`), Next, each with
   a screen-reader label and an `Icons` SVG; context `current 0, count, interval (seconds ×
   1000), stopped, hovered, focused, reduced, ready`. The server renders slide 1 as current.
6. **Close button** (both modes) only if `dismissible`: `<button type="button"
   class="website-notice__close" aria-label="Close announcements">` with the close icon, and
   `data-website-notice-key="{key}"` on the wrapper.

The wrapper gets the `align` setting as a class (`has-text-align-center|start`) and the
`--website-notice-*` properties come from the stylesheet (§3.6), not inline styles.

**Print once:** in a block theme the template is rendered before `wp_head`, so a bar placed in
the header sets the flag before `wp_body_open`, and automatic output prints nothing. In a classic
theme `wp_body_open` prints first, and a later block or shortcode prints nothing. The flag is per
request, so editor and REST previews are unaffected.

**Editor (`index.js`):** `ServerSideRender` preview of the block; when the render is empty, a
`Placeholder` saying "No message is shown today." with a link to the messages list. The block is
in the inserter.

### 3.5 Placement (`Placement`)

- `placement = auto`: on `wp_body_open` (priority 5), `echo do_blocks( '<!-- wp:website-notice/bar /-->' )`.
  Rendering through `do_blocks` runs the server's directive processing and enqueues the block's
  assets, the same as a placed block.
- `placement = manual`: no `wp_body_open` output.
- Shortcode `[website_notice]` and template tag `website_notice()` (in `functions.php`, wrapped
  in `function_exists`) render the same way, in both modes.
- **Dismiss head script:** on `wp_head` (priority 1), only if `dismissible` and
  `Messages::active()` is not empty, print with `wp_print_inline_script_tag` a few lines that
  compare `localStorage['website-notice-dismissed']` (inside try/catch) with the current key and,
  if equal, add `website-notice-dismissed` to `<html>`. CSS hides the bar under that class, so a
  dismissed bar is never painted.

### 3.6 Front end

**`style.css`** (ported from Evathlon with the theme variables replaced):

- `.wp-block-website-notice-bar` uses `background: var(--website-notice-bg)`, `color:
  var(--website-notice-color)`, `font-size: var(--website-notice-font-size)`, `font-family:
  inherit`, `line-height: var(--website-notice-line-height)`, `text-align:
  var(--website-notice-align)`, `padding: var(--website-notice-padding-block)
  var(--website-notice-padding-inline)` (0.5em and 1em unless set in pixels). The message text has no padding of its own.
- The settings are printed with `wp_add_inline_style` as
  `:where(.wp-block-website-notice-bar){--website-notice-bg:…;--website-notice-color:…;--website-notice-font-size:…;--website-notice-line-height:…;--website-notice-padding-block:…;--website-notice-padding-inline:…;--website-notice-align:…}`.
  Zero specificity: any theme rule overrides them. The base stylesheet carries the same defaults.
- Links: `color: inherit`, always underlined, padding so they are at least 24 px tall.
- Slides: one grid cell (`grid-area: 1 / 1`) so the tallest sets the height; hidden slides
  `opacity: 0.001` (painted from the start, never a late LCP), current `opacity: 1`, 0.4s
  transition.
- Controls `visibility: hidden` until `.is-ready`; buttons 1.5rem × 1.5rem minimum; focus outline
  `2px solid currentColor` with offset.
- Wide screens (`min-width: 64em`): message centred with a balancing column, as in Evathlon.
- `prefers-reduced-motion: reduce`: no transition, pause button `display: none`.
- `.website-notice-dismissed .wp-block-website-notice-bar { display: none; }`
- Slide (setting `animate`): the bar gets `is-animated`, and on the homepage (`is_front_page()`)
  `is-entering` too. Under `prefers-reduced-motion: no-preference` only, the bar stays put
  with its background from the first paint, and each of its children runs `website-notice-in`
  (0.4s: `translateY(-100%)` with `clip-path: inset(100% 0 0 0)` to rest): the content slides
  into the bar, no layout shift, and the page behind never shows through (moving the whole bar
  left its reserved space empty, a white strip above a dark header). On close, `bar.js` sets
  `--website-notice-closing-height` to the bar's height and adds `is-leaving`
  (`website-notice-out`, 0.3s: `overflow: hidden`, height and block padding to 0, so the page
  follows it up after the click), then hides the bar on `animationend` or after 500 ms.

**`view.js`** (script module): Evathlon's `view.js` with the store renamed to `website-notice`.
Rotation stops while hovered, while focus is inside, after the pause button, and with reduced
motion; a message the visitor moved to gets a full interval; ticks every 500 ms; cleans up on
removal.

**`bar.js`** (plain deferred script, loaded whenever the bar renders):

- Sets `--website-notice-height` on `document.documentElement` to the bar's border-box height,
  kept right by a `ResizeObserver`; `0px` when the bar is absent, hidden or dismissed.
- Close button: store the key in `localStorage` (try/catch), add `website-notice-dismissed` to
  `<html>`, set the height to `0px`, and move focus to the first focusable element after the bar
  (or `<body>` if none).

The close button is `visibility: hidden` (holding its place) until `bar.js` adds
`data-website-notice-ready` to the wrapper.

**Without JavaScript:** the first message shows; the slider controls and the close button stay
hidden but keep their space, so nothing moves when scripts arrive.

### 3.7 Admin

- **`Admin\Editor`:** `use_block_editor_for_post_type` returns false for `website_notice`. The
  classic editor (`wp_editor_settings`, the message's `content` editor only) has one row: Bold,
  Italic, Underline, Strikethrough, Text colour, Link; no media button, drag-and-drop upload or
  full screen; the Text tab keeps b, i, link and del. Under the title, help: "The message, as shown
  in the bar, on one line. Only bold, italic, underline, strikethrough, links and text colour
  are shown; images, headings and lists are left out."
- **`Admin\Fields`:** replaces the Custom Fields box with "Message settings", in the sidebar
  below Publish: Active checkbox with help; From and Until (`type="date"`, optional) with help
  naming the site's time zone (`wp_timezone_string()`); a warning when the end is before the start. Save: nonce, no autosave
  or revision, `edit_post` capability. Columns: "Message" after the title (plain text) and "Shown
  today" before the date ("Yes"/"No", then "From …", "Until …" or "… – …", dates in the site's
  `date_format` via `wp_date`).
- **`Admin\SettingsPage`:** submenu Website Notice → Settings, `manage_options`, Settings API with
  one option and `Settings::sanitize`. Fields: Seconds per message, Placement (radio, each with a
  short how-to: block themes add the "Website Notice" block in the header template part; classic
  themes use `[website_notice]` or `<?php website_notice(); ?>`), Background and Text colour
  (`wp-color-picker`), Alignment, Font size (px), Line height, Padding top and bottom (px), Padding left and right
  (px), "Slide in from the top on the
  homepage", "Let visitors close the bar", "Delete all messages
  when the plugin is deleted". A warning notice when text/background contrast is below 4.5:1.
  Plugin row link "Settings".

### 3.8 Uninstall

`uninstall.php`: guard on `WP_UNINSTALL_PLUGIN`. For each site (multisite: `get_sites`,
`switch_to_blog`): read the option; if `delete_on_uninstall` is true, delete every
`website_notice` post in any status with `wp_delete_post( $id, true )` (which deletes its meta);
then delete the option and the `website_notice_update` site transient.

### 3.9 Errors and edge cases

- Invalid settings: the field keeps its previous value and `add_settings_error` names it. Low
  contrast saves, with a warning.
- Invalid dates are stored as `""`; end before start saves, with the warning, and the message
  does not show.
- Saving without a valid nonce or capability does nothing.
- `localStorage` unavailable: the bar is treated as not dismissed.
- A message whose cleaned text is empty (only an image, say) does not show, and its "Shown today"
  says No.

### 3.10 Updates from GitHub (`Updater`)

**Header:** `Update URI: https://github.com/yesinternet/website-notice` in `website-notice.php`.
Core (WordPress 5.8+) then never matches the plugin to a WordPress.org plugin of the same slug,
and asks the `update_plugins_github.com` filter instead.

**`Updater`** (hooked on `init`, admin and cron alike, since auto-updates run in cron):

- `update_plugins_github.com` filter (`$update, $plugin_data, $plugin_file, $locales`): only for
  `plugin_basename( WEBSITE_NOTICE_FILE )`; any other plugin's `$update` is returned untouched.
- Reads the latest release from `https://api.github.com/repos/yesinternet/website-notice/releases/latest`
  with `wp_safe_remote_get` (timeout 10 s, `Accept: application/vnd.github+json`, a generic
  `User-Agent: WebsiteNotice/{version}`; no site details sent). No token: the repo is public.
- Caches the parsed result in the site transient `website_notice_update` for 12 hours, and a
  failure (network error, non-200, bad JSON) for 1 hour, so the unauthenticated rate limit of 60
  requests per hour per IP is never a problem. Core's "Check again" button
  (`force-check`) clears the cache.
- From the release: `tag_name` with a leading `v` removed is the version; the asset named
  exactly `website-notice.zip` is the package; drafts and pre-releases are ignored (the
  `latest` endpoint already skips them). The package URL must start with
  `https://github.com/yesinternet/website-notice/releases/download/`; otherwise no update.
- Returns `{ id, slug: website-notice, version, url (release page), package, requires: 6.8,
  requires_php: 8.1, tested }` when the version is newer (`version_compare`), else the
  "no update" shape with the current version, so the plugin shows auto-update controls. `tested`
  and `requires*` come from a `Tested up to` / `Requires at least` / `Requires PHP` block that
  the release workflow writes into the release body; missing values fall back to the installed
  plugin's headers.
- `plugins_api` filter for `plugin_information` and slug `website-notice`: the "View details"
  modal shows name, version, author, requirements, the release notes as the Changelog section
  (Markdown rendered to safe HTML: headings, lists, links, code, via a tiny converter then
  `wp_kses_post`), and the download link. Other slugs pass through.
- `upgrader_source_selection`: if the unzipped folder isn't named `website-notice`, rename it,
  so an update never lands in a second folder.

**Release workflow** (`.github/workflows/release.yml`, on a pushed tag `v*`):

1. Fail unless the tag equals the `Version:` header, `WEBSITE_NOTICE_VERSION`, `readme.txt`'s
   `Stable tag` and `package.json`'s version.
2. Install, build, run the linters and PHPUnit.
3. `npm run plugin-zip` builds `website-notice.zip` with a single top-level folder
   `website-notice/` (built assets, `languages/`, no dev files: `.distignore` / `package.json`
   `files`); the workflow checks that with `unzip -l`.
4. Create the GitHub release for the tag with the matching `CHANGELOG.md` section and the
   requirements block as its body, and the zip as its asset.

**Releasing** (documented in `README.md`): bump the version in the four places (`npm run
version -- 1.2.0` does it), add a `CHANGELOG.md` section, commit, tag `v1.2.0`, push the tag.
Sites see the update within 12 hours, or at once with "Check again".

**WordPress.org later:** the guidelines forbid self-updating from elsewhere, so a WordPress.org
build drops `Updater.php` and the `Update URI` header. Plugin Check's updater findings are
expected until then.

## 4. Accessibility and performance (WCAG 2.2 AA)

Keyboard: every control reachable and usable; focus visible on the bar's colours. Targets at
least 24 × 24 px (2.5.8), links included. Reduced motion respected (2.2.2: pause available; no
auto-rotation with reduced motion). Screen readers: carousel and slide roles, labels, `inert` on
hidden slides, `aria-live` off while rotating and polite after an action. Links underlined (1.4.1).
Default colours pass 4.5:1; the settings page warns otherwise. **No layout shift:** grid-stacked
slides, server-rendered current slide, controls holding their place, dismissed bar hidden before
paint.

## 5. Internationalisation

English source strings, text domain `website-notice`, `Domain Path: /languages`. JS strings via
`wp_set_script_translations` (`bar.js`, `index.js`) and server-rendered labels for the slider.
`languages/website-notice.pot` from `wp i18n make-pot`; Greek `website-notice-el.po/.mo` and the
JSON files. (WordPress.org language packs take over once published.)

## 6. Tooling

- `composer.json` (dev): `wp-coding-standards/wpcs`, `phpcompatibility/phpcompatibility-wp`
  (`testVersion 8.1-`), `phpunit/phpunit`, `yoast/phpunit-polyfills`.
- `phpcs.xml.dist`: WordPress ruleset, prefixes `website_notice`/`WebsiteNotice`, text domain.
- `package.json`: `@wordpress/scripts`, `@wordpress/env`, `@playwright/test`,
  `@axe-core/playwright`. Scripts: `build`, `start`, `lint:php`, `lint:js`, `lint:css`, `lint`,
  `env:start`, `test:php`, `test:e2e`, `make-pot`, `plugin-zip`, `version` (sets the version in the
  plugin header, the constant, `readme.txt` and `package.json`).
- `.wp-env.json`: PHP 8.1, core latest, themes Twenty Twenty-Five and Twenty Twenty-One, this
  plugin mapped in; the tests site used by PHPUnit and Playwright.
- `.github/workflows/ci.yml`: lint; PHPUnit on PHP 8.1 and the latest PHP; Playwright e2e on
  both themes.
- `readme.txt` (WordPress.org format) and `README.md`: placement in both kinds of theme, the
  shortcode and template tag, the CSS custom properties, and the sticky-header recipe: a theme
  whose header is `position: fixed` pushes it down with
  `top: var(--website-notice-height, 0px)` (or pads the page by it), and a page with in-page
  links sets `scroll-padding-top` from it.

## 7. Tests (written first)

**PHPUnit** (port Evathlon's `class-promos-test.php`, `class-promo-bar-test.php`,
`class-promo-fields-test.php`, `class-promo-editor-test.php` where they apply):

- `Messages`: active/inactive/draft/empty/NBSP-only; start and end inclusive; site time zone
  at the day's edges; order by `menu_order` then newest; limit 20; HTML cleaning (allowed tags,
  span styles filtered, script/style removed with code, `javascript:` links dropped, paragraphs
  and breaks as spaces); `text()`; `key()` changes when a message changes.
- `Block`: 0 messages gives `""`; 1 gives plain text, no slider, no module enqueued; several give
  the slider markup, first slide current, others inert, module enqueued, labels; print once;
  close button and key only when dismissible; align class.
- `Placement`: auto prints at `wp_body_open`; manual does not; shortcode and template tag;
  never twice; dismiss head script only when dismissible and messages exist.
- `Settings`: defaults; each field's sanitising and errors; contrast ratio; inline CSS output.
- `Admin\Fields`: box renders, warning on end before start; save with and without nonce or
  capability; columns order and content; dates formatted.
- `Admin\Editor`: block editor off for the type only; help text only on its screen.
- `PostType`: registered with the arguments in §3.2; meta in REST with sanitising.
- Uninstall: option and update transient deleted; messages kept or deleted per the setting.
- `Updater` (GitHub mocked with `pre_http_request`): newer release gives an update with the
  right package; same or older gives the no-update shape; API error, non-200, bad JSON, missing
  asset or a package URL off the repo give no update and a 1-hour cache; cache reused within
  12 hours, cleared by `force-check`; another plugin's `$update` untouched; `plugins_api` details
  for our slug only, release notes sanitised; source folder renamed to `website-notice`.
- Release workflow: a script test that the version check fails on a mismatch and the zip has
  one `website-notice/` folder.

**Playwright + axe**, every spec run on Twenty Twenty-Five and Twenty Twenty-One (two projects):

- No message: no bar in the DOM, height variable `0px`.
- One message: plain text, no carousel, link underlined and ≥24 px tall.
- Several: rotates after N seconds; stops on hover, on focus inside, after Pause; resumes;
  reduced motion stops rotation and hides Pause; Previous/Next move and give a full interval;
  hidden slides inert; `aria-live` off then polite; targets ≥24 px; axe has no violations.
- No layout shift: CLS 0 from load through the script becoming ready.
- Dismiss: closes, survives reload with no flash, returns when a message changes.
- `--website-notice-height` equals the bar's height and follows a resize.
- Twenty Twenty-Five with the block placed in the header part and placement auto: exactly one bar.
- Manual placement: no bar until the block or shortcode is placed.

## 8. Out of scope

Private-repo tokens, beta/pre-release channels, WordPress.org publishing, multilingual plugins, per-message colours, a sticky-bar setting, scheduling by time of day,
targeting by page or visitor, analytics.
