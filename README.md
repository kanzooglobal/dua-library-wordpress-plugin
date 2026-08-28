# Dua Library

A WordPress plugin by [Kanzoo Global](https://kanzoo.com/) for managing and publishing a searchable library of Islamic Duas — with a custom post type, category taxonomy, an AJAX-powered archive, and a full set of Elementor widgets.

- **Version:** 1.1.2
- **Requires WordPress:** 5.8+
- **Requires PHP:** 7.4+
- **License:** GPL-2.0-or-later
- **Text domain:** `dua-library`

## Features

- **`dua` custom post type** — Gutenberg/REST enabled, with revisions, excerpts, and featured images. Rewrites live under `/dua-library/`.
- **`dua_category` taxonomy** — hierarchical categories with an admin column, REST support, and `/dua-category/` rewrites.
- **AJAX archive** — debounced search, category filtering, and pagination with no page reloads. Search covers post title, content, and excerpt so Arabic and English text inside the editor both match.
- **`[dua_library]` shortcode** — drop the whole archive UI onto any page (Elementor, block editor, or classic editor).
- **10 Elementor widgets** — under a dedicated "Dua Library" widget category.
- **Template overrides** — plugin templates for single and archive views, overridable from your theme, and automatically stepped aside when Elementor Theme Builder takes over rendering.
- **Arabic typography** — Amiri and Noto Naskh Arabic are enqueued as a separate handle so a theme can dequeue them and use its own fonts.
- **Translation ready** — all strings pass through the `dua-library` text domain; `.po`/`.mo` files load from `/languages/`.

## Installation

### From a release / ZIP

1. Download or build a ZIP of this repository whose top-level folder is named `dua-library`.
2. In WordPress, go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate **Dua Library**.

### From git

Clone into your plugins directory, using `dua-library` as the folder name:

```bash
cd wp-content/plugins
git clone https://github.com/kanzooglobal/dua-library-plugin.git dua-library
```

Then activate the plugin from **Plugins** in wp-admin.

Activation registers the post type and taxonomy and flushes rewrite rules, so permalinks work immediately. The plugin also flushes rewrites once automatically after a version upgrade.

## Setup

1. Create a WordPress page (for example, "Dua Library") and add the `[dua_library]` shortcode to it.
2. Go to **Duas → Settings** and select that page under **Dua Library Archive Page**. This is what the "Back to Library" link and the widgets point at.
3. Optionally set **Default Duas Per Page** (1–100, defaults to 10).
4. Add your duas under **Duas → Add New** and assign them to **Dua Categories**.

## Shortcode

```
[dua_library]
```

| Attribute | Type | Default | Description |
| --- | --- | --- | --- |
| `per_page` | int | settings value, or `10` | Duas per page (clamped to 1–50). |
| `show_search` | yes/no | `yes` | Show the search input. |
| `show_category_filter` | yes/no | `yes` | Show the category dropdown. |
| `show_pagination` | yes/no | `yes` | Show pagination. |
| `show_meta` | yes/no | `yes` | Show the category badge under each title. |
| `category` | slug | *(empty)* | Limit the list to one category. |
| `orderby` | string | `date` | `date`, `title`, or `menu_order`. |
| `order` | string | `DESC` | `ASC` or `DESC`. |
| `placeholder` | string | `Search duas…` | Search input placeholder. |

Example:

```
[dua_library per_page="15" show_category_filter="no" category="daily"]
```

The shortcode can be used more than once on a page — each instance gets its own wrapper ID and operates independently.

## Elementor widgets

Available under the **Dua Library** category in the Elementor panel:

| Widget | Purpose |
| --- | --- |
| Dua Archive List | The full AJAX archive (search + filter + list + pagination). |
| Dua Search | A standalone search input targeting an archive instance. |
| Dua Category Filter | Category dropdown or pills targeting an archive instance. |
| Dua Title | The current dua's title. |
| Dua Content | The dua body, with separate Arabic text styling controls. |
| Dua Navigation | Previous/next links, optionally kept within the same category. |
| Related Duas | Related duas from the same category, in a configurable grid. |
| Dua Share Buttons | Social share links for the current dua. |
| Dua Copy Link | Copy-to-clipboard button with a "Copied!" state. |
| Dua Print Button | Triggers the browser print dialog. |

The single-dua widgets (Title, Content, Navigation, Related, Share, Copy Link, Print) are intended for an Elementor Theme Builder **Single** template for the `dua` post type. Search and Category Filter accept a **Target Archive ID** so they can be placed apart from the archive list they control.

## Templates

The plugin ships `templates/single-dua.php` and `templates/archive-dua.php`. Resolution order:

1. `your-theme/dua-library/single-dua.php` (or `archive-dua.php`)
2. `your-theme/single-dua.php` (or `archive-dua.php`)
3. The plugin's own template

If Elementor Pro's Theme Builder has a template assigned to the matching location, the plugin backs off entirely and lets Elementor render.

## For developers

The archive markup has a single source of truth in `Renderer::archive()`, shared by the shortcode, the Elementor widget, and any custom template:

```php
echo \KanzooGlobal\DuaLibrary\Renderer::archive(
    array(
        'per_page' => 20,
        'category' => 'morning-evening',
    )
);
```

Filters:

| Filter | Description |
| --- | --- |
| `dua_library_cpt_args` | Arguments passed to `register_post_type()` for `dua`. |
| `dua_library_taxonomy_args` | Arguments passed to `register_taxonomy()` for `dua_category`. |

Constants: `DUA_LIBRARY_VERSION`, `DUA_LIBRARY_FILE`, `DUA_LIBRARY_PATH`, `DUA_LIBRARY_URL`, `DUA_LIBRARY_BASENAME`.

Classes live under the `KanzooGlobal\DuaLibrary` namespace and are autoloaded from `includes/` — `Foo_Bar` maps to `includes/class-foo-bar.php`, and `Elementor\Widget_Foo` to `includes/elementor/widget-foo.php`.

The AJAX endpoint is `dua_library_query` (available to logged-in and logged-out visitors) and is nonce-protected with the `dua_library_nonce` action.

## Repository layout

```
dua-library.php              Plugin bootstrap: constants, autoloader, module loading
includes/                    Core classes (CPT, taxonomy, templates, assets, AJAX, settings, renderer, shortcodes)
includes/elementor/          Elementor widget base class and the ten widgets
templates/                   Default single and archive templates
assets/css/, assets/js/      Frontend styles and scripts
languages/                   Translation files
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
