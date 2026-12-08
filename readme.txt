=== 360° Generator ===
Contributors: ibrahimezzat
Tags: 360 generator, 360 spin, 3d product view, panorama, hotspots
Requires at least: 6.2
Tested up to: 7.1
Stable tag: 3.0.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create interactive 360° product spins, multi-row 3D views, and stitched panoramas with hotspots, filters, watermarks, and Gutenberg block support.

== Description ==

**360° Generator** (`pg-360-generator`) lets you turn a sequence of photos or a wide panoramic image into a smooth, responsive, zero-dependency interactive 360°/3D experience for e-commerce stores, real estate, tourism, and product showcases.

= Major Features (v3.0.0) =

* **Zero-Dependency Modern Viewer:** Smooth pointer drag, momentum inertia, touch gestures, mouse wheel, hover spin, and fullscreen — no legacy jQuery required.
* **3 Viewer Modes:** Single-row 360° spin, multi-row 3D rotation, and single-image stitched 360° panoramas.
* **Native Gutenberg Block:** Insert and configure views directly inside the WordPress Block Editor (`360° Generator Viewer`).
* **Shortcodes (New & Legacy):** Use `[pg360 id="1"]` or keep existing `[prodgraphy-ProjectName]` shortcodes seamlessly.
* **Interactive HotSpots Studio:** Spin to any frame, click directly on the image to place markers, and attach titles, descriptions, and links.
* **Live Color Filters & Sliders:** Apply presets or fine-tune brightness, contrast, saturation, grayscale, sepia, and opacity.
* **E-Commerce Ready:** WooCommerce-safe scoped CSS, customizable sale badges, hover overlays, watermarks, zoom, and optional right-click protection.
* **Smart Frame Manager:** Drag & drop uploads, WordPress Media Library integration, natural A→Z filename sorting, and frame reordering.

== Installation ==

1. Upload the `pg-360-generator` folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **360° Generator → Add New 360°** to upload your photos and create your first viewer.
4. Embed using the **360° Generator Viewer** block or `[pg360 id="..."]` shortcode.

== Changelog ==

= 3.0.1 =
* Fix: Saving frame order in the Frames manager no longer switches off the project's settings (controls, interaction, zoom, hints, watermark).
* Fix: Reordering frames no longer deletes frames from projects created with version 2.x.
* Security: Authors can now only edit or delete 360° projects they created. Editors and Administrators can manage all projects. "Also delete images" only removes media the current user is allowed to delete.
* Fix: The 360° Generator Viewer block now declares its script dependencies, so it loads reliably in the Block Editor.
* Fix: The block's Auto-Rotate option now follows the project's own setting by default, with "Always on" and "Off" overrides.

= 3.0.0 =
* Full modernization for WordPress 6.2–7.1.5 and PHP 7.4–8.5.
* Replaced legacy jQuery 1.9.1 + jQuery Reel 1.3.0 with a zero-dependency Vanilla ES6 360°/3D/Panorama engine with zoom, inertia, fullscreen, and conditional asset loading.
* Added native Gutenberg Block (`pg360/viewer`) and REST API (`pg360/v1`).
* Unlocked and implemented full Settings API, HotSpots Studio, Color Filter sliders, Watermarks, Sale Badges, and Frame Reordering.
* Fixed all SQL injection, CSRF nonce, capability check, XSS escaping, and WooCommerce CSS collision issues.
* Maintained backward compatibility with legacy `[prodgraphy-*]` shortcodes and database tables.

= 2.0.1 =
* Update Help section and bug fixes.

== Upgrade Notice ==

= 3.0.1 =
Important fixes: saving frame order no longer resets project settings or removes 2.x frames, and Authors can no longer edit or delete other users' 360° projects. Projects created before 3.0.1 can be managed by Editors and Administrators.
