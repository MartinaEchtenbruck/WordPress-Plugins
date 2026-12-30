# Wander Dude Stats

Lokale Aufrufstatistik für eine einzelne WordPress-Installation ab 6.2 mit PHP ab 7.4. Lizenz GPL-2.0-or-later.

## Installation

1. [Stats-ZIP aus den Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-stats) herunterladen. Datenbank sichern und Datenschutzhinweise an die tatsächliche Konfiguration anpassen.
2. Unter Plugins → Neues Plugin hinzufügen → Plugin hochladen installieren und aktivieren. Vorhandene vollständige Seiten-Caches einschließlich CDN ausschließen und leeren. PHP muss für jeden Aufruf laufen. Objekt-Caches sind unproblematisch.
3. Unter Dashboard → Wander Dude Stats die Basiszählung testen. Einen Beitrag abgemeldet aufrufen. Nach Aktualisierung muss die Zahl um eins steigen. Das Dashboard-Widget zeigt die letzten 30 Tage.
4. Bei Bedarf nach Datenschutzprüfung die freiwillige Lesestatistik im Statistik-Dashboard einschalten. Prüfen, ob die WordPress-Datenschutzseite gesetzt ist. Die Einstellung ist standardmäßig aus. Der Dialog erscheint bei der ersten sichtbaren Seite pro Tag außer auf der Datenschutzseite. Am Seitenende kann die Entscheidung geändert werden.
5. Keine Migration von GA4. Die Zeitreihe beginnt mit Aktivierung. Beim Abschalten bleiben die lokalen Summen erhalten. Die Tabelle wird auch bei Deinstallation nicht automatisch gelöscht. Deaktivierungszeiträume können als Nullwerte erscheinen.

Nach Einrichtung des Wander Dude Updaters werden freigegebene neue Versionen über die reguläre WordPress-Updatefunktion angeboten. Ohne Updater können Releases weiterhin manuell installiert werden.

## Was wird gezählt?

Die Basis zählt öffentliche GET-Aufrufe von Beiträgen und Seiten im Hook wp_footer. Die Startseite und die Blogübersicht teilen sich ID 0. Ausgeschlossen sind angemeldete Konten, geschützte Inhalte, erkennbare Vorabrufe, Archive, Fehlerseiten und Vorschauen. Gefiltert = hits minus bots. Bekannte User-Agent-Muster und fehlende Kennungen gelten als Botverdacht. Die Kennung wird nur im Arbeitsspeicher geprüft. Es gibt keine Garantie für menschliche Aufrufe. Reloads und unerkannte Bots können die Werte erhöhen. Das Plugin ist kein Sicherheitssystem.

Die optionale Stichprobe zählt erst nach Zustimmung. Der eigene Cookie wd_stats_v1 speichert die Wahl bis zum nächsten Tageswechsel in der WordPress-Zeitzone. Bei Zustimmung enthält er außerdem Tageszähler, bis zu 100 Seiten-IDs und die aktuelle Zählminute samt Anzahl. Er wird mit Anfragen an den eigenen Host übermittelt. Bei Ablehnung oder Widerruf ersetzt eine negative Wahl mit leeren Zählern den vorherigen Inhalt. Keine zufällige Besucher-ID, keine IP-Speicherung, kein Fingerprinting. Bei blockierten Cookies unterbleibt die zusätzliche Messung. Beim Tageswechsel offene Seiten müssen neu geladen werden.

| Feld | Bedeutung |
|---|---|
| views | Aufruf mit mindestens drei sichtbaren Sekunden nach Zustimmung |
| firsts, twice, frequent | Erster, zweiter und fünfter bestätigter Aufruf eines Browsers am jeweiligen Tag über alle Seiten. Nur insgesamt auswerten. |
| unique_posts | Erster bestätigter Aufruf je Seite und Browser-Tag |
| interested | 15 sichtbare Sekunden |
| engaged | 30 sichtbare Sekunden und mindestens die Hälfte des Inhalts im Sichtbereich erreicht |
| endread | 60 sichtbare Sekunden und mindestens 99 Prozent erreicht |
| maps, topos | Pro bestätigtem Aufruf maximal ein Klick je Typ. Erkennung anhand von Linkziel und bei Topos auch Linktext. |
| excess | Weitere Aufrufe ab dem 13. bestätigungsfähigen Abruf je Browser und Kalenderminute. Aus der Stichprobe ausgeschlossen. |
| edited | Änderungen an Titel, Auszug oder Inhalt eines veröffentlichten Beitrags oder einer Seite |

