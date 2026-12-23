# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.5.1] - 2026-12-23

### Security

- `stimmt_formie_forms_save` now passes a definition through an allowlist instead of removing only `notifications`:
  - per-site overrides, which can carry notifications too, are no longer imported
  - integration dispatch, redirects and the captcha switch keep the form's own values, like integrations already did; a new form gets Formie's defaults
  - email and PDF template dependencies are dropped
  - a save that would create a template, group or status is refused
- The Formie tools need Formie 4.0.7 or later, the first release whose dry run reports the fields a save would remove. A dry run without that report now refuses the save instead of reading it as no removals, and a removal Formie names only by uid counts too
- `stimmt_formie_forms_get` returns only what a save accepts, so a copied definition reports nothing in `heldBack` unless something was changed
- `stimmt_nested_entries_create` and `stimmt_nested_entries_move` check the owner draft itself as well as its canonical entry. Before, a user without the peer-draft permissions could add or move blocks on someone else's draft
- `stimmt_entries_copy_to_site` checks that the user may view the source entry, not only edit the target
- Asset lists, such as `stimmt_assets_unused`, leave out other people's assets for users without `viewPeerAssets`
- `stimmt_redirects_404s` needs Retour's **Dashboard** permission (`retour:dashboard`)

## [2.5.0] - 2026-12-23

### Added

- **Building Formie forms (Pro).** Formie's own MCP tools only read forms; two tools now build and change them through Formie's own import and export:
  - `stimmt_formie_forms_get` returns a form's definition: pages, fields and settings
  - `stimmt_formie_forms_save` creates a form or replaces one from such a definition. Without `apply` it only returns Formie's dry run: fields added, kept and removed, and warnings. Removing a field deletes what was submitted in it, so that is refused unless `allowFieldRemoval` is set. A field type the install does not have, a form group the user may not manage, or a new form on a taken handle is refused too
- Neither tool reads or changes a form's notifications or integrations, since both send submissions elsewhere. An update keeps the form's own, a new form has none, and the response lists what the definition tried to change. Formie's own permissions apply: **Import forms**, and **Manage forms** for the form

## [2.4.0] - 2026-12-17

### Changed

- The setup instructions moved from their own page in the sidebar to the plugin's settings screen (Settings → Plugins → Craft MCP), which now opens on three tabs:
  - **Connect**: the server's URL, then a block each for Claude, ChatGPT and Claude Code
  - **Status**: the connection check and the setup checks
  - **Settings**: the settings form
- The sidebar item and its access permission are gone. Where admin changes are off, only the Settings tab is read-only

## [2.3.2] - 2026-12-17

### Security

- The connection check now compares the scheme, host and port of the server's address with the configured base URLs, not the host alone: a forged Host header could still name another port on the same machine. An address carrying a username or password is never checked

## [2.3.1] - 2026-12-17

### Security

- The connection check on the AI assistants page only calls a host named in the site's configuration (a site base URL or `baseCpUrl`). Craft builds the server's address from the request's own host where none is configured, so a forged Host header could have pointed the check at another machine. Where no host is configured, the page says the check was skipped and why
- The network error of a failed check is shown to admins only, since it describes the server's own network

## [2.3.0] - 2026-12-17

### Added

- An **AI assistants** page in the control panel's sidebar, for the people who connect an assistant to the site. It shows:
  - the server's URL, with a copy button
  - step-by-step instructions for Claude (web, Desktop, mobile, and Team and Enterprise), ChatGPT and Claude Code, with the Claude Code command ready to copy
  - a **Check connection** button. It sends the request a client opens with and names the cause when the request is refused, such as a cache in front of the site answering 405 to POST
- Editors reach the page with the plugin's access permission. Admins also see the setup checks there
- Dutch translations for the page

## [2.2.0] - 2026-12-17

### Added

- The plugin's settings can be changed in the control panel, under Settings → Plugins → Craft MCP: the plugin's tools on or off, dangerous tools, entry writes (live or draft, Pro), which tools to disable (tools of plugins not yet installed included), the largest response and the preview link lifetime. Saved settings go to project config, as Craft's own settings do. `config/craft-mcp.php` still wins for its environment: a setting it sets is shown locked, with a note, and keeps its stored value through a save. The setup checks stay on the same screen
- The settings screen is shown read-only where admin changes are off, so the setup checks are reachable in production too

### Fixed

- Saving the plugin's settings could have written the values from `config/craft-mcp.php` and the production defaults into project config: they were applied to Craft's own copy of the settings in memory. They now apply to a copy

## [2.1.0] - 2026-12-09

### Added

- **Safer entry writes (Pro).** The plugin now replaces Craft's own entries adapter, the code behind `elements_create` and `elements_update` for entries, adding three things for agents that write content:
  - **Drafts as a setting:** `'entryWriteMode' => 'draft'` in `config/craft-mcp.php` puts every entry write on a draft for a person to review: a new entry becomes an unpublished draft, an update a new draft of the entry. The default, `'live'`, keeps Craft's own behaviour, so nothing changes for an install that does not set it. An agent can choose the other mode for one call with `attributes.writeMode`
  - **Conflict checks:** `elements_update` accepts `attributes.expectedDateUpdated` and refuses the write when the entry changed after the agent read it, naming the current `dateUpdated`
  - **Natural keys in relation fields:** `{"section","slug"}`, `{"volume","filename"}`, `{"group","slug"}` and `{"username"}` are accepted next to ids. A key that matches nothing or several elements is refused with the field named
- A refused write leaves no empty draft behind. On Lite, Craft's own adapter stays unchanged

## [2.0.1] - 2026-11-17

2.0.1 settles what each edition is for. **Lite** is the free toolkit for investigating an install: what is happening technically, and why. **Pro** is the edition for managing and maintaining sites: reviewing content before and after it goes live, reporting on a site, and the content tools Craft's own MCP server does not have.

### Changed

- The editions are organised around those two jobs:
  - **Lite** keeps install health (`stimmt_health`), error triage (`stimmt_errors_summary`), failed queue jobs, slow requests, security advisories, and every developer tool (logs, config, SQL, GraphQL, Tinker, backups), along with counts, natural keys, preview links, categories, global sets and Commerce
  - **Pro** brings together the site-management tools: draft review (`stimmt_drafts_diff`) with validated publishing, content health (translation gaps, broken links, unused assets), the change feed, the Retour, SEOmatic and Formie insights, the maintenance report, copying entries between sites and single Matrix-block tools
- The instructions Craft's server sends on connect describe the site-management tools on Pro, and say what Pro adds on Lite
- If you are on Lite and installed 2.0.0, the draft review, content health, change feed, plugin insight and maintenance report tools no longer appear after updating. Everything else is unchanged

## [2.0.0] - 2026-11-17

The stable 2.0. On top of the betas (below), it adds what Craft's own MCP server has no answer for: whether an install is healthy and what is going wrong, what a draft changes and where content has gaps, what the Retour, SEOmatic and Formie data says, and the figures for a maintenance report. All of it is read-only.

### Added

- **Install health and operations** (admin only):
  - `stimmt_health` checks the whole install in one call: the MCP setup, devMode or admin changes switched on in production, pending migrations, project config that will not apply (and why), the queue, storage, recent errors. Each problem comes with what to do
  - `stimmt_errors_summary` groups the errors in Craft's logs by kind, with count, first and last seen, and an example stack trace
  - `stimmt_queue_failures` lists failed queue jobs with their error
  - `stimmt_requests_slow` lists the slowest recent requests with their query counts and repeated queries, from the Yii debug data Craft keeps when the debug toolbar is on
  - `stimmt_dependencies_audit` reports known security advisories for the installed Composer packages. It sends the package names, not the versions, to packagist.org, and matches the versions locally
  - `stimmt_maintenance_report` returns the figures for a maintenance report over a period: health, the most frequent errors, and content changes per section and per editor
- **Content review and health:**
  - `stimmt_drafts_diff` shows field by field what a draft changes before it is published, with Matrix changes per block
  - `stimmt_entries_untranslated` finds entries whose translatable content on a site is empty or still identical to the source site
  - `stimmt_links_broken` finds links in relation fields, rich text and Link fields that point at deleted, disabled, expired or missing content
  - `stimmt_assets_unused` lists assets nothing in Craft refers to, largest first, as a list to review, never to delete automatically
  - `stimmt_activity_recent` is a feed across all sections of who changed what and when
