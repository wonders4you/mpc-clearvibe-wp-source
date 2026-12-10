=== MPC-ClearVibe-WP For-Elementor ===
Contributors: wonders4you
Tags: mcp, ai, elementor, page-builder, model-context-protocol
Requires at least: 6.9
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Exposes Elementor page builder functionality as MCP abilities for MPC-ClearVibe-WP.

== Description ==

This add-on exposes Elementor (free and Pro) functionality through the WordPress
Abilities API, making it available to MCP clients.

Requires: MPC-ClearVibe-WP (core plugin) + Elementor (free or Pro).

**Status: not yet field-tested.** This add-on has not been exercised on a
live production site — treat its abilities as experimental and report
issues via GitHub.

= Categories and abilities (52 total) =

= Elementor (17) =
* get-version, get-settings, update-settings
* list-templates, get-template, create-template, update-template, delete-template
* get-template-data, update-template-data (supports dry_run)
* export-template, import-template, duplicate-template
* get-template-type, list-template-types
* list-backups, restore-backup (rotating 10 backups of _elementor_data)

= Elementor Kit (8) =
* get-current-kit, get-kit-settings, update-kit-settings
* get-global-colors, update-global-colors
* get-global-typography, update-global-typography
* get-kit-meta

= Elementor Popups (10) =
* list-popups, get-popup, create-popup, update-popup, delete-popup
* get-popup-triggers, update-popup-triggers
* get-popup-display-settings, update-popup-display-settings
* get-popup-settings

= Elementor Widgets (4) =
* list-widgets, get-widget-controls, get-widget-defaults, list-elements

= Elementor CSS (3) =
* regenerate-css, clear-css-cache, get-css-cache-info

= Elementor Maintenance (10) =
* get-system-info, replace-urls
* get-maintenance-mode, update-maintenance-mode
* get-roles, update-role
* get-integrations, update-integration
* get-libraries-info, reset-disabled-elements
