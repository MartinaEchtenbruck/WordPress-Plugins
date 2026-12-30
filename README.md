# Wander Dude · WordPress

Plugins für [wanderdu.de](https://wanderdu.de). Unter **Assets** des jüngsten passenden Releases die ZIP mit dem Plugin-Namen wählen. Die automatisch erzeugten Quellcodearchive enthalten das ganze Repository.

| Plugin | Funktion | Download |
| --- | --- | --- |
| [Wander Dude SEO](plugins/wanderdu-seo/README.md) | Metadaten aus WordPress-Feldern | [SEO-Releases](https://github.com/mfriese/wordpress/releases?q=wander-dude-seo) |
| [Wander Dude Stats](plugins/wanderdu-stats/README.md) | Lokale Aufrufstatistik und Dashboard | [Stats-Releases](https://github.com/mfriese/wordpress/releases?q=wander-dude-stats) |
| [Wander Dude Updater](plugins/wanderdu-updater/README.md) | Private Updates von SEO und Stats für wanderdu.de | [Updater-Releases](https://github.com/mfriese/wordpress/releases?q=wander-dude-updater) |

## Installation und Blog-Updates

Der [Updater](plugins/wanderdu-updater/README.md) benötigt einmalig einen auf dieses Repository beschränkten GitHub-Lesetoken. WordPress übernimmt nach Freischaltung die Installation stabiler SEO- und Stats-Releases über WP-Cron. Der Updater selbst wird manuell aktualisiert. Es erfolgt keine Veröffentlichung auf WordPress.org.

In WordPress **Plugins → Neues Plugin hinzufügen → Plugin hochladen** öffnen und das ZIP unverändert auswählen. Updates ersetzen das vorhandene Plugin. Vor dem Update sichern. Die Pipeline greift nicht auf WordPress zu.

[SEO-Redaktionscheckliste](plugins/wanderdu-seo/README.md#redaktionscheckliste) · [Stats-Prüffälle](plugins/wanderdu-stats/tests.md) · [Archiv bis 1.0.1](plugins/dist/) · [Builds](https://github.com/mfriese/wordpress/actions/workflows/plugins.yml)

## Releases

Bei Pull Requests prüft GitHub Actions die PHP- und JS-Syntax, Paketstruktur, reproduzierbare ZIP-Erstellung, Versionsregeln und Prüfsummen. Nur auf main dürfen die drei getrennten Release-Jobs veröffentlichen. Sie verwenden das integrierte GitHub-Token. Es sind keine Zugangsdaten zur Website nötig.

- SEO und Stats starteten mit 1.0.2, der Updater mit 1.0.0. Danach wird je Plugin mit dem letzten eigenen Release-Tag verglichen. Änderungen nur an Markdown oder unter tests/ erzeugen keine neue Version. Änderungen an gemeinsamen Werkzeugen stoßen die Prüfung an. Für eine Neuauslieferung auch das zugehörige build.py oder den Versionsheader ändern.
- Bei einer Änderung steigt die Patchnummer automatisch. Beispiel: Auf wander-dude-seo-v1.0.2 folgt wander-dude-seo-v1.0.3. Für größere Sprünge im PHP-Hauptmodul eine höhere Version wie 1.1.0 vorgeben. Der Quellheader ist die Untergrenze. Maßgeblich für die Installation sind Tag und ZIP. Die Pipeline schreibt keine automatischen Commits auf main.
- Die ZIP enthält genau ein stabiles Plugin-Verzeichnis mit freigegebenen Laufzeitdateien und README einschließlich Version und Quellverweis. Die SEO-Versionshistorie ist ebenfalls enthalten. Neue Laufzeitdateien explizit in tools/package_plugin.py aufnehmen. Build-Werkzeuge und Tests bleiben außerhalb der ZIP.
- Jedes Release erhält eine Beschreibung mit Anleitung, Quellstand und ab dem zweiten Release einen Vergleichslink. Die zugehörige .sha256-Datei lässt sich im Downloadverzeichnis mit `sha256sum -c DATEI.zip.sha256` prüfen.
- Manuell über **Actions → WordPress plugins → Run workflow → main** starten. Unveränderte Plugins werden übersprungen. Nur nach erfolgreicher Prüfung veröffentlichen. Bei unvollständigem Release erst Tag und Assets kontrollieren, keine bestehenden Pakete überschreiben.

## Lokaler Build

Vollständiger Git-Checkout mit Tags, Python ab 3.10 und sha256sum für die Tests. Aus dem Repository-Stamm ausführen.

```sh
git fetch --tags
python3 tools/test_packages.py
python3 plugins/wanderdu-seo/build.py
python3 plugins/wanderdu-stats/build.py
python3 tools/package_plugin.py updater
```

Die lokalen Dateien liegen in plugins/dist/. Zum Nachbauen eines Releases dessen Tag auschecken und z. B. `python3 plugins/wanderdu-seo/build.py --version 1.0.2` verwenden. Gleicher Commit, gleicher Versionswert und gleiche Python-/zlib-Umgebung ergeben identische Bytes. Vor Produktionseinsatz die WordPress-Funktionstests in den Plugin-Anleitungen ausführen.