- **Plugin integrations,** registered only when the plugin is installed:
  - `stimmt_redirects_404s` (Retour 5): the most frequent 404s, with a suggested redirect target
  - `stimmt_seo_gaps` (SEOmatic 5): entries whose effective meta description, title or social image is missing or too long, or that are noindex while live
  - `stimmt_forms_failures` (Formie 4, admin only): submissions whose integrations or notifications failed, with the error, never the submission's values
- The instructions Craft's server sends on connect say when to use each of these

### Changed

- `composer/semver` and `guzzlehttp/guzzle` are declared, with Craft's own version ranges: the dependency audit uses them directly. Both were already installed with Craft

- The installation docs and UPGRADE.md cover the deploy traps that removed Craft's OAuth keys on a real install: keys missing from `storage/.gitignore`, and deploys that replace `storage/` or sync with `rsync --delete`. UPGRADE.md also says to commit `config/project` after each update, because Craft applies project config only when the plugin's recorded schema version matches the installed one

## [2.0.0-beta.2] - 2026-11-12

### Added

- Craft's OAuth signing keys are generated during `craft up` when Craft has none and none are configured, so connecting an MCP client no longer depends on someone running `php craft oauth/generate-keys` on every environment. Existing keys are never replaced, since that would log out every connected client; a half-present pair or configured keys that do not load are reported in the migration output instead. Sites whose `storage/` is not kept across deploys, or that run one environment on several servers, should still set Craft's `privateKey` and `publicKey` OAuth settings
- `php craft mcp/check` asks Craft whether the keys actually load, rather than whether a key file exists
- `php craft mcp/check` reports a headless site whose control panel has its own domain while `loginPath` resolves on the front end: Craft moves a connecting client's login there, where no Craft answers, so connecting ends on a 404

## [2.0.0-beta.1] - 2026-11-10

Craft CMS 5.12 ships its own MCP server. 2.0 stops being a second one: the plugin now adds its tools to Craft's server, which brings the HTTP endpoint, OAuth logins with read, write and admin scopes, and `craft mcp/serve` for stdio. Read [UPGRADE.md](UPGRADE.md) before updating a 1.x install.

### Added

- The plugin's tools register with Craft's MCP server (`craft\services\Mcp::EVENT_REGISTER_CAPABILITY_TYPES`), so Craft's endpoint and `craft mcp/serve` offer them next to Craft's own. Craft maps each to a scope: read tools need `mcp:read`, writes `mcp:write`, and the developer tools `mcp:admin` and an admin user
- `stimmt_refs_resolve` turns a natural key (`{"section","slug"}`, `{"volume","filename"}`, `{"group","slug"}`, `{"username"}`, `{"handle"}`) into the element id Craft's `elements_*` tools take
- `stimmt_entries_preview_url` returns a link that renders an entry or draft for review without a login
- `php craft mcp/check`, and the same report on the plugin's settings screen: whether Craft's MCP server is on, whether its endpoint path clashes with this plugin, whether Craft has OAuth signing keys, and whether `config/mcp.php` still holds 1.x settings. Exits non-zero when a check fails
- What the plugin adds is described to clients in the instructions Craft's server sends on connect, including that `stimmt_drafts_publish` validates where Craft's `drafts_apply` does not
- Guide resource `stimmt://guides/tools`

### Changed

- **Requires Craft CMS 5.12.1 or later**
- **Every tool is renamed with a `stimmt_` prefix**, following Craft's `{resource}_{verb}` convention, for example `run_query` → `stimmt_db_query`, `read_logs` → `stimmt_logs_read`, `count_entries` → `stimmt_entries_count`, `publish_entry` → `stimmt_drafts_publish`. Craft refuses to start its MCP server when two tools share a name, so an unprefixed tool would break every install the day Craft added one with the same name. The full map is in UPGRADE.md
- **Settings move from `config/mcp.php` to `config/craft-mcp.php`.** Since 5.12, `config/mcp.php` configures Craft's own MCP server, and Craft fails on keys it does not know there
- Developer tools (database, logs, config, debugging, GraphQL, backups, tinker) are for admin users only, through Craft's `#[RequiresAdmin]`, on both transports. 1.x opened some of them to any stdio session
- Permission checks now apply over stdio too: `craft mcp/serve` acts as the user it is given, where 1.x stdio had no user
- Production turns off only the dangerous tools (`enableDangerousTools`), no longer the whole plugin: Craft's MCP server being on in production is already an admin's decision
- `php craft mcp/install` writes client configs that start `craft mcp/serve --user=…`, and asks for that user (`--user`/`-u`)
- Craft's own MCP routes (`mcp/authenticated`, `mcp/public`, `mcp/serve` and the rest) are handed back to Craft, so they work while the plugin is installed. With 1.x installed, Craft's MCP server could not run at all. One condition remains: Craft's endpoint must not sit at a control panel path starting with `mcp`, which Craft sends to this plugin's pages; `mcp/check` names the path to use instead

### Removed

- The plugin's own MCP server: the HTTP endpoint, `bin/mcp-server`, static `mcp_` tokens and their control panel screens, the OAuth connector, `mcp/tokens/*`, and the `httpTransport`, `httpPath`, `oauth*`, `allowedIps`, `disabledScopes`, `scopedTokenPrivilegedTools`, `paginationLimit`, `httpSession*`, `showClientConfigSnippet`, `additionalInstructions`, `showLockedProTools`, `colorOutput`, `disabledPrompts` and `disabledResources` settings. Use Craft's endpoint and its OAuth logins; for scripts and CI, `craft mcp/serve --user=…`. Craft does not let personal access tokens use its MCP server, so there is no static-token replacement
- Tools Craft's server now covers: entry, asset and user reads and writes, drafts and revisions lists, delete and duplicate, sections, fields, sites, plugins, system info, `clear_caches`, `get_queue_jobs`, `get_project_config_diff`, and `get_mcp_info`, `list_mcp_tools`, `reload_mcp`. UPGRADE.md maps each to Craft's equivalent
- Prompts, the `craft://` resources, and the `entryWriteMode`, `previewUrls` and `assetUploadMaxBytes` settings
- The `registerTools`, `registerPrompts` and `registerResources` events and the `McpToolMeta` attributes. Register capabilities with Craft's `EVENT_REGISTER_CAPABILITY_TYPES` instead
- The update drops the 1.x tables (`mcp_tokens`, `mcp_sessions`, `mcp_oauth_*`). Tokens and connections made with 1.x stop working; reconnect clients through Craft's MCP server

## [1.8.1] - 2026-11-03

### Fixed

- ChatGPT can register as a connector. It registers with its stable callback, `https://chatgpt.com/connector_platform_oauth_redirect`, because this server supports issuer identification, and that callback was not on the default `oauthRedirectUris` list, so registration was refused and ChatGPT reported "Some app settings were rejected" before the user reached a login. A site that sets `oauthRedirectUris` itself needs to add it there

## [1.8.0] - 2026-10-30

### Fixed

