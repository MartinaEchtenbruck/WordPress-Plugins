# Entwicklungs- und Release-Prozess

## Verbindlicher Ablauf

Feature-Branch → Pull Request/Merge nach `develop/sweetch` → plugin-spezifischer Dev-Build und GitHub-Prerelease → Installation und manueller Test im Blog → ausdrückliche Freigabe → Pull Request/Merge nach `main` → plugin-spezifischer Stable-Release.

- Nur betroffene Plugins werden bei einem Merge nach `develop/sweetch` verarbeitet.
- Bei mehreren geänderten Plugins entstehen voneinander unabhängige Dev-Releases.
- Dev-Tags: `wander-dude-<plugin>-vX.Y.Z-dev.N`; Stable-Tags: `wander-dude-<plugin>-vX.Y.Z`.
- Dev-Releases werden als GitHub-Prereleases markiert und enthalten ZIP plus SHA-256.
- Der WordPress-Updater wählt Stable oder Dev unabhängig pro Plugin. Stable ist Standard.
- Ein Stable-Merge nach `main` veröffentlicht nur geänderte Plugins.
- Jedes Dev- und Stable-Release erhält einen unveränderlichen Git-Tag auf genau dem Commit, aus dem das ZIP gebaut wurde. Tag, Release, Quellcommit, ZIP und SHA-256 müssen zusammenpassen; Tags werden weder verschoben noch wiederverwendet.
- Der Dev-Tag identifiziert den Stand, der im Blog getestet wurde. Nicht den aktuellen Kopf von `develop/sweetch` pauschal nach `main` mergen.
- Für die Stable-Promotion einen PR-Branch auf Basis von `main` erstellen und ausschließlich die im getesteten Release enthaltenen, ausdrücklich freigegebenen Änderungen übernehmen. Enthält der Dev-Commit weitere nicht freigegebene Änderungen, diese gezielt isolieren (z. B. selektiv cherry-picken) und die resultierenden Plugin-Dateien sowie das Paketmanifest gegen das getestete Dev-ZIP vergleichen.
- Erst nach erfolgreicher Prüfung und ausdrücklicher Freigabe den Promotion-PR nach `main` mergen. Der Stable-Workflow erstellt anschließend einen eigenen Stable-Tag, ein ZIP und SHA-256.
- CI greift nicht auf die WordPress-Installation zu. Keine Stable-Freigabe ohne manuellen Test und ausdrückliche Freigabe.

## Implementierungsstand 2026-12-31

Auf `feature/plugin-dev-release-pipeline` implementiert:
- `.github/workflows/plugin-dev-releases.yml`: Push-Trigger auf `develop/sweetch`, Changed-plugin-Erkennung, getrennte Prerelease-Veröffentlichung und manueller Plugin-Selector.
- `tools/package_plugin.py`: erzeugt reproduzierbare ZIPs mit Dev-SemVer-Version und SHA-256.
- `plugins/wanderdu-updater/wanderdu-updater.php`: kanalgetrennte Release-Suche und Updateauslieferung, übernommen aus dem bereits auf `main` vorhandenen Updater-Stand.
- Regressionstest für Dev-ZIP-Erstellung.
- README und CHANGELOG aktualisiert.

## Prüfung nach Integration am 2026-12-31

PR #8 wurde nach erfolgreicher CI (Run 52974039495) per Squash-Merge nach `develop/sweetch` integriert. Der Push-Workflow `Plugin Dev Releases` (Run 52974100222) lief erfolgreich durch: Changed-plugin-Erkennung, PHP-/JS- und Paketprüfungen sowie Veröffentlichung der drei getrennten Dev-Prereleases inklusive ZIP und SHA-256 waren erfolgreich.

Veröffentlichte Dev-Releases für den Merge-Commit `67c99efa756034efa0d30edfabb3405a907a075c`:
- SEO: `wander-dude-seo-v1.0.5-dev.601`
- Stats: `wander-dude-stats-v1.0.5-dev.601`
- Updater: `wander-dude-updater-v1.0.6-dev.601`

Die GitHub-API-Routen für Release-Liste und Release-Assets wurden korrigiert und mit Regressionstests abgesichert. Noch offen ist der praktische WordPress-Test: Der Updater muss die Dev-Prereleases abrufen, ZIP und SHA-256 prüfen, ein Plugin installieren/aktualisieren und den Rückwechsel Dev → Stable korrekt behandeln. Dieser Test wurde nicht auf der Live-Seite ausgeführt.

`workflow_dispatch` wird von GitHub erst angeboten, wenn die Workflow-Datei im Default-Branch liegt. Die automatische Auslösung auf `develop/sweetch` funktioniert bereits. Die manuelle Plugin-Auswahl in Actions bleibt bis zu einer späteren Freigabe und Integration nach `main` eingeschränkt.

