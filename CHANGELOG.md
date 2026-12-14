# Changelog

## Unreleased

- The Message settings box (Active and the dates) is in the sidebar, below Publish, instead of under the message.
- A span in the message keeps a `class` (each name cleaned) and a `font-size` in its style, typed in the Code tab.

## 0.3.0

- Padding settings in pixels: top and bottom, left and right. Empty is 0.5em top and bottom (it was 0.25em) and 1em on the sides.
- Fix: with the slide-in on, a strip of the page's background (white) showed above the header until the bar arrived. The bar's colour is now there from the first paint and its message slides into it. Closing folds the bar up instead of sliding it away.

## 0.2.0

- Font size in pixels (empty follows the theme's size). A Small or Large size saved by 0.1.0 is dropped, so the bar follows the theme's size until a size is entered.
- Line height setting, default 1 (it was 1.4).
- No padding around the message text.
- Optional slide-in from the top on the homepage; with it on, closing the bar slides it up. None with reduced motion.
- The message editor offers only what the bar shows: bold, italic, underline, strikethrough, text colour and link; no media button.
- Fix: struck-through text (the editor writes `<del>`) now shows in the bar.

## 0.1.0

- First release: messages with optional dates, shown as text or an accessible slider; automatic placement for any theme, a block, a shortcode and a template tag; colours, alignment and font size; messages managed by Editors and Administrators; an optional close button; updates from GitHub releases; Greek translation.