- `publish_entry` validates a draft as live content before applying it, the way the control panel does, and refuses with the errors per field when it fails. A draft missing a required field was published with `success: true`, putting an invalid entry live. Enabling a disabled entry is validated the same way (#76)
- Date fields with "Show time zone" keep their zone. They were read as an ISO string with an offset, which cannot name a zone, and Craft stored what was written in the system zone, so writing back exactly what `get_entry` returned moved the event. Such fields are now read and written as `{"date": "Y-m-d H:i:s", "timezone": "<zone>"}`, Craft's own form shape; a plain string is still accepted but warns that the zone is lost, and an unknown zone is refused. `describe_entry_schema` describes the shape (#75)

### Added

- Every asset the asset tools report carries `key`, its natural key `{volume, path, filename}`, so an asset found by `list_assets` can be related in an assets field without a `get_asset` per asset (#77)

### Changed

- Requires `mcp/sdk` `^0.9` (#74). 0.9 drops every `listChanged` flag from the initialize answer, reasoning that only its new listen streams carry list changes; this server negotiates 2025-06-18, where `reload_mcp`'s `notifications/tools/list_changed` is an ordinary notification, so it keeps advertising `tools.listChanged`
- The output of `get_entry` and the other entry reads changes for Date fields with "Show time zone" (see Fixed): code that parsed the ISO string for those fields reads `date` and `timezone` instead
- Rector is pinned to `~2.8.3`. PHPStan 2.3.4 and phpdoc-parser 2.4.0 crash Rector 2.7.0 on every file; the two new 2.8 style rules are skipped rather than rewriting dozens of unrelated files

## [1.7.1] - 2026-10-15

### Fixed

- Static analysis passes on PHP 8.3 and 8.4 again. PHP 8.5 renumbered `FILTER_FLAG_GLOBAL_RANGE`, and PHPStan read the old value as 8.5's `FILTER_THROW_ON_FAILURE`, so it reported that `upload_asset`'s public-address check could never fail. It can, and does: no change in behaviour, and 1.7.0 refuses private addresses exactly as this release does

## [1.7.0] - 2026-10-15

### Added

- Asset writes (#71), on the Pro edition: `upload_asset` puts a file into a volume and returns the natural key an assets field takes; `update_asset` changes an asset's title, alt text or custom fields, renames it or moves it within its volume; `delete_asset` moves it to the trash. A file arrives by `url`, fetched over https by the server, or as base64 `data` for small files. On `content` tokens every write follows the token user's volume permissions, and Craft's `allowedFileExtensions` applies as it does in the control panel
- User writes (#72), on the Pro edition: `create_user` adds a pending account (no activation email unless asked), `update_user` changes a user's name or groups, `set_user_status` activates, suspends or deactivates one. These are in a new `users` tool category, so `content` tokens never see them: they need a `full` token or stdio. They never touch an admin account or the account the connection acts as, never set the admin flag, and never set a password or change an existing account's email. Craft's edition limits are named up front: Solo allows one account and Team five, and user groups need Craft Pro
- `assetUploadMaxBytes` setting (default 20 MB): the largest file `upload_asset` accepts

### Security

- A URL handed to `upload_asset` cannot reach the server's own network. Only https on port 443 is fetched; every address the host resolves to must be public (no loopback, private, link-local such as the cloud metadata address, carrier-grade NAT or reserved ranges); the connection is pinned to the checked address so a DNS rebind cannot swap it; no proxy is used; redirects are not followed; and the download stops at the size cap. See [Asset uploads](docs/configuration.md#asset-uploads)

## [1.6.3] - 2026-10-14

### Added

- [Using Claude with your Craft site](docs/claude-for-editors.md), a short guide to send editors once the Claude connector is on: connecting, which access to approve, drafts and preview links, disconnecting, and what to do when it does not work. Linked from the setup guide, the docs index and the README

### Changed

- The docs index, installation guide and README point Claude app users at the connector instead of only at local client setup
- The connector docs name the three settings a production install needs and the symptom each one causes when missing: `enabled` (off by default in production; the endpoint answers "MCP HTTP transport is not enabled"), `httpPublicUrl` (left empty on a headless install, every OAuth URL points at the frontend and Claude reports that registration failed), and a connector URL that matches the advertised resource exactly. A new troubleshooting entry shows how to check what Claude sees

## [1.6.2] - 2026-10-14

### Added

- `allowedIps` accepts CIDR ranges as well as exact addresses, IPv4 and IPv6. The Claude connector reaches a site from Anthropic's `160.79.104.0/21`, so an install that keeps its allowlist filled can now admit it by adding that one entry, instead of emptying the list. An entry, or a client address, that does not parse matches nothing

## [1.6.1] - 2026-10-14

### Security

Three gaps in the 1.6.0 OAuth connector, closed before it reached production use. Hand-minted tokens and installs with `oauth` off were never affected.

- Every token exchange checks the user's standing again: an active account, the "Manage their own MCP tokens" permission, and a scope they may hold today (Full only while still an admin, nothing in `disabledScopes`). A user who lost any of these kept receiving tokens, since each refresh issued a new 30-day refresh token. The connection is now revoked instead
- An app can no longer be granted a scope it did not ask for. The consent screen offers only scopes that are both requested and allowed, and the server refuses anything else, so a tampered consent form cannot widen a grant
- Disconnecting an app can no longer lose a race with a refresh in progress. A token issued in that window survived the revoke for up to an hour; the exchange now checks the grant again after writing, and the endpoint checks an app token's grant on every request

## [1.6.0] - 2026-10-14

### Added

- A one-click connector for the Claude apps (web, Desktop and mobile). With the new `oauth` setting on, a user adds the site under Customize → Connectors by its MCP URL, logs in to the control panel, picks a scope and approves; Claude then works with a token tied to that user and scope. The plugin acts as its own OAuth server: discovery metadata (RFC 9728 and RFC 8414), Dynamic Client Registration restricted to callbacks on the new `oauthRedirectUris` allowlist, PKCE (S256) on every authorization, hour-long access tokens (`oauthAccessTokenTtl`) and refresh tokens that rotate on every use, where presenting an old one revokes the connection (`oauthRefreshTokenTtl`). The consent screen offers only the scopes the user may hold (Full for admins, nothing in `disabledScopes`). Connected apps are listed under My Account → MCP Tokens and Utilities → MCP Tokens, with Disconnect. Claude Code can sign in the same way. Off by default; with it off the endpoint behaves exactly as before. See [Connecting Claude](docs/http-transport.md#connecting-claude-web-desktop-and-mobile)
- Entry writes return a `previewUrl` (#55): a Craft preview-token link that renders the draft as saved, without a login, on the section's first preview target, so a headless frontend renders it, or on its own URL. `create_entry`, `update_entry`, `copy_entry_to_site`, `duplicate_entry`, `create_nested_entry` and `move_nested_entry` carry one; it is `null` for sections without URLs. It lasts as long as Craft's own preview links unless `previewTokenDuration` says otherwise, and `previewUrls: false` turns it off. A plugin whose preview-target listener fails (SEOmatic does over stdio) costs the link its frontend target, never the write
- Codex in the setup wizard (#70). `php craft mcp/install` can write `.codex/config.toml`, replacing only its own `[mcp_servers.<name>]` table and keeping every other line of the file, and prints the `codex mcp add` command for the user-level config. Offered but not preselected, so a non-interactive run writes the same files as before. [Client Setup](docs/client-setup.md#codex) covers manual setup and connecting over HTTP

### Fixed

- `list_console_commands` no longer fails when one module's controller path cannot be resolved (the headless template's request-id module defines its alias only for console requests). That module is skipped and named in a new `skippedModules` field, and every other command is still listed
- `list_console_commands` over HTTP answered `count: 0`, which read as an install with no commands: in a web request Craft loads web controllers, so there were never any console commands to find. It now says it is unavailable over HTTP (`count` and `commands` are `null`, `unavailable` explains why and points to `php craft help/list`)
- Dates read back from the token table are read as UTC, the way Craft stores them. They were read in the site's timezone, which shifted a token's expiry by the site's UTC offset

### Changed

- The snippet shown with a new token (control panel and `mcp/tokens/create`) is now a Claude Code `.mcp.json` block with `"type": "http"`, replacing the Claude Desktop config block: Claude Desktop's config file starts local servers, so a remote `url` there was never a documented setup. With `oauth` on, the console also points Claude app users to the connector
- The docs no longer suggest putting a remote `url` and `headers` in `claude_desktop_config.json`; that file starts local servers, and a remote site is added as a custom connector. The token docs now show Claude Code, Cursor and Codex, which do send headers

## [1.5.0] - 2026-10-14

### Changed

- `list_entries` lists every status when `status` is omitted, as `count_entries` already counted them and as the control panel's Entries index shows them. It returned live entries only, so a total from `count_entries` could name entries no page of `list_entries` would return, and an agent browsing for an editor's work missed anything still disabled. Pass `status: "live"` for the previous result set. Each row carries its own `status` (#73)
- `mcp/sdk` is required at `^0.8`. A tool called outside the token's scope is still refused, now as JSON-RPC `-32602` rather than `-32601`, since `tools/call` exists and only the tool name in its params does not (#69)

## [1.4.0] - 2026-08-28

The release that rebuilt how content is read and written. Relations, assets,
categories and users are addressed by what they are rather than by numeric id,
the read format and the write format became the same format, and every write
lands as a reviewable draft by default. The thirteen beta sections below hold
the detail; this section is the whole line read as one release.

### Added
- Two editions. Everything that reads, inspects or queries the install is Lite; the eight tools that write entry content (`create_entry`, `update_entry`, `publish_entry`, `delete_entry`, `duplicate_entry`, `copy_entry_to_site`, `create_nested_entry`, `move_nested_entry`) are Pro. On Lite those tools are not advertised at all, and the server instructions gain a section naming them and withdrawing the write guidance, so an agent is never taught a workflow the install cannot perform. See [Editions](docs/editions.md)
- `showLockedProTools` config setting: keep the Pro tools listed on a Lite install, marked `[Pro]` and answering any call with an upgrade message, instead of hiding them. Off by default
- `list_mcp_tools` reports `requiredEdition` and `locked` per tool, so a client can build an upgrade prompt without hard-coding which tools are paid
- A plugin registering its own tools can require an edition with `#[RequiresEdition]`, on a method or a whole class, with the method-level attribute taking precedence
- The payload format: one shape for reading and writing an entry, with relations as natural keys (`{"section","slug"}`, `{"volume","filename"}`, `{"group","slug"}`, `{"username"}`) and Matrix blocks as keyed objects. What `get_entry` returns is what `create_entry` and `update_entry` accept, so an agent can read an entry, change one value, and write it back without translating anything
- Draft-first writing. Every write lands as a draft carrying a control panel link for review, and nothing reaches live content until `publish_entry` applies it. `list_drafts` is the review queue and `list_revisions` is the history
- Single Matrix block editing: `create_nested_entry` adds one block without resending its siblings, `move_nested_entry` repositions one, and a block's own id works with `update_entry` and `delete_entry`. Rewriting a whole field value to change one block no longer deletes the blocks left out of the payload
- `count_entries`: totals and per-value breakdowns by attribute, by date bucket, or by field value, answering "how many per X" in one call instead of listing everything
- Multi-site content: `list_sites`, `get_site`, `list_site_groups`, and `copy_entry_to_site` for translation. Writes that reach further than the site named in the call report `affectedSites`, the sites they actually landed on
- MCP token management in the control panel, with readonly, content and full scopes per user, plus `disabledScopes` to block minting a scope per environment. A team can share one install without sharing one key
- `get_mcp_info` and `list_mcp_tools` report the connection they are answering on: transport, scope, user, and how many tools this connection can actually call rather than how many are registered
- `maxResponseBytes` config setting: refuse a single tool result past this size instead of emitting one nothing downstream can read. Defaults to 1 MB, and `0` disables the check

### Changed
- `list_entries` and `count_entries` cover top-level entries. A section-less read no longer mixes in nested Matrix blocks, which belong to no section; pass `includeNested: true` for the previous result set. Both tools share one scope, so their totals agree
- Every tool taking a `limit` returns the same envelope: `count`, `total`, `limit`, `offset` where the tool takes one, and `hasMore`. Where a tool cannot count without repeating the read, `total` and `hasMore` are `null` rather than inferred from the page size
- `get_graphql_schema` returns a type index by default, with `type` and `field` parameters to widen it. A Craft schema prints to hundreds of kilobytes, so the index carries each type's printed size and the narrowed views stay inside one response
- `get_config` reports a placeholder in place of a credential, matching the config resource, and refuses an unknown category or setting instead of answering
- Arguments no tool declares are refused rather than dropped. A misspelled parameter name used to be ignored, and the tool answered as though it had never been passed
- `list_categories` and `list_users` accept `offset`, so a caller told there is more can ask for it
- `describe_entry_schema` reports the sources a relation accepts as natural key parts rather than uids, with an explicit `unresolved` entry for a source naming nothing on the install
- Page bounds are published on the schema and enforced on every tool taking `limit` or `offset`, so a client can check before it calls
- Requires `craftcms/cms` `^5.1` and `mcp/sdk` `^0.7`

### Fixed
- The stdio server no longer stalls against a client that sends several calls at once. A response larger than the socket buffer is delivered while the server keeps reading, and a request split across writes is reassembled before dispatch
- `read_logs` and `get_last_error` search until they have enough matches instead of reading a fixed window from the end of each file, so a small `limit` no longer reports an install as error-free
- `get_deprecations` reads Craft's rotated log files, and reports only deprecations
- `run_query` applies its row cap however the statement is written, and judges a keyword by whether it is SQL rather than by whether the word appears, so a search for the word `update` is a read
- `list_drafts` refuses an unknown section handle by name instead of returning an empty queue
- `count_entries` grouped by site counts every site rather than naming the one the query already ran against
- Date filters refuse a bound that names no instant instead of quietly filtering on the moment of the call
- Ambiguous natural keys are refused with the ambiguity named, rather than resolved to whichever element matched first
- A revision or draft id passed to a tool that works on canonical entries is refused with the canonical id to call instead
- Placeholder slugs are cleared after a nested block is saved, so a block does not keep an internal temporary value as its slug

## [1.4.0-beta.13] - 2026-08-18

### Added
- `get_mcp_info` reports the connection it is answering on: transport, scope, user, and whether the connection may read install internals. An agent had no way to ask what it was allowed to do, so it found out by being refused
- `get_mcp_info` and `list_mcp_tools` report how many tools this connection can actually call, not just how many are registered. On a scoped connection those are different numbers, and only one of them is useful
- `get_mcp_info` takes `detail`, which adds the reason each unavailable tool is unavailable, the text of any registration errors, and Craft and PHP versions. Off by default, since this is often the first call of a session. The install facts are withheld from a connection that may not read install internals, and say so rather than going quiet
- `get_mcp_info` reports `buildSource` and, on a working copy, `branch`. The build reference is now read from the checked-out commit where there is one, falling back to what Composer recorded
- Write operations that reach further than the site named in the call now say so in their response. `publish_entry`, `delete_entry`, `create_nested_entry` and `move_nested_entry` return `affectedSites`, the site handles the operation actually landed on. Publishing applies a draft to every site it exists on, deleting trashes the entry on every site, and a nested block's presence and position are shared because `elements_owners` has no site column; in each case the `site` argument only chooses which row is located. A description helps whoever read it, and a response field helps every caller and cannot drift out of date
- `describe_entry_schema` reports each field's translation method on a multi-site install, and whether the field holds a separate value per site. That is the question an agent has before writing: setting a non-translatable field on one site changes it on all of them, and nothing in the schema said so. Omitted on single-site installs, where there is no other site to leak into
- Every tool carries a human `title`, and the parameters whose meaning is not obvious from their name carry descriptions, so a client rendering a tool picker shows something readable and an agent stops guessing at arguments
- Prompt arguments carry descriptions too, and `craft://guides/content-writing` is annotated as the resource an agent should read before writing, in the protocol's own vocabulary rather than only in prose
- `resources/subscribe` on a resource template now works instead of succeeding and then going silent forever: the subscription is matched against the concrete URIs the notifier produces
- A tool class carrying `#[McpTool]` at class level is discovered and dispatched through `__invoke`, which is the SDK's own documented pattern and previously produced nothing
- An external tool's `annotations`, `title`, `icons`, `meta` and `outputSchema` survive registration instead of being dropped, so a third-party read-only tool is no longer advertised with the conservative destructive defaults
- `addDiscoveryPath()` does what `docs/extending.md` says it does. It was stored and read by nothing, so a plugin registering a discovery path got no tools and no error
- Text output for tool payloads: `run_query`, `get_table_counts`, and `count_entries` accept `output="text"` and return the same data laid out for a person (uniform rows as an aligned table, key-value data and breakdowns as aligned blocks, nesting indented), falling back to pretty JSON for anything that will not lay out cleanly. A tool opts in purely by declaring the parameter in its signature, and the rendering happens centrally, so no tool carries formatting code of its own
- `colorOutput` config setting: whether human-readable output carries ANSI colour. Off by default, because escape sequences reach an AI client as literal noise it pays tokens for
- `get_mcp_info` reports the commit the running code came from, alongside the version. A release install reports a tag and the version is enough; a branch install reports the constraint (`dev-main`) for every commit that branch will ever have, so two deploys a week apart were indistinguishable and a stale server looked exactly like a fresh one

### Changed
- `move_nested_entry` and `create_nested_entry` describe what their `site` argument does. Reordering is not per-site: a block's position is shared, so a reorder on one site becomes the order on every site, which was verified by moving a block on a second site and reading the first back changed
- `publish_entry` and `delete_entry` now describe what their `site` argument actually does. Neither operation is per-site: publishing applies the draft to every site it exists on, and deleting trashes the entry on every site at once, so the argument only chooses which row is located and which site's values come back. The old descriptions read as though either could be scoped to one translation
- `read_logs` with `output="text"` is no longer coloured unconditionally; its layout is unchanged and `colorOutput` restores the colours. Colour is now decided in exactly one place instead of per formatter
- Tool annotations describe what each tool actually does. `create_entry`, `duplicate_entry`, `copy_entry_to_site` and `create_nested_entry` advertised `destructiveHint: true` while being purely additive, and `run_query` advertised it while being SELECT-only under `SqlReadGuard`; `move_nested_entry` gains `idempotentHint: true`, since moving a block to position N twice leaves the same state, and `reload_mcp` gains annotations at all instead of inheriting the spec's conservative defaults for a call that changes no data. Every tool now also declares `openWorldHint: false`, which is accurate for a server that only ever touches one Craft install. None of this changes what a token may call: access is gated by the `dangerous` flag in our own metadata, and these hints only tell a client when to ask for confirmation. Prompting on read-only and additive calls trains people to click through the prompts that matter

### Fixed
- `list_mcp_tools` no longer contradicts `tools/list`. It computed each row's availability from the settings alone, which is one of three reasons a tool can be unavailable, so a readonly connection was shown 55 tools of which only 42 could be called, with the other 13 marked enabled. It now asks the same gate the server filtered the registry with, and carries that gate's reason on every refusal
- The reported build is no longer whatever Composer last recorded. A path or symlink install, which is how this plugin is developed and how a monorepo deploys it, runs code Composer never re-read, so the recorded reference could name a branch that was not checked out. The commit is read from the working copy when there is one
- An ambiguous natural key no longer resolves to an arbitrary element. A slug is unique per site, not per section, so in a structure section the same slug under two parents is ordinary content modelling; the resolver returned whichever row the database handed back first, and a relation, a link, a `relatedTo` filter or a `parent` could silently address the wrong entry while the response reported no warnings. All of them now refuse the key and report that it matched more than one, which is what the documented contract ("natural keys become warnings, never guesses") always promised
- A write the tool itself refused now reaches the client flagged as an error. `create_entry`, `update_entry`, `duplicate_entry`, `copy_entry_to_site` and one path in `create_nested_entry` returned a payload whose JSON said `success: false` inside an otherwise successful call, so nothing told the model to correct itself
- Static and inherited methods are no longer advertised as tools. They appeared in `list_mcp_tools` as enabled and answered METHOD_NOT_FOUND when called, because the SDK's discoverer skips both and ours did not
- `Psr11ContainerAdapter::has()` no longer answers for Craft's whole service locator, where a tool class named after a component id would have resolved to the component
- The discovery cache turns over on a branch install. Outside devMode the cache key was the plugin version, which never changes while a branch's code does, so the first deploy's tool scan would be served indefinitely. The key now carries the installed commit as well
- A tool that declares an `outputSchema` now receives the matching `structuredContent`. The duplicate is still dropped for every tool that declares none, which is all of them today, so nothing changes on the wire; without the guard, the first tool to declare a schema would have advertised it and silently never honoured it
- Every tool, prompt and resource body is now just its own work. The wrapper each one opened to convert exceptions and run the freshness probe is gone: both jobs moved to decorators that cover every call, so 78 closures and three helper classes came out with no change to what any tool returns. An architecture test keeps them from creeping back
- An error thrown outside a tool body keeps its message. Anything that failed during argument preparation, result formatting, or inside the output layer itself reached the SDK's generic catch and came back as the fixed string `Error while executing tool`, with the real cause discarded and nothing for an agent to act on. That is not hypothetical: the fatal that broke every parameterless tool on this branch surfaced exactly that way. A caller mistake keeps its own wording, because "Missing required argument `id`" is more use than the same text behind a file and line number
- The project-config freshness probe can finally notify. It only tells subscribers when handed a request context, and 4 of 62 call sites passed one, so it ran on every tool call and could reach nobody. It now runs once per tool call with the context the SDK already injects
- The server advertises only the capabilities it honours. Left to the SDK's inference, every `listChanged` flag was on purely because an event dispatcher existed, so a client that trusted them waited for notifications nothing ever sent. Only the tool list has a producer (`reload_mcp`, after a rescan); prompts and resources now say so, and a client is told to poll rather than told to wait. Subscriptions and client logging stay advertised, because they now actually work on both transports
- The server survives the SIGHUP restart it tells agents to use. `reload_mcp`'s hint text and description both point at that signal, and following it silently ended the session: the SDK closes the transport when the run loop exits, which closes file descriptors 0 and 1, and the restart then replaces the process image with those descriptors already closed, so the new server could neither read a request nor write a reply and the client hung until it timed out
- A second request arriving on stdio while one is still in flight no longer discards the first. The transport holds a single fiber slot, so the new request overwrote the pending one, which was then never answered and left its caller blocking with nothing logged. The new line is simply left unread until the fiber finishes, which is correct backpressure on a non-blocking stream; a fiber waiting on the client is deliberately exempt, since its reply arrives through the same path
- The HTTP endpoint wires the same container as stdio. It registered only a logger, so the SDK's bare-instantiation fallback fired for every tool with a dependency: `tinker` ran with a null logger and wrote nothing, and the elements layer fell back to the default translators, which meant a plugin registering a custom field translator saw its field types translated on stdio and raw over HTTP. The same entry, read through two transports, came back differently
- The server answers `initialize` with the protocol revision it actually implements, instead of whatever the SDK was compiled against, and the HTTP endpoint no longer admits `2024-11-05`, a revision that predates the transport it would arrive on
- Response headers cross to Craft one line per value rather than comma-joined. Latent today, because no SDK response repeats a header, and silently wrong the moment one does: `Set-Cookie` must never be folded
- The CORS middleware is no longer installed. The controller answers `OPTIONS` itself before any middleware runs, so its preflight branch was unreachable, and an installed-but-unreachable guard reads as protection that is not there. Browser clients need both halves changed together, which is a deliberate decision rather than an oversight
- Tools that notify work over HTTP. Any tool that sends the client a notification suspends a fiber, and the SDK answers that by switching the whole response to a server-sent event stream whose frames are echoed from a lazy callback, after the controller has closed its output buffer. The frames reached the SAPI directly, PHP sent its own headers first, the `text/event-stream` content type never arrived and Yii then died on headers-already-sent, so the client received event-stream framing labelled as HTML. `reload_mcp` hit this on every HTTP call; a live-mode write hit it whenever a session had subscribed to the entry. The fiber is now drained in the request that started it and everything it produced is returned as one JSON-RPC batch, which is the same shape the SDK emits when no notification is involved. Nothing streams under FPM, so nothing is lost. A tool that waits on a reply from the client (elicitation, sampling) now fails immediately with a reason instead of pinning a worker until the two-minute timeout
- `move_nested_entry` works on an owner that carries a block Craft would now reject. Reordering re-saves the owner, which revalidated every sibling, so one block whose entry type had since been removed from the field made the whole field unreorderable, and the outcome depended on whether the call happened to open a fresh draft or reuse an existing one. A reorder changes no value, only the order of children that are already stored, so it no longer validates on the way through
- `create_entry` and `update_entry` accept `postDate` and `expiryDate`. They were the only writable attributes `describe_entry_schema` advertised that no tool could actually take, so the schema tool documented a payload the write tools rejected. A bare timestamp is read in the site's timezone, matching what `get_entry` prints, so reading an entry and writing it back no longer shifts its dates by the site's offset on every round trip
- `describe_entry_schema` no longer advertises attributes that cannot be sent. Its writable list is inferred from Craft, which calls `sectionId`, `typeId`, `ownerId`, `sortOrder` and friends safe; they are addressed through named tool arguments or not at all, so listing them told the agent it could send keys the write tools would reject
- `describe_entry_schema` clamps `depth`. Each level expands every block type of every Matrix field, so an unbounded value made the server do multiplicative work to produce a response too large to use
- `duplicate_entry` reports the warnings from its own write. Supplying `fields` could drop an unresolvable relation and still return plain success, so the caller could not tell a complete duplicate from a partial one. It was the only write path that did this
- A relation that cannot be expressed as a natural key now says so. The read path falls back to the raw id, which is correct, but did it silently, so a payload that will not round-trip looked identical to one that will
- `expectedDateUpdated` compares the entry you addressed, not its canonical. Writes return a derivative draft's id and `get_entry` on that id reports the draft's own timestamp, so passing it back could never match and the tool told the agent to re-read and retry, which produced the same timestamp and the same refusal. It also watched the wrong thing in both directions, missing a concurrent edit of the draft while blocking on canonical changes that could not conflict
- A Matrix payload that carries `position` on only some blocks is ordered rather than ignored. Sorting was skipped entirely unless every block had one, which is exactly the payload produced by reading a field and adding a block to it, and the field was then silently reshuffled into transport order
- Natural keys resolve against unpublished drafts, in both directions. Writes land as drafts by default, so creating an entry and relating to it from the next one is the ordinary session, but relation lookups inherited Craft's default of excluding drafts entirely. The relation was dropped with "No entry matches this key" for an entry the same agent had created moments earlier, and an entry that legitimately related to an unpublished draft read back with a bare integer id instead of a key. Only unpublished drafts are admitted: publishing one keeps its element id, so a stored relation survives, whereas a derivative draft is hard deleted on publish and would take the relation with it (and shares its canonical's slug, so admitting it would make the result order-dependent too)
- `describe_entry_schema` advertises the `position` key on Matrix blocks. The read path stamps it onto every block and the write path honours it, but the schema tool did not mention it, so the tool an agent is told to read first was wrong about the one key that controls block order
- `tinker`'s `output` parameter advertises its allowed values. It carried a `CompletionProvider` attribute, which MCP only honours for prompts and resource templates, never for tool arguments, so it was dead code standing in for schema information: the generated schema offered neither the four render modes nor a description, and an unrecognised value silently became `dump`. The parameter is now typed as its enum, so the schema carries `dump`, `json`, `raw` and `print_r`
- An external tool declaring `#[McpTool(description: ...)]` without a `name:` registered under the empty string. The SDK falls back to the method name and so do our prompt and resource events; only the tool event did not, so such a tool reached `tools/list` unnamed, uncallable, and colliding with any other tool that made the same omission
- An attribute subclassing `McpTool`, `McpPrompt` or `McpResource` is discovered again. Every SDK lookup passes `IS_INSTANCEOF` and none of our fourteen did, so the SDK registered such a tool and our own deny-by-default sweep then removed it, leaving only a debug-level trace. Subclassing is legal and is a normal way to carry house metadata
- A tool class implementing `ConditionalProvider` had its `isAvailable()` ignored, because tool registration tested the deprecated `ConditionalToolProvider` subinterface while prompt and resource registration tested the base one. All three now agree; the deprecated interface keeps working, since it extends the base
- `query_graphql` and `execute_graphql` work over stdio. Craft's GraphQL execution is console-safe on its own, but it fires events, and a plugin listening on one of them may ask the current request for headers the way it would in a web context. Over stdio that request is a console request, which has no such method, so both tools died with an unhelpful "Calling unknown method" and the agent was told nothing it could act on. The console request now carries a behaviour answering that one question with an empty header collection, which is the honest answer and the same branch a listener takes on a web request that sent no header. Craft's own console checks are unaffected
- Tools that take no arguments no longer fail with `-32603 Error while executing tool`. Nineteen tools on a stock install take none, and the SDK hands their schema over with the property map as an empty JSON object rather than an array; the output layer read it as an array and died on every call, taking `reload_mcp`, `get_mcp_info`, `list_sites` and `list_plugins` with it
- Logged exceptions are readable. A `Throwable` carries no public properties, so encoding the conventional `['exception' => $e]` context turned every one of them into `{}`, and every error this server had ever logged was undiagnosable. The context is now normalized first: class, message, code, file, line and a trimmed stack trace, along the whole `previous` chain, bounded so that one entry still occupies one line and a deep trace cannot flood the file
- Cached tool discovery invalidates itself when the scanned code changes. Editing a tool, adding a tool class or switching branches kept `tools/list` serving the previous scan, and neither reconnecting the client nor restarting the container helped, because the staleness lives in Craft's cache rather than in the process. The cache key now carries the state of the code it was built from: a stat-based fingerprint of the plugin source when `devMode` is on, and the plugin version otherwise, so production keeps a stable key and does no filesystem work per request
- Every tool payload is sent once instead of twice. The SDK serialized array returns into both `content` and `structuredContent`, doubling the wire and token cost of every call; no tool declares an output schema, so the duplicate carried nothing a client could use

### Removed
- Undocumented introspection helpers with no callers anywhere: `Mcp::collectExternalTools()`, `collectExternalPrompts()` and `collectExternalResources()` (deprecated in favour of the registries), `getAllToolClasses()` and its prompt and resource twins on the registration events, `ToolRegistry::getToolClasses()` and `getToolsBySource()`, `PromptRegistry::getPromptClasses()`, `ResourceRegistry::getResourceClasses()`, and the six copies of `getDefinitionsByCategory()`. None appear in `docs/extending.md`, so none were part of the documented extension API. `getDefinitionsBySource()`, which is used, stays
## [1.4.0-beta.12] - 2026-08-06

### Fixed
- `disabledScopes` is now enforced at authentication too: a token minted before its scope was disabled stops working (rejected exactly like an unknown token, leaving no trace on the token) until the scope is re-enabled, which restores it without recreation. Previously the setting only gated new minting, so a pre-existing token of a disabled scope kept working, exactly the loophole the guardrail exists to close, as argued in #56 (#48, #56)

## [1.4.0-beta.11] - 2026-08-06

### Added
- `showClientConfigSnippet` config setting: when off, the ready-to-paste Claude Desktop config block is not built or shown on the control panel token-reveal screen, and the `mcp/tokens/create` console command prints the plaintext token without it; the setting is consulted in exactly one place, so the two surfaces can never disagree (#62)

### Fixed
- Entries created by `create_entry` in draft mode now land as saved drafts, visible in the control panel Entries list, search, and the Drafts status filter for every user with access, exactly where a human's "+ New entry" then "Save draft" lands. Previously they stayed in Craft's "still being composed" autosave state forever: invisible to reviewers everywhere except the creator's own dashboard widget, and subject to Craft's stale unsaved-draft garbage collection. They remain unpublished drafts either way (no public URL until `publish_entry`). Drafts created by earlier versions stay in the old state; a no-op `update_entry` on such a draft's element id flips it to saved with no content changes (#61)

## [1.4.0-beta.10] - 2026-08-06

### Added
- `disabledScopes` config setting: block minting specific token scopes per environment (for example `'production' => ['disabledScopes' => ['full']]`), enforced for everyone including admins, in the control panel dropdown, the control panel create action, and the console command through one shared predicate; existing tokens of a disabled scope keep working and keep regenerating (#48)
- `additionalInstructions` config setting: install-owner text appended to the end of the server instructions on every transport, for deployment-specific guidance an agent must see before its first write (house style guides, staging warnings, approval workflows); empty by default (#52)

### Changed
- `craftcms/cms` requirement raised to `^5.1`: the control panel token screens use `EditUserTrait` (since Craft 5.1), which is a compile-time fatal on Craft 5.0 (#51)
- CI now tests PHP 8.3, 8.4, and 8.5, PHPStan analyses against that full version range, and lefthook pre-commit/pre-push hooks wire themselves via `composer install` for contributors; `rector/rector` floats at `^2.5` so it tracks PHPStan releases

### Fixed
- Tools registered by SDK attribute discovery without being available (for example the Commerce tools when Craft Commerce is not installed) no longer bypass `disabledTools`, scope, and the privileged axis: anything without an informational definition is unregistered deny-by-default, and `get_mcp_info`'s `bySource` counts now sum to its `total` (#57)
- `disabledPrompts` and `disabledResources` are now actually enforced at serve time, with the same deny-by-default sweep as tools; they were documented but never applied. The content-writing guide resource is also registered in the informational registry, where it had been missing
- `craft://entries/{section}/stats` is reachable again: it registered after the `{section}/{slug}` template, whose variable segment swallowed the literal `stats` (#49)
- `describe_entry_schema` expands each Matrix field once instead of twice: `input.blockTypes` is now a flat map of the valid block-type handles and the field's top-level `blockTypes` list is the single depth-expanded representation, keeping per-field `instructions`; nested Matrix fields at exhausted depth now name their block types too (#53)
- The server instructions no longer recommend tools a connection cannot call: a computed availability note lists any cited-but-disabled tools, and the full-scope wording is qualified to what the install exposes (#50)
- The control panel no longer offers the Full scope to token managers who are not admins only to reject it on submit: the dropdown and the create authorization consult the same predicate (#48)

## [1.4.0-beta.9] - 2026-07-20

### Changed
- Upgraded `mcp/sdk` from `^0.6` to `^0.7`. Scope-based tool filtering keeps working under the SDK's new deferred element loading, since a registry supplied via `setRegistry()` is loaded eagerly at build time; a test pins that contract so a future SDK change that breaks it fails loudly.
- Upgraded `rector/rector` from `2.5.5` to `2.5.7`.

## [1.4.0-beta.8] - 2026-07-20

### Fixed
- The HTTP endpoint now works on installs that serve the control panel from the root of its domain (`cpTrigger` null): the endpoint registers as a CP URL rule there, since such hosts never consult site URL rules. Craft intercepts the default `mcp` path for guests on those hosts (it matches the plugin handle, a Craft core behavior that runs before routing), so a different `httpPath` (for example `mcp-http`) is required and the new "Control panel on the root domain" section in the HTTP transport guide explains the setup.

## [1.4.0-beta.7] - 2026-07-17

### Added
- Manage MCP tokens from the control panel: an "MCP Tokens" screen on My Account (mint readonly/content tokens for yourself, view, regenerate, and revoke your own), the same screen on other users' pages for token managers, and a Utilities panel listing every token. New tokens reveal once in a modal with copy and download buttons; regenerate re-issues a token in place (fresh secret, same name/scope/user/expiry, old one invalidated). Gated by two new user permissions; visible only when `httpTransport` is enabled.
- readonly and content HTTP tokens now read only what their linked Craft user may view: entries, assets, and categories are filtered to the sections, volumes, and groups the user can view, and user listing requires the View Users permission
- Install-introspection and unbounded-read tools (read_logs, get_last_error, get_config, get_database_schema/info, get_table_counts, get_project_config_diff, get_environment, query_graphql, list_graphql_tokens, list_globals, list_backups, and the Commerce order/product reads) are locked to admins over read/content-scope tokens; open specific ones with the new `scopedTokenPrivilegedTools` config setting
- `paginationLimit` setting for the MCP list page size, defaulting to 100 so a single unpaginated `tools/list` call sees every registered tool (#40)
- HTTP transport sessions are stored in the database (new `mcp_sessions` table), so they survive load-balanced, multi-instance hosting; the new `httpSessionStore` setting accepts a class name or callable for custom stores such as Redis (#41)
- Attribute discovery is cached through Craft's cache component, so HTTP requests skip the full per-request reflection scan; `reload_mcp` invalidates the cache
- The tinker, database, and debug tools stream diagnostics to the client at the log level it negotiates via `logging/setLevel`
- Resource subscriptions now deliver: subscribed clients receive `resources/updated` when a live write or publish changes an entry, or when an external project config change refreshes the config resources, and `reload_mcp` pushes `tools/list_changed`
- The tool registry is wired to a real event dispatcher, so the list-changed server capabilities advertise truthfully
- Documented that Matrix-family blocks are directly addressable by their own id in `update_entry`, `delete_entry`, and `publish_entry` (#39)

### Fixed
- Long-lived MCP processes now pick up custom fields added by another process (for example `project-config/apply`): the config freshness probe patches the compiled `CustomFieldBehavior` handle map and flushes the GraphQL schema caches instead of leaving the process stale until restart
- MCP resource reads now respect the same authorization as tools: entry resources (`craft://entries/...`) are bounded by the acting user's view permissions and config resources (`craft://config/...`) are admin-only over readonly and content-scope tokens, closing a read path that previously bypassed the tool-surface guarantees entirely

## [1.4.0-beta.6] - 2026-07-15

### Added
- Content-scope HTTP tokens now respect the linked user's real Craft permissions on entry writes (create, update, publish, delete, duplicate, copy to site), checked live per request through Craft's element authorization (#34)
- Publishing mirrors the control panel's apply-draft gate: the acting user must be allowed to save the draft itself (own draft or peer-draft permission) and its canonical version, on both the draft-id and canonical-id publish routes
- Drafts created over the HTTP transport are attributed to the token's user, so editors can publish their own drafts without peer-draft permissions

## [1.4.0-beta.5] - 2026-07-14

### Added
- `count_entries` tool: totals and per-value breakdowns (attribute, date bucket, or field-value grouping) with the same filters as `list_entries`
- Field-value `filters`, `relatedTo`, `author`, and date-range parameters on `list_entries`, with natural keys and `:empty:`/`:notempty:` support
- `fields` projection on `list_entries` for slim rows when scanning many entries
- `list_revisions` tool: an entry's saved history (who, when, notes); `get_entry` now reads revision ids
- `query_graphql` tool: read-only GraphQL queries (mutations rejected at parse time), not gated by `enableDangerousTools`
- Read-only and idempotent annotations on every non-dangerous tool (reload_mcp exempt)
- Tool-selection ladder in the server instructions, prompt guides, and the `tinker`/`run_query` descriptions

## [1.4.0-beta.4] - 2026-07-10

### Fixed
- Production safety defaults (`enabled` and `enableDangerousTools` off) now apply BEFORE the config file is read instead of only when no config file exists. Previously, creating `config/mcp.php` (as every quick start instructs) silently re-enabled dangerous tools in production; now only an explicit `'enableDangerousTools' => true` in the file does that.
- `config/mcp.php` now supports Craft's multi-environment config convention (a `'*'` base merged with the current environment's block), which the configuration guide documented but the loader ignored.

### Added
- `list_drafts` tool: the review queue for the draft-first workflow. Lists pending (non-provisional) entry drafts newest first, filterable by section, site, or creator, with the draft element id, canonical id, draft notes, and a control panel deep link per row. Available to `readonly` HTTP tokens, since reviewing is reading.
- `review_pending_drafts` prompt: walks the queue conversationally (inspect via `get_entry`, approve via `publish_entry`, reject via `delete_entry`).

## [1.4.0-beta.3] - 2026-07-10

### Changed
- Agent guidance now teaches the content-writing upgrade everywhere it speaks: the server instructions walk through schema discovery, natural keys, and the draft-first flow; the `create_entry_guide` and `bulk_entry_operations` prompts stop inviting payload guessing and lean on `describe_entry_schema` input shapes and drafts-as-safety-net; and a new `craft://guides/content-writing` resource serves the full payload contract on demand. HTTP connections additionally get a per-scope note in their instructions stating what the presenting token can and cannot do, and the `debug_content_issue` prompt stops recommending a tool that does not exist.

## [1.4.0-beta.2] - 2026-07-09

### Fixed
- The long-lived stdio server now detects external project config changes (migrations, `project-config/apply`, control panel edits) before each tool call and refreshes itself, ending `StaleResourceException` on writes and silently stale schema reads across the whole read surface (fields and layouts, sections and entry types, sites, volumes, category groups, global sets). No more manual `reload_mcp` after running migrations. Thanks @dgaidula for the report and groundwork in #18.

## [1.4.0-beta.1] - 2026-07-09

### Added
- `elements` module: element-generic payload engine (natural keys for relations, draft-first writes, schema discovery), reusable outside the plugin (imports only craftcms/cms and psr/log, enforced by an architecture test)
- `describe_entry_schema` tool: fields, kinds, required flags, matrix block types, native fields, writable meta attributes, optional golden-fixture `example`
- `describe_entry_schema` now returns a per-field `input` shape describing the payload each field accepts: relations show their natural-key shape (e.g. `{section, slug}`), Matrix and Hyper-style fields recurse into their block/link types and sub-fields, core Link fields list their configured types and key shapes, option fields list allowed values, tables list their columns, scalars show their value type. Derived dynamically from field layouts and the module's own key contract, so it stays correct for any field including third-party ones.
- `publish_entry`, `delete_entry`, `duplicate_entry`, `copy_entry_to_site` workflow tools
- `entryWriteMode` setting (`'draft'` default, `'live'` restores immediate saves); per-call `mode` override
- `site` parameter on all entry tools ([#9](https://github.com/stimmtdigital/craft-mcp/issues/9)); `search` on `list_entries`, `parent` on the entry write tools
- `search`/`type` filters on `list_fields`, `search` on `list_sections`
- `EVENT_REGISTER_FIELD_TRANSLATORS` for plugins whose field types embed element ids
- HTTP transport (opt-in): serve the MCP server from a Craft endpoint with per-user scoped bearer tokens (`readonly`/`content`/`full`), managed via `craft mcp/tokens/*` console commands. Content editors can connect Claude Desktop to a remote install with no local tooling. (#13)
- Dangerous tools now carry a `destructiveHint` annotation in `tools/list`, making risk visible to MCP clients.

### Changed
- `get_entry`/`list_entries` return the payload format: relations as natural keys ({section,slug}, {volume,filename}, ...), matrix blocks in core shape with translated internals, disabled blocks included; what you read is what create/update accept
- `create_entry`/`update_entry` save as drafts by default (set `entryWriteMode: 'live'` or pass `mode: 'live'` for the old behavior); validation failures return structured per-field errors instead of a JSON blob

## [1.3.0] - 2026-07-07

### Added
- `logLevel` configuration option to control MCP server log verbosity (`storage/logs/mcp-server.log`). Set to `'debug'` for full tool dispatch logging. Default: `'error'` ([#10](https://github.com/stimmtdigital/craft-mcp/issues/10))
- Debug logging in `tinker` tool for execution tracing, security blocks, and error diagnostics

### Fixed
- `tinker` tool now wraps execution in `SafeExecution`, ensuring unexpected errors surface with real messages instead of the generic "Tool execution failed" ([#10](https://github.com/stimmtdigital/craft-mcp/issues/10))
- Stray output (echo/print/PHP notices from tinker'd code or Craft) no longer corrupts the stdio JSON-RPC stream; it is rerouted to stderr via a non-removable output buffer in `bin/mcp-server`
- `tinker` tool blocks unbounded `while (ob_get_level())` teardown loops, which would spin forever against the non-removable stdout shield
- `tinker` tool now drains only output buffers it opened (baseline-aware): the previous `ob_get_level() > 0` guard closed outer buffers such as the stdout shield, clobbering the original error with an `ErrorException` when user code had closed the capture buffer
- Added explicit `psy/psysh` requirement: tinker relied on it arriving transitively (e.g. via `yiisoft/yii2-shell`) and fatally errored on installs without it
- `run_query` and `explain_query` no longer reject legitimate SELECTs whose columns contain a blocked keyword as a substring (e.g. `dateCreated` matched `CREATE`, `dateUpdated` matched `UPDATE`); the read-only guard now matches keywords on word boundaries via the shared `SqlReadGuard`, and `explain_query` gained the stronger keyword set
- `get_deprecations` database lookup selected a nonexistent `template` column, so the query always failed and was silently swallowed; the column is removed and the query now runs
- `get_table_counts` and `get_deprecations` check table existence via schema instead of catching every `Throwable`, so a genuine database error surfaces instead of being masked as "Table not found" / zero results
- `list_asset_folders` no longer dereferences a null root folder when a volume has no indexed root folder
- `list_backups` and `create_backup` guard against `filesize()`/`filemtime()` returning `false` (file removed mid-listing), preventing a `TypeError`
- Added explicit `symfony/polyfill-php84` requirement: `array_any()` (PHP 8.4) is used on the supported `^8.3` floor and previously relied on the polyfill arriving transitively
- `list_event_handlers` reported class-level handlers with the `class` and `event` fields swapped; Yii stores them as `$_events[eventName][className]`, so the two nesting levels were mislabeled

### Changed
- Extracted read-only SQL validation into a shared `SqlReadGuard` support class used by `run_query` and `explain_query`
- Upgraded `mcp/sdk` from `^0.4` to `^0.6`
- Added explicit `symfony/finder` requirement: the SDK moved it from `require` to `suggest` in 0.5, but file-based discovery (used for tool/prompt/resource registration) still needs it at server boot

## [1.2.2] - 2026-03-04

### Fixed
- `tinker` tool now releases mutex locks after execution, preventing project config deadlocks in long-running MCP process ([#7](https://github.com/stimmtdigital/craft-mcp/issues/7))

### Added
- `MutexGuard` support class for releasing Yii2 mutex locks and resetting Craft's internal lock state

## [1.2.1] - 2026-02-24

### Changed
- Upgraded `mcp/sdk` from `^0.3` to `^0.4`

## [1.2.0] - 2026-02-24

### Added
- Monorepo-aware project root detection in `mcp/install` wizard
  - Auto-detects `.ddev`/`.git` markers in parent directories
  - Config files (`.mcp.json`, `.cursor/mcp.json`) placed at actual project root
  - Binary paths automatically prefixed with Craft subdirectory (e.g., `backend/vendor/...`)
- `ProjectRootResolver` class for clean project root resolution (SRP)
- Unit tests for `ProjectRootResolver`

### Changed
- Upgraded `mcp/sdk` from `^0.2` to `^0.3`
- PHPStan ignore patterns updated for Craft CMS generic type annotations

### Fixed
- `mcp/install` now writes config files to the correct location in monorepo setups
- Removed dead code branch in `McpServerFactory`

## [1.1.1] - 2026-01-07

### Added
- Interactive `mcp/install` wizard for generating MCP client configuration files
  - Auto-detects DDEV vs native PHP environment
  - Supports Claude Code, Cursor, and Claude Desktop clients
  - Options: `--environment` (`-e`), `--serverName` (`-s`)
- `read_logs` tool now supports `pattern` parameter for case-insensitive content search
- `read_logs` tool now supports `source` parameter to target specific log files (web, console, queue, or plugin name)
- `read_logs` tool now discovers plugin logs recursively in subdirectories
- `read_logs` tool now parses multi-line stack traces into structured arrays
- `read_logs` tool now sends progress notifications to clients while parsing multiple files
- `read_logs` tool now supports `output` parameter (`structured` or `text`) for human-readable colored output
- New `ResponseFormat` enum for reusable tool output format selection
- New `LogParser`, `LogEntry`, `StackFrame`, and `LogFormatter` classes for clean log architecture

### Changed
- Refactored log parsing into dedicated `LogParser` class for cleaner architecture
- `FileHelper::tail()` now uses chunk-based reading for improved performance on large files

### Fixed
- Fixed null pointer errors in entry, category, and product serialization when related model (section/type/group) is missing
- `list_console_commands` now discovers all commands including those from plugins
- `tinker` tool now properly preserves indentation in multi-line PHP input

## [1.1.0] - 2026-01-04

### Added
- 18 new MCP tools expanding the toolset from 32 to 50 tools:
  - Multi-site tools: `list_sites`, `get_site`, `list_site_groups`
  - GraphQL tools: `list_graphql_schemas`, `get_graphql_schema`, `execute_graphql`, `list_graphql_tokens`
  - Backup tools: `list_backups`, `create_backup`
  - Self-awareness tools: `get_mcp_info`, `list_mcp_tools`, `reload_mcp`
  - Commerce tools (Craft Commerce): `list_products`, `get_product`, `list_orders`, `get_order`, `list_order_statuses`, `list_product_types`
- 9 MCP prompts for guided analysis workflows
  - Content analysis: `content_health_analysis`, `content_audit`, `debug_content_issue`
  - Entry management: `create_entry_guide`, `query_entries_guide`, `bulk_entry_operations`
  - Schema exploration: `explore_section_schema`, `field_usage_analysis`, `explore_content_model`
- 12 MCP resources for read-only URI-based data access
  - Schema resources: `craft://schema/sections`, `craft://schema/fields`, `craft://schema/sections/{handle}`, `craft://schema/fields/{handle}`
  - Config resources: `craft://config/general`, `craft://config/routes`, `craft://config/sites`, `craft://config/volumes`, `craft://config/plugins`
  - Content resources: `craft://entries/{section}`, `craft://entries/{section}/{slug}`, `craft://entries/{section}/stats`
- 7 completion providers for intelligent parameter auto-completion
- Extension system for custom prompts via `EVENT_REGISTER_PROMPTS` event
- Extension system for custom resources via `EVENT_REGISTER_RESOURCES` event
- SSH tunnel configuration example for remote server access
- Comprehensive documentation for prompts (`docs/prompts.md`)
- Comprehensive documentation for resources (`docs/resources.md`)
- Extended documentation in `docs/extending.md` covering prompts, resources, and completion providers
- Hot-reload support for newly installed plugins without MCP server restart

### Changed
- Tool count updated from 32 to 50 tools
- Documentation updated to reflect all available features
- Refactored error handling to align with MCP SDK conventions
- Applied Rector code quality improvements
- PSR-12 compliance across all files
- Added unit tests for new tool classes (BackupTools, CommerceTools, GraphqlTools, McpTools, SiteTools)

## [1.0.1] - 2026-01-03

### Fixed
- `clear_caches` tool now uses correct `CraftFileHelper::clearDirectory()` instead of non-existent `Fs::clearDirectory()`
- `read_logs` tool now dynamically finds all log files including date-based logs (e.g., `web-2026-01-03.log`)
- `read_logs` tool regex pattern updated to match Craft CMS log format
- `get_environment` tool removed non-existent `getTranslationsPath()` call

## [1.0.0] - 2026-01-03

### Added
- Initial release
- 32 MCP tools for Craft CMS
- Schema & Structure tools (list_plugins, list_sections, list_fields, list_volumes, list_routes, list_console_commands)
- Content tools (list_entries, get_entry, create_entry, update_entry, list_globals, list_categories, list_users)
- Asset tools (list_assets, get_asset, list_asset_folders)
- System tools (get_system_info, get_config, read_logs, get_last_error, clear_caches)
- Database tools (get_database_info, get_database_schema, get_table_counts, run_query)
- Tinker tool for PHP execution
- Debugging tools (get_queue_jobs, get_project_config_diff, get_deprecations, explain_query, get_environment, list_event_handlers)
- Extension system via `EVENT_REGISTER_TOOLS` event
- Production safety defaults (disabled by default in production)
- Dangerous tools protection (tinker, run_query, create_entry, update_entry, clear_caches)