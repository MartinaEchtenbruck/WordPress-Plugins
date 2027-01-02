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
- **Stable-Freigaben sind commit- und releasegenau:** Maßgeblich ist der unveränderliche Dev-Tag des tatsächlich live getesteten ZIPs. Niemals pauschal den inzwischen weitergelaufenen Kopf von `develop/sweetch` als getestet nach `main` übernehmen. Der Promotion-PR basiert auf `main` und enthält ausschließlich ausdrücklich freigegebene Änderungen. Bei gemischten Commits Änderungen gezielt isolieren und vor dem Merge die resultierenden Plugin-Dateien bzw. das Paketmanifest mit dem getesteten Dev-Release vergleichen. Dev- und Stable-Tags dürfen nicht verschoben oder wiederverwendet werden.

## Neue Plugins und Releases

Jedes neue Plugin muss mit der ersten Codeänderung vollständig in die gemeinsame Build- und Release-Pipeline aufgenommen werden. Ein eigenes Verzeichnis allein genügt nicht.

1. Unter `plugins/wanderdu-<name>/` das PHP-Hauptmodul mit stabilem Dateinamen, Versionsheader und eigener README anlegen. Installation, Konfiguration, Datenschutz und Funktionstests dokumentieren. Übersicht und CHANGELOG im Repository aktualisieren.
2. In `tools/package_plugin.py` Anzeigename, zulässige Paketdateien und Startversion festlegen. Pro Plugin eigene Tags nach dem Muster `wander-dude-<name>-vX.Y.Z` verwenden. Die Patch-Version nur für geänderte Plugins erhöhen. Reine Dokumentationsänderungen lösen keine neue Version aus.
3. In `.github/workflows/plugins.yml` die Release-Matrix erweitern und Pfadfilter sowie Syntaxprüfungen kontrollieren. Pull Requests prüfen, stabile Releases ausschließlich von `main` veröffentlichen.
4. In `tools/test_packages.py` Erstversion, Folgeversion, unabhängige Versionierung und Paketinhalt abdecken. Vor dem Merge `python3 tools/test_packages.py` ausführen. Die ZIP muss reproduzierbar sein und genau einen Plugin-Ordner mit Laufzeitdateien und Dokumentation enthalten. Tests, Build-Werkzeuge und Geheimnisse ausschließen.
5. Nach dem Release den Actions-Lauf, Tag, ZIP, README, Versionsheader und die separate SHA-256-Prüfsumme prüfen. Unveränderte Plugins dürfen kein neues Release erhalten.

## Updater und Auslieferung

Der Updater bezieht kanalgetrennte Stable- und Dev-Releases aus `MartinaEchtenbruck/WordPress-Plugins`; Stable ist Standard. Die Kanalauswahl erfolgt unabhängig je Plugin. Er verwaltet SEO, Stats und seine eigene Aktualisierung. Bei einer von WordPress ausgelösten Deaktivierung während des Selbstupdates darf er den Lesetoken nicht löschen. Neue Plugins werden erst nach ausdrücklicher Freigabe im Updater-Katalog aufgenommen. Der Updater ist für Einzelinstallationen mit HTTPS vorgesehen. Keine Veröffentlichung auf WordPress.org.

## Arbeitsregel: immer nur eine Änderung gleichzeitig

- Es wird immer nur **eine inhaltlich zusammenhängende Änderung bzw. ein Feature** zur selben Zeit bearbeitet. Keine parallelen Feature-Branches, Pull Requests oder unabhängigen Implementierungen.
- Der aktuelle Vorgang wird vollständig abgeschlossen, geprüft und dokumentiert, bevor die nächste Änderung begonnen wird.
- Konkret: erst einen Feature-Branch und dessen PR bis zur vereinbarten Test-/Freigabestufe führen; danach den nächsten Auftrag beginnen. Offene, noch nicht abgeschlossene Änderungen werden nicht durch neue parallele Arbeiten überlagert.
- Abhängige Anpassungen, die zwingend zum selben Feature gehören (Code, Tests und zugehörige Dokumentation), bleiben in diesem einen Vorgang und werden gemeinsam geprüft.
- Vor Beginn einer neuen Änderung prüfen, dass der vorherige Vorgang abgeschlossen oder ausdrücklich pausiert wurde. Bei einer ausdrücklichen Pause den Arbeitsstand dokumentieren und keine zweite Änderung parallel starten, sofern die Nutzerin dies nicht ausdrücklich anordnet.


## Verbindliche WordPress-Testumgebung

- Für SweetChaos steht **keine separate WordPress-Test- oder Staging-Instanz** zur Verfügung. WordPress-Integrationstests werden deshalb direkt auf dem Live-Blog `https://sweetchaos.de` durchgeführt.
- Vor jedem Live-Test zuerst prüfen, ob der Test rein lesend bzw. nicht destruktiv durchgeführt werden kann. Bevorzugt werden isolierte, eindeutig erkennbare Testdaten und gezielte Rückbau-Schritte.
- Keine veröffentlichten Beiträge, Seiten, Menüs, Einstellungen, Plugins oder produktiven Inhalte zu Testzwecken verändern, löschen oder überschreiben, sofern die Nutzerin die konkrete Änderung nicht ausdrücklich freigegeben hat.
- Plugin-Installation, Aktivierung, Datenbankänderungen und Deaktivierung auf dem Live-Blog nur im ausdrücklich beauftragten Umfang durchführen. Vor Datenbank-/Plugin-Änderungen die vorhandene Sicherungs- und Rückfallmöglichkeit klären; nicht behaupten, es gebe ein Staging-System.
- Wenn ein Test auf dem Live-Blog ein Risiko für Verfügbarkeit, Inhalte oder Besucherstatistiken birgt, ihn nicht ausführen. Stattdessen den Test als offen dokumentieren und den risikoarmen nächsten Schritt nennen.
- PHP-Syntax, Paketinhalt, reproduzierbarer Build, statische Tests und GitHub-Actions-Prüfungen werden vor dem Live-Test automatisiert ausgeführt. Live-Tests werden getrennt davon dokumentiert.
