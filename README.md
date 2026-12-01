# WSC Sulu Form Altcha Bundle

Adds the field type **Altcha** to the [SuluFormBundle](https://github.com/sulu/SuluFormBundle):
a self-hosted proof-of-work captcha based on [ALTCHA](https://altcha.org).

- No third-party requests: widget, worker and translations are shipped with the bundle
- The bundle sets no cookies
- Every solution is verified on the server, expires and can be used only once
- Pages containing the form stay cacheable: the challenge is never rendered into the HTML

## Requirements

- PHP 8.2 or newer
- Sulu 3.x with SuluFormBundle 3.x
- Symfony 7.4 or 8.x
- A secure context in the browser (HTTPS or localhost), as the widget needs the Web Crypto API

## Installation

### 1. Install the package

```bash
composer require wsc/sulu-form-altcha-bundle
```

The package is not published on Packagist yet. Add its Git repository (or a local path) to the
`repositories` section of your project first.

### 2. Register the bundle

Symfony Flex does this automatically. Otherwise add to `config/bundles.php`:

```php
WSC\SuluFormAltchaBundle\WSCSuluFormAltchaBundle::class => ['all' => true],
```

### 3. Configure it

`config/packages/wsc_sulu_form_altcha.yaml`:

```yaml
wsc_sulu_form_altcha:
    hmac_key: '%env(ALTCHA_HMAC_KEY)%'
```

Set `ALTCHA_HMAC_KEY` to a long random secret, for example the output of `openssl rand -hex 32`.
Use a different key per environment and never commit it.

### 4. Import the route

`config/routes/wsc_sulu_form_altcha.yaml`:

```yaml
wsc_sulu_form_altcha:
    resource: '@WSCSuluFormAltchaBundle/config/routes.php'
```

The route `GET /altcha/challenge` must be reachable by the website without login.

### 5. Install the assets

```bash
bin/console assets:install public
```

### 6. Use the form theme (required)

In the template that renders your form:

```twig
{% form_theme form '@WSCSuluFormAltcha/form/altcha_theme.html.twig' %}
{{ form(form) }}
```

The theme extends `@SuluForm/themes/basic.html.twig`. **Without it the field is rendered like a
hidden field: there is no widget and every submission is rejected.**

If you have your own theme, either let it extend the Altcha theme, or copy the blocks `altcha_row`
and `altcha_widget` into it.

### 7. Add the field

In the Sulu admin, open a form and add a field of the type **Altcha (spam protection)**.
Do this for every language of the form: SuluFormBundle only renders fields that have a translation
for the current locale, so a language without the field has no captcha.

There is no "required" setting, the captcha is always required. Its value is neither stored nor
sent by e-mail.

## Configuration reference

| Option              | Default          | Description                                                   |
|---------------------|------------------|---------------------------------------------------------------|
| `hmac_key`          | none (required)  | Secret that signs the challenges. Must not be empty.          |
| `algorithm`         | `PBKDF2/SHA-256` | Also `PBKDF2/SHA-384` and `PBKDF2/SHA-512`.                   |
| `cost`              | `5000`           | PBKDF2 iterations per attempt. Higher values cost more time.  |
| `expires`           | `600`            | Lifetime of a challenge in seconds.                           |
| `replay_cache_pool` | `cache.app`      | Service ID of the PSR-6 pool that remembers used solutions.   |
| `submit_rate_limit.enabled` | `false`   | Limits form submissions per client IP (see below).            |
| `submit_rate_limit.limit` | `2`          | Submit attempts per interval.                                 |
| `submit_rate_limit.interval_minutes` | `1` | Length of the interval in minutes.                       |
| `widget.auto`       | `off`            | When solving starts: `off` (click), `onload`, `onfocus`, `onsubmit`. |
| `widget.hide_logo`  | `false`          | Hides the ALTCHA logo.                                        |
| `widget.hide_footer`| `false`          | Hides the footer with the link to altcha.org.                 |

The browser needs between 500 and 1500 attempts per challenge, each with `cost` iterations.
Argon2id and Scrypt are not supported.

Widget options are set under `widget`:

```yaml
wsc_sulu_form_altcha:
    hmac_key: '%env(ALTCHA_HMAC_KEY)%'
    widget:
        auto: onsubmit
        hide_logo: true
        hide_footer: true
```

With `onsubmit` the widget solves the challenge when the visitor sends the form, so no click on the
checkbox is needed. Hiding logo and footer is allowed by the MIT license; the licence text stays in
`public/altcha-<version>/LICENSE.txt`.

The server rejects expired solutions. The widget reads the expiry from the challenge and has its own
"expired" message, so choose `expires` long enough for visitors to fill in your form.

## Rate limiting

The challenge route allows 30 requests per minute and client IP (sliding window). To change it:

```yaml
framework:
    rate_limiter:
        wsc_altcha_challenge:
            policy: sliding_window
            limit: 60
            interval: '1 minute'
```

Behind a reverse proxy or CDN, configure
[trusted proxies](https://symfony.com/doc/current/deployment/proxies.html). Otherwise all visitors
share one limit.

## Limit form submissions

The challenge limit above only protects your server. To limit how often a visitor can **submit** a
form, activate the submit limit:

```yaml
wsc_sulu_form_altcha:
    hmac_key: '%env(ALTCHA_HMAC_KEY)%'
    submit_rate_limit:
        enabled: true
        limit: 2
        interval_minutes: 1
```

- Counted per form and client IP, with a sliding window. Every attempt counts, also failed ones.
  An attempt over the limit shows an error at the field and stores nothing. It does not use up the solution.
- In the admin, every Altcha field has **Max. attempts** and **Interval (minutes)**. Empty means the
  default of the configuration, `0` switches the limit off for this form. A value in the admin also
  works if `enabled` is `false`. The values belong to the language of the field.
- The counters live in the `replay_cache_pool`: clearing the pool resets them, and with several servers
  the pool must be shared (see below).
- Visitors behind one shared IP (for example a company network) share one counter. A visitor who
  mistyped something may have to wait up to one interval.
- Behind a proxy, configure trusted proxies, as for the challenge limit.

## Replay protection

A solution is remembered until its challenge expires. A lock prevents two parallel requests from
using the same solution.

- The cache pool must be shared by all PHP workers. Do not use an array or per-process APCu pool.
- **With more than one server**, both the cache pool and the lock store (`framework.lock`) must be
  shared, for example with Redis. The default file based stores only work on a single server.
- Clearing the pool forgets used solutions: those that have not expired yet could be sent again.
  `cache.app` is cleared by some deployment scripts.

A solution is consumed even if another field of the form is invalid. The widget then simply has to
be solved again.

## HTTP cache and Varnish

- The widget requests the challenge from the browser, so the HTML of the page contains none.
- The route responds with `Cache-Control: no-store, private` and `Surrogate-Control: no-store`.
  Make sure your Varnish or CDN rules do not override this for `/altcha/challenge`.
- The files under `bundles/wscsuluformaltcha/altcha-<version>/` can be cached for a long time: a new
  widget version gets a new directory. The directory contains one file of this bundle,
  `wsc-altcha.js`; if a bundle update changes only this file, the directory name stays the same,
  so do not mark it as `immutable`.

## Combine with other protection

Proof of work only makes mass spam more expensive. A patient bot can still solve it. Always combine
it with rate limiting of form submissions and the honeypot of SuluFormBundle:

```yaml
sulu_form:
    honeypot:
        field: contact_mail
```

Hide the honeypot in your CSS (class `honung`).

The bundle does not need CSRF protection and works with the SuluFormBundle default
(`csrf_protection: false`).

## Privacy

Widget, stylesheet, worker and translations are served by your own server. Nothing is loaded from a
CDN or cloud service at runtime. The widget shows a link to altcha.org, which is only requested when
a visitor clicks it.

The rate limiter processes the client IP address.

## Widget

Shipped version: **ALTCHA 3.6.0** (MIT license, see `public/altcha-3.6.0/LICENSE.txt`),
taken unchanged from the npm package `altcha`.

| File in this bundle  | File in the npm package                                            |
|----------------------|--------------------------------------------------------------------|
| `altcha.min.js`      | `dist/external/altcha.min.js`                                      |
| `altcha.css`         | `dist/external/altcha.css`                                         |
| `pbkdf2.worker.js`   | `dist/workers/pbkdf2.js`                                           |
| `i18n/*.js`          | `dist/i18n/*.js` without the collections (`all`, `africa`, …)      |
| `LICENSE.txt`        | `LICENSE.txt`                                                      |

To update the widget:

1. Download the new version with `npm pack altcha@<version>` and compare its checksum with
   `npm view altcha@<version> dist.integrity`.
2. Create `public/altcha-<version>/`, copy the files listed above and move `wsc-altcha.js` into it.
3. Change the path in `templates/form/altcha_theme.html.twig` and in `AltchaExtension::I18N_DIRECTORY`.
4. Search the new files for external URLs, run the tests and solve the captcha in a browser.

The widget language follows the locale of the request (`de_at` → `de`, `fr` → `fr-fr`). Unknown
languages fall back to English.

## Development

```bash
composer install
composer test
composer phpstan
composer cs-check
```

To use the autoloader of a host project instead of installing dependencies here:

```bash
WSC_AUTOLOAD=/path/to/project/vendor/autoload.php /path/to/project/vendor/bin/phpunit
```

The admin XML `config/form-fields/field_altcha.xml` contains the `width` property of SuluFormBundle
(MIT, © Sulu GmbH) instead of including `header_without_required.xml` via XInclude: the relative
path to `vendor/` depends on how the bundle is installed and breaks with symlinked path repositories.

## License

[GNU Affero General Public License v3 or later](LICENSE) ·
© Christian Säum – [Web-SEO-Consulting.eu](https://web-seo-consulting.eu)
