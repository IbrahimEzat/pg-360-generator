=== 360° Generator ===
Contributors: ibrahimezzat
Tags: 360 generator, 360 spin, 3d product view, panorama, hotspots
Requires at least: 6.7
Tested up to: 7.1
Stable tag: 3.0.1
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn product photos into interactive 360° spins, multi-row 3D views and panoramas with clickable hotspots. Block and shortcode included.

== Description ==

**Let shoppers turn your product in their own hands.**

A flat photo shows one side. A 360° view lets visitors drag the product around, look underneath and zoom into the details. That builds confidence and answers questions before they're asked. **360° Generator** turns an ordinary sequence of photos from your Media Library into a smooth, responsive, interactive viewer. You don't need special software, a hosted service, or a page builder.

= Built for =

* 🛍️ **Online stores:** sneakers, watches, bags, furniture, electronics, cosmetics.
* 🏠 **Real estate, venues & tourism:** rooms and landmarks as scrollable panoramas.
* 🎨 **Makers & portfolios:** sculptures, 3D prints, cars, handmade goods.

= Three viewer modes =

* **360° Spin:** upload 12–72 photos taken around an object. Visitors drag, swipe, scroll or hover to rotate it.
* **3D Multi-Row:** add rings of photos at several camera heights. Drag sideways to rotate, up and down to tilt.
* **Panorama:** upload one wide stitched image for smooth, endless horizontal scrolling.

= A fast, modern viewer =

* ⚡ **No jQuery and no external libraries.** A lightweight engine written in modern JavaScript.
* 🧩 **Loads only where it's used.** Scripts and styles are added only to pages that contain a viewer.
* 🖐️ **Feels natural** on every device: drag with momentum, touch swipe, mouse wheel, hover-to-spin, and gyroscope tilt on phones.
* 🔍 **Zoom & pan** with a button or double-click, plus **fullscreen**.
* ▶️ **Auto-rotate** with adjustable speed, loop or bounce, and reverse direction.
* 💤 **Click-to-load mode** defers the download until the visitor asks for it.

= Tell the story with hotspots =

Open the **HotSpots Studio**, rotate to any frame and click the image to drop a pin. Each hotspot has a title, a short description and an optional link, which is ideal for highlighting materials, features or matching products. Pins can appear on one frame or on every frame.

= Make it yours =

* 🎨 **Color filters:** 7 one-click presets, or fine-tune brightness, contrast, saturation, grayscale, sepia and opacity.
* 💧 **Watermarks:** text, color, size, position, opacity and angle.
* 🏷️ **E-commerce touches:** a sale badge, hover overlay text and optional right-click protection.
* 🎛️ **Styling:** colors for the control bar, loading bar, "Drag to rotate" hint and hotspot cards.

= A workflow that respects your time =

* 📤 **Drag & drop upload** straight into the Media Library, or pick images you already have.
* 🔢 **Smart ordering:** natural filename sort (1, 2, 10 rather than 1, 10, 2), reverse order, and drag-to-reorder frames.
* 🧱 **Embed anywhere:** the **360° Generator Viewer** block, the `[pg360 id="12"]` shortcode, or the **Add 360°** button in the Classic Editor.
* ♻️ **Backward compatible:** `[prodgraphy-ProjectName]` shortcodes from version 2.x keep working.

= Shortcode reference =

`[pg360 id="12"]`
`[pg360 id="12" width="80" autoplay="false" align="wide"]`
`[pg360 name="running-shoe"]`

* `id`: the project ID, shown on each Gallery card.
* `name`: the project name, used instead of `id`.
* `width`: the width in percent, 10–100.
* `autoplay`: `true` or `false` overrides the project's auto-rotate setting.
* `align`: `wide`, `full`, `left`, `right` or `center`.

= Privacy =

360° Generator does not track visitors, set cookies, or contact external services. Your images stay in your own WordPress Media Library.

= Get involved =

Development happens on [GitHub](https://github.com/IbrahimEzat/pg-360-generator). Bug reports, ideas and pull requests are welcome.

== Installation ==

= From your dashboard =

1. Go to **Plugins → Add New**, search for **360° Generator**, then click **Install Now** and **Activate**.
2. Open **360° Generator → Add New 360°**.
3. Drag your photos into the upload area, or click **Select from Media Library**.
4. Click **Sort A→Z** to order frames by filename, then **Create 360° Project**.
5. Edit any post or page, add the **360° Generator Viewer** block, and choose your project.

= Manual installation =

1. Download the plugin ZIP from WordPress.org.
2. Go to **Plugins → Add New → Upload Plugin**, choose the ZIP, and activate it.

== Frequently Asked Questions ==

= How many photos do I need for a smooth spin? =

24–36 photos give a smooth result for most products. 12 is the practical minimum, and 72 gives an ultra-smooth spin. Take the photos at equal angles. A turntable with a fixed camera and constant lighting works best.

= My frames are in the wrong order. =

Click **Sort A→Z** on the Add New screen or in the project's **Frames** manager. It sorts by filename the way people read numbers, so `shoe-2.jpg` comes before `shoe-10.jpg`. You can also drag frames into place or use **Reverse** if the product spins the wrong way.

= How do I make a multi-row 3D view? =

Shoot one full ring of photos for each camera height, using the same number of photos in every ring. Upload all of them in order, from the top ring to the bottom ring, and set **Vertical Layers** to the number of rings.

= How do I create a panorama? =

Upload a single wide image, for example a stitched panorama from your phone. Projects with one image are shown as a scrollable panorama automatically.

= Does it work with WooCommerce? =

Yes. Place the block or shortcode in the product description or short description. The viewer's styles are scoped to its own classes, so they won't clash with your theme or WooCommerce. A dedicated product-gallery integration is planned for version 4.0.

= Will a 360° viewer slow down my site? =

The viewer's script and styles load only on pages that contain a viewer, and it doesn't use jQuery. Each viewer does download all of its frames, so export your photos at a sensible size (around 1200–1600 px wide) and prefer WebP or AVIF. Turn on **Click to Load** for pages with several viewers.

= Does it work with page builders and the Classic Editor? =

Yes. Paste the shortcode into any text or shortcode element. In the Classic Editor, use the **Add 360°** button above the editor.

= Who can create and edit 360° projects? =

Users who can upload files (Authors and above) can create projects and edit their own. Editors and Administrators can manage every project. Global settings are available to Administrators only.

= What happens to my data if I uninstall? =

Nothing is deleted unless you turn on **Delete Data on Uninstall** in **Settings → E-Commerce & Data**. Your images always stay in the Media Library unless you choose to delete them together with a project.

= Where can I get help? =

Ask in the [support forum](https://wordpress.org/support/plugin/pg-360-generator/). Bug reports are also welcome on [GitHub](https://github.com/IbrahimEzat/pg-360-generator/issues).

== Changelog ==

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

= 3.0.1 =
Important fixes: saving frame order no longer resets project settings or removes 2.x frames, and Authors can no longer edit or delete other users' 360° projects. Projects created before 3.0.1 can be managed by Editors and Administrators.
