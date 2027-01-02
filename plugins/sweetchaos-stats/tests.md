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

## Geplante Google-Search-Console-Integration

Noch keine Implementierung vorhanden. Sobald dieser Roadmap-Punkt umgesetzt wird, zusätzlich prüfen:
- OAuth-Flow, minimale read-only Berechtigung und sicherer Umgang mit Refresh Tokens (AES-256-GCM).
- Property-Auswahl, insbesondere Domain-/URL-Präfix-Properties und fehlende Zugriffsrechte.
- API-Fehler, Quoten, Token-Widerruf/-Erneuerung und wiederholte Synchronisierung.
- Aggregation und Zuordnung von Landingpage-URLs zu WordPress-Beiträgen (Dashboard-Auswertung noch offen).
- Search-Console-Metriken werden klar von WordPress-Aufrufen getrennt dargestellt.
