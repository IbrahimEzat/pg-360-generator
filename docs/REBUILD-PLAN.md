# 360° Generator: Review & Rebuild Plan (v3.0.0 → v4.0.0)

_Reviewed: 2026-12-08, against commit `e1ace79`. Covers all ~6,500 lines of PHP, JS, and CSS._

## 1. Where the plugin stands

v3.0.0 was a large step up from v2: no more jQuery Reel, prepared SQL, a REST API, a block, and scoped CSS. But the review found **data-loss and permission bugs that should ship as a hotfix before anything else**, plus structural limits that make a proper rebuild worth it:

- Two custom-table schemas (legacy plus new) with no verified migration.
- Admin UI built from vanilla-JS modals that reload the page after every save.
- A viewer that downloads every full-resolution frame up front.
- A block that only shows a static thumbnail in the editor.

### Compatibility targets (verified 2026-12-08)

| | Now (readme) | Target for v4 |
|---|---|---|
| WordPress latest | Tested up to `7.1.5` | Tested up to **7.2**, the major release due this week. Use `major.minor`, not a patch number. |
| WordPress minimum | 6.2 | **6.7**. This gives `viewScriptModule`, Interactivity API, script modules, and `block.json` `blockHooks` without polyfills. |
| PHP latest | "8.5" | **Test on 8.5 and 8.6.** 8.6.0 shipped Nov 19, 2026. |
| PHP minimum | 7.4 | **8.1** (recommended). 7.4, 8.0, and 8.1 no longer receive PHP updates. 8.2 and 8.4 lose security support on Dec 31, 2026. 8.1 is a reasonable floor for wp.org reach: it gives enums, readonly properties, and `never` while still covering most hosts. |

---

## 2. Findings

### 🔴 Critical: fix in a 3.0.1 hotfix

| # | Problem | Where | Impact |
|---|---|---|---|
| C1 | **"Save Frame Order" resets every toggle to off.** The Frames modal sends only `attachment_ids`. `update_project()` treats every missing boolean as `0`. | `admin/js/pg360_gallery.js:494`, `includes/class-pg360-db.php:432-451` | Saving frame order turns off controls, drag interaction, zoom, hints, and watermark. Silent data loss. |
| C2 | **Legacy frames are deleted on save.** Frames with no `AttachmentID` (all v2 projects) are filtered out, then `sync_project_images()` deletes every row and re-inserts only the IDs that remain. | `pg360_gallery.js:489`, `class-pg360-db.php:490` | Reordering a mixed v2 project wipes its v2 frames. |
| C3 | **Authors can delete other users' media.** Every write route only checks `upload_files`, with no ownership check. `DELETE /projects/{id}?delete_attachments=1` calls `wp_delete_attachment(..., true)` on every frame. | `includes/class-pg360-rest.php:125`, `class-pg360-db.php:553-565` | An Author can permanently delete media owned by Editors and Admins, and edit or delete anyone's project. |
| C4 | **Block script declares no dependencies.** `editorScript: file:./index.js` has no `index.asset.php`, so `wp-blocks`, `wp-element`, and the other packages aren't declared. | `blocks/pg360-viewer/block.json:30` | The block can fail to register depending on load order. |
| C5 | **The block's Autoplay toggle overrides the project's speed.** The attribute defaults to `true`, so a project set to "Speed 0 = off" still autoplays inside blocks. | `block.json:25`, `render.php:20` | Project settings are ignored in blocks. |

### 🟠 High: correctness and compatibility