GitHub stellt `workflow_dispatch` erst bereit, wenn die Workflow-Datei im Default-Branch vorhanden ist. Die manuelle Auswahl wird daher erst nach einer späteren Freigabe und Integration nach `main` über die Actions-Oberfläche startbar sein. Der automatische Merge-Trigger auf `develop/sweetch` ist davon unabhängig.

Keine Änderung an der Live-WordPress-Installation. Kein Merge nach `main` und kein Stable-Release ohne ausdrückliche Freigabe.


## Review-Nachbesserungen

- Der Dev-Workflow behandelt Änderungen am gemeinsamen Paketgenerator als Änderung aller drei Plugin-Pakete. Reine Markdown- und Teständerungen innerhalb eines Plugins lösen keinen Release-Build aus.
- Die Updater-Übersicht zeigt die jeweils pro Plugin ausgewählte Stable- oder Dev-Version statt pauschal Stable-Versionen.
- Updater-Dokumentation beschreibt beide Kanäle, Dev-Prerelease-Tags und den erlaubten Rückwechsel Dev → Stable.

## Arbeitsweise: eine Änderung nach der anderen

Es wird grundsätzlich nur ein Feature bzw. eine inhaltlich zusammenhängende Änderung gleichzeitig bearbeitet. Es gibt keine parallelen Feature-Branches oder unabhängigen Pull Requests. Der aktuelle Vorgang wird bis zur vereinbarten Prüf- und Freigabestufe abgeschlossen und dokumentiert, bevor der nächste beginnt. Code, Tests und Dokumentation, die unmittelbar zu demselben Feature gehören, zählen als ein Vorgang. Wird ein Vorgang ausdrücklich pausiert, wird sein Stand festgehalten; eine zweite Änderung beginnt nur nach ausdrücklicher Anweisung.

## Wander Dude SEO – Editor-Felder (PR #7)

- Feature-Branch: `feature/seo-editor-fields-phase-1`; Zielbranch: `develop/sweetch`.
- Enthält SEO-Titel, Meta Description und Fokus-Schlüsselwort, REST-Metadatenregistrierung, serverseitige Speicherung mit Nonce-/Berechtigungsprüfung sowie Google-/Social-Vorschauen.
- Paketmanifest und Plugin-README sind angepasst; Smoke-Tests decken Hooks, Speichern/Sanitizing, leere Werte, ungültige Nonces und fehlende Bearbeitungsrechte ab.
- Der Feature-Branch wurde auf den aktuellen Stand von `develop/sweetch` gesetzt. Veraltete, inzwischen ersetzte Dev-Workflow- und Prozessdokumentationsänderungen aus dem ursprünglichen PR-Branch wurden nicht übernommen.
- PR #7 wurde am 2026-12-31 per Squash-Merge nach `develop/sweetch` integriert (Merge-Commit `dc38d3e63cf5b2ccd215a21e28ec5230c87149fe`). Der PR-CI-Lauf 52975375939 und der CI-Lauf nach dem Merge 52976595056 waren erfolgreich (PHP-/JavaScript-Syntax, Paket- und Versionsprüfungen sowie Updater-ZIP-Build).
- Der Push-Workflow `Plugin Dev Releases` (Run 52976594908) lief ebenfalls erfolgreich. Er veröffentlichte getrennte Dev-Prereleases mit ZIP und SHA-256: SEO `wander-dude-seo-v1.0.5-dev.701`, Stats `wander-dude-stats-v1.0.5-dev.701` und Updater `wander-dude-updater-v1.0.6-dev.701`.
- Offen ist der manuelle Gutenberg-/REST-Test in einer WordPress-Testinstallation: Felder anzeigen, speichern und nach Neuladen prüfen, leere Werte/Fallbacks, Vorschau, Frontend-Metadaten und Konfliktverhalten mit anderen SEO-Plugins. Bis dahin keine Freigabe nach `main`. Die Live-Installation wurde nicht geändert.


## Wander Dude SEO – Abilities API (Feature-Branch)

- Feature-Branch: `feature/seo-abilities-api`; Zielbranch: `develop/sweetch`.
- Ergänzt vier WordPress Abilities: `get-post-seo`, `update-post-seo`, `list-posts` und `get-plugin-status`.
- Die Schreibfunktion darf ausschließlich SEO-Titel, Meta Description und Fokus-Schlüsselwort bearbeiten. Die Berechtigung `edit_post` wird für den konkreten Beitrag geprüft; Listenresultate werden ebenfalls je Beitrag gefiltert.
- Die Abilities benötigen WordPress 6.9 oder neuer. Auf älteren Versionen bleibt das Plugin ohne diese Schnittstelle nutzbar.
- Die Funktionalität muss nach Merge auf `develop/sweetch` und Dev-Release in WordPress geprüft werden: Ability-Entdeckung über den vorhandenen Secure MCP Server, Lesezugriff, Schreibzugriff, leere/fehlende Felder, Benutzer ohne Beitragsberechtigung sowie Ablehnung nicht erlaubter Eingabefelder.
- Vor der Freigabe müssen PHP-Syntax, Paketmanifest, automatisierte Tests und tatsächliche MCP-Erreichbarkeit geprüft werden. Keine Änderung an der Live-WordPress-Installation durch CI.


