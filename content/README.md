# Demo content packs

Each subfolder here (e.g. `demo-1/`) is a self-contained demo content
package the Content step can import. Register a folder in
`config/wizard-config.php` (or via the `mednex_tsw_config` filter) under
`demos`:

```php
'demos' => array(
    'demo-1' => array(
        'label'     => 'Default Demo',
        'thumbnail' => MEDNEX_TSW_URL . 'content/demo-1/screenshot.jpg',
        'path'      => MEDNEX_TSW_PATH . 'content/demo-1/',
    ),
),
```

`demo-1/` in this repo is a minimal, working example (a single page) -
replace it with your own exported content.

## Generating a pack from a live site

Rather than hand-writing these files, build out a reference/staging site
the way you want the demo to look, log in as an administrator, and visit:

    /wp-admin/themes.php?page=mednex-theme-setup-wizard&export=1

This link only appears on the Welcome step when `WP_DEBUG` is on (or the
`mednex_tsw_enable_export` filter returns `true`) - it's a developer tool,
not part of the end-user wizard flow. It writes all five files below,
plus an `images/` folder of copied attachment files, into
`wp-content/mednex-tsw-export/{pack name}/` (override the base directory
with the `mednex_tsw_export_base_dir` filter). From there, move the folder
into this plugin's `content/` directory and register it as shown above.

Notes on what gets exported:

- Post types: everything from `get_post_types()` except a short
  excluded list (revisions, nav menu items, block-theme internals, etc.)
  - filter with `mednex_tsw_export_post_types`.
- `options.json`: only an explicit, safe include-list (the active theme's
  `theme_mods_*`, `show_on_front`, `page_on_front`, `page_for_posts`) -
  never site-identity options like `siteurl` or `active_plugins`. Add
  your own (Elementor kit settings, Kirki config, etc.) via
  `mednex_tsw_export_option_names`.
- `page_on_front` / `page_for_posts` are automatically remapped to the
  newly-imported page's id on import (`OptionsImporter`); most other
  option values are written back verbatim, so keep the include-list to
  values that don't embed ids from the exporting site unless you also
  add an id-remap via `mednex_tsw_import_option_{name}`.

Each pack folder can contain:

## `default.json` (required for post import)

Object keyed by post type, each value an array of post objects:

```json
{
  "page": [
    {
      "post_id": 2,
      "post_title": "Home",
      "post_status": "publish",
      "post_name": "home",
      "post_content": "...",
      "post_excerpt": "",
      "post_parent": 0,
      "menu_order": 0,
      "post_date": "2026-01-01 00:00:00",
      "guid": "",
      "meta": { "meta_key": "meta_value" },
      "terms": {
        "category": [
          { "term_id": 5, "name": "News", "slug": "news", "parent": 0, "description": "", "meta": {} }
        ]
      }
    }
  ]
}
```

- `post_id` is the *original* id from the site the content was exported
  from - it's only used to remap references (parents, thumbnails, menu
  items) during import, and is never reused as the new post's id.
- Put post types in the order they should import in; anything that
  references another post type (e.g. `nav_menu_item`) should come after it.
- For `attachment` entries, `guid` is the original file's URL. The
  importer looks for a same-named file in this pack's `images/` folder
  first, and only falls back to downloading `guid` if it's not found.

## `menu.json` (optional)

Maps a theme's registered nav menu location slug to the *original*
`nav_menu` term id from the export:

```json
{ "primary": 12, "footer": 13 }
```

The importer resolves each original term id to its newly-imported id
(via the `nav_menu` terms present in `default.json`) and calls
`set_theme_mod( 'nav_menu_locations', ... )`.

## `options.json` (optional)

Flat `option_name => option_value` map, written with `update_option()`.
Use the `mednex_tsw_import_option` / `mednex_tsw_import_option_{name}`
filters to remap any embedded ids before they're saved.

## `widget_options.json` / `widget_positions.json` (optional)

Exact shape of WordPress's own `widget_{base_id}` options and the
`sidebars_widgets` option, respectively - the easiest way to produce
these is to copy them straight from `wp_options` on a configured
reference site.

## `images/` (optional)

Local copies of attachment files referenced by `default.json`, named to
match the last path segment of each attachment's `guid`. Bundling these
avoids depending on a remote host at import time.
