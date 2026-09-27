# SELO (سلو)

SELO is a messenger for shared hosting. It runs on PHP 8.2+ with Laravel for routing and a React + Vite frontend.

## At a Glance

- Private chats, group chats, replies, reactions, message deletion, and media messaging
- Shared-hosting friendly (PHP + MySQL/MariaDB + Apache/cPanel)
- Installable from the latest GitHub Release ZIP
- Group leave, invite-token hardening, and session revocation on password change

## Requirements

- PHP 8.2+ (Composer platform pinned to 8.2; production should use 8.2.x)
- MySQL 5.7+ or MariaDB 10.2+
- PHP extensions: `pdo`, `pdo_mysql`, `mbstring`, `json`, `openssl`, `fileinfo`, `gd`
- Recommended PHP settings: `memory_limit=128M`, `upload_max_filesize=25M`, `post_max_size=25M`

## Quick Install

1. Upload the latest GitHub Release ZIP to cPanel and extract it.
2. Point the domain document root to the `public/` directory when possible.
3. Open `/install` in your browser.
4. Enter your database details and finish the installer.

If your host cannot use `public/` as the document root, keep the app files outside the web root and expose only
`public/`. Root-as-docroot deployments are supported but rely on `.htaccess` deny rules for `vendor/`, `config/`,
`storage/`, and related paths.

## What the Installer Does

- Checks server requirements
- Connects to the database
- Creates or updates the schema
- Adds required indexes
- Writes `config/config.php`
- Removes installer entry points after successful setup

## Configuration

Main config file: `config/config.php`

Common values:

- `app.url`
- `app.jwt_secret` (minimum 32 characters; weak defaults are rejected)
- `app.jwt_ttl_seconds` / `app.refresh_ttl_seconds`
- `realtime.poll_interval_ms`
- `uploads.*`
- `logging.level`

## Security notes

- Media is served only through authenticated API endpoints, not as static files
- Cookie auth writes require CSRF (`X-CSRF-Token`)
- Password changes require the current password and revoke active sessions
- Conversation-level delete-for-everyone only deletes the caller's own messages for everyone; peer messages are hidden
  for the caller

## Logs

- App log: `storage/logs/app.log`
- Error log: `storage/logs/error.log`

## Development

```bash
composer install
npm ci
npm run build
composer test
composer analyse
npm run lint
```

Integration tests expect MySQL on `127.0.0.1:3307` (override with `SELO_TEST_DB_*`).

## Release Build

- Always use the latest GitHub Release for deployment
- Download the release ZIP from the release assets
- Upload and extract that ZIP on cPanel
- Production does **not** require Node, Composer, Redis, queues, or SSH

## Troubleshooting

- `500 error / white page` usually means the wrong PHP version or a hosting filesystem issue
- `Upload failed` usually means `storage/uploads/` is not writable
- `Upload size exceeded` usually means PHP limits or `uploads.*` need to be increased
- `JWT unauthorized` usually means `app.jwt_secret` changed or the session was revoked