## Wander Dude SEO – Zielbild und aktueller Umsetzungsschritt

Der vollständige Zielumfang und die Reihenfolge stehen in [SEO-Plugin-Zielbild und Roadmap](SEO-PLUGIN-ROADMAP.md). Die Roadmap unterscheidet vorhandene, laufende und geplante Funktionen. Eine Sitemap ist ausdrücklich nicht Teil des Plugins.

### Schritt 1: Canonical und Indexierungssteuerung

- Standard-Canonical bleibt der WordPress-Permalink; ein abweichender absoluter HTTP-/HTTPS-Canonical kann pro Beitrag gepflegt werden.
- Ein Beitrag kann ausdrücklich auf `noindex` gesetzt werden. Standard bleibt Indexierung; Links bleiben `follow`.
- Es gibt bewusst keinen `nofollow`-Schalter. Er ist für normale Blogbeiträge nicht erforderlich und wird bei Bedarf anhand eines konkreten Anwendungsfalls neu bewertet.
- Canonical und Noindex werden im Beitragseditor, über REST-Metadaten und über die eng begrenzten SEO-Abilities angeboten.
- PR #10 wurde nach erfolgreicher Prüfung per Squash-Merge am 2027-01-01 nach `develop/sweetch` integriert (Merge-Commit `42d0cbfb707659e85738450206645776b2790189`).
- Feature-CI-Lauf `53110923684` sowie CI nach dem Merge `53110961459` erfolgreich: PHP-/JavaScript-Syntax, Paket-/Versionsprüfungen und Updater-ZIP-Build.
- Dev-Release `wander-dude-seo-v1.0.5-dev.901` wurde erfolgreich veröffentlicht; ZIP und SHA-256 sind vorhanden.
- Die Live-WordPress-Installation meldet weiterhin SEO `1.0.5-dev.801`; das neue Paket wurde noch nicht installiert. Gutenberg-/REST-/Frontend-Praxistests stehen aus. Kein Merge nach `main` und kein Stable-Release.


## Wander Dude SEO – Social-Bild und Vorschau (PR #13 / #14)

- PR #13 ergänzt die optionale Social-Bild-Auswahl pro Beitrag. Gespeichert wird die WordPress-Anhang-ID; ohne eigenes Social-Bild wird das Beitragsbild verwendet.
- PR #14 korrigiert die Editor-Vorschau beim Entfernen eines eigenen Social-Bildes: Der Fallback bezieht sich ausdrücklich auf das Beitragsbild, nicht auf das zuvor ausgewählte Social-Bild.
- Beide PRs wurden nach erfolgreicher CI per Squash-Merge nach `develop/sweetch` integriert. PR-CI für PR #14 (Run 53115756444), CI nach PR #14 (Run 53115847612) und Dev-Release-Workflow (Run 53115847617) waren erfolgreich.
- Dev-Release: `wander-dude-seo-v1.0.5-dev.1301`, ZIP und SHA-256 vorhanden. Die Version wurde auf der Live-WordPress-Installation installiert.
- API-Prüfung mit Entwurf ID 2867: eigenes Bild setzen und auslesen, Bild-URL auflösen, eigenes Bild entfernen und Rückkehr zum Beitragsbild-Fallback wurden erfolgreich geprüft. Der Testbeitrag wurde anschließend wiederhergestellt.
- Die Gutenberg-Vorschau wurde manuell geprüft. Nach Entfernen des eigenen Social-Bildes springt sie korrekt auf das Beitragsbild zurück. Der Social-Bild-Schritt gilt damit auf der Dev-Installation als manuell bestätigt.
- Noch nicht unabhängig geprüft ist der tatsächlich ausgelieferte öffentliche HTML-Quelltext mit Open-Graph- und X-Card-Tags. CI führt keine WordPress-Frontend-Integrationstests aus.
- Kein Merge nach `main` und kein Stable-Release.


## WordPress-Integrationstests auf SweetChaos

Für SweetChaos gibt es keine separate WordPress-Test- oder Staging-Instanz. Integrationstests werden direkt auf dem Live-Blog `https://sweetchaos.de` durchgeführt. Vor Live-Tests müssen PHP-Syntax, Pakettests und GitHub Actions erfolgreich sein. Auf dem Live-Blog ausschließlich nicht destruktive und ausdrücklich freigegebene Prüfschritte verwenden; keine produktiven Inhalte oder Einstellungen zu Testzwecken überschreiben. Vor Plugin-Installation und Datenbankänderungen Sicherung und Rückfallmöglichkeit klären. Wenn ein Test die produktive Website, Inhalte oder Statistiken beeinträchtigen könnte, bleibt er offen, bis ein sicherer Weg feststeht.
