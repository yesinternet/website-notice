=== Website Notice ===
Contributors: yesinternet
Tags: announcement, notice bar, top bar, promo bar, banner
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An accessible announcement bar above your site's header, for block and classic themes.

== Description ==

Write short messages (bold, italic, links and text colour), switch them on, and give them optional start and end dates. The bar above your header shows today's messages: one as text, several as a slider.

* Works with any theme: automatic at the top of every page, or only where you place the Website Notice block, the `[website_notice]` shortcode or the `website_notice()` template tag.
* Accessible (WCAG 2.2 AA): pause, previous and next buttons, stops on hover and focus, no movement with reduced motion, screen-reader labels, 24 px targets.
* No layout shift: the bar has its final size before any script runs.
* Colours, alignment, font size and padding in pixels, and line height in Settings, as CSS custom properties a theme can override.
* Optional slide-in from the top on the homepage, without moving the page.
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

= Who can add messages? =

Editors and Administrators: a message shows on every page, so messages use the page permissions. Authors and Contributors don't see the Website Notice menu.

= How do I keep a sticky header below the bar? =

Use `var(--website-notice-height, 0px)`. See README.md on GitHub.

== Changelog ==

= 0.4.0 =
* The Message settings box (Active and the dates) is in the sidebar, below Publish.
* A span in the message keeps a class (each name cleaned) and a font size in its style, typed in the Code tab.

= 0.3.0 =
* Padding settings in pixels: top and bottom, left and right. Empty is 0.5em top and bottom (it was 0.25em) and 1em on the sides.
* Fix: with the slide-in on, a strip of the page's background no longer shows above the header. The bar's colour is there from the first paint and its message slides in; closing folds the bar up.

= 0.2.0 =
* Font size in pixels (empty follows the theme). A Small or Large size saved by 0.1.0 is dropped.
* Line height setting, default 1 (it was 1.4). No padding around the message text.
* Optional slide-in from the top on the homepage.
* The message editor offers only the formatting the bar shows; no media button.
* Fix: struck-through text now shows in the bar.

= 0.1.0 =
* First release.
