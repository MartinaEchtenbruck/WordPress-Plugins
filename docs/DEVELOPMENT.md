# Entwicklungs- und Release-Prozess

## Verbindlicher Ablauf

Feature-Branch → Pull Request/Merge nach `develop/sweetch` → plugin-spezifischer Dev-Build und GitHub-Prerelease → Installation und manueller Test im Blog → ausdrückliche Freigabe → Pull Request/Merge nach `main` → plugin-spezifischer Stable-Release.

- Nur betroffene Plugins werden bei einem Merge nach `develop/sweetch` verarbeitet.
- Bei mehreren geänderten Plugins entstehen voneinander unabhängige Dev-Releases.
- Dev-Tags: `wander-dude-<plugin>-vX.Y.Z-dev.N`; Stable-Tags: `wander-dude-<plugin>-vX.Y.Z`.
- Dev-Releases werden als GitHub-Prereleases markiert und enthalten ZIP plus SHA-256.
- Der WordPress-Updater wählt Stable oder Dev unabhängig pro Plugin. Stable ist Standard.
- Ein Stable-Merge nach `main` veröffentlicht nur geänderte Plugins.
- CI greift nicht auf die WordPress-Installation zu. Keine Stable-Freigabe ohne manuellen Test und ausdrückliche Freigabe.

## Implementierungsstand 2026-12-31

Auf `feature/plugin-dev-release-pipeline` implementiert:
- `.github/workflows/plugin-dev-releases.yml`: Push-Trigger auf `develop/sweetch`, Changed-plugin-Erkennung, getrennte Prerelease-Veröffentlichung und manueller Plugin-Selector.
- `tools/package_plugin.py`: erzeugt reproduzierbare ZIPs mit Dev-SemVer-Version und SHA-256.
- `plugins/wanderdu-updater/wanderdu-updater.php`: kanalgetrennte Release-Suche und Updateauslieferung, übernommen aus dem bereits auf `main` vorhandenen Updater-Stand.
- Regressionstest für Dev-ZIP-Erstellung.
- README und CHANGELOG aktualisiert.

## Noch erforderliche Prüfung

Der Feature-Branch ist noch nicht integriert. Der aktuelle PR-CI-Lauf (Run 52973971120, Commit `1feafc6111a680e5e406c30b8673a2f9b6fca056`) war erfolgreich: PHP-/JS-Syntax, Paket- und Versionsprüfungen sowie Updater-ZIP-Build und Upload. Der eigentliche Dev-Workflow ist noch nicht ausgeführt. Die Regressionstests prüfen zusätzlich die korrekten GitHub-API-Routen für Release-Liste und Release-Assets. Nach PR-Merge nach `develop/sweetch` müssen Changed-plugin-Erkennung, GitHub-Prerelease-Assets, WordPress-Updateangebot, Installation, Prüfsummenprüfung und Wechsel Dev → Stable praktisch geprüft werden.

GitHub stellt `workflow_dispatch` erst bereit, wenn die Workflow-Datei im Default-Branch vorhanden ist. Die manuelle Auswahl wird daher erst nach einer späteren Freigabe und Integration nach `main` über die Actions-Oberfläche startbar sein. Der automatische Merge-Trigger auf `develop/sweetch` ist davon unabhängig.

Keine Änderung an der Live-WordPress-Installation. Kein Merge nach `main` und kein Stable-Release ohne ausdrückliche Freigabe.


## Review-Nachbesserungen

- Der Dev-Workflow behandelt Änderungen am gemeinsamen Paketgenerator als Änderung aller drei Plugin-Pakete. Reine Markdown- und Teständerungen innerhalb eines Plugins lösen keinen Release-Build aus.
- Die Updater-Übersicht zeigt die jeweils pro Plugin ausgewählte Stable- oder Dev-Version statt pauschal Stable-Versionen.
- Updater-Dokumentation beschreibt beide Kanäle, Dev-Prerelease-Tags und den erlaubten Rückwechsel Dev → Stable.
