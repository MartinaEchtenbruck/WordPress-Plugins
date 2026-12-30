# AGENTS.md – Arbeitsregeln

## Vorgehen

- Die Marke heißt **Wander Dude**, die Domain **wanderdu.de**. Sichtbare Plugin-Namen sind **Wander Dude SEO**, **Wander Dude Stats** und **Wander Dude Updater**. Technische Kennungen bestehender Installationen unverändert lassen.
- Vor Änderungen README.md, CHANGELOG.md und vorhandene lokale Anweisungen lesen. Bestehende Dateien und Nutzeränderungen respektieren.
- Kleine, nachvollziehbare Änderungen bevorzugen. Keine unnötigen Abstraktionen, Duplikate oder Abhängigkeiten.
- Pläne nicht mit implementierten Funktionen verwechseln. Nach relevanten Änderungen README und CHANGELOG aktualisieren; offene Punkte und nicht ausgeführte Tests nennen.
- Keine Commits, Veröffentlichungen oder irreversiblen Löschungen ohne entsprechenden Auftrag. Keine Zugangsdaten, Tokens oder privaten Inhalte in Git speichern.
- Plugin-Änderungen in diesem Repository pflegen. Die [SEO-Redaktionscheckliste](plugins/wanderdu-seo/README.md#redaktionscheckliste) beachten. Bei Releases Version, Paket, Anleitung und Tests zusammen prüfen. Keine echten Besucherdaten einchecken.
- Neue Pakete über GitHub Actions veröffentlichen. Keine neuen ZIP-Dateien einchecken. Versionsuntergrenze, Manifest und Build-Tests gemäß README beachten.

## Neue Plugins und Releases

Jedes neue Plugin muss mit der ersten Codeänderung vollständig in die gemeinsame Build- und Release-Pipeline aufgenommen werden. Ein eigenes Verzeichnis allein genügt nicht.

1. Unter `plugins/wanderdu-<name>/` das PHP-Hauptmodul mit stabilem Dateinamen, Versionsheader und eigener README anlegen. Installation, Konfiguration, Datenschutz und Funktionstests dokumentieren. Übersicht und CHANGELOG im Repository aktualisieren.
2. In `tools/package_plugin.py` Anzeigename, zulässige Paketdateien und Startversion festlegen. Pro Plugin eigene Tags nach dem Muster `wander-dude-<name>-vX.Y.Z` verwenden. Die Patch-Version nur für geänderte Plugins erhöhen. Reine Dokumentationsänderungen lösen kein Release aus.
3. In `.github/workflows/plugins.yml` die Release-Matrix erweitern und Pfadfilter sowie Syntaxprüfungen kontrollieren. Pull Requests prüfen, stabile Releases ausschließlich von `main` veröffentlichen.
4. In `tools/test_packages.py` Erstversion, Folgeversion, unabhängige Versionierung und Paketinhalt abdecken. Vor dem Merge `python3 tools/test_packages.py` ausführen. Die ZIP muss reproduzierbar sein und genau einen Plugin-Ordner mit Laufzeitdateien und Dokumentation enthalten. Tests, Build-Werkzeuge und Geheimnisse ausschließen.
5. Nach dem Release den Actions-Lauf, Tag, ZIP, README, Versionsheader und die separate SHA-256-Prüfsumme prüfen. Unveränderte Plugins dürfen kein neues Release erhalten.

## Auslieferung auf wanderdu.de

Der [Wander Dude Updater](plugins/wanderdu-updater/README.md) erhält eigene GitHub-Releases und wird manuell aktualisiert. Automatische Blog-Updates sind nur für SEO und Stats vorgesehen. Weitere Plugins erst nach ausdrücklicher Freigabe und geprüftem Updatepfad in die Zielliste aufnehmen. Keine Veröffentlichung auf WordPress.org.
