## 2027-01-02 – SweetChaos Stats: GSC-Abilities

- Neue Administrator-Ability `sweetchaos-stats/get-gsc-report` für aggregierte Landingpage- und Suchanfragenberichte mit Klicks, Impressionen, CTR und impressionsgewichteter Position.
- Neue Administrator-Ability `sweetchaos-stats/sync-gsc` zum Auslösen eines begrenzten Imports finalisierter GSC-Daten (maximal 90 Tage).
- Parallele Synchronisierungen werden über eine Datenbanksperre verhindert; Status-Ability listet die neuen Schnittstellen.
- Offline-Regressionstests für Berechtigungen, Eingabegrenzen, Aggregation, Synchronisierung und Lock-Verhalten ergänzt.
- Feature-Branch; noch nicht auf develop oder main veröffentlicht. Kein Live-WordPress-Zugriff durch die neuen Abilities bis zur Installation dieses Builds.

## 2027-01-02 – SweetChaos Stats 1.0.5: Stable-Vorbereitung

- Google-Search-Console-OAuth und Synchronisierung für Landingpages und Suchanfragen integriert; Daten bleiben getrennt von WordPress-Aufrufstatistiken.
- Live-Test auf SweetChaos erfolgreich: OAuth-Verbindung, Property-Auswahl, manuelle Synchronisierung mit 49 Datenzeilen und Dashboard-Anzeige.
- Paketpfad und Release-ID auf `sweetchaos-stats` umgestellt; historische `wander-dude-stats-v*`-Tags bleiben für die Versionshistorie berücksichtigt.
- Legacy-Plugin-Quellordner entfernt; Updater-Kompatibilität für bisherige technische Plugin-Dateien wird durch SweetChaos Updater 1.0.7 bereitgestellt.
- Stable-Paket und SHA-256 werden nach erfolgreicher CI durch den Main-Release-Workflow erzeugt.

## 2026-12-31 – Updater 1.0.5: unabhängige Dev-/Stable-Kanäle (Bootstrap)

- SweetChaos Updater erhält pro Plugin eine gespeicherte Kanalwahl; Stable bleibt Standard.
- Stable-Releases und Dev-Prereleases werden getrennt ausgewertet.
- Dev-Pakete werden ausschließlich nach erfolgreichem CI-Check aus `develop/sweetch` gebaut und mit SHA-256 veröffentlicht.
- Der Rückwechsel eines Plugins auf Stable erlaubt den gezielten Rollback einer Dev-Version.
- SEO und Stats werden nicht geändert und erhalten keine neuen Stable-Releases.
- Live-WordPress-Test steht nach dem Bootstrap-Update noch aus.

# Änderungsverlauf

## 2026-12-30 – SweetChaos Updater 1.0.2 (Entwicklung auf develop/sweetch)

- Updatequelle auf MartinaEchtenbruck/WordPress-Plugins umgestellt.
- Anzeigename in SweetChaos Updater geändert und Version auf 1.0.2 erhöht; technischer Plugin-Pfad bleibt aus Kompatibilitätsgründen unverändert.
- Selbstaktualisierung als drittes verwaltetes Plugin aufgenommen.
- Token bleibt bei der Deaktivierung während eines WordPress-Pluginupdates erhalten; explizites Entfernen bleibt über die Einstellungsseite möglich.
- Domainbindung an wanderdu.de entfernt; weiterhin nur Einzelinstallationen mit HTTPS.
- Paketgenerator, Plugin-Anleitungen und Repository-Übersicht auf das Zielrepository umgestellt.
- Paketregressionstest um die Updater-Selbstaktualisierung und Repository-Links ergänzt.
- Noch nicht veröffentlicht. Die Änderungen müssen auf WordPress-Testinstallation und im GitHub-Actions-Lauf geprüft werden.

## 2026-12-29 – Wander Dude Updater 1.0.0

Separater Release für die einmalige Einrichtung privater Updates auf wanderdu.de. WordPress lädt stabile SEO- und Stats-Releases aus dem privaten GitHub-Repository und prüft die SHA-256-Datei. Keine Veröffentlichung auf WordPress.org. Live-Einrichtung und Test mit dem persönlichen Lesetoken stehen aus.

## 2026-12-29 – Automatische Plugin-Releases

GitHub Actions prüft beide Plugins und veröffentlicht pro geändertem Plugin eine versionierte ZIP, SHA-256 und Release-Hinweise. Startversion 1.0.2. Alte Downloads bleiben im Archiv.

## 2026-12-29 – Migration

Wander Dude SEO und Wander Dude Stats unverändert aus [wanderdude](https://github.com/mfriese/wanderdude/tree/7bee135c970fcc635738e474b0829c665306e8b7/plugins) übernommen. Der verlinkte Stand enthält die bisherige Historie. Aktuelle Version jeweils 1.0.1, zusätzlich sind die Pakete 1.0.0 archiviert. Keine Änderung an der WordPress-Installation.
