# SweetChaos Stats – Prüffälle für die datensparsame Statistik

## Automatisierte Prüfungen

- PHP-Syntax aller Plugin-Dateien mit `php -l`.
- Paketmanifest, ZIP-Inhalt, ZIP-Integrität und SHA-256 mit `python3 tools/test_packages.py` und `python3 tools/package_plugin.py stats --dev-build <nummer>`.
- Prüfen, dass das Stats-Paket `admin.php` und `includes/abilities.php` enthält, aber keine clientseitige Tracking-Datei.
- Angemeldet denselben Beitrag laden; kein neuer Statistikdatensatz.
- Googlebot-Kennung simulieren; hits, bots und bot_search steigen jeweils um eins, filtered bleibt unverändert.
- AhrefsBot und SemrushBot simulieren; bot_seo steigt.
- FacebookExternalHit, Pinterestbot und Twitterbot simulieren; bot_social steigt.
- curl, wget, Headless oder allgemeines crawler-Muster simulieren; bot_other steigt.
- Request ohne User-Agent simulieren; suspected_bots steigt.
- Normalen Browser-User-Agent verwenden; hits steigt, bots nicht. UI bezeichnet das Ergebnis nicht als verifizierte menschliche Besucher.
- Prüfen, dass weder IP-Adresse noch vollständiger User-Agent, Cookie, Besucher-ID oder Einzelereignis in der Plugin-Tabelle gespeichert wird.
- REST anonym abgewiesen; als Administrator gleiche aggregierte Summen wie im Dashboard.
- Abilities API auf WordPress 6.9+: beide Stats-Abilities registriert, Report für Administrator lesbar, ohne manage_options abgewiesen; keine Schreib-Ability vorhanden.
- WordPress vor 6.9: Plugin funktioniert ohne Abilities-Registrierung.
- Erstaktivierung auf SweetChaos: prüfen, dass die Stats-Tabelle neu angelegt wird und alle Spalten vorhanden sind. Falls unerwartet bereits eine Tabelle existiert: `dbDelta`-Schemaabgleich prüfen, ohne Summen zu löschen.
- CSV auf Datum, Spalten, Bot-Kategorien und Summen prüfen.
- Tageswechsel, Zeitzone, vollständige Seiten-Caches und deaktivierte Plugin-Aktivierung prüfen.

## Live-Integrationstests auf SweetChaos

Es gibt keine separate Test- oder Staging-Instanz. Diese Schritte dürfen erst nach erfolgreicher CI und ausdrücklich freigegebener Plugin-Installation auf `https://sweetchaos.de` ausgeführt werden:

- Vorherige Sicherung/Rückfallmöglichkeit und aktuelle Plugin-/WordPress-Version dokumentieren.
- Plugin installieren und aktivieren; Erstaktivierung legt die Stats-Tabelle neu an. Prüfen, dass alle erwarteten Spalten vorhanden sind.
- Abgemeldet einen veröffentlichten Beitrag genau einmal laden und anschließend im Dashboard prüfen, ob der Tageszähler um eins steigt.
- Als Administrator denselben Beitrag laden; der Zähler darf nicht steigen.
- Bot-Kategorien ohne Änderung produktiver Inhalte prüfen. Bevorzugt lokale/automatisierte Unit-Tests für User-Agent-Muster verwenden. Auf dem Live-Blog keine künstlichen Bot-Aufrufe auf echte Beiträge erzeugen, wenn sie die produktive Statistik verfälschen würden.
- Dashboard, REST-API-Berechtigung, CSV-Export und Abilities mit Administratorrechten prüfen.
- Bei einem Fehler Plugin deaktivieren und Zustand dokumentieren; keine produktive Tabelle oder Inhalte ohne Freigabe löschen.


## Dashboard und redaktionelle Auswertung

- Dashboard zeigt getrennte Kennzahlen für Aufrufe ohne erkannte Bots, alle Abrufe, erkannte Bots und redaktionelle Änderungen.
- Kennzahlen und Diagramm reagieren auf den gewählten Zeitraum und optionalen Beitragsfilter.
- Vergleichswerte werden erst angezeigt, wenn der gesamte Vorzeitraum seit Plugin-Aktivierung verfügbar ist.
- Beitragsübersicht zeigt Aufrufe ohne erkannte Bots, Veränderung zum Vorzeitraum, Anzahl der Tage mit redaktionellen Änderungen und das letzte Änderungsdatum.
- Top-Beiträge, Zuwächse und Rückgänge sind bei vorhandener Vergleichsbasis nachvollziehbar sortiert.
- Redaktionelle Änderung und Aufrufentwicklung werden nur nebeneinander dargestellt; daraus wird keine kausale Wirkung abgeleitet.
- Leere Zeiträume und noch nicht verfügbare Vergleichsdaten werden verständlich gekennzeichnet.


