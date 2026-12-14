# Website Notice

An accessible announcement bar above a WordPress site's header, for **any theme**, block or classic. Messages are written in the admin; today's messages show as text (one) or a slider (several).

Requires WordPress 6.8+ and PHP 8.1+. Updates come from this repository's GitHub releases.

## Install and update

1. Download `website-notice.zip` from the [latest release](https://github.com/yesinternet/website-notice/releases/latest).
2. In WordPress: Plugins → Add New → Upload Plugin → choose the zip → Activate.

New releases then appear on Dashboard → Updates and the Plugins screen like any other plugin update (auto-updates work too). WordPress checks every 12 hours; "Check again" on Dashboard → Updates checks at once.

## Messages

Website Notice → Add New Message. Editors and Administrators manage messages (they use the page permissions); Authors and Contributors don't see the menu. The title is only a name for the list; the message is the text in the editor. Only **bold**, *italic*, underline, strikethrough, links and text colour reach the bar, on one line, so those are the only buttons the editor offers (no media). In the Code tab, a `<span>` can also carry a `class` (for your theme's CSS) and a `font-size` in its `style`, e.g. `<span class="promo" style="font-size: 18px">`; any other attribute or style is left out.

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

Settings → Background colour, Text colour, Alignment, Font size (in pixels; empty follows the theme), Line height (default 1), Padding top and bottom and Padding left and right (in pixels; empty is 0.5em and 1em, which follow the font size). They are CSS custom properties with no specificity, so a theme can override any of them:

```css
.wp-block-website-notice-bar {
	--website-notice-bg: #0b3d91;
	--website-notice-color: #fff;
	--website-notice-font-size: 15px;
	--website-notice-line-height: 1.3;
	--website-notice-padding-block: 6px;
	--website-notice-padding-inline: 24px;
	--website-notice-align: start;
}
```

The bar inherits the theme's font. Links take the text's colour and are always underlined.

Settings → Animation → "Slide in from the top on the homepage": each time the homepage opens, the bar is in place with its colour from the first paint and its message slides down into it (the page below never moves); when a visitor closes it, the bar folds up on any page. Visitors who ask their device for less motion see no animation. The bar has `is-animated` while the setting is on and `is-entering` on the homepage.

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
