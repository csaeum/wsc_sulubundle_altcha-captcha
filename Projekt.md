# Projekt: WSC Sulu Form Altcha Bundle

Eigenes Symfony-Bundle, das das **SuluFormBundle** um ein **Altcha-Captcha-Feld** erweitert (selbst gehostet, DSGVO-freundlich, keine Cookies, keine Drittanbieter).

- Composer-Paket: `wsc/sulu-form-altcha-bundle`
- Namespace: `WSC\SuluFormAltchaBundle`
- Lizenz: gemäß meiner Standard-Lizenz für eigene Plugins
- Entwicklung: DDEV, PHPStorm, Git auf eigenem GitLab/Forgejo

## Ziel

Im Sulu-Formular-Builder (Admin) gibt es einen zusätzlichen Feldtyp **"Altcha"**. Redakteure fügen ihn pro Formular hinzu. Im Frontend zeigt das Formular das Altcha-Widget, beim Absenden wird die Lösung serverseitig geprüft. Ungültige, abgelaufene oder bereits verwendete Lösungen werden abgelehnt.

## Vorbild und Quellen

- Shopware-Plugin als Vorbild für Challenge-Controller und Verifikation: https://github.com/FriendsOfShopware/FroshAltchaCaptcha
- Sulu-Vorbild für einen eigenen Feldtyp: `robole/sulu-form-captcha-bundle` (nur als Vorlage lesen, NICHT als Abhängigkeit, da nur Symfony 6/7)
- Turnstile-Tutorial von Pixel Open (Feldtyp im SuluFormBundle)
- SuluFormBundle: https://github.com/sulu/SuluFormBundle (Branch 3.0)
- Altcha PHP-Bibliothek: `altcha-org/altcha` (mind. `^2.0.3`, besser `^2.4`)
- Altcha Widget: npm-Paket `altcha` (Widget v3, Attribut heißt `challenge`)

## Technische Vorgaben

- Sulu 3.x, SuluFormBundle 3.x, PHP >= 8.2, Symfony `^7.4 || ^8.0`
- Composer: `altcha-org/altcha: ^2.0.3` (Versionen 2.0.0 bis 2.0.2 haben eine Sicherheitslücke, CVE-2026-71481, Signaturprüfung wird übersprungen)
- Widget-JS, Worker und Sprachdateien **lokal ausliefern**, kein CDN (DSGVO)
- Widget-Sprache aus der Sulu-Locale setzen (`language`), passende i18n-Dateien laden

## Architektur

```
src/
  WSCSuluFormAltchaBundle.php
  DependencyInjection/
    Configuration.php            # hmac_key, algorithm, cost, expires, replay_cache_pool
    WSCSuluFormAltchaExtension.php
  Controller/
    ChallengeController.php      # GET /altcha/challenge -> JSON
  Dynamic/
    AltchaFieldType.php          # implements FormFieldTypeInterface
  Form/Type/
    AltchaType.php               # HiddenType-basiert, mapped=false
  Validator/
    AltchaValid.php              # Constraint
    AltchaValidValidator.php     # verifySolution + Ablauf + Replay-Schutz
  Service/
    AltchaService.php            # einzige Klasse, die mit altcha-org/altcha spricht
config/
  services.php
  routes.php
templates/
  form/altcha_theme.html.twig    # Block altcha_widget
Resources/
  config/form-fields/field_altcha.xml   # Admin-UI-Feldtyp
translations/
  admin.de.json, admin.en.json
assets/ (oder public/)
  altcha Widget lokal
tests/
README.md
```

## Funktionale Anforderungen

1. **Challenge-Endpoint** `GET /altcha/challenge`
   - Öffentlich zugänglich (kein Login)
   - Erzeugt bei jedem Aufruf eine frische, per HMAC signierte Challenge
   - Header: `Cache-Control: no-store, private`, zusätzlich `Surrogate-Control: no-store`
   - Rate-Limiter (Symfony RateLimiter) auf der Route
   - Wichtig: Die Challenge wird vom Widget per XHR geholt und **nie ins HTML gerendert**, damit Sulu-Seiten weiter voll gecacht (HttpCache/Varnish) werden können
