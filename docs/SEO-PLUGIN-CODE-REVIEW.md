# SweetChaos SEO – technisches Code-Review

Stand: 2027-01-01  
Geprüfter Branch: `develop/sweetch`  
Prüfumfang: statische Sichtprüfung der zentralen PHP-Dateien und Abgleich mit der README sowie der Abschluss-QA.

## Aussagekraft und Grenzen

Dies ist ein statisches Review des Quelltexts. In dieser Umgebung wurde keine WordPress-Installation gestartet, kein PHP-Testlauf ausgeführt und kein öffentliches Frontend abgerufen. Die nachfolgenden Punkte sind daher entweder direkt im Code/der Dokumentation feststellbare Sachverhalte oder gezielte Empfehlungen für die nächste dynamische QA – keine Behauptung über bestandene Laufzeittests.

Geprüfte Kernbereiche:
- `includes/metadata.php`: Textbereinigung, Description-Fallback, Canonical-Validierung, Bild-Fallback und Metadatenauflösung.
- `includes/social.php`: Open-Graph- und X-Metadaten.
- `includes/schema.php`: BlogPosting-JSON-LD.
- `includes/editor.php`: Metabox, Metadatenregistrierung und Speichern.
- `includes/abilities.php`: Abilities-Schemas, Berechtigungsprüfungen und atomare Vorbereitung von Updates.
- `tests/smoke.php`: vorhandene Smoke-Testfälle.

## Befunde

### REVIEW-01 – Dokumentierter Testaufruf ließ implementierte Fälle aus
**Priorität:** Mittel  
**Status:** Behoben in diesem Dokumentations-PR.

Die README-Schleife führte zuvor nur acht Fälle aus. Im Smoke-Testskript sind zusätzliche Fälle für Canonical-Sanitizing, REST-Canonical, Canonical-Ausgabe, Robots/Noindex, Social-Bild, BlogPosting und atomare Ability-Validierung implementiert. Die README-Schleife wurde aktualisiert und ruft nun alle derzeit implementierten Fälle auf.

### REVIEW-02 – Smoke-Tests sind nicht für die produktive Website geeignet
**Priorität:** Hoch für die Testausführung  
**Status:** Dokumentiert; kein Laufzeittest auf Produktion ausgeführt.

Mehrere Fälle verändern vorübergehend Metadaten des fest codierten Beitrags ID 1. Sie stellen die Werte in `finally` wieder her, aber ein Prozessabbruch, PHP-Fatal-Error oder externer Eingriff könnte die Wiederherstellung verhindern. Die Tests dürfen daher ausschließlich in einer entbehrlichen Testinstallation mit Sicherung und Testbeitrag ID 1 ausgeführt werden. Sie wurden ausdrücklich nicht auf der produktiven SweetChaos-Website ausgeführt.

### REVIEW-03 – Positiver Social-Image-Test hängt vom Beitragsbild des Testbeitrags ab
**Priorität:** Niedrig  
**Status:** Im Testfall `ability-update` deterministisch umgesetzt; Laufzeitnachweis steht noch aus.

Der Fall `social-image` prüft das Setzen eines gültigen Bild-Overrides nur dann, wenn Beitrag ID 1 bereits ein Beitragsbild besitzt. Ohne Beitragsbild werden nur das Leeren des Overrides und der Fallback auf den Wert 0 geprüft. Der Fall `ability-update` legt in der isolierten Testinstallation ein temporäres Bild-Attachment mit Bild-MIME-Type an und entfernt es im `finally`-Block. Der Laufzeitnachweis steht noch aus.

### REVIEW-04 – Abilities benötigen gezieltere Berechtigungs- und Erfolgsfalltests
**Priorität:** Mittel  
**Status:** Durch zusätzliche Smoke-Testfälle ergänzt; Laufzeitnachweis steht noch aus.

Der vorhandene Smoke-Test prüft die atomare Zurückweisung einer ungültigen Canonical-URL. Die sichtbaren Fälle decken jedoch nicht vollständig ab:
- erfolgreichen Ability-Update-Aufruf mit mehreren Feldern,
- unverändertes Beibehalten nicht übergebener Felder,
- explizites Löschen einzelner Werte,
- Zurückweisung eines ungültigen Social-Image-Attachments,
- Zugriff auf einen Beitrag ohne `edit_post`,
- Listen-Ergebnisse ausschließlich für tatsächlich bearbeitbare Beiträge,
- Status-Abfrage nur mit `manage_options`.

