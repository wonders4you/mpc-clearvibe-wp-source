=== MPC-ClearVibe-WP For-GeneratePress ===
Contributors: wonders4you
Tags: mcp, ai, generatepress, theme, model-context-protocol
Requires at least: 6.9
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Exposes GeneratePress theme and GP Premium functionality as MCP abilities for MPC-ClearVibe-WP.

== Description ==

This add-on plugin for MPC-ClearVibe-WP exposes GeneratePress and GP Premium
functionality through the WordPress Abilities API, making it available to
MCP (Model Context Protocol) clients.

It requires:
* MPC-ClearVibe-WP (core plugin)
* GeneratePress theme (free, from wordpress.org)
* GP Premium (optional — unlocks Colors, Typography, Spacing, Blog, Menu Plus,
  Secondary Nav, Elements, Page Header, Disable Elements, Copyright, Sites,
  WooCommerce integration)

= Categories and abilities (64 total) =

= GeneratePress (12) =
* get-settings, update-settings, get-copyright, update-copyright
* export-settings, import-settings, reset-settings, get-defaults
* get-theme-info, list-modules, get-module-status, update-module-status

= GP Colors (3) =
* get-colors, update-colors, reset-colors

= GP Typography (3) =
* get-typography, update-typography, reset-typography

= GP Spacing (3) =
* get-spacing, update-spacing, reset-spacing

= GP Blog (3) =
* get-blog-settings, update-blog-settings, reset-blog-settings

= GP Menu Plus (6) =
* get-menu-plus-settings, update-menu-plus-settings, reset-menu-plus
* get-secondary-nav-settings, update-secondary-nav-settings, reset-secondary-nav

= GP Elements (15) =
* list-elements, get-element, delete-element
* create-hook-element, update-hook-element
* create-layout-element, update-layout-element
* create-header-element, update-header-element
* create-block-element, update-block-element
* get-element-display-rules, update-element-display-rules
* get-element-meta, update-element-meta

= GP Page Header (4) =
* get-page-header, update-page-header, delete-page-header, list-page-headers

= GP Disable Elements (2) =
* get-disabled-elements, update-disabled-elements

= GP Hooks Reference (2) =
* list-hooks, list-filters

= GP Sites (2) =
* list-sites, get-site-info

= GP WooCommerce (5) =
* get-woo-settings, update-woo-settings, get-woo-colors, update-woo-colors, reset-woo-settings

= GP Utility (4) =
* get-option, update-option, list-option-keys, regenerate-css

== Installation ==

1. Install and activate MPC-ClearVibe-WP (core plugin).
2. Install and activate the GeneratePress theme.
3. Upload this plugin to /wp-content/plugins/mpc-clearvibe-wp-for-generatepress/
4. Activate it through the Plugins menu in WordPress.
5. Enable the generatepress category under ClearVibe AI settings.

== Changelog ==

= 1.0.0 =
* Initial release with 64 abilities across 13 categories.
