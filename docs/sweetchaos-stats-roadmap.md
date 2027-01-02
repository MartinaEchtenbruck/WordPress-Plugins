# SweetChaos Stats – Roadmap

## Als nächstes: Google Search Console Integration

**Status:** Geplant, nächster eigenständiger Entwicklungsblock (Stats 3.0). Noch nicht implementiert.

Ziel ist eine direkte, optionale Verbindung der WordPress-Installation mit der Google Search Console über die Plugin-Einstellungen.

Geplanter Umfang:
- Einstellungsbereich „Google Search Console“ im SweetChaos-Stats-Plugin.
- OAuth-2.0-Verbindung über Google mit minimal erforderlichen, ausschließlich lesenden Berechtigungen.
- Sichere Speicherung und Erneuerung der Zugangsdaten (Refresh Token); keine Ausgabe von Tokens in UI, Logs oder Fehlermeldungen.
- Anzeige und Auswahl der verfügbaren Search-Console-Property, insbesondere der passenden Property für `https://sweetchaos.de/`.
- Verbindungsstatus, Zeitpunkt der letzten erfolgreichen Synchronisierung, manuelle Synchronisierung und Möglichkeit zum Trennen der Verbindung.
- Regelmäßiger, API-konformer Abruf und lokale Speicherung aggregierter Daten: Klicks, Impressionen, CTR, durchschnittliche Position, Suchanfragen und Landingpages.
- Dashboard-Auswertung mit Zuordnung der Landingpages zu WordPress-Beiträgen, soweit die URL eindeutig zugeordnet werden kann.
- Search-Console-Daten und WordPress-Aufrufe bleiben technisch getrennt gespeichert und werden erst in der Auswertung nebeneinander gestellt. Die Kennzahlen messen unterschiedliche Sachverhalte und dürfen nicht als identische Besucherzahlen interpretiert werden.

Voraussetzungen und offene technische Entscheidungen:
- Google Cloud Projekt mit aktivierter Search Console API und OAuth-Client-Konfiguration.
- Festlegung des OAuth-Redirect-Flows und der sicheren Token-Speicherung für die WordPress-Installation.
- API-Quoten, Datenverzögerungen, Datenschutz und Fehler-/Widerrufsverhalten berücksichtigen.
- Kein Google-Passwort und kein dauerhaftes Google-Zugriffstoken als manuell einzutragender Klartext in einer normalen Plugin-Einstellung.
- Die Verbindung ist optional; ohne Google-Verbindung bleibt die lokale Stats-Funktion vollständig nutzbar.

Abnahmekriterien:
- Verbindung kann durch einen Administrator eingerichtet, geprüft und widerrufen werden.
- Es werden nur Search-Console-Daten gelesen.
- Synchronisierung ist wiederholbar und verändert keine WordPress-Inhalte.
- Fehlende Berechtigungen, abgelaufene Tokens, API-Fehler und leere Properties werden verständlich angezeigt.
- Importierte Kennzahlen sind mit Property, Zeitraum und Datenquelle gekennzeichnet.
- Tests decken OAuth-Fehlerfälle, Token-Erneuerung, API-Antworten, Property-Auswahl und Datenaggregation ab.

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