Die Fälle `ability-update`, `ability-invalid-social-image` und `ability-forbidden` ergänzen diese Abdeckung. Der Test für `get-plugin-status` mit `manage_options` bleibt separat zu verifizieren, da die Berechtigung durch die Abilities-Registrierung/API-Schicht und nicht durch den direkten Callback erzwungen wird. Die neuen Smoke-Fälle sind noch nicht als Laufzeitergebnis zu werten.

### REVIEW-05 – Frontend-Duplikate lassen sich nicht allein über Plugin-Konstanten ausschließen
**Priorität:** Mittel  
**Status:** Manuelle Kompatibilitätsprüfung offen.

Die Ausgabe pausiert bei den im Plugin genannten Konstanten von Yoast SEO, Rank Math, The SEO Framework, AIOSEO und SEOPress. Das ist eine sinnvolle Schutzmaßnahme, aber kein vollständiger Nachweis gegen doppelte Tags: Themes, MU-Plugins, weitere SEO-Plugins oder manuell eingebaute Header-Ausgabe können dieselben Tags erzeugen, ohne eine dieser Konstanten zu definieren. Deshalb bleibt die Prüfung des tatsächlich gerenderten HTML-Quelltexts mit der realen Plugin-/Theme-Kombination zwingend.

## Positiv bewertete Implementierungsmerkmale

- Canonical-Werte werden auf absolute HTTP-/HTTPS-URLs beschränkt und lehnen eingebettete Zugangsdaten ab.
- Die Description-Ermittlung liest gespeicherten Beitragstext und führt keine Shortcodes oder dynamischen Blöcke aus.
- Social-Bilder werden als Attachment-ID gespeichert und auf Bild-Attachments geprüft.
- Noindex wird nur bei expliziter Einstellung ergänzt; Follow bleibt erhalten.
- Ability-Updates bereiten alle Eingaben vor, bevor sie schreiben, damit ein ungültiger Canonical-Wert keine vorherigen Felder teilweise speichert.
- Objektbezogene `edit_post`-Prüfungen sind in den Lese-/Schreib-Callbacks vorhanden.
- JSON-LD wird über `wp_json_encode` mit HTML-sicheren JSON-Flags ausgegeben.

Diese Beobachtungen ersetzen keine Laufzeit-, Berechtigungs- oder Frontend-Prüfung.

## Nächste technische Schritte

1. Zusätzliche Ability-Tests aus REVIEW-04 ergänzen.
2. Social-Image-Test deterministisch machen (REVIEW-03).
3. Manuelle QA auf der WordPress-Seite mit einem eigens angelegten Entwurf durchführen.
4. Erst nach dokumentierter QA über einen Merge nach `main` entscheiden.

### Paket-/Release-Audit (Code-Ebene)

- `plugins/wanderdu-seo/build.py` delegiert an den gemeinsamen Paketgenerator `tools/package_plugin.py`.
- Das SEO-Paket verwendet eine explizite Allowlist: Plugin-Hauptdatei, README, `CHANGELOG.md` sowie die sechs erforderlichen PHP-Dateien unter `includes/`.
- Das Manifest lehnt unerwartete Dateien und Symlinks im Plugin-Verzeichnis ab. `tests/`, `build.py` und Smoke-Testdateien werden nicht in das Installationspaket aufgenommen.
- Der Generator erstellt ZIP-Dateien mit reproduzierbaren Zeitstempeln und prüft nach dem Schreiben ZIP-Integrität, Dateiliste und Dateiinhalt. Anschließend wird eine SHA-256-Prüfsumme erzeugt.
- Die GitHub-Workflows führen PHP-Syntaxprüfungen und `tools/test_packages.py` aus. Vor der Veröffentlichung prüft der Release-Workflow die Prüfsumme mit `sha256sum -c`.
- PR #21 ergänzt die Paketregression um die drei neuen Ability-Smoke-Fälle; CI war erfolgreich. PR #20 wurde gemergt; der Push-CI-Lauf war erfolgreich. Der Dev-Release-Workflow wurde erfolgreich ausgeführt, hat aber erwartungsgemäß keinen neuen Release gebaut, weil ausschließlich Tests/Dokumentation geändert wurden.
- Die konkrete ZIP-Datei eines neuen SEO-Releases wurde in diesem Audit nicht heruntergeladen oder binär inspiziert. Der Code-/Workflow-Audit ist daher kein Nachweis einer konkreten neuen ZIP-Auslieferung oder WordPress-Installation.

## Release-Entscheidung

Aus diesem statischen Review folgt keine Stable-Freigabe. Die offenen Ability-Tests, der echte Frontend-Quelltext und die Konfliktprüfung müssen vor der Abnahme noch nachgewiesen werden.
