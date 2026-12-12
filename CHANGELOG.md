# Changelog

All notable changes to this project are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Fixed

- Deleting a WordPress user deletes their chat conversations and messages, the same end state as the personal data eraser, with one audit entry (route `user_deleted`). On multisite this happens on every site when the user is deleted from the network; removing a user from one site keeps the log. The `sse_chat_erase_on_user_delete` filter turns it off. Before, the rows stayed tied to the deleted user's id (#29).
- Multisite: network activation now creates the tables and the hourly event on every site, and a site created later while the plugin is network-active gets them at once. Before, only the main site had tables, and other sites logged missing-table database errors until an administrator opened their dashboard (#23).
- Multisite: network deactivation clears the hourly event on every site, and uninstall cleans every site (options, transients, counters table, cron), each site keeping or deleting its log by its own setting. Before, both ran on the main site only (#25).
- Streaming over curl no longer fails on PHP 8.1. The transport used
  `CURLOPT_XFERINFOFUNCTION`, which PHP defines only from 8.2, so every
  streamed answer on 8.1 stopped with an undefined-constant error. On 8.1
  it now uses `CURLOPT_PROGRESSFUNCTION`, which stops a stream the same way.
- Origin check: an `Origin` or `Referer` with userinfo, such as
  `https://evil.example@your-site.example`, no longer passes. Values are now
  parsed strictly (scheme, host, port), an `Origin` must be a bare origin, and
  the `Referer` fallback compares scheme and port as well as the host (#9).
- The `sse-chat/widget` block now ships `blocks/widget/editor.asset.php`.
  Without it, WordPress 6.4 (the declared minimum) refused to register the
  block's editor script, so the block never reached the inserter. On 6.5
  and later the script now also declares its `wp-*` dependencies (#10).
- README: the Composer install now works. The package and
  `indianopinion/llm-json-php` are not on Packagist yet, so the README adds
  each as a `vcs` repository with `"no-api": true` before `composer require`,
  and says the Packagist listing is pending. It also gives the steps that put
  the plugin in the site's plugins folder rather than `vendor/` (allowing and
  requiring `composer/installers`, and `installer-paths` when `composer.json`
  is not in the WordPress root), and says that `llm-json-php` installed by
  Composer is found only when the site loads `vendor/autoload.php`.
- The curl transport now limits requests to `http` and `https` on PHP 8.1 and 8.2 too. It set `CURLOPT_PROTOCOLS_STR` only, which PHP defines from 8.3, so on older PHP no limit was applied; it now falls back to `CURLOPT_PROTOCOLS`.

## [0.1.0] - 2026-11-19

### Added

- Chat widget as a shortcode (`[sse_chat]`), a block (`sse-chat/widget`) and
  an optional floating launcher. Static, cacheable markup; no framework.
- REST routes `sse-chat/v1/session`, `/stream` and `/forget`. Answers stream
  as Server-Sent Events, with a one-body JSON fallback.
- Stateless HMAC session tokens; server-held conversation history.
- Request checks in a fixed order: enabled, origin, method and body,
  session, message, conversation, kill switch, verify filter, concurrency,
  per-IP, per-session and daily limits (IPv6 counted per /64), optional
  daily token cap and optional spend-meter (contract 1).
- Atomic counters in the plugin's own table with an upsert.
- Keyword retrieval through the core search query, over published posts
  only, with citation markers checked again when cited.
- Built-in streaming caller for OpenAI-compatible endpoints on a direct curl
  handle, with a buffered fallback through the WordPress HTTP API; optional
  buffered-json caller through `indianopinion/llm-json-php`; caller filter.
- Conversation log with full, metadata and off modes, a retention setting
  that only marks rows, administrator-only deletion with an audit trail, CSV
  export, personal data exporter and eraser.
- Reader "forget this conversation" control that hides, never deletes.
- Settings screen with status box, test question and REST loopback check;
  log screen; WP-CLI `wp sse-chat`.
- Packed vector index format (`IndexFormat`) with header validation. The
  vector retriever itself is on the roadmap.
