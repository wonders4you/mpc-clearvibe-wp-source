=== MPC-ClearVibe-WP CLI ===
Contributors: tomasz-urban
Author: Tomasz Urban
Author URI: https://wonders4you.com/
Plugin URI: https://wonders4you.com/
Tags: mcp, abilities, ai, cli, wp-cli, system, mcp-adapter
Requires at least: 6.9
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Whitelisted CLI command execution as MCP abilities for MPC-ClearVibe-WP.

== Description ==

Add-on for MPC-ClearVibe-WP. Requires MPC-ClearVibe-WP.

Adds a `system-cli` category with two abilities:

* `mpc-clearvibe-wp/system-cli-list-commands` - lists whitelisted commands.
* `mpc-clearvibe-wp/system-cli-run` - runs a whitelisted command with arguments.

The `system-cli` category starts disabled. Enable it only after you accept that an MCP client will be able to run limited server commands. `system-cli-run` is also a dangerous ability: every call requires the `confirm_dangerous_action` token.

Allowed commands are defined in code only — extend or replace them through the `mpc_clearvibe_wp_cli_allowed_commands` PHP filter. The allowlist is intentionally not stored in the database, so it cannot be modified through WordPress option abilities. By default the following commands are allowed:

* `wp cache flush`
* `wp rewrite flush`
* `wp plugin list`
* `wp plugin status`
* `wp theme list`
* `wp core version`
* `wp db size`
* `wp transient list`
* `php -v`

Commands run without a shell (proc_open array form). Shell metacharacters in arguments are still rejected as defense in depth, each command runs with a timeout, and output is capped at 1 MB. Wildcard (`*`) argument positions reject values starting with `-` unless the command definition sets `allow_flags => true` — this blocks interpreter flags such as `wp --require=./file.php`.

== Installation ==

1. Upload the `mpc-clearvibe-wp-cli` directory to `wp-content/plugins/`.
2. Activate the plugin from the WordPress admin.
3. Enable `System CLI` under ClearVibe AI.

== Changelog ==

= 1.0.0 =
* Initial release.
* Add `system-cli-list-commands` and `system-cli-run` abilities.
* Default allowlist with safe WP-CLI and PHP commands.
