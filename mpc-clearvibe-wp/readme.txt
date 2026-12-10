=== MPC-ClearVibe-WP ===
Contributors: tomasz-urban
Author: Tomasz Urban
Author URI: https://wonders4you.com/
Plugin URI: https://wonders4you.com/
Tags: mcp, abilities, ai, rest, mcp-adapter, content, users, plugins, claude, cursor, ai-agent
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.9.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turns your WordPress site into an MCP server. 221+ abilities for AI agents like Claude, Devin, Cursor, and Codex to manage content, users, plugins, themes, and system operations — securely, with per-ability permission checks and audit logging.

== Description ==

MPC-ClearVibe-WP is a standalone plugin that registers 221+ custom abilities for the official WordPress Abilities API. It exposes those abilities as MCP tools through the WordPress MCP Adapter, giving AI agents secure, capability-checked access to posts, pages, media, comments, users, roles, plugins, themes, menus, widgets, options, transients, cron events, rewrite rules, taxonomies, code snippets, and more.

**This is a beta test build.** Things may break, APIs may change. Feedback welcome via GitHub Issues.

= What Can AI Do With Your Site? =

* Read and write content — posts, pages, custom post types, media, comments
* Manage users and roles — create users, assign capabilities, scoped application passwords
* Control plugins and themes — list, activate, deactivate, install, update, delete
* Run system operations — transients, cron, cache, database queries, search-and-replace
* Manage site configuration — options, menus, widgets, taxonomies, permalink structure
* Execute code snippets — WPCode / Code Snippets / WPCodeBox 2 integration (gated behind admin approval)
* Export and audit — WXR export, site health, GDPR data, audit logging

= Default Security Profile =

On new installs, 17 of 20 categories are **enabled** by default. Only the three most dangerous are disabled. Existing sites keep the category list already saved in settings.

* **Plugins** — can install/delete code (disabled)
* **System** — system operations, DB queries, updates (disabled)
* **Snippets** — code execution via WPCode / Code Snippets / WPCodeBox 2 (disabled)

When an AI client tries a disabled ability, it gets a helpful message telling it which category to enable in the admin panel.

= Admin Panel =

Three tabs for clean management:

* **Abilities** — category cards with Enable/Disable buttons, Disable all/Enable all abilities per category, faded disabled grids, sticky save bar
* **Settings** — audit logging, dry-run mode, approval flow for dangerous operations
* **Audit log** — paginated audit log with filters (Load more, 20 at a time via AJAX)

= Builder Add-ons — Field-Tested Status =

* **For-Breakdance** — field-tested on a live production site (Breakdance 3.x, incl. detection fix, tree writes and backups)
* **For-GeneratePress** — field-tested on a live site
* **Divi 5** — core abilities field-tested on a Divi site (no dedicated add-on yet)
* **For-Elementor** — not yet tested on a real site; treat its abilities as experimental

= Categories =

* my - example ability (hello-world)
* content - posts, pages, custom post types, categories, tags, media, revisions, search, find/replace, term assignment, featured images, bulk actions and duplication
* site - site, user and environment information
* meta - post, user, term and comment meta management
* users - user CRUD, role and capability management, application passwords
* comments - comment management and bulk moderation
* plugins - list, get, update, delete, activate, deactivate, upload, install from directory
* menus - navigation menu and item management
* widgets - sidebar and widget discovery, add, remove and update widget instances
* options - WordPress option add, get, update, delete, list and autoload management
* system - transients, cron events, rewrite rules, post types, taxonomies, ability timings, debug log, cache, database tables, languages, updates, maintenance mode and server info
* taxonomy - taxonomy and post type associations, custom taxonomy creation, term listing and merging
* blocks - Gutenberg block editor: patterns, templates, template parts, reusable blocks, global styles and block types
* themes - theme listing, activation, installation, updates and customizer
* media - media attachment details, meta, thumbnails and image editing
* multisite - multisite network management
* tools - export, site health, email, GDPR, audit log
* resources - MCP read-only resources (site info, posts, pages, media, users, options, categories, comments, plugins, themes, active theme)
* prompts - MCP prompt templates (write blog post, summarize comments, SEO description, review post, draft from outline, improve readability, weekly summary)
* snippets - snippet management via WPCode / Code Snippets / WPCodeBox 2 (create, update, delete, activate, deactivate)

