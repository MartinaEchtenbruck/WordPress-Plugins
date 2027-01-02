# SweetChaos Stats

Lokale, datensparsame Tagesstatistik für eine einzelne WordPress-Installation ab WordPress 6.2 und PHP 7.4. Lizenz GPL-2.0-or-later.

## Google Search Console (Feature-Branch, noch kein Release)\n\nEine direkte optionale OAuth-Verbindung mit dem ausschließlich lesenden Scope `webmasters.readonly` wird entwickelt. Sie wird über Dashboard → Google Search Console konfiguriert. Für die Einrichtung ist ein Google-Cloud-Projekt mit aktivierter Search Console API und OAuth-Webanwendung erforderlich. Die Seite zeigt die exakte Redirect-URI. Nach Auswahl einer Property kann eine manuelle Synchronisierung der letzten 90 finalisierten Tage gestartet werden; zusätzlich ist eine tägliche WP-Cron-Synchronisierung vorgesehen. Die letzten drei Tage bleiben wegen der Datenverzögerung außen vor. GSC-Aggregate für Landingpages und Suchanfragen liegen in einer separaten Tabelle und werden nicht mit WordPress-Aufrufen vermischt. OAuth-Secret und Tokens werden AES-256-GCM-verschlüsselt mit dem WordPress-`AUTH_KEY` gespeichert. Diese Funktion ist noch nicht Teil des installierbaren Releases.\n\n## Umfang der aktuellen Version

Die Basisstatistik zählt öffentliche GET-Aufrufe der Start-/Blogübersicht sowie veröffentlichter Beiträge und Seiten. Sie zählt im Footer-Hook, schließt angemeldete Konten, passwortgeschützte Inhalte, Vorabrufe, Archive, Fehlerseiten und Vorschauen aus. Vollständige Seiten-Caches müssen den Statistikaufruf zulassen; PHP muss für jeden gezählten Seitenaufruf ausgeführt werden.

Die Statistik speichert ausschließlich aggregierte Summen je Kalendertag und Beitrags-/Seiten-ID. Es werden keine IP-Adressen, vollständigen User-Agent-Kennungen, Cookies, individuellen Besucher-IDs, Fingerprints, Einzelereignisse oder Besucherprofile gespeichert. Die User-Agent-Kennung wird ausschließlich während des Requests im Arbeitsspeicher geprüft und danach verworfen.

## Bot-Klassifizierung

| Kategorie | Beispiele / Erkennung |
|---|---|
| Suchmaschinen-Crawler | Googlebot, Bingbot, DuckDuckBot, Baiduspider, YandexBot, Applebot |
| SEO-Crawler | AhrefsBot, SemrushBot, Majestic/MJ12, DotBot, Screaming Frog |
| Social-Media-Crawler | Facebook, X/Twitter, Pinterest, LinkedIn, Slack, Telegram, WhatsApp, Discord |
| Sonstige bekannte Bots | weitere Muster wie Crawler, Spider, Headless, Lighthouse, curl, wget oder Monitoring |
| Verdächtig / fehlende Kennung | Request ohne User-Agent-Kennung |
| Aufrufe ohne erkannte Bots | Alle gezählten Abrufe abzüglich der erkannten Bots |

**Wichtige Grenze:** User-Agent-Angaben lassen sich fälschen. Ein Bot kann sich als normaler Browser ausgeben; ein Mensch kann einen ungewöhnlichen Client verwenden. Unbekannte Kennungen werden deshalb nicht als sicher menschlich bezeichnet. Die Kategorie „Aufrufe ohne erkannte Bots“ ist eine Näherung, keine verifizierte Zahl menschlicher Besucher. Die Erkennung ist kein Sicherheitssystem. Es werden keine IP- oder Reverse-DNS-Prüfungen vorgenommen.

## Daten und Auswertung

Die Tabelle mit WordPress-Präfix und Namen `sweetchaos_stats` speichert Tag, Objekt-ID und Summen: Aufrufe, erkannte Bots, Bot-Kategorien und redaktionelle Änderungen. Es gibt keine Einzelereignisse oder personenbezogenen Statistikdatensätze.

Das Dashboard liegt unter **Dashboard → SweetChaos Stats**. Es zeigt Zeiträume von 7, 30, 90 und 365 Tagen, Gesamt- und Artikelwerte, Tagesverläufe, Bot-Kategorien, Vorperiodenvergleich und CSV-Export. Die Daten beginnen mit Aktivierung; eine GA4-Migration findet nicht statt. Der aktuelle Tag ist unvollständig. Frühere Vergleichszeiträume erscheinen erst nach vollständiger Vorlaufzeit.

Eine Änderung an Titel, Auszug oder Inhalt eines veröffentlichten Beitrags bzw. einer Seite wird als aggregierter Tageswert markiert. Das ist ein redaktioneller Hinweis, kein Kausalnachweis.

Bei der ersten Aktivierung wird die Tabelle mit WordPress-Tabellenpräfix und dem Namen `sweetchaos_stats` neu angelegt. Das Plugin war auf SweetChaos bislang nicht installiert; dort gibt es daher keine vorhandene Stats-Tabelle und keine historischen Plugin-Daten oder Altspalten, die migriert werden müssten. Falls wider Erwarten bereits eine Tabelle dieses Namens existiert, ergänzt `dbDelta` das Schema, ohne vorhandene Summen zu löschen. Die Summen bleiben bis zur manuellen Löschung erhalten. Die Tabelle wird bei Deinstallation nicht automatisch gelöscht. Das Plugin bietet in dieser Version keinerlei einwilligungsabhängiges Besuchertracking an.

