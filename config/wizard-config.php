<?php
/**
 * Default wizard configuration.
 *
 * Themes and plugins can override any of this by hooking the
 * `mednex_tsw_config` filter rather than editing this file directly.
 *
 * @package Mednex\ThemeSetupWizard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	'branding' => array(
		'name'        => __( 'Mednex Theme Setup Wizard', 'mednex-theme-setup-wizard' ),
		'description' => __( 'This wizard will help you install required plugins, import demo content, and configure your new site in a few simple steps.', 'mednex-theme-setup-wizard' ),
		// Point this at a theme-supplied logo via the `mednex_tsw_config` filter;
		// left empty by default so the wizard falls back to a text heading.
		'logo'        => '',
	),

	'menu' => array(
		// Set to a top-level slug like 'themes.php' or '' for a standalone top-level menu.
		'parent_slug' => 'themes.php',
		'capability'  => 'manage_options',
	),

	// Required/recommended theme text domain this wizard is meant to run against.
	// Leave empty to allow the wizard to run regardless of the active theme.
	'required_theme_text_domain' => 'mednex',

	// Demo content packages available on the "Content" step. Each entry points
	// at a folder under content/ containing default.json, menu.json, options.json,
	// widget_options.json and widget_positions.json. See content/README.md.
	'demos' => array(
		'demo-1' => array(
			'label'     => __( 'Default Demo', 'mednex-theme-setup-wizard' ),
			// Only shown when more than one demo is configured.
			'thumbnail' => '',
			'path'      => MEDNEX_TSW_PATH . 'content/demo-1/',
		),
	),

	// TGMPA menu slug used by the active theme/plugin providing TGMPA, if any.
	'tgmpa' => array(
		'menu_slug' => 'tgmpa-install-plugins',
	),
);
