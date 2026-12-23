=== Mednex Theme Setup Wizard ===
Contributors: ptinfotech
Tags: setup wizard, demo import, theme setup, onboarding
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A standalone, step-by-step setup wizard: installs required plugins, imports demo content, and sets up widgets/menus.

== Description ==

Mednex Theme Setup Wizard gives your theme a guided, first-run setup experience without bundling any of that logic in the theme itself:

* **Plugins** - installs/activates/updates plugins registered with TGMPA (TGM Plugin Activation), if the active theme ships it.
* **Content** - imports demo content (posts, pages, menus, widgets, and theme settings) from a configurable content pack, in small batches so large imports never time out.
* **Ready** - confirms completion and links to the Customizer / site.

Every step is opt-in and filterable. See `config/wizard-config.php` for the
available options, and `content/README.md` for the demo content pack format.

= Extending =

* `mednex_tsw_config` - filter the whole configuration array.
* `mednex_tsw_steps` - add, remove, or reorder wizard steps.
* `mednex_tsw_content_manifest` - add custom rows to the Content step's checklist.
* `mednex_tsw_import_custom_content` - handle a custom content row's import.
* `mednex_tsw_import_post_data` / `mednex_tsw_import_post_meta` - adjust content before/while it's imported.
* `mednex_tsw_import_option` / `mednex_tsw_import_option_{name}` - remap option values on import.
* `mednex_tsw_after_import_post` (action) - run theme-specific finalization per imported post.
* `mednex_tsw_content_import_finished` (action) - run once an entire content pack has imported.
* `mednex_tsw_wizard_complete` (action) - run once the wizard reaches its final step.
* `mednex_tsw_deactivate_on_complete` - return true to have the wizard deactivate itself once finished.
* `mednex_tsw_export_post_types` / `mednex_tsw_export_option_names` - control what the export tool includes.
* `mednex_tsw_export_base_dir` - change where exported packs are written (defaults to `wp-content/mednex-tsw-export/`).
* `mednex_tsw_enable_export` - return true to show the "Export current content as a demo pack" link outside of `WP_DEBUG`.

= Building a demo content pack =

Visit `themes.php?page=mednex-theme-setup-wizard&export=1` (or click the link on the Welcome step, shown when `WP_DEBUG` is on) on a finished reference site to export its content, menus, widgets and theme settings into a new pack under `content/`. See `content/README.md` for the full format and details.

== Installation ==

1. Upload the `mednex-theme-setup-wizard` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to **Appearance > Theme Setup** to run the wizard.

== Frequently Asked Questions ==

= Does this plugin require a specific theme? =

By default it will warn if the active theme's `Text Domain` doesn't match
`required_theme_text_domain` in `config/wizard-config.php`. Set that value
to an empty string to allow the wizard to run with any theme.

= Where do I put my own demo content? =

See `content/README.md` for the full file format, and register your
content pack's folder under `demos` in `config/wizard-config.php`.

== Changelog ==

= 1.0.0 =
* Initial release.