| # | Problem | Where |
|---|---|---|
| H1 | **Text domain `pg360` doesn't match the slug `pg-360-generator`.** Translations from translate.wordpress.org never load, and Plugin Check flags it. The empty `languages/pg360.pot` and manual `load_plugin_textdomain()` aren't needed since WP 4.6. | everywhere, `includes/class-pg360-i18n.php` |
| H2 | **Hotspots land in the wrong place.** The HotSpots Studio forces a 4:3 stage, but the frontend uses the image's own aspect ratio with `object-fit: contain`. Coordinates are percentages of the stage, not the image, so pins drift. | `pg360_gallery.js:297`, `public/css/pg360-public.css:48` |
| H3 | **Panorama hotspots don't scroll with the panorama.** They're shown at fixed stage positions on every scroll offset. | `public/js/pg360-viewer.js:574` |
| H4 | **The legacy migration is unverified.** v2 tables use `bit(1)` columns and **foreign keys** on `ProjectID`. `dbDelta()` can't change FK-bound column types and fails silently, yet `pg360_db_version` is still bumped. v2 hotspot data in `XArray/YArray` is never converted to `PosX/PosY`, so old hotspots likely all render at 50%/50%. | `includes/class-pg360-activator.php` |
| H5 | **Leftover frames are dropped silently.** `framesPerRow = floor(count / rows)`, so 73 frames over 2 rows loses one frame with no warning. | `class-pg360-renderer.php:74`, `pg360-viewer.js:41` |
| H6 | **One image always means panorama.** There's no way to build a still image with hotspots, or a multi-image panorama. | `class-pg360-renderer.php:39` |
| H7 | **No JS string is translatable.** There's no `wp.i18n` in the admin JS and no `wp_set_script_translations()`. The frontend has a hardcoded "View Details →". | `admin/js/*`, `pg360-viewer.js:542` |
| H8 | **Settings live in about 45 separate options.** There's no schema and no `show_in_rest`. "Restore defaults" also resets the delete-on-uninstall flag. | `admin/class-pg360-admin.php:249` |

### 🟡 Performance

