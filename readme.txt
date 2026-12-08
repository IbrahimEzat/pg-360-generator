=== 360° Generator ===
Contributors: ibrahimezzat
Tags: 360 product view, 360 spin, 3d product view, panorama, woocommerce
Requires at least: 6.7
Tested up to: 7.1
Stable tag: 4.0.1
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn product photos into interactive 360° spins, 3D views and panoramas with clickable hotspots. Block, shortcode and WooCommerce gallery included.

== Description ==

**Let shoppers turn your product in their own hands.**

A flat photo shows one side. A 360° view lets visitors drag the product around, look underneath and zoom into the details. That builds confidence and answers questions before they're asked. **360° Generator** turns an ordinary sequence of photos from your Media Library into a smooth, responsive, interactive viewer. You don't need special software, a hosted service, or a page builder.

= Built for =

* 🛍️ **Online stores:** sneakers, watches, bags, furniture, electronics, cosmetics.
* 🏠 **Real estate, venues & tourism:** rooms and landmarks as panoramas and 360° photos.
* 🎨 **Makers & portfolios:** sculptures, 3D prints, cars, handmade goods.

= Five kinds of view =

* **360° Spin:** 12–72 photos taken around an object. Visitors drag, swipe, scroll or hover to turn it.
* **3D Multi-Row:** rings of photos at several camera heights. Drag sideways to turn, up and down to tilt.
* **Panorama:** one wide stitched image that scrolls around endlessly.
* **360° photo (sphere):** an equirectangular photo from a 360° camera or phone, viewed from the inside.
* **Still image:** one photo with hotspots, zoom and fullscreen.

= A project editor with a live preview =

* 👀 **See every change as you make it.** The preview is the real viewer, not a mock-up.
* 📤 **Drop photos straight onto the editor.** Several upload at once, with progress and retry for each file.
* 🔢 **Ordered for you:** photos are sorted by file name the way people read numbers (2 before 10). Drag tiles to reorder them, or use the keyboard. Rows are detected from names like `row2_frame05.jpg`.
* 📍 **Drag-and-drop hotspots:** click the preview to place a pin, drag it to move it, and show it on one photo, a range of photos or all of them. Six icon styles.
* ↩️ **Undo and redo**, Ctrl+S to save, and a warning before you leave with unsaved changes.
* 🗂️ **All your views in one list:** grid or table, search, filter by type, duplicate, and bulk delete.

= Embed it anywhere =

* 🧱 **The 360° View block** runs the real viewer inside the editor. Pick a view from a searchable list with thumbnails, or **create one from your photos without leaving the post**. Set the aspect ratio, auto-rotate, width, alignment, spacing, border and shadow.
* 🧩 **Block patterns:** "Product showcase with 360° spin" and "Virtual tour section".
* 🔤 **Shortcode:** `[pg360 id="12"]` for page builders and classic content, plus the **Add 360°** button in the Classic Editor.
* ♻️ **Backward compatible:** `[prodgraphy-ProjectName]` shortcodes and blocks from versions 2.x and 3.x keep working.

= WooCommerce =

Attach a 360° view to any product from the **360° view** box on the product screen, and choose how it appears:

* as the **first slide of the product gallery**, with a "360°" thumbnail; or
* behind a **"360° view" button** over the gallery that opens it in a lightbox.

Products without a 360° view are not changed. The plugin is compatible with High-Performance Order Storage (HPOS) and the Cart and Checkout blocks.

= A fast, accessible viewer =

* ⚡ **No jQuery and no external libraries.** Scripts and styles load only on pages that contain a viewer.
* 🖼️ **Responsive images:** each visitor downloads the size that fits their screen. The first photo shows at once and the rest load progressively, once the viewer scrolls into view.
* 🖐️ **Feels natural** on every device: drag with momentum, swipe, pinch to zoom, mouse wheel, hover-to-spin, and tilt-to-turn on phones.
* ⌨️ **Keyboard and screen-reader friendly:** arrow keys turn the view, and hotspots are real buttons.
* 🔍 **Zoom, pan and fullscreen**, plus auto-rotate with adjustable speed.
* 💤 **Load only after a click** defers the download until the visitor asks for it.

= Make it yours =

