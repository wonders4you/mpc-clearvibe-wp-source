=== MPC-ClearVibe-WP For-ACF ===
Contributors: wonders4you
Tags: mcp, ai, acf, advanced-custom-fields, model-context-protocol
Requires at least: 6.9
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Exposes Advanced Custom Fields functionality as MCP abilities for MPC-ClearVibe-WP.

== Description ==

This add-on exposes Advanced Custom Fields (ACF / ACF Pro) functionality through
the WordPress Abilities API, making it available to MCP clients.

Requires: MPC-ClearVibe-WP (core plugin) + Advanced Custom Fields (free or Pro).

= Categories and abilities (30 total) =

= ACF (6) =
* get-version, list-field-types, export-field-groups, import-field-groups
* get-acf-options, update-acf-options

= ACF Fields (8) =
* list-field-groups, get-field-group, create-field-group, update-field-group, delete-field-group
* list-fields, get-field, delete-field

= ACF Values (10) =
* get-post-value, update-post-value, delete-post-value, get-all-post-values
* get-user-value, update-user-value
* get-term-value, update-term-value
* get-attachment-value, update-attachment-value

= ACF Options Pages (6) =
* list-options-pages, get-options-page, create-options-page
* get-options-value, update-options-value, delete-options-value
