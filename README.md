# Bulko SMTP for Mautic

[![CI](https://github.com/blureshot/mautic-bulko-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/blureshot/mautic-bulko-bundle/actions/workflows/ci.yml)

Mautic plugin that adds the [Bulko SMTP relay](https://bulko.io/en/smtp-relay/mautic/?utm_source=mautic&utm_medium=marketplace&utm_campaign=mautic_bulko_bundle) as a mailer transport. It registers the DSN schemes `bulko`, `bulko+smtps` and `bulko+smtp`, so you set one short DSN in Mautic and the host, port and TLS mode are filled in for you. The connection is always encrypted: the plugin never logs in or sends mail over an unencrypted connection. Optionally it receives signed Bulko webhooks and marks bounced, complaining and unsubscribed contacts as do-not-contact (see below).

Supports Mautic 5.2, 6.x and 7.x (PHP 8.1+; Mautic 7 needs PHP 8.2+).

## Install

From the Mautic Marketplace (Settings > Plugins > Marketplace, search for "Bulko"), or with Composer from your Mautic root:

```bash
composer require bulko/mautic-bulko-bundle
php bin/console cache:clear
php bin/console mautic:plugins:reload
```

Manual install: copy this repository to `docroot/plugins/MauticBulkoBundle` (`plugins/MauticBulkoBundle` on Mautic 5), then run the two console commands above.

## Configure

1. Get your SMTP username and password in the Bulko dashboard under **SMTP Access** (<https://bulko.io/?utm_source=mautic&utm_medium=marketplace&utm_campaign=mautic_bulko_bundle>).
2. In Mautic open **Settings (gear) > Configuration > Email Settings** and fill the DSN block:

| Field | Value |
| --- | --- |
| Scheme | `bulko+smtps` (implicit TLS, recommended) |
| Host | `default` (means `smtp.bulko.io`) |
| Port | `465` |
| User | your Bulko SMTP username (`smtp_xxxxxxxx`) |
| Password | your Bulko SMTP password |
| Path / Options | leave empty |

3. Set **Name to send mail as** and **Email address to send mail from** (an address on a domain you control), save, and press the test button.

In `config/local.php` the same setting is:

```php
'mailer_dsn' => 'bulko+smtps://smtp_xxxxxxxx:URL-ENCODED-PASSWORD@default',
```

Special characters in the password must be URL-encoded when you edit the file by hand (`@` is `%40`, `/` is `%2F`).

Plain `smtp://USER:PASS@smtp.bulko.io:465` keeps working too; the plugin is a convenience, not a requirement. Setup guide: <https://bulko.io/en/smtp-relay/mautic/?utm_source=mautic&utm_medium=marketplace&utm_campaign=mautic_bulko_bundle>

### Encryption

* `bulko+smtps` and `bulko` use implicit TLS, default port 465.
* `bulko+smtp` (port 587 by default) uses STARTTLS and requires it: the login is sent only after the STARTTLS upgrade succeeded. If the server does not offer STARTTLS, the connection is refused instead of continuing in plain text.
* Port 465 is always implicit TLS, whatever the scheme.

Changed in 1.1.0: `bulko://` now means implicit TLS on 465 (it was STARTTLS on 587 before). Use `bulko+smtp` if you want to keep 587.

## Check the connection from the console

```bash
php bin/console mautic:bulko:check-connection
```

It tests exactly what Mautic uses: host, port, TLS mode and credentials of the saved `bulko` DSN. It connects, upgrades to TLS when needed and authenticates, without sending any email. Exit code 0 means success. A wrong login shows `535 Authentication credentials invalid`.

To test a different destination, pass `--host`, `--port` or `--starttls`. The saved credentials are then not reused: pass `--user` and type the password at the hidden prompt.

```bash
php bin/console mautic:bulko:check-connection --user=smtp_xxxxxxxx --host=smtp.bulko.io --starttls
```

The password is never accepted as a command line argument, so it does not end up in shell history or the process list. For a non-interactive run set the environment variable `BULKO_SMTP_PASSWORD`.

## Bounces, complaints and unsubscribes (optional)

Bulko can push delivery events to a URL you choose ([webhooks](https://bulko.io/en/webhooks/), signed with HMAC-SHA256). The plugin provides the receiving endpoint:

1. In `config/local.php` set the signing secret of your Bulko webhook endpoint (HMAC-SHA256, see the Webhooks section of the [OpenAPI description](https://bulko.io/api/v1/openapi.yaml)) (or set the environment variable `BULKO_WEBHOOK_SECRET`):

   ```php
   'bulko_webhook_secret' => 'YOUR-SECRET',
   ```

2. In the Bulko dashboard under **Webhooks** add the endpoint `https://YOUR-MAUTIC/bulko/webhook` and enable the `bounced`, `complained` and `unsubscribed` events.

What it does with an event whose signature is valid (and not older than 5 minutes):

| Bulko event | Mautic |
| --- | --- |
| `bounced` with `bounce_type` hard | contact marked do not contact (Bounced) |
| `complained` | contact marked do not contact (Unsubscribed) |
| `unsubscribed` | contact marked do not contact (Unsubscribed) |
| soft or other bounces, `delivered`, `replied`, `resubscribed` | ignored, answered with 204 |

Requests with a missing or wrong signature get 401, and 503 is returned while no secret is configured. Only addresses that exist as Mautic contacts are changed. The `bulko+smtp` transport works without this endpoint.

Note: the webhook controller depends on Mautic's own `TransportCallback` and `CoreParametersHelper` services. The unit tests cover the signature check and the event mapping; the wiring inside a running Mautic is not covered by them.

## DSN reference

| DSN | Connects to |
| --- | --- |
| `bulko+smtps://USER:PASS@default` | smtp.bulko.io:465, implicit TLS |
| `bulko://USER:PASS@default` | same as `bulko+smtps` |
| `bulko+smtp://USER:PASS@default` | smtp.bulko.io:587, STARTTLS required |
| `bulko+smtp://USER:PASS@default:2525` | smtp.bulko.io:2525, STARTTLS required |

A host other than `default` is used as given.

## Development

```bash
composer install
vendor/bin/phpunit
```

The unit tests run against the Symfony Mailer and Console components only (one test starts a local SMTP stub that offers no STARTTLS). CI runs them on PHP 8.1 to 8.4 with Symfony 5.4, 6.4 and 7.4.

## License

GPL-3.0-or-later. Bulko is a service of BuildTM LLC. This plugin is not affiliated with the Mautic project.