| # | Problem |
|---|---|
| P1 | The viewer **preloads every frame at full resolution immediately**: 72 × 2–4 MB is 150–300 MB on a product page. There's no `srcset` or registered image size, and it doesn't wait until the viewer is near the viewport. |
| P2 | **The admin Gallery mounts a live viewer for every project.** Each preloads all its frames, so the page gets heavier with every project added. |
| P3 | `GET /projects` returns **every project with every image and hotspot**, unpaginated. The block picker and the Classic Editor picker use it. |
| P4 | Autoplay keeps running in hidden tabs and off-screen. A `deviceorientation` listener fires constantly on mobile. Global `pointermove`/`pointerup` listeners are added per viewer and never removed (there's no `destroy()`). |
| P5 | Frames are swapped by changing `img.src`, which can flicker while each frame decodes. |
| P6 | Uploads run one at a time through a custom `/upload` endpoint that duplicates core `/wp/v2/media`. |

### 🔵 UX and accessibility

- **Viewer:** no keyboard control (arrow keys, Home/End), and the stage can't take focus. There are no visible focus styles and no `prefers-reduced-motion` support. Pinch-zoom is missing, and zoom is a fixed 2.2× of a downscaled image (blurry). Gyroscope tilt needs an iOS permission prompt that never appears. Hotspots open on click only, can't be dismissed with Esc, and aren't announced to screen readers.
- **Admin:**
  - The modals have no focus trap, Esc doesn't close them, and they don't return focus to the trigger.
  - Every save does `location.reload()`.
  - Errors are swallowed (hotspot add/delete has no try/catch).
  - Hotspots can't be edited or dragged once placed, and there's no icon picker even though the database supports 6 icons.
  - There's no undo, no search or filter in the gallery, and no bulk actions.
  - The project name is limited to `[A-Za-z0-9_-]` because it doubles as the shortcode tag, so users can't give friendly titles.
  - Frame reordering uses tiny ← → buttons; drag only works on the New page.
- **Block:** the editor shows a static first frame, not the interactive viewer. You can't create a project from inside the editor. The project picker is a plain dropdown with no thumbnails or search.
- **Settings:** a long `form-table` across 4 tabs with no live preview of colors and watermark.

### ⚪ Housekeeping

- Unused boilerplate: `admin/partials/pg360-admin-display.php`, `public/partials/pg360-public-display.php`, and the empty `index.php` files can stay. Remove the `PG_360_GENERATOR_VERSION` alias once nothing uses it.
- Global functions `activate_pg360` / `run_pg360` aren't namespaced. The class name `pg360_gallery_shortcode_button` is lowercase.
- There are no tests, no linting, and no build step. CI only deploys.
- The readme has no FAQ, Screenshots, or Upgrade Notice sections, and no wp.org Playground Blueprint.

---

## 3. Architecture decision (recommended)

**Store projects as a Custom Post Type, not custom tables.**

| | Custom tables (today) | **CPT `pg360_project` + post meta** |
|---|---|---|
| Permissions | Hand-rolled (bug C3) | Core `edit_post` / `delete_post` with per-author ownership |
| REST | Hand-written controller | Core `/wp/v2/pg360_project`, with meta registered via schema |
| Revisions / trash / undo | None | Built in |
| Export/Import, multisite, WPML/Polylang | None | Built in |
| Migrations | `dbDelta` with legacy FKs (H4) | One-time migration, after which the schema is ordinary meta |

Proposed data model:
- `post_title`: a friendly name, no character restrictions.
- `post_name`: the slug, used for `[pg360 name="..."]`.
- Meta `_pg360_frames` (ordered attachment IDs), `_pg360_config` (a JSON object validated by a registered schema), `_pg360_hotspots` (an array, coordinates in **image space**: 0–1 of the natural image size).
- `_pg360_legacy_tag` keeps `[prodgraphy-Name]` working forever.

The custom tables stay read-only for one major version and are dropped in v5.

## 4. Roadmap

### Phase 0: Hotfix **3.0.1** (1–2 days, ship first)
1. C1: `update_project()` only writes keys present in the payload. Booleans use `array_key_exists`, not `! empty`.
2. C2: frame sync keeps rows with no `AttachmentID`, matching them by `ImageID`.
3. C3: per-project permission check. Only the owner or users with `edit_others_posts` can edit. `delete_attachments` only deletes attachments the current user can `delete_post`.
4. C4: add `blocks/pg360-viewer/index.asset.php` declaring `wp-blocks`, `wp-element`, `wp-block-editor`, `wp-components`, `wp-i18n`, `wp-api-fetch`.
5. C5: change the `autoplay` attribute to a 3-state value (`"project"`, `"on"`, `"off"`), defaulting to `"project"`.
6. Readme: `Tested up to: 7.1`. Add an Upgrade Notice.

### Phase 1: Foundation (v4 groundwork)
- **Tooling:** Composer with a PSR-4 autoloader (`ProdGraphy\Pg360\…`), `@wordpress/scripts` builds that generate `*.asset.php`, and `wp-env` for local dev.
- **Quality gates in CI:** PHPCS (WPCS 3), PHPStan level 6+, **Plugin Check**, PHPUnit, and Playwright e2e. Test matrix: PHP 8.1 / 8.3 / 8.5 / 8.6 × WP 6.7 / 7.1 / 7.2 / trunk.
- `declare(strict_types=1)`, typed properties, enums for mode, loop type, and cursor.
- **i18n (H1, H7):** switch the text domain to `pg-360-generator`, translate all JS through `@wordpress/i18n`, call `wp_set_script_translations()`, and remove the manual textdomain loader.
- **Data:** register the CPT and meta with JSON schemas. Add a **resumable, verified migrator** (Action Scheduler or batched admin step) that runs v2 → v3 → CPT. It converts `XArray/YArray` hotspots and stage-relative coordinates to image space (H2, H4), and shows a "Migration report" admin notice.
- **Settings (H8):** a single `pg360_settings` option registered with a schema and `show_in_rest`. Keep uninstall preferences separate.

### Phase 2: Viewer engine v4 (frontend)

> **Status (Dec 2026): done** on the `v4` branch, with two deliberate changes from the plan below:
> - It stays a classic deferred script (not `viewScriptModule`), because the same file runs for shortcodes, the classic editor and the admin studio, where script modules are not available everywhere. The `window.PG360` API is kept.
> - No `pg360-frame` image size is registered. That would create an extra file for every image uploaded to the site. The viewer chooses from the sizes core already makes (`medium_large`, `large`, `1536x1536`, `2048x2048`, original).
>
> Flat-panorama hotspots now use image percentages; the migrator converts 3.x viewport positions. Projects have a new `Mode` setting: auto, spin, panorama, sphere, still. Still open: custom hotspot images, the side-panel card style, and `theme.json` presets (moved to Phase 3).
- ES module loaded via `viewScriptModule`. Under 15 KB gzipped, no dependencies, with a public API (`play`, `pause`, `goTo`, `destroy`) and events.
- **Rendering:** a `<canvas>` (or stacked `<img>` with `decode()`) for flicker-free frame swaps (P5).
- **Loading (P1):**
  - Register a `pg360-frame` image size and build a `srcset` per frame. Choose a size from the container width × DPR.
  - Start loading only when the viewer comes within ~200 px of the viewport (IntersectionObserver).
  - Load progressively: fetch every 8th frame first so the spin is usable immediately, then fill in the rest.
  - Only load full-resolution images on zoom.
- **Interaction:** pointer drag with inertia, **pinch and wheel zoom** with panning, double-tap zoom, keyboard (← → ↑ ↓ to rotate, +/- to zoom, Space to play, F for fullscreen, Esc), gyroscope behind a **user gesture with iOS permission**, and optional hover spin.
- **Respect the user:** honor `prefers-reduced-motion` (no autoplay), pause when hidden or off-screen, and clean up listeners in `destroy()` (P4).
- **Accessibility:** a focusable stage with `role="application"` + `aria-roledescription="360° viewer"`, a live region announcing "Frame 12 of 36", visible focus rings, 44 px touch targets, and hotspots as real buttons with `aria-expanded`, closable with Esc.
- **Modes (H5, H6):** spin, multi-row 3D (with a remainder-frame warning in the admin), **true equirectangular 360° panorama** (a lightweight WebGL sphere, falling back to cylindrical scroll), and still image + hotspots.
- **Hotspots (H3):** positioned in image space, so they stay attached during zoom, letterbox, and panorama scroll. Six icon styles, an optional custom image, and a tooltip or side-panel card.
- **Theming:** CSS custom properties driven by `theme.json` presets, with automatic dark/light controls.

### Phase 3: Admin UX rebuild (React + `@wordpress/components`)

> **Status (Dec 2026): done** on the `v4` branch. The projects list is a custom grid/table built from `@wordpress/components`, not `@wordpress/dataviews`, because DataViews is not a stable script handle on WordPress 6.7. The editor saves explicitly (Ctrl+S) with undo/redo and a leave-page guard instead of autosave. Sample frames for the first-run wizard are left for later. Settings are stored in one `pg360_settings` option (H8), and the admin ships JS translations (H7).

- **Projects list:** use **`@wordpress/dataviews`**, the same grid/table/list views as the Site Editor. Thumbnails, search, filter by mode, bulk delete/duplicate, and pagination (P2, P3). Thumbnails come from a static poster, not a live viewer.
- **Project editor (one screen, no modals):**
  - A large live preview on the left, with a sidebar on the right (block-inspector style) in panels: *Frames · Behavior · Look · Hotspots · E-commerce*.
  - Autosave, **undo/redo**, and snackbar notices instead of `location.reload()`.
- **Frames:**
  - A drag-and-drop sortable grid, plus multi-select, reverse, and natural sort.
  - **Parallel uploads** (3–4 at once) to core `/wp/v2/media` with per-file progress and retry (P6).
  - Rows are auto-detected from filenames such as `row1_frame05.jpg`.
  - Warnings for mixed sizes and leftover frames.
- **HotSpots Studio:** place pins on the real-aspect preview and **drag to reposition**. Hotspots can be edited inline, use an icon picker, and be duplicated across frames. Each hotspot gets a "visible on frames from–to" range, not just one frame or all.
- **First run:** an empty-state wizard: "What are you making? Product spin / 3D object / Panorama", with sample frames you can try in one click.
- **Settings:** grouped panels with a **live preview** of colors, watermark, and badges. "Reset section" replaces the global reset.
- **Accessibility:** core `Modal`/`Popover` for focus traps and Esc, full keyboard reordering for frames, and labels on every control.

### Phase 4: Editor and ecosystem integration

> **Status (Dec 2026): done** on the `v4` branch. The block runs the real viewer in the editor canvas, has a searchable picker with thumbnails, creates projects from uploaded images, and has aspect ratio, autoplay, Replace, and Edit controls in the toolbar. Legacy `[prodgraphy-*]` tags are registered only when content that uses them is rendered. The WooCommerce module shows the view as the first gallery slide or behind a "360° view" button with a lightbox, and declares HPOS and Cart/Checkout block compatibility. It has no panel in the new product block editor yet (the classic product screen has a meta box, and the meta is exposed in REST).

- **Block v2:**
  - **Interactive live preview in the editor** (iframe-safe).
  - Inline creation: a `MediaPlaceholder` that turns "Upload frames" into a project without leaving the post.
  - A searchable picker with thumbnails.
  - Toolbar controls for width/alignment, aspect ratio, and autoplay; supports `spacing`, `border`, and `shadow`.
  - Block variations: Spin, 3D, Panorama.
- Keep `[pg360]` and the legacy `[prodgraphy-*]` shortcodes, resolving legacy tags through meta rather than registering one shortcode per project on every request.
- **WooCommerce (optional module):** a "360° view" slot in the product gallery (first item or a "360°" button opening a lightbox), with a product-edit panel to attach a project. Declare HPOS and Cart/Checkout block compatibility.
- Patterns: "Product showcase with 360° spin", "Virtual tour section".
- A **wp.org Playground Blueprint** so visitors can try the plugin live from the plugin page.

### Phase 5: Release v4.0.0

> **Status (Dec 2026): released as 4.0.0.** Readme, changelog and upgrade notice rewritten; the deploy workflow builds the JavaScript and checks the tag against the plugin header before publishing to SVN; the Playground blueprint ships in `.wordpress-org/blueprints/`. The release package passed Plugin Check with no errors, and the migration was tested on a real 3.0.1 install (WordPress 7.1). There was no public beta, and the plugin directory has no screenshots yet; both are follow-ups.

- Readme overhaul: a clear short description, FAQ, 6–8 screenshots, a banner and icon in `.wordpress-org/`, Upgrade Notice (migration, PHP 8.1 minimum), and changelog.
- Beta via a GitHub pre-release and a call for testers on the support forum. Run the migration test suite against real v2 and v3 database dumps.
- Deploy with the existing SVN workflow by tagging `v4.0.0`. Add `.wordpress-org/` assets sync to the workflow, and add `docs/`, `tests/`, `node_modules/`, `src/`, and dev configs to `.distignore`.

## 4a. Progress

**v4 branch, Phase 1 (foundation):**
- [x] Text domain `pg-360-generator`; removed the manual textdomain loader (H1).
- [x] Projects stored as the `pg360_project` post type with registered, schema-validated meta. Permissions use core `edit_post`/`delete_post` (C3).
- [x] Resumable, idempotent migrator from 2.x/3.x tables:
  - links URL-only frames to their attachments;
  - converts bit(1) settings;
  - converts studio hotspots to image coordinates (H2);
  - flags 2.x hotspots for review;
  - keeps 3.x IDs and `[prodgraphy-*]` tags working;
  - reports progress and problems on the Help screen (H4).
- [x] Viewer and HotSpots Studio position pins on the image box, not the viewer box (H2). The studio uses the live viewer's aspect ratio. Hidden hotspots are respected.
- [x] Minimum WordPress 6.7 and PHP 8.1, with a runtime PHP guard.
- [x] Tooling: Composer (WPCS 3, PHPCompatibilityWP, PHPStan level 5 with WordPress stubs), `wp-env`, CI (PHP 8.1–8.6 lint, data-layer smoke test, PHPCS, PHPStan, JS syntax, Plugin Check).
- [x] Single `pg360_settings` option with schema (H8). The 3.x options are kept so a downgrade still works.
- [x] JS translations via `@wordpress/scripts` builds (H7), shipped with the Phase 3 React admin.
- [ ] PHPUnit integration tests on `wp-env` to replace the smoke test.
- [ ] PSR-4 namespaced classes. Done as each part is rewritten in Phases 2–3 rather than as a rename-only pass.

## 5. Suggested order and size

| Release | Contents | Rough effort |
|---|---|---|
| 3.0.1 | Phase 0 hotfix | 1–2 days |
| 4.0.0-beta | Phases 1 + 2 + 3 | 3–5 weeks |
| 4.0.0 | Phase 4 (block v2, Woo module) + Phase 5 | 1–2 weeks |

## 6. Decisions needed from the owner
1. **CPT migration vs keeping custom tables** (recommended: CPT).
2. **Minimum PHP 8.1** (recommended) vs keeping 7.4.
3. **WooCommerce integration** in v4.0 or a later minor release.
4. **True WebGL equirectangular panorama** in v4.0 (adds ~6 KB) or keep the cylindrical scroll.
