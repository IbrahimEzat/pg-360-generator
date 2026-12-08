# PG 360° Generator (`pg-360-generator`)

Modernized WordPress plugin for creating interactive **360° product spins**, **multi-row 3D views**, and **stitched 360° panoramas** with interactive hotspots, color filters, watermarks, and native Block Editor support.

## Highlights (v3.0.0)

- **WordPress 6.2 – 7.1.5 & PHP 7.4 – 8.5 Compatible**
- **Zero-Dependency Vanilla JS Viewer (`public/js/pg360-viewer.js`)**: Pointer drag, momentum inertia, touch, mouse wheel, click-free hover spin, gyroscope tilt, zoom & pan, native fullscreen, and lazy ("Shy") loading.
- **Conditional Frontend Loading**: Assets load only on pages that actually render a 360° viewer.
- **Native Gutenberg Block (`blocks/pg360-viewer`)**: `block.json` API v3 block with live project picker and inspector controls.
- **Backward-Compatible Shortcodes**: Supports `[pg360 id="1"]` as well as legacy `[prodgraphy-ProjectName]` shortcodes.
- **Interactive HotSpots Studio**: Spin to any frame/row and click directly on the stage to place clickable pins.
- **Hardened Security**: WP REST API (`pg360/v1`) with capability & nonce checks, prepared SQL statements (`$wpdb->prepare`), sanitized WordPress Settings API, and escaped output.
- **WooCommerce-Safe CSS**: All styles are strictly scoped under `.pg360-*` so `.product` and `.onsale` classes never collide with themes or WooCommerce.

## Directory Structure

```text
pg-360-generator/
├── admin/                  # Admin menu, Settings API, Gallery & Uploader UI
├── blocks/pg360-viewer/    # Native Gutenberg block (block.json, index.js, render.php)
├── includes/               # Core loader, DB repository, REST API, Renderer, Activator
├── public/                 # Conditional frontend CSS & Vanilla JS 360°/3D/Panorama engine
├── pg360.php               # Plugin bootstrap
├── readme.txt              # WordPress.org plugin readme
└── uninstall.php           # Optional full cleanup on uninstall
```

## License

GPL-2.0-or-later — see [pg360_LICENSE.txt](pg360_LICENSE.txt).
