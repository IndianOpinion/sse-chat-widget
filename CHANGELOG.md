# Changelog

All notable changes to this project are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Security

- The provider base URL may no longer point at a private, loopback, link-local or reserved address (for example `https://10.0.0.5`, `https://169.254.169.254`, `https://127.0.0.2`, IPv4-mapped IPv6). An address in the URL is refused on save; a host name is resolved before each model call and a private result stops the call before any request, and with it the API key, is sent. `localhost`, `127.0.0.1` and `::1` stay allowed for local development. A provider on a private network needs the new `sse_chat_allow_private_provider` filter to return true. The status box and `wp sse-chat status` show a Provider address row with the reason when calls are refused (#32).

### Fixed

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
