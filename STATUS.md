---
name: wsc-sulu-form-altcha-bundle-status
description: "Bundle und Widget-Optionen in main, Submit-Rate-Limit auf feature/submit-rate-limit fertig zum Commit"
updated: 2026-12-01
---

## Aktueller Stand — 2026-12-01

**Aktives Issue:** noch keines
**Nächster Schritt:** Submit-Rate-Limit committen (nach OK), dann `feature/ci-setup`: erst `composer install` im Bundle allein im DDEV ausprobieren, dann Forgejo-Workflow (PHP 8.2, 8.3, 8.4; Runner-Labels `ubuntu-latest` und `docker`), GitHub-Release-Workflow, Dependabot
**Blocker / Offene Fragen:**
- Forgejo-CI, GitHub-Mirror, GitHub-Release-Workflow und Dependabot fehlen bzw. sind nicht geprüft
- CI soll zusätzlich PHP 8.2 prüfen (Vorschlag, noch nicht bestätigt); bisher nur unter PHP 8.4 getestet, ebenso nur mit Symfony 7.4
- `composer install` im Bundle allein ist noch nicht ausprobiert (bisher Autoloader der Testumgebung)
**Stolperfallen:**
- Ohne das Form-Theme wird das Feld wie ein Hidden-Feld gerendert, jede Einsendung wird abgelehnt
- Der `TestKernel` braucht ein Projektverzeichnis außerhalb des Bundles, sonst entsteht `config/reference.php` im Repo
- SuluFormBundle rendert nur Felder mit Übersetzung in der aktuellen Sprache, sonst gibt es dort kein Captcha
- Titel-Provider für Seiten heißt in Sulu 3 `pages`, der Form-Builder-Service `sulu_form.builder`
- Die `.env` des Skeletons enthält nur eine Platzhalter-Datenbankverbindung. In der Testumgebung kommen `DATABASE_URL` und `ALTCHA_HMAC_KEY` aus `.ddev/config.altcha.yaml`.

## Offene Themen

### Offene Abnahme

Live bestätigt: Absenden mit echtem Widget, Replay derselben Lösung wird abgelehnt (422, Cache-Eintrag vorhanden), Widget-Optionen im Browser (Logo und Footer ausgeblendet).
Noch offen: Formular-Builder in der Admin-Oberfläche ansehen (bisher nur über die Admin-API geprüft), Caching mit einer echten Sulu-Seite samt HTTP-Cache, `widget.auto: onsubmit` mit echter Lösung.

**Warum:** Die KI darf CAPTCHAs im Browser nicht lösen.
**Anwenden:** Erst danach die Definition of Done aus `Projekt.md` komplett als erfüllt ansehen.

### Testumgebung

DDEV-Projekt `~/Entwicklungsumgebung/ddev/wsc-sulu-form-altcha-bundle` (PHP 8.4, MariaDB 11.8, Node 24) mit Sulu 3.0.11 und SuluFormBundle 3.0.1.
Quellcode per `.ddev/docker-compose.altcha.yaml` eingebunden, Bundle als Composer-Path-Repository installiert.
Testformular mit ID 1, Testseite `/altcha-test/1` (`AltchaTestController` nur in der Testumgebung). Mailversand ist dort abgeschaltet (`null://null`).
Tests, PHPStan und CS-Fixer laufen mit den Werkzeugen des Sulu-Projekts.

**Warum:** Eigene Umgebung je Bundle, keine zusätzlichen Pakete nötig.
**Anwenden:** Quellcode nur unter `Forgejo/` ändern.

### Entscheidungen

- Es gilt `Projekt.md`: Paket `wsc/sulu-form-altcha-bundle`, Namespace `WSC\SuluFormAltchaBundle`, PHP ab 8.2
- In `src/` liegt nur PHP; `config/`, `templates/`, `translations/`, `public/`, `tests/` im Root
- Alle Frontend-Dateien liegen fest im Bundle, zur Laufzeit wird nichts von CDN oder Cloud geholt. Falls das je nötig wird: lokal ausliefern und cachen, die Stundenzahl vorher mit Christian klären
- Submit-Rate-Limit: Standard aus (`enabled: false`), 2 Versuche pro Minute, Zähler pro Formular-Feld und IP im `replay_cache_pool`. Pro Formular im Admin überschreibbar (Werte liegen in `options` der Feldübersetzung, also pro Sprache); 0 = aus. Grenzen stehen in der Zähler-ID, eine Änderung im Admin startet einen neuen Zähler
- Widget-Optionen: `hideLogo`/`hideFooter` gehen beim Widget 3.6.0 nur über das Attribut `configuration` (JSON), `auto` ist ein eigenes Attribut. Standard `auto: off` wie beim Widget, damit sich nichts ändert (Frosh nutzt `onsubmit`)
- Widget 3.6.0 statt 3.7.0, weil 3.7.0 noch keine zwei Wochen alt war
- Replay-Schutz zusätzlich mit `symfony/lock` (PSR-6 ist nicht atomar), Vorbild Frosh-Plugin
- Widget-Feldname ist der echte Symfony-Feldname statt `altcha` wie in `Projekt.md`
- Admin-XML ohne XInclude und ohne „Pflichtfeld“-Schalter (Begründung in `README.md`)

**Warum:** siehe Punkte.
**Anwenden:** Bei Änderungen beibehalten oder bewusst neu entscheiden.

### Git und CI

Ein Commit mit den Grunddateien auf `main`, noch nichts gepusht. Die Arbeit auf `feature/bundle-skeleton` ist nicht committet.

**Warum:** Commits und Pushes nur auf Aufforderung.
**Anwenden:** Setup-Check-Punkte einzeln abfragen.

## Streng beachten (prüft kein Test)

- Widget-JS, Worker und Sprachdateien nur lokal ausliefern, kein CDN; bei jedem Widget-Update auf externe URLs prüfen
- Neue Widget- oder Bibliotheksversionen erst an den Quellen prüfen (Anleitung in `README.md`)
