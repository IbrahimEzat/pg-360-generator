<p align="center">
  <img src=".wordpress-org/banner-1544x500.png" alt="360° Generator: interactive 360° spins, 3D views and panoramas for WordPress" width="100%">
</p>

<h1 align="center">360° Generator for WordPress</h1>

<p align="center">
  <strong>Turn a set of product photos into an interactive 360° spin that shoppers can drag, zoom and explore.</strong><br>
  Multi-row 3D views · Panoramas · Drag-and-drop hotspots · Live editor · Block · WooCommerce gallery · No jQuery
</p>

<p align="center">
  <a href="https://wordpress.org/plugins/pg-360-generator/"><img alt="WordPress.org version" src="https://img.shields.io/wordpress/plugin/v/pg-360-generator?label=wordpress.org&logo=wordpress&color=3858e9"></a>
  <a href="https://wordpress.org/plugins/pg-360-generator/"><img alt="Active installs" src="https://img.shields.io/wordpress/plugin/installs/pg-360-generator?color=3858e9"></a>
  <img alt="WordPress 6.7+" src="https://img.shields.io/badge/WordPress-6.7%2B-21759b?logo=wordpress">
  <img alt="PHP 8.1+" src="https://img.shields.io/badge/PHP-8.1%E2%80%938.6-777bb4?logo=php&logoColor=white">
  <a href="pg360_LICENSE.txt"><img alt="License GPL-2.0-or-later" src="https://img.shields.io/badge/license-GPL--2.0--or--later-green"></a>
</p>

<p align="center">
  <a href="#-features">Features</a> ·
  <a href="#-quick-start">Quick start</a> ·
  <a href="#-embedding">Embedding</a> ·
  <a href="#-for-developers">Developers</a> ·
  <a href="#-roadmap">Roadmap</a> ·
  <a href="#-support">Support</a>
</p>

---

## ✨ Why 360° Generator?

A flat product photo shows one side. A 360° view lets customers **turn the product in their own hands**: drag it around, look underneath, zoom into the stitching. The plugin turns an ordinary sequence of photos from your Media Library into that experience. You don't need special software, a hosted service, or a page builder.

| | |
|---|---|
| 🛍️ **E-commerce** | Spin sneakers, watches, furniture and electronics on product pages. Add a sale badge and clickable feature hotspots. |
| 🏠 **Real estate & tourism** | Show rooms, venues and landmarks as a scrollable panorama. |
| 🎨 **Portfolios & makers** | Present sculptures, 3D prints, cars and handmade goods from every angle. |

## 🚀 Features

### Five viewer modes

| Mode | What you upload | What visitors get |
|---|---|---|
| **360° Spin** | 12–72 photos taken around the object | Drag, swipe, scroll or hover to rotate |
| **3D Multi-Row** | Several rings of photos at different camera heights | Drag sideways to rotate, up and down to tilt |
| **Panorama** | One wide stitched image | Smooth, endless horizontal scrolling |
| **360° Sphere** | One equirectangular (2:1) photo from a 360° camera | Look all around, up and down (WebGL) |
| **Still image** | One photo | Zoom and clickable hotspots |

### Viewer
- ⚡ **Lightweight, dependency-free engine** written in modern JavaScript. No jQuery, no external libraries. Frames are drawn on a canvas, so rotation never flickers.
- 📶 **Fast on any connection:** loads only when the viewer scrolls near, picks the smallest image size that is sharp on the visitor's screen, and fetches frames in a spread-out order so the spin works before everything has arrived. The full-size photo loads only when someone zooms in.
- 🖐️ **Natural interaction:** pointer and touch drag with momentum, mouse wheel, hover-to-spin, and gyroscope tilt on phones (with the iOS permission prompt).
- 🔍 **Zoom & pan:** pinch, Ctrl + wheel, double-click or the zoom button, plus **fullscreen**.
- ♿ **Accessible:** keyboard control (arrows, + / −, Space, F, Esc), screen-reader announcements, visible focus, 44 px touch targets, and hotspots that are real buttons. Auto-rotate respects "reduce motion" and pauses when the viewer is off-screen.
- ▶️ **Auto-rotate** with adjustable speed, loop or bounce, and reverse direction.
- 💤 **Click-to-load mode** that defers the download until the visitor asks for it.
- 🧩 **Only loads where it's used.** Scripts and styles are added only to pages that contain a viewer.

### Editor
- 👀 **One screen with a live preview:** the preview is the real viewer, updated as you change settings, before you save.
- 📤 **Drop photos onto the editor:** parallel uploads with progress and retry for each file, or pick from the Media Library.
- 🔢 **Ordering:** natural file-name sort (`1, 2, 10`), drag-to-reorder, keyboard reordering (Alt + arrows), and row detection from names like `row2_frame05.jpg`.
- 📍 **Drag-and-drop hotspots:** click the preview to place a pin, drag it to move it, and show it on one frame, a range of frames, or every frame. Six icons.
- ↩️ **Undo / redo**, Ctrl+S, and a warning before leaving with unsaved changes.
- 🗂️ **Projects list:** grid or table, search, type filter, duplicate, bulk delete, and a first-run wizard.