## Neue Artikel- und Zeitreihenfunktionen (Feature-Branch)

- Artikelsuche filtert die vollständige Beitragsübersicht anhand des Titels; Sonderzeichen und leere Suchbegriffe verursachen keine PHP-Warnungen.
- Sortierung der Beitragsübersicht: meiste/wenigste Aufrufe, stärkster Zuwachs/Rückgang (nur bei vollständiger Vergleichsbasis), Titel A–Z und meiste Tage mit redaktionellen Änderungen.
- Top-10- und Zuwachs-/Rückgangslisten behalten ihre eigene fachliche Sortierung und werden nicht durch die Sortierung der Gesamttabelle verfälscht.
- Einzelbeitragsansicht und Zeitraumfilter funktionieren weiterhin; der tägliche Zeitreihen-CSV-Export folgt Zeitraum und ausgewählter einzelner Seite.
- Artikel-CSV übernimmt dieselbe Titelsuche, Sortierung und Zeitraumwahl wie die Artikeltabelle; Vergleichswerte bleiben leer, wenn keine vollständige Vergleichsbasis besteht.
- Zeitreihenmetrik kann zwischen Aufrufen ohne erkannte Bots, allen Abrufen und erkannten Bots wechseln.
- Zeitreihenauflösung kann täglich, wöchentlich oder monatlich gewählt werden. Wochen- und Monatswerte entsprechen der Summe der zugrunde liegenden Tagesaggregate.
- Bei allen Auflösungen stimmen Summen und Zeitgrenzen mit den Tagesdaten überein; fehlende Tage werden entsprechend dem bisherigen Dashboard-Verhalten als Nullwerte behandelt.
- HTML-Ausgabe der Filter-/Sortierparameter ist escaped; unbekannte Sortier-, Metrik- und Auflösungswerte fallen auf sichere Standardwerte zurück.
- Die zusätzlichen Ansichten erzeugen keine neuen personenbezogenen Daten und speichern keine zusätzlichen Rohdaten.

## Google-Search-Console-Integration (SweetChaos Stats 1.0.5)

Die Integration ist Bestandteil des Stable-Kandidaten. Folgende Offline-Regressionstests laufen automatisiert in CI (`php plugins/sweetchaos-stats/tests/test_gsc.php`):
- AES-256-GCM-Verschlüsselung und -Entschlüsselung; manipulierte Ciphertexte werden abgewiesen.
- Synchronisierung ohne Property, fehlerhafte Datumsformate und umgekehrte Zeiträume werden abgewiesen.
- OAuth-Callback-Lebenszyklus: ungültiger State, Google-Abbruch, erfolgreicher Code-Austausch, verschlüsselte Speicherung der Tokens und Replay-Schutz.
- Token-Erneuerung: abgelaufener Access Token wird mit Refresh Token erneuert; neuer Token und Ablaufzeit werden verschlüsselt gespeichert. Ein widerrufener Refresh Token (`invalid_grant`) wird als kontrollierter OAuth-Fehler behandelt, ohne gespeichertes Token zu überschreiben.
- Search-Analytics-Paginierung: bei 25.000 Ergebnissen wird die nächste Seite mit `startRow=25000` geladen.
- Dashboard-Rendering: Property, Zeitraum, Klicks, Impressionen, CTR, impressionsgewichtete Position sowie Landingpage-/Suchanfragen-Tabellen werden mit gemockten DB-Ergebnissen gerendert.
- Gemockte Search-Analytics-Antworten prüfen getrennte page-/query-Aggregate, URL-kodierte Property, `dataState=final`, Dimensionen, `rowLimit=25000` und `startRow=0`.
- Der tägliche Cron-Hook verweist auf eine auflösbare namespaced Callback-Funktion.
- Das Stats-Paketmanifest enthält `includes/gsc.php` und `includes/abilities.php`; dies wird durch `tools/test_packages.py` geprüft.
- `get-gsc-report`: Administratorberechtigung, Property, page/query-Dimension, erlaubte Zeiträume und Limit, aggregierte Klicks/Impressionen, CTR und impressionsgewichtete Position.
- `sync-gsc`: Administratorberechtigung, standardmäßiger 90-Tage-Zeitraum, explizite Datumsgrenzen, maximal 90 Tage, nur finalisierte Daten, Ergebnisstatus und Zeilenanzahl.
- Synchronisierungssperre verhindert parallele Läufe und wird nach Erfolg oder Fehler freigegeben.
- Plugin-Status listet beide neuen GSC-Abilities.

