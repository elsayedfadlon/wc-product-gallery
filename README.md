# WC Product Gallery

Enterprise-grade product gallery system for WooCommerce with progressive enhancement and optimized performance.

## Architecture Overview

This plugin implements a production-grade gallery system following enterprise engineering standards:

### Core Components

1. **Plugin Bootstrap** - Orchestrates initialization in dependency order
2. **Metadata Cache** - Dual-layer caching (object cache + transients)
3. **Gallery Renderer** - Server-side rendering with progressive enhancement
4. **Frontend Runtime** - Lightweight instance coordination
5. **Asset Loader** - Conditional CSS/JS loading
6. **Admin Interface** - Plugin page assets only

### Design Principles

✅ **Performance First**
- Main thread protection
- Batched DOM updates
- Lazy image loading
- Conditional asset loading

✅ **Memory Safe**
- Deterministic cleanup
- Proper listener removal
- Reference management

✅ **Progressive Enhancement**
- Functional without JavaScript
- Server-side rendering
- Accessible markup
- Crawlable content

✅ **Enterprise Extensibility**
- Well-documented hooks
- Predictable filter API
- Safe extension patterns

## Installation

```bash
git clone https://github.com/elsayedfadlon/wc-product-gallery.git
cd wc-product-gallery
composer install
npm install
```

## Development

```bash
# Build frontend assets
npm run build

# Watch for changes
npm run watch

# Run tests
npm run test
composer run test
```

## Hooks & Filters

See `src/Core/HookRegistry.php` for complete documentation of available hooks.

### Rendering Hooks

- `wc_gallery_layout_type` - Override gallery layout type
- `wc_gallery_markup` - Modify rendered gallery HTML
- `wc_gallery_before_render` - Action before rendering
- `wc_gallery_after_render` - Action after rendering

### Runtime Hooks

- `wc_gallery_init_delay` - Customize initialization delay
- `wc_gallery_hydration_config` - Customize hydration behavior

### Caching Hooks

- `wc_gallery_cache_ttl` - Customize cache duration

### Asset Loading Hooks

- `wc_gallery_load_frontend_assets` - Conditionally disable assets

## License

GPL-2.0+
