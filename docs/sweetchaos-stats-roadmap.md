# SweetChaos Stats – Roadmap

## Google Search Console Integration

**Status:** Implementierung auf `feature/stats-google-search-console-oauth`; noch nicht in `develop/sweetch` integriert und nicht als Release verfügbar.

Bereits im Feature-Branch umgesetzt:
- Einstellungsseite unter Dashboard → Google Search Console.
- OAuth 2.0 mit ausschließlich lesendem Scope `webmasters.readonly`.
- OAuth-Client-ID und -Secret werden in WordPress konfiguriert; Secret und Tokens werden mit AES-256-GCM unter Verwendung des WordPress-`AUTH_KEY` verschlüsselt gespeichert.
- CSRF-Schutz über OAuth-`state`, Admin-Berechtigungsprüfung und Nonces für Einstellungsaktionen.
- Abruf und Auswahl der verfügbaren Search-Console-Properties.
- Token-Erneuerung über Refresh Token.
- Getrennte Datenbanktabelle für tägliche Aggregate nach Landingpage und Suchanfrage.
- Manuelle und tägliche Synchronisierung der letzten 90 finalisierten Tage; die letzten drei Tage werden wegen der Google-Datenverzögerung ausgelassen.
- Synchronisierung kann wiederholt werden; Daten werden anhand von Tag, Property, Dimension und SHA-256-Wert ersetzt statt dupliziert.
- OAuth-Client-Secret und Tokens werden nicht in UI oder Logs ausgegeben.

Noch offen:
- GSC-Kennzahlen im Stats-Dashboard (Klicks, Impressionen, CTR, Position sowie Top-Landingpages und Suchanfragen).
- Zuordnung von Landingpage-URLs zu WordPress-Beiträgen.
- Tests für OAuth-Fehlerfälle, Token-Erneuerung, API-Pagination, leere Properties, Datenbankfehler und wiederholte Synchronisierung.
- Review der API-Quoten und der maximal zurückgegebenen Datenzeilen; Search Analytics garantiert nicht, dass alle Datenzeilen geliefert werden.
- CI, Paketprüfung, Dev-Release und nicht destruktive Live-QA nach ausdrücklicher Freigabe.

Voraussetzungen für die spätere Einrichtung:
- Google Cloud-Projekt mit aktivierter Search Console API und OAuth-Webanwendung.
- Als autorisierte Weiterleitungs-URI exakt die URI verwenden, die die Plugin-Einstellungsseite anzeigt.
- Google-Konto benötigt mindestens Leserechte auf die gewählte Search-Console-Property.
- Google Cloud dient hier nur zur Registrierung der OAuth-Anwendung; Windsor.ai ist nicht erforderlich.

Daten aus Search Console und WordPress-Stats bleiben getrennt gespeichert und werden nur nebeneinander ausgewertet. Klicks sind keine WordPress-Seitenaufrufe und dürfen nicht als dieselbe Kennzahl interpretiert werden.

## Laufende Umsetzung: Artikelübersicht und Zeitreihen

**Status:** In Arbeit auf Feature-Branch `feature/stats-table-trends-gsc-roadmap`; noch nicht in `develop/sweetch` integriert und nicht als Release verfügbar.

### 2. Artikelübersicht: Sortierung und Filter
- Artikelübersicht nach Aufrufen, Veränderung, Titel und redaktionellen Änderungstagen sortierbar machen.
- Artikeltitel über eine Such-/Filtereingabe eingrenzen.
- Einzelne Beiträge weiterhin über die Beitragsauswahl/den Beitragslink auswerten.
- CSV-Export folgt dem ausgewählten Zeitraum und der ausgewählten einzelnen Seite. Tabellen-Suche und Tabellen-Sortierung verändern den täglichen CSV-Zeitreihenexport nicht.

### 3. Zeitreihen und längerfristige Entwicklung
- Verlauf nach Aufrufen ohne erkannte Bots, allen Abrufen oder erkannten Bots auswählen.
- Zeitauflösung täglich, wöchentlich oder monatlich auswählen.
- Wochen- und Monatswerte aus den vorhandenen Tagesaggregaten bilden; keine zusätzlichen Roh- oder Besucherdaten speichern.
- Zeitraumauswahl 7, 30, 90 und 365 Tage bleibt bestehen.

## Danach
- CSV-Export bei Bedarf um einen separaten Artikelvergleich ergänzen; dabei Filterzustand und Spaltenumfang explizit definieren.
- Nach Abschluss der Tabellen- und Zeitreihenarbeit die Live-QA auf SweetChaos nicht destruktiv und nur nach ausdrücklicher Freigabe durchführen.