Noch nicht automatisiert und vor Freigabe zusätzlich zu prüfen:
- OAuth-Callback akzeptiert nur gültigen, einmalig verwendbaren `state`; falscher State, Google-Abbruch und wiederverwendeter State werden abgewiesen.
- OAuth-Anfrage verwendet ausschließlich `webmasters.readonly`; keine schreibenden Search-Console-Endpunkte werden aufgerufen.
- Client-Secret, Access Token und Refresh Token werden nie im HTML, in Fehlermeldungen oder Logs ausgegeben; AES-256-GCM-Tokens lassen sich mit unverändertem `AUTH_KEY` entschlüsseln, manipulierte Ciphertexte nicht.
- Fehlende oder geänderte `AUTH_KEY`, fehlende OpenSSL-Funktion und fehlende Zugangsdaten führen zu verständlichen Fehlern und nicht zu Klartextspeicherung.
- Widerrufener/ungültiger Refresh Token zeigt einen verständlichen Fehler.
- Property-Liste unterstützt URL-Präfix-Properties und Domain-Properties (Property-Wert exakt wie von `sites.list` geliefert); fehlende Zugriffsrechte werden angezeigt.
- Search Analytics API-Abfragen verwenden die ausgewählte Property, Dimensionen `date,page` bzw. `date,query`, `dataState=final` und `rowLimit=25000`; weitere Seiten werden über `startRow` geladen, auch über die erste Folgeseite hinaus.
- Wiederholte Synchronisierung ersetzt denselben Tag/Property/Dimension/Wert und erzeugt keine Duplikate; Hash-Key verhindert Kollisionen durch lange Suchanfragen.
- Leere API-Antworten, HTTP-Fehler, Quotenfehler und Datenbankfehler werden behandelt; Fehlertexte enthalten keine Zugangsdaten.
- Datumsgrenzen werden in der Google-Zeitzone (Pacific Time) berechnet; die letzten drei Tage werden nicht importiert.
- Täglicher WP-Cron-Task läuft nur bei verbundener Property und Refresh Token; manuelle Synchronisierung erfordert Administratorrechte und gültige Nonce.
- GSC-Daten bleiben in einer separaten Tabelle. Dashboard-CTR wird aus Klicks/Impressionen gebildet; Ø Position ist impressionsgewichtet. GSC-Klicks werden nicht als WordPress-Aufrufe bezeichnet.
- GSC-Dashboard zeigt ausgewählte Property, Zeitraum, Gesamtkennzahlen und Top-Landingpages/Suchanfragen; bei fehlenden Daten wird ein leerer Zustand angezeigt.

Bereits auf dem Live-Blog `https://sweetchaos.de` am 02.01.2027 erfolgreich geprüft: OAuth-Verbindung mit Google, Property-Auswahl, manuelle Synchronisierung (49 gespeicherte GSC-Datenzeilen) und Anzeige der GSC-Daten im Dashboard. Nicht separat nachgewiesen sind bislang ein automatischer täglicher Cron-Lauf und eine Token-Erneuerung nach tatsächlichem Ablauf.

Weitere Live-Prüfungen:
- OAuth-Client-ID, Client-Secret und Redirect-URI in Google Cloud konfigurieren.
- Google-Konto verbinden, Property auswählen und zunächst manuell synchronisieren.
- Klicks/Impressionen/CTR/Position und ausgewählte Landingpages/Suchanfragen gegen denselben Zeitraum in der Search Console plausibilisieren. Abweichungen wegen API-Limits/Top-Row-Verhalten dokumentieren.
- Tägliche Synchronisierung, Token-Erneuerung und Trennen der Verbindung prüfen.
