=== MPC-ClearVibe-WP For-Breakdance ===
Contributors: wonders4you
Tags: mcp, ai, breakdance, page-builder, model-context-protocol
Requires at least: 6.9
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Exposes Breakdance page builder functionality as MCP abilities for MPC-ClearVibe-WP.

== Description ==

This add-on exposes Breakdance (and Oxygen 6, same codebase) functionality through
the WordPress Abilities API, making it available to MCP clients.

Requires: MPC-ClearVibe-WP (core plugin) + Breakdance (or Oxygen 6).

All categories are disabled by default. An administrator must enable them in the
MPC-ClearVibe-WP settings before an MCP client can use them.

= Categories and abilities (48 total) =

= Breakdance (4) =
* get-version, get-info, get-settings, update-settings

= Breakdance Templates (8) =
* list-templates, get-template, create-template, update-template, delete-template
* get-template-settings, update-template-settings, list-template-types

= Breakdance Content (12) =
* get-builder-tree, list-nodes, update-builder-tree (dry_run), get-node, update-node (dry_run), add-node, delete-node
* convert-element (dry_run, whitelisted pairs), render-post, clear-post-cache, list-backups, restore-backup

= Breakdance Global Design (15) =
* get-global-settings, update-global-settings
* list-global-classes, get-global-class, create-global-class, update-global-class, delete-global-class
* list-presets, get-preset, update-preset
* list-variables, get-variable, update-variable
* get-global-css, update-global-css

= Breakdance Forms (4) =
* list-form-submissions, get-form-submission, delete-form-submission, export-form-submissions

= Breakdance Maintenance (5) =
* regenerate-css, clear-cache-all, get-cache-info, export-settings, import-settings