* 🎨 **Color filters:** one-click presets, or fine-tune brightness, contrast, saturation, grayscale, sepia and opacity.
* 💧 **Watermarks:** text, color, size, position, opacity and angle.
* 🏷️ **Sale badge** and hover overlay text, plus optional right-click protection.
* 🎛️ **Site-wide defaults** for new views, and colors for the controls, loading bar, hint and hotspot cards, with a live preview on the Settings screen.

= Shortcode reference =

`[pg360 id="12"]`
`[pg360 id="12" width="80" autoplay="false" align="wide" ratio="16/9"]`
`[pg360 name="running-shoe"]`

* `id`: the view's ID, shown in the list of views and in the editor.
* `name`: the view's name, used instead of `id`.
* `width`: the width in percent, 10–100.
* `autoplay`: `true` or `false` overrides the view's auto-rotate setting.
* `align`: `wide`, `full`, `left`, `right` or `center`.
* `ratio`: an aspect ratio such as `1/1`, `4/3` or `16/9`. By default the photos' own shape is used.

= Privacy =

360° Generator does not track visitors, set cookies, or contact external services. Your images stay in your own WordPress Media Library.

= Get involved =

Development happens on [GitHub](https://github.com/IbrahimEzat/pg-360-generator). Bug reports, ideas and pull requests are welcome. Translations are managed on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/pg-360-generator/).

== Installation ==

= From your dashboard =

1. Go to **Plugins → Add New**, search for **360° Generator**, then click **Install Now** and **Activate**.
2. Open **360° Generator → Add New 360°** and choose what you are making.
3. Drop your photos onto the editor, or click **Media Library** to pick photos you already have.
4. Check the live preview, add hotspots if you like, and click **Create**.
5. Edit any post or page, add the **360° View** block, and choose your view.

= Manual installation =

1. Download the plugin ZIP from WordPress.org.
2. Go to **Plugins → Add New → Upload Plugin**, choose the ZIP, and activate it.

== Frequently Asked Questions ==

= How many photos do I need for a smooth spin? =

24–36 photos give a smooth result for most products. 12 is the practical minimum, and 72 gives an ultra-smooth spin. Take the photos at equal angles. A turntable with a fixed camera and constant lighting works best.

= My photos are in the wrong order. =

Photos are sorted by file name when you add them, so `shoe-2.jpg` comes before `shoe-10.jpg`. You can drag them into place, or open the menu above the photos for **Sort by file name** and **Reverse order** (handy if the product turns the wrong way).

= How do I make a multi-row 3D view? =

Shoot one full ring of photos for each camera height, using the same number of photos in every ring. Add all of them in order, from the top ring to the bottom ring, and set **Rows of photos** in the **Behavior** panel. If your file names contain the row number (for example `row2_frame05.jpg`), the editor suggests the number of rows for you.

= How do I show a panorama or a 360° photo? =

Add a single image. A wide stitched image is shown as a panorama automatically. For a photo from a 360° camera (a 2:1 equirectangular image), set **Viewer mode** to **360° photo (sphere)**.

= Does it work with WooCommerce? =

Yes. Edit a product and choose a view in the **360° view** box. It can be the first slide of the product gallery or open from a "360° view" button. You can also place the block or shortcode in the product description.

= I updated from version 3. What changes? =

Your projects, hotspots, settings and shortcodes are copied to the new format automatically, in small batches in the background after the update. Nothing is deleted. Existing blocks and `[prodgraphy-…]` shortcodes keep working. Progress and a summary are shown on **360° Generator → Help**. Version 4 needs WordPress 6.7 and PHP 8.1 or newer.

= Will a 360° viewer slow down my site? =

The viewer's script and styles load only on pages that contain a viewer, and it doesn't use jQuery. Visitors download photos sized for their screen, and the photos load once the viewer scrolls into view. Turn on **Load only after a click** for pages with several viewers.

= Does it work with page builders and the Classic Editor? =

Yes. Paste the shortcode into any text or shortcode element. In the Classic Editor, use the **Add 360°** button above the editor.

= Who can create and edit 360° views? =

Users who can upload files (Authors and above) can create views and edit their own. Editors and Administrators can manage every view. Site-wide settings are available to Administrators only.

= What happens to my data if I uninstall? =

Nothing is deleted unless you turn on **Delete all 360° views when the plugin is deleted** in **Settings → Data**. Your images always stay in the Media Library unless you choose to delete them together with a view.

= Can I try it before installing? =

Yes. Use the **Live Preview** button on the plugin page to try it in WordPress Playground.

= Where can I get help? =

Ask in the [support forum](https://wordpress.org/support/plugin/pg-360-generator/). Bug reports are also welcome on [GitHub](https://github.com/IbrahimEzat/pg-360-generator/issues).

== Changelog ==

= 4.0.1 =
* New: Refreshed logo. The admin menu icon now follows your admin colour scheme, and the 360° Views and Settings screens show the logo in their header.

= 4.0.0 =
A ground-up rebuild. Your 3.x projects, hotspots, settings, blocks and shortcodes are carried over automatically.

* New: Project editor with a live preview of unsaved changes, undo/redo, keyboard shortcuts, drag-and-drop photo ordering, parallel uploads with retry, and row detection from file names.
* New: Drag-and-drop hotspots placed on the photo itself, so they stay in place at any size. Hotspots can show on one photo, a range of photos, or all of them.
* New: List of views with grid and table layouts, search, type filter, duplicate and bulk delete, and a first-run wizard.
* New: 360° View block with the real viewer in the editor, a searchable picker with thumbnails, creating a view from photos inside the block, aspect ratio and auto-rotate controls, spacing, border and shadow, and Spin / 3D / Panorama variations.
* New: WooCommerce integration: show a view as the first product-gallery slide or behind a "360° view" button with a lightbox. HPOS and Cart/Checkout block compatible.
* New: 360° photo (sphere) and still-image modes, and a mode setting for each view.
* New: Viewer with responsive image sizes, progressive and lazy loading, pinch zoom, keyboard control and screen-reader labels.
* New: Settings screen with a live preview and a reset button for each section.
* New: Block patterns, a `ratio` shortcode attribute, and a WordPress Playground preview.
* Improved: Projects are stored as a WordPress post type, with core permissions and the REST API.
* Improved: Legacy `[prodgraphy-…]` shortcodes are resolved only on pages that use them.
* Improved: Translations through translate.wordpress.org, including the editor screens.
* Fix: Hotspots from 3.x that never showed on the front end now appear.
* Requires WordPress 6.7 and PHP 8.1 or newer.

= 3.0.1 =
* Fix: Saving frame order in the Frames manager no longer switches off the project's settings (controls, interaction, zoom, hints, watermark).
* Fix: Reordering frames no longer deletes frames from projects created with version 2.x.
* Security: Authors can now only edit or delete 360° projects they created. Editors and Administrators can manage all projects. "Also delete images" only removes media the current user is allowed to delete.
* Fix: The 360° Generator Viewer block now declares its script dependencies, so it loads reliably in the Block Editor.
* Fix: The block's Auto-Rotate option now follows the project's own setting by default, with "Always on" and "Off" overrides.
* New plugin page, banner and icon.

= 3.0.0 =
* Full modernization for WordPress 6.2–7.1 and PHP 7.4–8.5.
* Replaced jQuery 1.9.1 and jQuery Reel with a new dependency-free viewer for 360° spins, 3D views and panoramas, with zoom, momentum and fullscreen. Assets load only on pages that use them.
* Added the 360° Generator Viewer block and a REST API (`pg360/v1`).
* Added the Settings screen, HotSpots Studio, color filter sliders, watermarks, sale badges and frame reordering.
* Security hardening: prepared SQL queries, nonce and capability checks, and escaped output.
* Scoped CSS so styles never clash with themes or WooCommerce.
* `[prodgraphy-*]` shortcodes from version 2.x keep working.

= 2.0.1 =
* Updated the Help section and fixed bugs.

== Upgrade Notice ==

= 4.0.1 =
Refreshed logo and admin menu icon. No changes to your 360° views.

= 4.0.0 =
Major update: new editor, block and WooCommerce integration. Requires WordPress 6.7 and PHP 8.1. Projects are migrated automatically and nothing is deleted. Back up your site before updating, as with any major update.

= 3.0.1 =
Important fixes: saving frame order no longer resets project settings or removes 2.x frames, and Authors can no longer edit or delete other users' 360° projects. Projects created before 3.0.1 can be managed by Editors and Administrators.
