<p align="center">
  <img src=".wordpress-org/banner-1544x500.png" alt="360° Generator: interactive 360° spins, 3D views and panoramas for WordPress" width="100%">
</p>

<h1 align="center">360° Generator for WordPress</h1>

<p align="center">
  <strong>Turn a set of product photos into an interactive 360° spin that shoppers can drag, zoom and explore.</strong><br>
  Multi-row 3D views · Panoramas · Clickable hotspots · Block &amp; shortcode · No jQuery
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

### Content & branding
- 📍 **HotSpots Studio:** rotate to any frame, click the image to drop a pin, and attach a title, description and link.
- 🎨 **Color filters:** 7 one-click presets, or fine-tune brightness, contrast, saturation, grayscale, sepia and opacity.
- 💧 **Watermarks:** text, color, size, position, opacity and angle.
- 🏷️ **E-commerce touches:** sale badge, hover overlay text, optional right-click protection.
- 🎛️ **Global styling** for the control bar, loading bar, hint badge and hotspot cards.

### Workflow
- 📤 **Drag & drop upload** straight into the WordPress Media Library, or pick existing images.
- 🔢 **Natural filename sorting** (`1, 2, 10` rather than `1, 10, 2`), reverse order, and drag-to-reorder frames.
- 🧱 **Native block** (`360° Generator Viewer`) plus a **Classic Editor "Add 360°" button**.
- ♻️ **Backward compatible:** shortcodes from version 2.x keep working.

## 📦 Quick start

```text
1. Plugins → Add New → search "360° Generator" → Install → Activate
2. 360° Generator → Add New 360° → drop your photos → Sort A→Z → Create
3. Edit any post or page → add the "360° Generator Viewer" block → pick your project
```

> [!TIP]
> **Getting a smooth spin:** shoot 24–36 photos at equal angles with a turntable, a fixed camera and constant lighting. Name the files in order (`shoe-01.jpg`, `shoe-02.jpg`…). Export them all at the same size, around 1200–1600 px wide.

```mermaid
flowchart LR
    A[📷 Photos] --> B[Add New 360°<br/>upload &amp; sort]
    B --> C[Gallery<br/>options · filters · hotspots]
    C --> D{Embed}
    D --> E[🧱 Block]
    D --> F["[pg360 id=&quot;1&quot;]"]
    E --> G[🌐 Interactive viewer]
    F --> G
```

## 🧱 Embedding

### Block Editor
Add the **360° Generator Viewer** block, choose a project, and set:

| Setting | Description |
|---|---|
| 360° Project | The project to display |
| Display Width | 20–100% of the content width |
| Auto-Rotate on Load | *Use project setting* (default), *Always on* or *Off* |
| Alignment | Wide or full width |

### Shortcode

```text
[pg360 id="12"]
[pg360 id="12" width="80" autoplay="false" align="wide"]
[pg360 name="running-shoe"]
```

| Attribute | Default | Description |
|---|---|---|
| `id` | – | Project ID (shown on each Gallery card) |
| `name` | – | Project name, used instead of `id` |
| `width` | project setting | Width in percent (10–100) |
| `autoplay` | project setting | `true` / `false` |
| `align` | – | `wide`, `full`, `left`, `right`, `center` |

Shortcodes from version 2.x, such as `[prodgraphy-ProjectName]`, still render.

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

Pushing a tag such as `v3.0.1` runs [`.github/workflows/deploy-wordpress.yml`](.github/workflows/deploy-wordpress.yml). It publishes the plugin and the `.wordpress-org/` assets to the WordPress.org SVN repository. The workflow can also be started manually from the Actions tab.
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
