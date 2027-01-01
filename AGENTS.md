# AGENTS.md – Arbeitsregeln

## Vorgehen

- Dieses Repository enthält die WordPress-Plugins für den SweetChaos-Blog. Bestehende technische Plugin-Namen, Ordner und Hauptdateien bleiben bis zu einer ausdrücklich geplanten Migration unverändert.
- Vor Änderungen README.md, CHANGELOG.md und vorhandene lokale Anweisungen lesen. Bestehende Dateien und Nutzeränderungen respektieren.
- Kleine, nachvollziehbare Änderungen bevorzugen. Keine unnötigen Abstraktionen, Duplikate oder Abhängigkeiten.
- Pläne nicht mit implementierten Funktionen verwechseln. Nach relevanten Änderungen README und CHANGELOG aktualisieren; offene Punkte und nicht ausgeführte Tests nennen.
- Keine Zugangsdaten, Tokens oder privaten Inhalte in Git speichern.
- Keine Releases, Merges in `main` oder irreversiblen Löschungen ohne ausdrücklichen Auftrag.
- Plugin-Änderungen in diesem Repository pflegen. Die [SEO-Redaktionscheckliste](plugins/wanderdu-seo/README.md#redaktionscheckliste) beachten. Bei Releases Version, Paket, Anleitung und Tests zusammen prüfen. Keine echten Besucherdaten einchecken.
- Neue Pakete über GitHub Actions veröffentlichen. Keine neuen ZIP-Dateien einchecken. Versionsuntergrenze, Manifest und Build-Tests gemäß README beachten.
- Änderungen zunächst auf `develop/sweetch` prüfen. `main` bleibt der stabile Release-Zweig.
- Feature-Branches werden per PR nach `develop/sweetch` integriert. Der Merge löst plugin-spezifische Dev-Prereleases aus; Stable-Releases entstehen ausschließlich nach freigegebenem Merge nach `main`.
- Dev-Tags enden auf `-dev.N` und werden als GitHub-Prereleases veröffentlicht. Der Updater trennt Stable und Dev pro Plugin.
- **Freigabe erfolgt release- und commit-genau:** Das Dev-Release-Tag bezeichnet den getesteten Quellstand. Für die Stable-Freigabe darf nicht einfach der jeweils aktuelle Stand von `develop/sweetch` nach `main` gemergt werden. Der Promotion-PR muss auf dem getesteten Release-Tag bzw. dessen Commit basieren und ausschließlich die ausdrücklich freigegebenen Änderungen enthalten. Bei gemischten oder später weiterentwickelten Commits sind die freigegebenen Änderungen in einem Promotion-Branch auf Basis von `main` gezielt zu übernehmen; anschließend ist zu prüfen, dass die ausgelieferten Plugin-Dateien dem getesteten Release entsprechen. Erst nach erfolgreichem PR und Merge nach `main` darf der Stable-Workflow laufen.

## Neue Plugins und Releases

Jedes neue Plugin muss mit der ersten Codeänderung vollständig in die gemeinsame Build- und Release-Pipeline aufgenommen werden. Ein eigenes Verzeichnis allein genügt nicht.

1. Unter `plugins/wanderdu-<name>/` das PHP-Hauptmodul mit stabilem Dateinamen, Versionsheader und eigener README anlegen. Installation, Konfiguration, Datenschutz und Funktionstests dokumentieren. Übersicht und CHANGELOG im Repository aktualisieren.
2. In `tools/package_plugin.py` Anzeigename, zulässige Paketdateien und Startversion festlegen. Pro Plugin eigene Tags nach dem Muster `wander-dude-<name>-vX.Y.Z` verwenden. Die Patch-Version nur für geänderte Plugins erhöhen. Reine Dokumentationsänderungen lösen keine neue Version aus.
3. In `.github/workflows/plugins.yml` die Release-Matrix erweitern und Pfadfilter sowie Syntaxprüfungen kontrollieren. Pull Requests prüfen, stabile Releases ausschließlich von `main` veröffentlichen.
4. In `tools/test_packages.py` Erstversion, Folgeversion, unabhängige Versionierung und Paketinhalt abdecken. Vor dem Merge `python3 tools/test_packages.py` ausführen. Die ZIP muss reproduzierbar sein und genau einen Plugin-Ordner mit Laufzeitdateien und Dokumentation enthalten. Tests, Build-Werkzeuge und Geheimnisse ausschließen.
5. Nach dem Release den Actions-Lauf, Tag, ZIP, README, Versionsheader und die separate SHA-256-Prüfsumme prüfen. Unveränderte Plugins dürfen kein neues Release erhalten.
6. Jedes Dev- und Stable-Release erhält einen Git-Tag auf genau dem Commit, aus dem das Paket gebaut wurde. Tag, Release-Name, Quellcommit, ZIP und SHA-256 müssen zusammenpassen. Der Tag ist die unveränderliche Referenz für den getesteten bzw. veröffentlichten Stand; keine Tags nachträglich verschieben oder neu verwenden.

## Updater und Auslieferung

Der Updater bezieht kanalgetrennte Stable- und Dev-Releases aus `MartinaEchtenbruck/WordPress-Plugins`; Stable ist Standard. Die Kanalauswahl erfolgt unabhängig je Plugin. Er verwaltet SEO, Stats und seine eigene Aktualisierung. Bei einer von WordPress ausgelösten Deaktivierung während des Selbstupdates darf er den Lesetoken nicht löschen. Neue Plugins werden erst nach ausdrücklicher Freigabe im Updater-Katalog aufgenommen. Der Updater ist für Einzelinstallationen mit HTTPS vorgesehen. Keine Veröffentlichung auf WordPress.org.

## Arbeitsregel: immer nur eine Änderung gleichzeitig

- Es wird immer nur **eine inhaltlich zusammenhängende Änderung bzw. ein Feature** zur selben Zeit bearbeitet. Keine parallelen Feature-Branches, Pull Requests oder unabhängigen Implementierungen.
- Der aktuelle Vorgang wird vollständig abgeschlossen, geprüft und dokumentiert, bevor die nächste Änderung begonnen wird.
- Konkret: erst einen Feature-Branch und dessen PR bis zur vereinbarten Test-/Freigabestufe führen; danach den nächsten Auftrag beginnen. Offene, noch nicht abgeschlossene Änderungen werden nicht durch neue parallele Arbeiten überlagert.
- Abhängige Anpassungen, die zwingend zum selben Feature gehören (Code, Tests und zugehörige Dokumentation), bleiben in diesem einen Vorgang und werden gemeinsam geprüft.
- Vor Beginn einer neuen Änderung prüfen, dass der vorherige Vorgang abgeschlossen oder ausdrücklich pausiert wurde. Bei einer ausdrücklichen Pause den Arbeitsstand dokumentieren und keine zweite Änderung parallel starten, sofern die Nutzerin dies nicht ausdrücklich anordnet.
