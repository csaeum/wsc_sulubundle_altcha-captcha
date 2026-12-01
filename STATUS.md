---
name: wsc-sulu-form-altcha-bundle-status
description: "Testumgebung mit Sulu und FormBundle steht, Bundle-Code noch nicht begonnen, noch kein Commit"
updated: 2026-12-01
---

## Aktueller Stand — 2026-12-01

**Aktives Issue:** noch keines
**Nächster Schritt:** Schritt 1 aus `Projekt.md` (Bundle-Skeleton), nur nach Bestätigung
**Blocker / Offene Fragen:**
- Verzeichnisstruktur: Der Baum in `Projekt.md` ist bei `config/`, `Resources/`, `templates/` und `translations/` nicht eindeutig
**Stolperfallen:** Die `.env` des Skeletons enthält nur eine Platzhalter-Datenbankverbindung. In der Testumgebung kommt `DATABASE_URL` aus `.ddev/config.altcha.yaml`.

## Offene Themen

### Testumgebung

DDEV-Projekt `~/Entwicklungsumgebung/ddev/wsc-sulu-form-altcha-bundle` (PHP 8.4, MariaDB 11.8, Node 24).
Installiert: Sulu 3.0.11, SuluFormBundle 3.0.1, Testdatenbank per `sulu:build dev`.
Der Quellcode ist per `.ddev/docker-compose.altcha.yaml` unter `packages/wsc-sulu-form-altcha-bundle` eingebunden.

**Warum:** Eigene Umgebung je Bundle, benannt nach dem Composer-Paket.
**Anwenden:** Quellcode nur unter `Forgejo/` ändern. Bundle später als Composer-Path-Repository einbinden.

### Benennung und PHP-Version

Es gilt `Projekt.md`: Paket `wsc/sulu-form-altcha-bundle`, Namespace `WSC\SuluFormAltchaBundle`, PHP ab 8.2.

**Warum:** Projektspezifische Vorgabe, weicht vom allgemeinen Schema in den Sulu-Regeln ab.
**Anwenden:** Entwicklung unter PHP 8.4, die CI soll zusätzlich 8.2 prüfen (Vorschlag, noch nicht bestätigt).

### Git und CI

Noch kein Commit. Push-Mirror, CI-Workflows und Dependabot sind noch nicht geprüft.

**Warum:** Setup-Check gehört vor den ersten Commit.
**Anwenden:** Punkte einzeln abfragen.

## Streng beachten (prüft kein Test)

- Widget-JS, Worker und Sprachdateien nur lokal ausliefern, kein CDN
- Die Challenge nie ins HTML rendern (Sulu-Seiten bleiben cachebar)
- Angaben zu `altcha-org/altcha`, CVE und Widget-Attributen vor der Nutzung an den Quellen prüfen