2. **Feldtyp** `AltchaFieldType`
   - Implementiert `Sulu\Bundle\FormBundle\Dynamic\FormFieldTypeInterface`
   - Service-Tag `sulu_form.dynamic.type` mit `alias: altcha`
   - `FormFieldTypeConfiguration` mit XML für die Admin-UI (XInclude von `header.xml` aus dem SuluFormBundle), Typ `special`
   - Übersetzungen in `admin.de.json` und `admin.en.json`
3. **Validierung**
   - `verifySolution` der Altcha-Bibliothek
   - Ablaufprüfung
   - **Replay-Schutz**: jede Lösung darf nur einmal verwendet werden (Symfony-Cache-Pool, TTL >= Ablaufzeit der Challenge, Key = Signatur oder Challenge-ID; Pool muss für alle PHP-Worker geteilt sein)
   - Fehlende Signatur = ungültig (Regressionstest für CVE-2026-71481)
4. **Frontend**
   - Twig-Theme erweitert `@SuluForm/themes/basic.html.twig`, Block `altcha_widget`
   - Rendert `<altcha-widget challenge="{{ path('wsc_altcha_challenge') }}" name="altcha" language="{{ app.request.locale }}">`
5. **Konfiguration** (`config/packages/wsc_sulu_form_altcha.yaml`)
   - `hmac_key` aus Umgebungsvariable (`%env(ALTCHA_HMAC_KEY)%`)
   - `algorithm`, `cost`, `expires`, `replay_cache_pool`
6. **Kombination mit weiteren Schutzmaßnahmen**
   - Funktioniert zusammen mit dem Sulu-Honeypot (`sulu_form.honeypot`)
   - CSRF ist in Sulu standardmäßig aus (`csrf_protection: false`), das Bundle setzt nichts voraus

## Wichtig: Vor dem Coden prüfen (nicht raten)

- Aktuelle Signatur von `FormFieldTypeInterface` im Ordner `vendor/sulu/form-bundle/Dynamic/` lesen. Die Signaturen (`getConfiguration`, `build`, `getDefaultValue`) stammen aus der 2.x-Doku. In 3.0 wurden Service-Definitionen von XML auf PHP umgestellt.
- Mit `bin/adminconsole debug:container --tag=sulu_form.dynamic.type` prüfen, ob der Feldtyp registriert ist.
- Die Quellen von `robole/sulu-form-captcha-bundle` und des Frosh-Plugins ansehen, bevor eigene Lösungen gebaut werden.
- Altcha-Widget-Attribute (v3) und das Format der Challenge-Antwort gegen die offizielle Doku von altcha.org prüfen.

## Arbeitsweise (Vibe-Coding-Ablauf)

Bitte **Schritt für Schritt** arbeiten, nach jedem Schritt kurz berichten und auf mein OK warten:

1. Bundle-Skeleton (composer.json, Bundle-Klasse, Extension, Configuration)
2. `AltchaService` + Challenge-Controller (inkl. Header, Rate-Limiter)
3. Validator mit Replay-Schutz **zuerst als Tests** (gültig, ungültig, abgelaufen, fehlende Signatur, Replay)
4. Symfony-FormType und Sulu-Feldtyp inkl. Admin-XML und Übersetzungen
5. Twig-Theme und lokale Assets
6. Functional-Tests (Challenge-Route-Header, Submit mit gültigem/ungültigem Payload)
7. README (Installation, Konfiguration, Theme-Einbindung, Caching-Hinweise)

## Definition of Done

- Feldtyp "Altcha" erscheint im Sulu-Formular-Builder und lässt sich speichern
- Formular im Frontend sendet nur mit gelöstem Captcha ab
- Zweites Absenden mit derselben Lösung wird abgelehnt
- Challenge-Route liefert `no-store`; Sulu-Seite bleibt gecacht
- Tests grün, PHPStan und Coding-Standard ohne Fehler
- Läuft in meinem Test-Sulu-Projekt unter DDEV

## Bekannte Grenzen

Proof-of-Work verteuert Massen-Spam nur, ein geduldiger Bot löst die Aufgabe trotzdem. Deshalb Altcha immer mit Honeypot und Rate-Limiting kombinieren.