### Content & branding
- 🎨 **Color filters:** 7 one-click presets, or fine-tune brightness, contrast, saturation, grayscale, sepia and opacity.
- 💧 **Watermarks:** text, color, size, position, opacity and angle.
- 🏷️ **E-commerce touches:** sale badge, hover overlay text, optional right-click protection.
- 🎛️ **Global styling** for the control bar, loading bar, hint badge and hotspot cards.

### Embedding
- 🧱 **360° View block** with the real viewer in the editor, a searchable picker with thumbnails, and "Create from images" without leaving the post. Spin / 3D / Panorama variations, aspect ratio and auto-rotate in the toolbar, spacing, border and shadow.
- 🧩 **Block patterns:** "Product showcase with 360° spin" and "Virtual tour section".
- 🛒 **WooCommerce:** show a view as the first product-gallery slide, or behind a "360° view" button with a lightbox. HPOS and Cart/Checkout block compatible.
- 🔤 **Shortcode** and a **Classic Editor "Add 360°" button**.
- ♻️ **Backward compatible:** blocks and `[prodgraphy-*]` shortcodes from versions 2.x and 3.x keep working; 3.x data is migrated automatically.

## 📦 Quick start

```text
1. Plugins → Add New → search "360° Generator" → Install → Activate
2. 360° Generator → Add New 360° → choose a type → drop your photos → Create
3. Edit any post or page → add the "360° View" block → pick your view (or create one right there)
```

> [!TIP]
> **Getting a smooth spin:** shoot 24–36 photos at equal angles with a turntable, a fixed camera and constant lighting. Name the files in order (`shoe-01.jpg`, `shoe-02.jpg`…). Export them all at the same size, around 1200–1600 px wide.

```mermaid
flowchart LR
    A[📷 Photos] --> B[Editor<br/>live preview · hotspots]
    A --> E
    B --> D{Embed}
    D --> E[🧱 Block]
    D --> F["[pg360 id=&quot;1&quot;]"]
    D --> W[🛒 WooCommerce gallery]
    E --> G[🌐 Interactive viewer]
    F --> G
    W --> G
```

## 🧱 Embedding

### Block Editor
Add the **360° View** block (or one of its variations: *360° Product Spin*, *3D Object*, *360° Panorama*). Pick a view from the list, or switch to **Create from images** and upload photos right there. The viewer runs live in the editor.

| Setting | Where | Description |
|---|---|---|
| View | Placeholder, toolbar **Replace** | The 360° view to show |
| Aspect ratio | Toolbar, sidebar | Original, 1:1, 4:3, 3:2, 16:9 or 21:9 |
| Turn automatically | Toolbar, sidebar | *Use the project setting* (default), *On* or *Off* |
| Width | Sidebar | 20–100% |
| Alignment, spacing, border, shadow | Toolbar, Styles | Core block supports |

### WooCommerce
Edit a product and choose a view in the **360° view** box. Pick **First image of the product gallery** or **"360°" button that opens it in a lightbox**. The settings are stored in the `_pg360_project_id` and `_pg360_display` product meta, which are also available in the REST API. Turn the module off with `add_filter( 'pg360_woocommerce_enabled', '__return_false' );`.

### Shortcode

```text
[pg360 id="12"]
[pg360 id="12" width="80" autoplay="false" align="wide" ratio="16/9"]
[pg360 name="running-shoe"]
```

| Attribute | Default | Description |
|---|---|---|
| `id` | – | Project ID (shown on each Gallery card) |
| `name` | – | Project name, used instead of `id` |
| `width` | project setting | Width in percent (10–100) |
| `autoplay` | project setting | `true` / `false` |
| `align` | – | `wide`, `full`, `left`, `right`, `center` |
| `ratio` | photos' shape | Aspect ratio such as `1/1`, `4/3`, `16/9` |

Shortcodes from version 2.x, such as `[prodgraphy-ProjectName]`, still render. They are registered only when the content being rendered uses them. To render them in custom fields, run the text through `apply_filters( 'pg360_prepare_legacy_shortcodes', $text )` before `do_shortcode()`.

## 🛠️ For developers

<details>
<summary><strong>JavaScript API &amp; events</strong></summary>

The viewer exposes a small global API, which is useful for content loaded with AJAX:

