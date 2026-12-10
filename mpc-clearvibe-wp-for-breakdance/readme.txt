=== MPC-ClearVibe-WP For-Breakdance ===
Contributors: wonders4you
Tags: mcp, ai, breakdance, page-builder, model-context-protocol
Requires at least: 6.9
Requires PHP: 8.0
Stable tag: 1.0.1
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

== Changelog ==

= 1.0.2 =
* Un-ban native elements hidden from MCP tools by Breakdance's hardcoded BREAKDANCE_MCP_HIDDEN_ELEMENTS list: Image2 ("Image"), Text, TextLink and RichText are appended back via the breakdance_builder_elements filter, so get-element-slugs/get-element-schemas/edit-post accept them. Deprecated V1 and raw-code elements stay banned.

= 1.0.1 =
* Fix: Breakdance 3.x detection — the load gate now runs at plugins_loaded:100 and recognizes __BREAKDANCE_VERSION / BREAKDANCE_MODE / Oxygen constants, with an active-plugins fallback. On earlier 1.0.0 builds the add-on silently never loaded and no bd-* abilities were registered. (Shipped under the same 1.0.0 version initially — this bump ensures updated copies actually carry the fix.)
* If you applied the force-mpc-clearvibe-breakdance mu-plugin workaround, it can be removed after updating.

= 1.0.0 =
* Initial release: 48 abilities across 6 categories (templates, builder content/tree, global design, forms, maintenance).