Ein Browser-Tag ist kein individueller Mensch. Mehrere Geräte, parallele Tabs, Cookie-Löschung und die Seitenbegrenzung verfälschen Werte. Die Stichprobe ist freiwillig und nicht repräsentativ. Sichtbarkeit misst keine Aufmerksamkeit. Kurze Seiten können sofort vollständig sichtbar sein. Kennzahlen dürfen sich überschneiden. Der öffentliche Zählweg ist manipulierbar, auch mit WordPress-Nonce. Keine Abrechnungen darauf stützen.

## Daten und Zugriff

Eine Tabelle mit WordPress-Präfix und Namen wanderdu_stats speichert nur Tag, Seiten-ID und Summen. Keine Einzelereignisse, Nutzerprofile, URLs, IP-Adressen oder User-Agents in der Plugin-Tabelle. Unabhängige Serverlogs und andere Plugins separat prüfen. Die Summen bleiben bis zur manuellen Löschung erhalten. Der heutige Tag ist unvollständig. Frühere Vergleichszeiträume erscheinen erst nach vollständiger Vorlaufzeit. Orange Markierungen zeigen Änderungen, keinen Kausalnachweis.

Dashboard, CSV und Lese-API erfordern manage_options. CSV exportiert den gewählten Artikel oder die gesamte Website als Tageswerte. GET /wp-json/wanderdu-stats/v1/daily?days=30&article=1 liefert Zeitreihe, Summen, Vergleich und Artikelwerte. Ohne article wird die gesamte Website ausgewertet. Gültige Zeiträume sind 7, 30, 90 und 365 Tage. Für externe Auswertung WordPress-Authentifizierung über HTTPS verwenden. Der WordPress-MCP-Connector erhält dadurch nicht automatisch neue Fähigkeiten.

## Textvorschlag für die Datenschutzerklärung

Wir zählen Aufrufe unserer Beiträge und Seiten direkt auf dem Webserver. Um bekannte automatisierte Abrufe herauszurechnen, prüfen wir die vom Browser gesendete Softwarekennung. Dauerhaft bleiben in der Statistik nur Summen je Seite und Tag. Die Basiszählung setzt keine eigenen Cookies. Sie hilft uns, die Nachfrage nach unseren Inhalten einzuschätzen.

Bei aktivierter freiwilliger Messung ergänzen

Mit deiner Einwilligung messen wir auch wiederholte Aufrufe, sichtbare Zeit, erreichte Abschnitte und Klicks auf Karten und Topos. Wir verwenden dafür einen eigenen Cookie (wd_stats_v1), der deine Entscheidung und bei Zustimmung die zuletzt gezählten Seiten-IDs sowie Tages- und Minutenzähler bis zum nächsten Tageswechsel speichert. Du kannst unter Statistik-Einstellungen am Seitenende jederzeit widerrufen. Wir ersetzen die Zähler dann durch die Ablehnung. Bereits aggregierte Summen bleiben erhalten.

Vor Verwendung insbesondere Verantwortlichkeit, konkrete Rechtsgrundlagen, Einwilligungsnachweis, Hosting und Speicherfristen prüfen. Das Plugin stellt kein zentrales Einwilligungsprotokoll bereit.

## Entwicklung

Mit Python 3 über python3 plugins/wanderdu-stats/build.py paketieren. Auf einem Testsystem Basiszählung, Ablehnen, Zustimmen, erneuten Aufruf, Widerruf, Botfilter, CSV und REST-Berechtigungen prüfen. Testfälle siehe tests.md.
