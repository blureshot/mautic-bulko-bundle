# Bulko SMTP for Mautic

[![CI](https://github.com/blureshot/mautic-bulko-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/blureshot/mautic-bulko-bundle/actions/workflows/ci.yml)

Mautic plugin that adds the [Bulko SMTP relay](https://bulko.io/en/smtp-relay/mautic/?utm_source=mautic&utm_medium=marketplace&utm_campaign=mautic_bulko_bundle) as a mailer transport. It registers the DSN scheme `bulko+smtp`, so you set one short DSN in Mautic and the host, port and STARTTLS are filled in for you.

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
| Scheme | `bulko+smtp` |
| Host | `default` (means `smtp.bulko.io`) |
| Port | `587` (STARTTLS), or `2525` (STARTTLS). Use scheme `bulko+smtps` with port `465` for implicit TLS |
| User | your Bulko SMTP username (`smtp_xxxxxxxx`) |
| Password | your Bulko SMTP password |
| Path / Options | leave empty |

3. Set **Name to send mail as** and **Email address to send mail from** (an address on a domain you control), save, and press the test button.

In `config/local.php` the same setting is:

```php
'mailer_dsn' => 'bulko+smtp://smtp_xxxxxxxx:URL-ENCODED-PASSWORD@default',
```

Special characters in the password must be URL-encoded when you edit the file by hand (`@` is `%40`, `/` is `%2F`).

Plain `smtp://USER:PASS@smtp.bulko.io:587` keeps working too; the plugin is a convenience, not a requirement. Setup guide: <https://bulko.io/en/smtp-relay/mautic/?utm_source=mautic&utm_medium=marketplace&utm_campaign=mautic_bulko_bundle>

## Check the connection from the console

```bash
php bin/console mautic:bulko:check-connection --user=smtp_xxxxxxxx --password='...'
```

It connects to smtp.bulko.io, upgrades with STARTTLS and authenticates, without sending any email. Without options it reads the credentials from the configured `bulko+smtp` DSN. Exit code 0 means success. A wrong login shows `535 Authentication credentials invalid`.

## DSN reference

| DSN | Connects to |
| --- | --- |
| `bulko+smtp://USER:PASS@default` | smtp.bulko.io:587, STARTTLS |
| `bulko+smtp://USER:PASS@default:2525` | smtp.bulko.io:2525, STARTTLS |
| `bulko+smtps://USER:PASS@default` | smtp.bulko.io:465, implicit TLS |
| `bulko://USER:PASS@default` | same as `bulko+smtp` |

A host other than `default` is used as given.

## Development

```bash
composer install
vendor/bin/phpunit
```

The unit tests run against the Symfony Mailer components only. CI runs them on PHP 8.1 to 8.4 with Symfony 5.4, 6.4 and 7.4.

## License

GPL-3.0-or-later. Bulko is a service of BuildTM LLC. This plugin is not affiliated with the Mautic project.