Each ability has its own permission callback and is only exposed when the current user has the required WordPress capability. Administrative and destructive abilities are marked with MCP annotations.

== Installation ==

= 1. Install MPC-ClearVibe-WP =

1. Download the latest release ZIP from GitHub Releases.
2. In WordPress admin: Plugins → Add New → Upload Plugin.
3. Upload the ZIP and click Install Now.
4. Click Activate.

= 2. Install the MCP Adapter =

The MCP Adapter bridges WordPress abilities to the MCP protocol. Without it, abilities are registered but not exposed to AI clients.

Download from https://github.com/WordPress/mcp-adapter and install via Plugins → Add New → Upload Plugin.

= 3. Create an Application Password =

1. In WordPress admin: Users → Profile → Application Passwords.
2. Enter a name (e.g. "Claude Desktop").
3. Click Add New Application Password.
4. Save the generated password.

= 4. Configure Your AI Client =

Add your WordPress site to your MCP client config (e.g. Claude Desktop's claude_desktop_config.json):

`
{
  "mcpServers": {
    "wordpress": {
      "url": "https://your-site.com/wp-json/mcp/mcp-adapter-default-server",
      "transport": "http",
      "headers": {
        "Authorization": "Basic <base64(username:application-password)>"
      }
    }
  }
}
`

Generate the Base64 token: `echo -n "admin:your-app-password" | base64`

== Frequently Asked Questions ==

= How can I check if the abilities are registered? =

After activation, run in wp shell or your own code:

`var_dump( wp_has_ability( 'mpc-clearvibe-wp/my-hello-world' ) );`

= Do abilities work without the MCP Adapter? =

Yes — abilities are registered with the WordPress Abilities API and can be called directly via wp_get_ability()->execute(). The MCP Adapter is only needed for MCP/HTTP communication with external AI clients.

= What is the MCP endpoint? =

`https://your-site.com/wp-json/mcp/mcp-adapter-default-server`

= Which categories are disabled by default? =

Plugins, System, and Snippets. All other 17 categories are enabled. Disabled abilities return a helpful message telling the AI client which category to enable in the admin panel.

= Are application passwords restricted by scope? =

WordPress core does not support arbitrary per-password scopes. Create scoped passwords in ClearVibe AI → MCP bots (user, bot name, category/ability checkboxes, Generate). The plugin stores scopes in the application password metadata and enforces them on later MCP calls. Passwords created under Users → Profile are unrestricted. You can also call mpc-clearvibe-wp/users-create-restricted-application-password.

= How do I give one bot Woo products and another only posts? =

Create a Shop Manager and an Author. Enable for-woo and content on the Abilities tab. On MCP bots, generate a password for the Shop Manager with for-woo-list-products / get-product / update-product, and one for the Author with content-list-posts / get-post / create-post / update-post. Use each login + password in a separate MCP client entry.

= Does this work over HTTP (not HTTPS)? =

WordPress core requires HTTPS for application passwords. For local HTTP development, add `add_filter( 'wp_is_application_passwords_available', '__return_true' );` to a must-use plugin.

== Disclaimer ==

This plugin is provided "as is" and "as available", without warranty of any kind, express or implied. The authors, contributors and copyright holders are not liable for any damage, data loss, security incident or service interruption resulting from the use or inability to use this plugin. Use at your own risk. See the GNU General Public License for the full legal warranty disclaimer.

== Changelog ==

= 0.9.5 =
* Security: internal options under the `mpc_clearvibe_wp_*` prefix are now blocked from the generic options-* abilities, same as `simple_press_mpc_*` — they were readable/writable through MCP (e.g. `mpc_clearvibe_wp_woo_customers_seeded`).

= 0.9.4 =
* BREAKING: all WP_Error codes returned by abilities now use the `mpc_clearvibe_wp_*` prefix instead of legacy `simple_press_mpc_*` (177 distinct codes). Clients matching on error codes must update before upgrading. Internal option names and the audit table keep the old prefix on purpose — they are storage, not API.

= 0.9.3 =
* Fix (For-GeneratePress): GP Block Element content no longer stripped — block markup is preserved through the kses pipeline, so hook elements using block/HTML content survive saving.
* Fix (snippets): empty or unknown WPCodeBox code type now fails closed instead of silently guessing — misconfigured snippets can no longer execute as the wrong type.
* Fix: GeneratePress, ACF and Elementor ability categories are now disabled by default (opt-in in settings), matching the documented behavior.
* Feature (For-Breakdance): native Breakdance elements that are hidden from the builder UI are no longer banned from MCP tools — agents can insert and edit them like any other element.

= 0.9.2 =
* Fix: all abilities now set `meta.mcp.public=true` (and `meta.mcp.type`) so the MCP adapter exposes and executes them — adapter versions gating on `mcp.public` previously rejected every mpc-clearvibe ability with "not exposed via MCP".

= 0.9.1 =
* Security release — fixes for findings S01–S06 from the 2026-09-17 code audit (SECURITY-AUDIT-2026-09-17.md), all covered by regression tests.
* Security: `themes-install-zip` is now gated behind the code-write setting like other code-installing abilities (previously it bypassed the gate).
* Security: option names are normalized before policy checks — leading/trailing whitespace can no longer bypass sensitive-option protection, and `{prefix}user_roles` (incl. multisite per-site prefixes) is blocked from writes.
* Security: `system-db-query` rejects all SQL comment syntax (MySQL executes versioned `/*! ... */` comments), blocks file-access and locking constructs (`OUTFILE`, `DUMPFILE`, `LOAD_FILE`, `LOAD DATA`, `FOR UPDATE`, `LOCK TABLES`, `SLEEP`, `BENCHMARK`), protects users/usermeta/sitemeta and per-site options tables in multisite, and caps caller-supplied `LIMIT` to the `per_page` ceiling.
* Security: scoped MCP bot passwords can no longer change user credentials, email addresses, or roles; cannot set passwords on accounts they create; and can only mint application passwords within their own scope.
* Security (For-ACF add-on): ACF value operations now enforce the central meta/option policy — field keys resolve to real storage names, builder meta keys are blocked, user-meta hard-deny and sensitive-read lists apply, and options values are limited to registered options pages with safe-option checks.
* Tests: 631 integration tests passing.

= 0.9.0 =
* Security release — all seven findings from the live-fire penetration test (S1–S8, documented in PENTEST.md) are fixed and covered by regression tests.
* Security: internal `simple_press_mpc_*` options can no longer be read, written, or listed through the generic `options-*` abilities. Previously an MCP client could re-enable disabled categories, disable the audit log, or drop the approval requirement.
* Security: the MCP transport now requires `manage_options` by default — low-privilege authenticated users can no longer open MCP sessions or enumerate tools. Both capabilities remain filterable (`mpc_clearvibe_wp_transport_capability`, `mpc_clearvibe_wp_execute_capability`).
* Security: provider-declared `additionalProperties: false` input schemas are now enforced — unknown input fields are rejected with `ability_invalid_input` instead of being silently accepted.
* Security: approved operations are bound to the requesting user — an approval token can no longer be consumed by a different account.
* Security: scoped MCP bot passwords are now confined to the `/mcp/` endpoint — they can no longer call wp/v2 or XML-RPC, and can no longer mint themselves an unscoped application password (previously a one-request scope escape).
* Security (from the audit branch): ACF/Elementor IDOR hardening, Woo credential-overwrite fix, WPCodeBox 2 fatal fix, per-object capability checks.
* Compatibility: field-tested on Breakdance 3.x, GeneratePress and Divi 5 sites; the For-Elementor add-on is not yet site-tested.
* Tests: 615 integration tests passing, including pentest regression coverage.

= 0.8.1 =
* Refactor: For-Woo provider split into four domain classes (products, orders, customers, store) — the 6000-line monolith is gone.
* Refactor: snippets provider split into per-engine classes (WPCode, Code Snippets, WPCodeBox 2) — adding a new engine no longer touches existing code.
* No functional changes — all 604 integration tests pass.

= 0.8.0 =
* For-Breakdance add-on: 48 abilities — new bd-list-nodes (flat node list with paths/labels/classes) and bd-convert-element (whitelisted element conversion with dry-run reports).
* Breakdance builder tree access extracted into a dedicated repository (data meta, backups, node operations); Elementor `_elementor_data` layer extracted the same way.
* Safe Breakdance tree writes through the official Breakdance API path, with backups, dry-run and cache regeneration.
* Shared admin tabs: add-ons register their own sections via the `mpc_clearvibe_wp_admin_tabs` filter.
* Security: confirmation gate for dangerous abilities now deterministic and re-checked at execution; audit log context redacts application-password UUIDs; backup/restore hardening across add-ons.
* Fix: abilities with empty-object input schemas (e.g. gp-reset-settings) no longer crash during registration.
* Fix: content-upload-media handles relative paths and URL sources; Breakdance 3.x constant detection.
* Docker: dev stack auto-installs mcp-adapter and WPCode Lite; premium plugin drop-in dir `docker/plugin-zips/` (Breakdance etc.); `docker/mcp-call.sh` CLI bridge for calling abilities from the shell.
* Tests: 604 integration tests, all passing; BreakdanceTest covers tree backups, dry-run and the new abilities.

= 0.7.1 =
* MCP bots: scoped application passwords — create per-bot passwords with selected abilities (Settings → ClearVibe AI → MCP bots tab).
* Snippets engine: multi-engine support (WPCode, Code Snippets, WPCodeBox 2).
* Translations: updated pl_PL, es_ES, fr_FR for all 7 plugins (1375 msgids, 45 new strings).
* Security: plugin/theme mutation abilities (activate, deactivate, update, install) now require dangerous-action confirmation.
* Ability normalization: MCP annotations (readonly/destructive/idempotent) copied to top-level meta.
* Cron hardening: malformed schedule/args types handled safely.
* Tests: new AbilityTestCase base class, updated integration tests.
* Docs: agent-guide.md, MCP bots section in README, SEO optimization.

= 0.7.0 =
* First public test build (pre-release).
* Core plugin: 181 abilities, 20 categories.
* Add-ons: WooCommerce (113), GeneratePress (85), ACF (30), Elementor (50), Breakdance (44), CLI (2).
* Total: 499+ abilities across 55 categories.
* Security: disabled-by-default dangerous categories, dangerous-action confirmation, out-of-band admin approval, per-post write locks, audit logging, secret redaction, scoped application passwords.
* MCP: HTTP transport, Application Password authentication, auto-generated annotations (readonly/destructive/idempotent).
* Translations: English, Polish (pl_PL), Spanish (es_ES), French (fr_FR).

= 1.5.0-beta1 =
* New default security profile: 17 of 20 categories enabled by default (was 7 disabled). Only Plugins, System, and Snippets stay disabled.
* Helpful disabled-ability messages: disabled abilities now return a message telling the AI client which category to enable in the admin panel (instead of a silent "not found" error).
* Tabbed admin panel: four tabs — Abilities, Settings, MCP bots, Audit log.
* Sticky save bar with Save Changes button always visible.
* Per-category Enable/Disable buttons; disabled grids are faded and not clickable.
* Disable all / Enable all abilities: bulk toggle individual abilities within a category.
* Load more audit logs: paginated AJAX loading (20 at a time) instead of loading all entries at once.
* Disable all / Enable all categories: one-click toggle for all category checkboxes.
* All categories registered in the API (including disabled ones) so disabled abilities can be registered with helpful error messages.

= 1.4.0 =
* Add user, term and comment meta CRUD abilities.
* Add media attachment get, update, delete, thumbnail regeneration, image size listing, and image editing abilities.
* Add option add, delete, autoload toggle and autoloaded-options listing abilities.
* Add system cache flush, database table list/optimize, language list/install, translation update, update check, maintenance mode and server info abilities.
* Add taxonomy disassociation, custom taxonomy creation and deletion, post term listing, and term merge abilities.
* Out-of-band approval flow, audit context column, detached jobs.
* Snippet integration: WPCode, Code Snippets, WPCodeBox 2 (auto-detected).
* CPT registration abilities, structured error contract.
* Security hardening for db-query, search-replace, update-core.

= 1.3.0 =
* Add filters so other plugins can register ability providers and categories (WooCommerce and future modules).
* Wrap add-on abilities in the mpc-clearvibe-wp/ namespace for audit logging and password scopes.
* For-Breakdance, For-ACF, For-Elementor, For-GeneratePress add-ons.
* CLI add-on with whitelisted command execution.

= 1.2.10 =
* Delete tools/export WXR files after 24 hours and on uninstall.
* Rename system-toggle-debug to mpc-clearvibe-wp/system-debug-status.

= 1.2.9 =
* Namespace all abilities as mpc-clearvibe-wp/{category}-{slug} so they do not collide with other plugins.

= 1.2.8 =
* Add GitHub Actions CI for PHPCS and PHPUnit.
* Rename internal classes and files to MPC-ClearVibe-WP. Existing option keys, audit table, and MCP ability names are unchanged.
* Revoke the application password that authenticated the current request.
* Block secret-like transient names on system get, set, and delete.
* Write tools/export to the uploads directory instead of returning WXR XML in the MCP response.
* Read system/debug-log only from wp-content and redact secrets more thoroughly.
* Warn that application passwords created in the WordPress profile are unrestricted.

= 1.2.7 =
* Require scopes on restricted application passwords and enforce them on MCP calls.
* Make system/toggle-debug read-only so it no longer writes wp-config.php.
* Honor the WordPress cron lock in system/run-cron-event.
* Require a prefix for options/list and drop the unused my/delete-category ability.
* Disable the Tools category by default on new installs.
* Log permission and scope denials in the audit table.

= 1.2.6 =
* Rename the plugin to MPC-ClearVibe-WP (slug and text domain: mpc-clearvibe-wp).

= 1.2.5 =
* Cap remote media and ZIP downloads and guard regex find/replace against ReDoS.
* Persist block patterns created through MCP across requests.

= 1.2.4 =
* Hide admin_email from site/get-site-info unless the user can manage_options.
* Limit content lists and search to posts the current user can edit.
* Block internal post types (templates, attachments, revisions, etc.) from custom-post abilities.

= 1.2.3 =
* Disable Plugins, System, Users, Themes, and Multisite tools until an administrator enables those categories. Enabled tools then run without an extra confirm step.

= 1.2.2 =
* Persist taxonomy-to-post-type associations across requests.
* Restore the original site after multisite/switch-site and block deleting the main or current site.
* Associate block templates and template parts with the active theme.
* Validate widget sidebars, menu names, plugin deletes, and comment authorship.

= 1.2.1 =
* Harden role and capability assignment against privilege escalation.
* Restrict local file paths for media, plugin/theme ZIPs, and email attachments to the uploads directory.
* Block protected post meta and reuse the sensitive-option denylist on resources/option.
* Fix audit logging, add retention, and drop the audit table on uninstall.
* Fix tools/export response headers, system/list-post-types, and debug log memory use.

= 1.2.0 =
* Add media attachment meta abilities.
* Add multisite network management abilities.
* Add tools: content export, site health report, email sending, GDPR export/erase.
* Add MCP resources: site info, post, posts, page, media, user, option, categories, comments, plugins, themes and active theme.
* Add MCP prompts: write blog post, summarize comments, SEO description, review post, draft from outline, improve readability and weekly summary.
* Add content/get-term and expose description in term create/update responses.
* Add custom post type CRUD: list, get, create, update and delete any registered post type.
* Allow custom fields (meta) in content/create-post, content/update-post, content/create-page and content/update-page.
* Add register_activation_hook and uninstall.php cleanup.
* Add .distignore and phpcs.xml.

= 1.1.0 =
* Add theme management category and abilities.
* Add media upload, featured image, term assignment, term removal, term deletion, post duplication, bulk status update and bulk delete to content.
* Add role and capability management to users.
* Add widget management to widgets.
* Add cron events, rewrite rules, post types, taxonomies and transient set/delete to system.
* Add comment bulk update and bulk delete to comments.
* Add plugin details to plugins and menu deletion to menus.

= 1.0.0 =
* Initial release.
* Register the my category.
* Register the example ability mpc-clearvibe-wp/my-hello-world.
* Add content, core, meta, users, comments, plugins, menus, widgets, options, system and taxonomy ability categories.
* Expose all abilities as MCP tools.
* Add English documentation and WordPress readme.