```js
// Initialise viewers inside a container added after page load
window.PG360.initAll(document.querySelector('#quick-view'));

// React to rotation
const el = document.querySelector('.pg360-wrapper');
el.addEventListener('pg360:frameChange', (e) => {
  const { frame, row, totalFrames, totalRows } = e.detail;
});

// Control a viewer
const viewer = window.PG360.initElement(el);
viewer.goTo(12);        // frame index (and optional row)
viewer.play();
viewer.pause();
viewer.zoomTo(2);
viewer.destroy();       // remove listeners, e.g. before removing the element
```

Other events: `pg360:ready` (`{ mode, frames }`) and `pg360:zoom` (`{ scale }`).
</details>

<details>
<summary><strong>REST API</strong> (<code>/wp-json/pg360/v1</code>)</summary>

| Method | Route | Permission |
|---|---|---|
| `GET` | `/projects` · `/projects/{id}` | `edit_posts` |
| `POST` | `/projects` | `upload_files` |
| `POST` / `DELETE` | `/projects/{id}` | project owner, or `edit_others_posts` |
| `POST` / `DELETE` | `/projects/{id}/annotations` | project owner, or `edit_others_posts` |
| `DELETE` | `/annotations/{id}` | project owner, or `edit_others_posts` |
| `POST` | `/upload` | `upload_files` |
| `POST` | `/projects/{id}/duplicate` | `upload_files` |
| `POST` | `/preview` | `edit_posts` (unsaved drafts: `upload_files`) |
| `POST` | `/settings/restore` | `manage_options` |

All requests need a REST nonce (`X-WP-Nonce`) or another authentication method.
</details>

<details>
<summary><strong>Project structure</strong></summary>

```text
pg-360-generator/
├── admin/                  Admin page loader and the Help screen
├── src/admin/              React admin app (projects, editor, settings)
├── src/blocks/viewer/      360° View block (block.json, editor UI, server render)
├── build/                  Compiled JS/CSS (npm run build; not in git)
├── includes/               Core: data layer, settings, REST API, renderer, migrator, WooCommerce, patterns
├── public/                 Frontend viewer engine (JS) and styles
├── .wordpress-org/         Plugin directory banner and icons
├── docs/                   Review and v4 rebuild plan
├── pg360.php               Plugin bootstrap
└── readme.txt              WordPress.org readme
```
</details>

<details>
<summary><strong>Releasing</strong></summary>

1. Set the version in `pg360.php` (header and `PG360_VERSION`), `package.json`, and `Stable tag` in `readme.txt`, and add a changelog entry.
2. Push a tag such as `v4.0.0`. This runs [`.github/workflows/deploy-wordpress.yml`](.github/workflows/deploy-wordpress.yml), which builds the JavaScript (`npm ci && npm run build`), checks that the tag matches the plugin header and readme, and publishes the plugin (minus `.distignore`) and the `.wordpress-org/` assets, including the Playground blueprint, to the WordPress.org SVN repository.

The workflow can also be started manually from the Actions tab.

**Local development:** `composer install && npm install`, then `npm run build` (or `npm start` while working on the admin app). `build/` is not committed. Checks: `composer lint`, `composer analyse`, `npm run lint:js`, and `php tests/smoke/data-layer.php .`.
</details>

## 🧭 Roadmap

Version **4.0** is a ground-up rebuild. The full review and plan are in [`docs/REBUILD-PLAN.md`](docs/REBUILD-PLAN.md).

- [x] **3.0.1:** fixes for frame saving and project permissions, and reliable block loading
- [x] Projects stored as a WordPress post type, with an automatic, resumable migration from 2.x/3.x
- [x] Translations through translate.wordpress.org (text domain `pg-360-generator`)
- [x] Hotspots positioned on the product image, so they stay in place at any size
- [x] New viewer engine: responsive image sizes, progressive and lazy loading, pinch zoom, keyboard and screen-reader support, true 360° panoramas
- [x] Redesigned admin: one project editor with a live preview, drag-to-place hotspots, undo
- [x] Block with an interactive preview in the editor, and project creation inside the block
- [x] WooCommerce product gallery integration

## 🤝 Contributing

Bug reports and pull requests are welcome.

1. Fork the repository and create a branch from `main`.
2. Keep changes focused and follow the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/).
3. Describe what you changed and how you tested it in the pull request.

## 💬 Support

- **Questions & help:** [WordPress.org support forum](https://wordpress.org/support/plugin/pg-360-generator/)
- **Bugs & feature requests:** [GitHub Issues](https://github.com/IbrahimEzat/pg-360-generator/issues)

If the plugin helps your store, a ⭐ on GitHub or a [review on WordPress.org](https://wordpress.org/support/plugin/pg-360-generator/reviews/#new-post) is much appreciated.

## 📄 License

GPL-2.0-or-later. See [pg360_LICENSE.txt](pg360_LICENSE.txt).
Made by [Ibrahim Ezzat](https://github.com/IbrahimEzat) (ProdGraphy).