## REST-API

`GET /wp-json/sweetchaos-stats/v1/daily?days=30&article=2467`

Ohne `article` wird die gesamte Website ausgewertet. Gültige Zeiträume sind 7, 30, 90 und 365 Tage. Die REST-API erfordert `manage_options` und liefert keine Besucher-Einzelinformationen. Für externe Auswertung WordPress-Authentifizierung über HTTPS verwenden.

## WordPress Abilities API

Ab WordPress 6.9 registriert das Plugin vier Abilities: drei schreibgeschützte Lese-Abilities und eine explizite Synchronisierungs-Ability. Auf älteren WordPress-Versionen bleibt die Statistik funktionsfähig; die Abilities werden dort nicht registriert.

| Ability | Berechtigung | Zweck |
|---|---|---|
| `sweetchaos-stats/get-report` | `manage_options` | Aggregierte Tageswerte für die Website oder einen öffentlichen Beitrag/eine Seite lesen |
| `sweetchaos-stats/get-plugin-status` | `manage_options` | Plugin-Version und Abilities-Registrierung prüfen |
| `sweetchaos-stats/get-gsc-report` | `manage_options` | Aggregierte Search-Console-Kennzahlen nach Landingpage (`page`) oder Suchanfrage (`query`) lesen; Zeiträume 7/30/90/365 Tage, maximal 100 Zeilen. Klicks, Impressionen, CTR und impressionsgewichtete Position. |
| `sweetchaos-stats/sync-gsc` | `manage_options` | GSC-Synchronisierung der ausgewählten Property auslösen; standardmäßig die letzten 90 finalisierten Tage, optional ein Zeitraum bis maximal 90 Tage. Letztes mögliches Enddatum ist drei Tage vor heute (Pacific Time). Parallele Synchronisierungen werden blockiert. |

Die Lese-Abilities liefern ausschließlich aggregierte Statistikdaten. Die einzige zustandsverändernde Ability löst ausschließlich den begrenzten GSC-Import für die ausgewählte Property aus; sie bietet keinen Zugriff auf Besucher- oder Rohdaten und keine beliebigen Schreiboperationen. Ein MCP-Server muss die gewünschten Abilities zusätzlich für die verwendete WordPress-Rolle freigeben. Die Abilities sind nicht anonym ausführbar.

## Einwilligungsabhängige Funktionen

In dieser Version bewusst nicht enthalten: individuelle Wiedererkennung, Cookies, Sitzungs-/Lesezeitmessung, Scrolltiefe, Klicktracking und sonstige optionale Verhaltensanalyse. Es gibt dafür weder Schalter noch Einwilligungsdialog. Falls solche Funktionen später benötigt werden, müssen sie separat spezifiziert, standardmäßig deaktiviert und rechtlich geprüft werden.

## Installation und Prüfung

1. [Stats-ZIP aus den Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=sweetchaos-stats) herunterladen. Vorherige Sicherung und Rückfallmöglichkeit klären.
2. Unter Plugins → Neues Plugin hinzufügen → Plugin hochladen installieren und aktivieren.
3. Vollständige Seiten-Caches einschließlich CDN ausschließen bzw. leeren. PHP muss für jeden gezählten Seitenaufruf laufen.
4. Unter Dashboard → SweetChaos Stats einen öffentlichen Beitrag abgemeldet aufrufen. Nach Aktualisierung muss der Zähler steigen. Angemeldete Aufrufe dürfen nicht gezählt werden.
5. Botfilter-Muster vorzugsweise automatisiert prüfen. Keine künstlichen Bot-Aufrufe auf produktive Beiträge erzeugen, wenn sie die Live-Statistik verfälschen würden.

Es gibt keine separate Test- oder Staging-Instanz. Die WordPress-Integrationstests finden direkt auf dem Live-Blog `https://sweetchaos.de` statt; ausschließlich nicht destruktive und ausdrücklich freigegebene Prüfschritte.

Nach Einrichtung des SweetChaos Updaters werden freigegebene neue Versionen über die reguläre WordPress-Updatefunktion angeboten. Ohne Updater können Releases manuell installiert werden.

## Roadmap

Geplante und laufende Erweiterungen, einschließlich der Google-Search-Console-Integration, sind in [Stats-Roadmap](../../docs/sweetchaos-stats-roadmap.md) dokumentiert. Die dort als in Arbeit markierten Funktionen sind noch nicht Bestandteil eines veröffentlichten Releases.

## Entwicklung

Mit Python 3 über `python3 plugins/sweetchaos-stats/build.py` paketieren. Prüfen: PHP-Syntax, Paketinhalt, Aktivierung und Schema-Upgrade, anonyme Aufrufe, angemeldete Aufrufe, Bot-Kategorien, CSV, REST-Berechtigungen und Abilities. Die Workflow-Pipeline baut separate Dev- und Stable-Releases gemäß Repository-Prozess.
