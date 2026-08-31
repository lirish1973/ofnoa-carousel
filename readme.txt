=== Ofnoa Carousel ===
Contributors: lirish1973
Tags: carousel, slider, posts, grid, blog
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Professional, highly customizable post carousel/grid plugin: single post, slider or grid layouts, dozens of style options and hover effects.

== Description ==

Ofnoa Carousel displays your posts (or any public post type) as a single
featured "hero" card, a touch-friendly slider, or a responsive grid —
with dozens of content and style options and seven hover-effect presets.

**Highlights**

* Three display modes: single/hero, slider, grid.
* Four entry points: shortcode, a full Gutenberg block, a classic widget,
  and a native Elementor widget (when Elementor is active).
* Full query control: post type, categories/tags (include & exclude),
  specific IDs, ordering, sticky posts, exclude current post.
* Card content toggles: image (with aspect ratio), category badge,
  title, excerpt, author + avatar, date, comment count, estimated
  reading time, button.
* Content position: below the image, overlaid on the image, or revealed
  only on hover.
* Slider: autoplay, infinite loop, drag/swipe, 4 transition effects
  (slide/fade/coverflow/cards), arrows, 3 pagination styles, keyboard
  navigation, ARIA labelling.
* Grid: responsive column counts per breakpoint, masonry, a category
  filter bar, and "load more" via a button or infinite scroll (AJAX).
* Every colour, font, spacing, border, shadow and animation-timing value
  is controllable per instance through CSS custom properties.
* Per-instance custom CSS and CSS class.
* Settings screen with global style defaults, a visual shortcode
  builder, and built-in usage documentation.
* No external JS library — a small, dependency-free carousel engine.
* Full RTL support.

= Shortcode example =

`[ofnoa_carousel layout="slider" post_type="post" posts_per_page="8" columns="3" hover_effect="lift"]`

== Installation ==

1. Upload the `ofnoa-carousel` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to **Ofnoa Carousel** in the admin menu to set global style
   defaults, or add the **Ofnoa Carousel** block from any post/page.

== Frequently Asked Questions ==

= Does this require Elementor? =

No. Elementor is entirely optional — if it's active, an extra native
Elementor widget appears automatically. Everything else (shortcode,
Gutenberg block, classic widget) works with any theme.

= Does it load extra CSS/JS on every page? =

By default the assets load on every front-end page for maximum
reliability (widgets/Elementor placements can't always be detected in
advance). You can switch to "smart" detection (shortcode/block only)
from the settings screen if you only use the shortcode or block.

== Changelog ==

= 1.1.0 =
* New: independent corner rounding for images (`image_radius`), separate from the card's own rounding — set high enough (roughly half the image's height) for a fully round thumbnail.
* New: image fit mode (`image_fit`: cover/contain) — "cover" (default) crops every image to the exact same box size so cards line up neatly; "contain" shows the whole image uncropped.
* Improved: much smoother animations — fixed a missing transition on the coverflow/cards slider effect (it used to snap instead of animating), switched to a smoother default easing curve with no overshoot, and added rubber-band drag resistance at the first/last slide on non-looping sliders.

= 1.0.1 =
* Fix: fatal error ("Class Ofnoa_Carousel_Settings not found") on activation, caused by the settings class loading too late relative to the activation hook.

= 1.0.0 =
* Initial release.
