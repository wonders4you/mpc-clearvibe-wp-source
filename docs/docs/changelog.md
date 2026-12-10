# Changelog

## 0.9.5 (Pre-release)

- Security: internal options under the `mpc_clearvibe_wp_*` prefix are now blocked from the generic `options-*` abilities, same as `simple_press_mpc_*` — they were readable/writable through MCP (e.g. `mpc_clearvibe_wp_woo_customers_seeded`)

## 0.9.4 (Pre-release)

- BREAKING: all WP_Error codes returned by abilities now use the `mpc_clearvibe_wp_*` prefix instead of legacy `simple_press_mpc_*` (177 distinct codes) — clients matching on error codes must update before upgrading. Internal option names and the audit table keep the old prefix on purpose (storage, not API)

## 0.9.3 (Pre-release)

- Fix (For-GeneratePress): `gp-create/update/upsert-block-element` content is now `format: raw` — `wp_kses_post()` no longer strips `<!-- wp: -->` block delimiters, so Gutenberg markup in Block Elements survives saving (core KSES on `content_save_pre` still applies for users without `unfiltered_html`)
- Fix (For-GeneratePress): element writers `wp_slash()` post content before insert/update — JSON escapes in block attributes survive
- Fix (snippets): WPCodeBox `snippets-update` fails closed with `invalid_snippet_type` when the stored row has an empty code type, instead of guessing `php` (which ran PHP tokenization on JS/CSS)
- Fix: GeneratePress, ACF and Elementor ability categories are now disabled by default (opt-in in settings), matching documented behavior
- Feature (For-Breakdance): native Breakdance elements hidden from the builder UI are no longer banned from MCP tools — agents can insert and edit them like any other element

## 0.9.2 (Pre-release)

- Fix: all abilities now set `meta.mcp.public=true` (and `meta.mcp.type`) so the MCP adapter exposes and executes them — adapter versions gating on `mcp.public` previously rejected every ability with "not exposed via MCP"

## 0.9.1 (Pre-release)

- Security release — findings S01–S06 from the 2026-09-17 audit fixed with regression coverage
- `themes-install-zip` now respects the code-write gate
- Option names normalized before policy checks — whitespace bypass closed; `{prefix}user_roles` blocked (incl. multisite)
- `system-db-query`: SQL comments rejected (versioned `/*! ... */` execute in MySQL), file-access/locking constructs blocked, multisite table protection, caller `LIMIT` capped to `per_page`
- Scoped bot passwords: no credential/email/role changes, no passwords on created accounts, minting restricted to own scope
- For-ACF: value operations enforce central meta/option policy (storage-name resolution, builder-meta and user-meta deny lists, options-page selectors)
- 631 integration tests passing

## 0.9.0 (Pre-release)

- Security release — all seven findings from the live-fire penetration test fixed with regression coverage
- Internal `simple_press_mpc_*` options blocked from generic `options-*` abilities (read, write, list)
- MCP transport requires `manage_options` by default — low-privilege users can no longer open sessions or enumerate tools (filterable via `mpc_clearvibe_wp_transport_capability` / `mpc_clearvibe_wp_execute_capability`)
- Strict input schemas enforced (`additionalProperties: false` respected) — unknown fields rejected
- Approval ops bound to the requesting user
- Scoped MCP bot passwords confined to the `/mcp/` endpoint — no wp/v2 or XML-RPC access, no self-minting unscoped passwords
- ACF/Elementor IDOR hardening, Woo credential-overwrite fix, WPCodeBox 2 fatal fix
- Field-tested on Breakdance 3.x, GeneratePress and Divi 5 sites; For-Elementor add-on not yet site-tested
- 615 integration tests passing

## 0.8.1 (Pre-release)

- Refactor: For-Woo provider split into four domain classes (products, orders, customers, store)
- Refactor: snippets provider split into per-engine classes (WPCode, Code Snippets, WPCodeBox 2)
- No functional changes

## 0.8.0 (Pre-release)

- For-Breakdance add-on: 48 abilities — new `bd-list-nodes` (flat node list) and `bd-convert-element` (whitelisted element conversion with dry-run reports)
- Breakdance tree access extracted into a dedicated repository; Elementor `_elementor_data` layer extracted the same way
- Safe Breakdance tree writes through the official API path with backups, dry-run and cache regeneration
- Shared admin tabs: add-ons register sections via the `mpc_clearvibe_wp_admin_tabs` filter
- Security: deterministic confirmation gate, audit log redacts app-password UUIDs, backup/restore hardening
- Fix: empty-object input schemas no longer crash during registration; content-upload-media relative paths; Breakdance 3.x detection
- Docker: mcp-adapter + WPCode Lite auto-installed, `docker/plugin-zips/` drop-in for premium plugins, `docker/mcp-call.sh` CLI bridge

## 0.7.1 (Pre-release)

- MCP bots: scoped application passwords — create per-bot passwords with selected abilities (Settings → ClearVibe AI → MCP bots tab)
- Snippets engine: multi-engine support (WPCode, Code Snippets, WPCodeBox 2)
- Translations: updated pl_PL, es_ES, fr_FR for all 7 plugins (1375 msgids, 45 new strings)
- Security: plugin/theme mutation abilities (activate, deactivate, update, install) now require dangerous-action confirmation
- Ability normalization: MCP annotations (readonly/destructive/idempotent) copied to top-level meta
- Cron hardening: malformed schedule/args types handled safely
- Tests: new AbilityTestCase base class, updated integration tests
- Docs: agent-guide.md, MCP bots section in README, SEO optimization

## 0.7.0 (Pre-release)

- First public test build
- Core plugin: 181 abilities, 20 categories
- Add-ons: WooCommerce (113), GeneratePress (81), ACF (30), Elementor (50), Breakdance (44), CLI (2)
- Total: 499+ abilities across 55 categories
- Security: disabled-by-default dangerous categories, dangerous-action confirmation, out-of-band admin approval, per-post write locks, audit logging, secret redaction, scoped application passwords
- MCP: HTTP transport, Application Password authentication, auto-generated annotations (readonly/destructive/idempotent)
- Translations: English, Polish (pl_PL), Spanish (es_ES), French (fr_FR)

---

> This is a pre-release for testing. Things may break, APIs may change. See the [disclaimer](../README.md#disclaimer).
