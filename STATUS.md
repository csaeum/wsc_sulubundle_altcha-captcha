---
name: wsc-sulu-form-altcha-bundle-status
description: "Bundle fertig und in main, CI auf Forgejo und GitHub läuft, Release v2026-12-2 grün; offen sind PHP-Mindestversion, Sichtbarkeit des GitHub-Repos und zwei Live-Tests"
updated: 2026-12-02
---

## Aktueller Stand — 2026-12-02

**Aktives Issue:** noch keines
**Nächster Schritt:** Entscheidungen klären (Mindest-PHP 8.3 ja/nein, GitHub-Repo öffentlich lassen oder auf privat zurückstellen), danach die zwei Live-Tests mit Christian (Caching mit echter Sulu-Seite, `widget.auto: onsubmit`)
**Blocker / Offene Fragen:**
- Mindest-PHP: `composer.json` und `Projekt.md` sagen `>= 8.2`, Sicherheitsunterstützung für 8.2 endet am 31.12.2026. Entscheidung offen; bei einer Änderung `composer.json`, README, beide Workflows (Matrix) und `Projekt.md` anpassen
- Das GitHub-Repo ist öffentlich, obwohl es privat angelegt wurde (Regel: erst bei Veröffentlichung öffentlich). Ob das Absicht ist, ist offen
- Live-Tests brauchen Christian, weil die KI keine CAPTCHAs lösen darf
**Stolperfallen:**
- Ohne das Form-Theme wird das Feld wie ein Hidden-Feld gerendert, jede Einsendung wird abgelehnt
- Der `TestKernel` braucht ein Projektverzeichnis außerhalb des Bundles, sonst entsteht `config/reference.php` im Repo
- SuluFormBundle rendert nur Felder mit Übersetzung in der aktuellen Sprache, sonst gibt es dort kein Captcha
- Titel-Provider für Seiten heißt in Sulu 3 `pages`, der Form-Builder-Service `sulu_form.builder`
- Die `.env` des Skeletons enthält nur eine Platzhalter-Datenbankverbindung. In der Testumgebung kommen `DATABASE_URL` und `ALTCHA_HMAC_KEY` aus `.ddev/config.altcha.yaml`
- Symfony 7.4 (PHP 8.2/8.3) und Symfony 8 (PHP 8.4/8.5) verhalten sich bei PHPStan unterschiedlich (`AbstractType` nur in 7.4 generisch, Rückgabetyp von `FormErrorIterator`); beide Fälle sind mit gezielten Ausnahmen abgedeckt, neue Tests immer mit beiden Linien prüfen
- In Container-Jobs von GitHub gehört der Workspace einem anderen User als `root`; ohne `git config --global --add safe.directory` bricht der Checkout mit "dubious ownership" ab

## Offene Themen

### Offene Abnahme

Live bestätigt: Absenden mit echtem Widget, Replay derselben Lösung wird abgelehnt (422, Cache-Eintrag vorhanden), Widget-Optionen im Browser (Logo und Footer ausgeblendet), Formular-Builder im Admin mit Feldtyp und Rate-Limit-Feldern, Submit-Rate-Limit (2 Versuche, danach Fehlermeldung; Wert 0 schaltet es für das Formular ab).
Noch offen: Caching mit einer echten Sulu-Seite samt HTTP-Cache, `widget.auto: onsubmit` mit echter Lösung.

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
- CI: Matrix PHP 8.2 bis 8.5 (damit beide Symfony-Linien 7.4 und 8 geprüft werden); der GitHub-Release-Workflow ohne CodeQL, weil CodeQL kein PHP unterstützt und das Widget unveränderter Fremdcode ist
- Dependabot nur für Composer, `versioning-strategy: widen` (Bibliothek mit Versionsbereichen), 14 Tage Wartezeit; die Pull Requests auf GitHub sind nur Hinweise, weil der Push-Mirror ihre Branches löscht, umgesetzt wird auf Forgejo. Dependabot alerts sind aktiv

**Warum:** siehe Punkte.
**Anwenden:** Bei Änderungen beibehalten oder bewusst neu entscheiden.

### Git und CI

`main` steht auf Forgejo und GitHub auf demselben Stand (Push-Mirror; auf GitHub waren bisher nur `main` und Tags zu sehen). Forgejo-Workflow (Lint, PHPStan Level 8, PHPUnit auf PHP 8.2 bis 8.5; Gitleaks, Trivy, Semgrep) ist grün, die Gegenprobe mit einem erfundenen Token war rot wie erwartet. Der GitHub-Release-Workflow läuft nur bei Tags `vJJJJ-MM-X`.
Releases: `v2026-12-1` (Release-Lauf rot wegen des Checkout-Fehlers, bleibt bestehen), `v2026-12-2` (alles grün).

**Warum:** Tags werden nie verschoben oder gelöscht, eine Korrektur bekommt die nächste Nummer.
**Anwenden:** Tags nur auf ausdrückliche Aufforderung setzen, Christian pusht sie. Trivy scannt aktuell nichts (keine Lockdatei, keine Dockerfiles), der Schritt bleibt trotzdem drin.

## Streng beachten (prüft kein Test)

- Widget-JS, Worker und Sprachdateien nur lokal ausliefern, kein CDN; bei jedem Widget-Update auf externe URLs prüfen
- Neue Widget- oder Bibliotheksversionen erst an den Quellen prüfen (Anleitung in `README.md`)
- Änderungen an `.github/workflows/release.yml` lassen sich erst mit einem neuen Tag auf GitHub prüfen; vorher den Schritt lokal im Container nachstellen
- Branches nach dem Merge lokal und auf dem Server löschen; auf GitHub nachsehen, ob der Mirror einen Branch doch angelegt hat
