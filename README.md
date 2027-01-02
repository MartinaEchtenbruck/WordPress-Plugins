# WordPress-Plugins

WordPress-Plugins für den SweetChaos-Blog und die zugehörigen Website-Funktionen. Die sichtbaren Plugin-Namen werden an SweetChaos angepasst, während bestehende technische Verzeichnis- und Dateinamen aus Update-Kompatibilitätsgründen vorerst erhalten bleiben.

| Plugin | Funktion | Download |
| --- | --- | --- |
| [Wander Dude SEO](plugins/wanderdu-seo/README.md) | SEO-Metadaten, Canonical und Indexierungssteuerung für Beiträge | [SEO-Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-seo) |
| [Wander Dude Stats](plugins/wanderdu-stats/README.md) | Lokale Aufrufstatistik und Dashboard | [Stats-Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-stats) |
| [SweetChaos Updater](plugins/wanderdu-updater/README.md) | Updates für SEO, Stats und sich selbst | [Updater-Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-updater) |

## Installation und Updates

Der [Updater](plugins/wanderdu-updater/README.md) bezieht Releases aus diesem Repository. Da es derzeit öffentlich ist, ist kein GitHub-Lesetoken erforderlich; bei einer späteren Umstellung auf privat kann ein eng begrenzter Lesetoken konfiguriert werden. WordPress übernimmt die Installation und Aktualisierung der unterstützten Plugins über seine reguläre Updatefunktion. Der Updater kann sich selbst aktualisieren; neue Plugins werden nach einer ausdrücklichen Freigabe durch eine Updater-Version ergänzt. Es erfolgt keine Veröffentlichung auf WordPress.org.

Für die erstmalige Installation unter **Plugins → Neues Plugin hinzufügen → Plugin hochladen** das jeweilige Release-ZIP auswählen. **Wichtig bei einer bestehenden Installation:** Der bisherige Updater 1.0.0 fragt noch das alte Repository ab und kann den Wechsel nicht selbst erkennen. SweetChaos Updater 1.0.2 muss deshalb einmal manuell hochgeladen und als vorhandenes Plugin ersetzt werden. Erst danach funktionieren die Selbstupdates aus diesem Repository. Vor Updates Datenbank und Plugins sichern. Die Pipeline greift nicht auf WordPress zu.

[SEO-Redaktionscheckliste](plugins/wanderdu-seo/README.md#redaktionscheckliste) · [Stats-Prüffälle](plugins/wanderdu-stats/tests.md) · [Archiv bis 1.0.1](plugins/dist/) · [Builds](https://github.com/MartinaEchtenbruck/WordPress-Plugins/actions/workflows/plugins.yml)

## Entwicklungs- und Release-Prozess

Entwicklung erfolgt in Feature-Branches. Ein PR-Merge nach `develop/sweetch` löst ausschließlich für betroffene Plugins separate Dev-Prereleases aus. Jedes Dev-Release erhält einen unveränderlichen Git-Tag auf dem exakten Build-Commit; dieser Tag und das zugehörige ZIP sind die Referenz für den Live-Test. Nach erfolgreichem manuellen Blog-Test und ausdrücklicher Freigabe wird ausschließlich der getestete und freigegebene Stand nach `main` promoted – niemals ungeprüft der inzwischen weitergelaufene Dev-Branch. Der Promotion-PR basiert auf `main`, enthält nur die freigegebenen Änderungen und wird gegen das getestete Dev-Paket geprüft. Danach erstellt die Stable-Pipeline einen eigenen Tag, ein ZIP und eine SHA-256-Prüfsumme. CI verändert keine WordPress-Installation.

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
