# Wander Dude SEO

Kleines Plugin für WordPress ab 6.2 und PHP ab 7.4. Lizenz GPL-2.0-or-later. Es liest die vorhandenen Felder beim Aufruf über `wp_head` und speichert keine eigenen Daten. Kein zusätzliches JavaScript, CSS, Tracking oder externer Dienst.

## Installation

1. Lade das Plugin-ZIP aus den [SEO-Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-seo) herunter.
2. Öffne in WordPress **Plugins → Neues Plugin hinzufügen → Plugin hochladen** und wähle das ZIP.
3. Aktiviere Wander Dude SEO und leere gegebenenfalls aktive Seiten- und CDN-Caches.
4. Öffne einen veröffentlichten Beitrag ohne Anmeldung und prüfe den Seitenquelltext. Für einen Beitrag mit Textauszug sollte genau eine Meta-Description erscheinen. Prüfe zusätzlich `og:title`, `twitter:card` und `BlogPosting`. Teste strukturierte Daten mit dem [Google-Test für Rich-Suchergebnisse](https://search.google.com/test/rich-results).

Nach Einrichtung des Wander Dude Updaters werden freigegebene neue Versionen über die reguläre WordPress-Updatefunktion angeboten. Ohne Updater können Releases weiterhin manuell installiert werden.

## Redaktionscheckliste

1. **Titel und URL** – Nenne Thema, Ort und konkreten Nutzen, soweit passend. Gleiche Zahlen und Karten mit dem aktuellen Inhalt ab. Bei Überarbeitungen den Permalink erhalten.
2. **Textauszug** – In WordPress unter Beitrag → Textauszug oder über das Feld `excerpt` einen eigenen Klartext in ein bis zwei vollständigen Sätzen hinterlegen. Etwa 120–160 Zeichen sind ein Richtwert. Manuelle Auszüge kürzt das Plugin nicht automatisch. Keine Shortcodes, Linklisten, abgeschnittenen Einleitungen oder unbelegten Versprechen. Eine automatisch erzeugte Archivvorschau belegt keinen gespeicherten Auszug.
3. **Zuordnung und Bild** – Autor und öffentlichen Anzeigenamen prüfen, besonders bei Gastbeiträgen. Möglichst eine passende Kategorie und nur relevante Schlagwörter verwenden. Passendes Beitragsbild mit Nutzungsrechten auswählen und den Alt-Text in der Mediathek prüfen. Ein Bild im Fließtext allein genügt für die Bildausgabe nicht.
4. **Speichern und nachlesen** – Auszug am Beitrag kontrollieren. Bei Entwürfen die öffentliche Prüfung offenlassen. Keine zusätzlichen Meta-Tags oder JSON-LD-Blöcke in den Artikel setzen.
5. **Nach Veröffentlichung** – Erste Beitragsseite abgemeldet aufrufen. Im HTML genau eine `meta[name="description"]` erwarten. Deren Inhalt mit dem Auszug, `og:description`, `twitter:description` und der Beschreibung im `BlogPosting` vergleichen. Titel, URL, Autor und gegebenenfalls Vorschaubild prüfen. Bei Abweichungen zuerst Geltungsbereich, Plugin-Konflikte und vorhandene Caches kontrollieren. Kurz festhalten, was geprüft wurde und was offen ist.

## Redaktion und Ausgabe

| WordPress-Feld | Verwendung |
|---|---|
| Titel und Permalink | Überschrift in Schema.org, Social-Titel und Link |
| Manuell gepflegter Textauszug | Beschreibung für Suchmaschinen, Open Graph, X und JSON-LD |
| Beitragsbild | Bild mit Abmessungen und vorhandenem Alternativtext für Social Media, Bild-URL für JSON-LD |
| Autor, Website-Name und Website-Logo | Öffentlicher Anzeigename, Herausgeber und optionales Logo |
| Sprache, Datum, Änderungsdatum | Sprach- und Zeitangaben |
| Kategorien und Schlagwörter | articleSection und keywords im BlogPosting |

Schreibe pro Artikel einen eigenen Textauszug, der die konkrete Leserfrage beantwortet. Beispiel für Tokio – „Plane drei Tage in Tokio mit 25 kostenlosen Sehenswürdigkeiten, fünf Karten und Hinweisen zu Bahnverbindungen und Öffnungszeiten.“ Änderungen am Auszug können auch die Vorschau im Archiv verändern. Prüfe bei Gastbeiträgen, ob das WordPress-Autorenkonto die tatsächliche Urheberschaft wiedergibt.

Ohne Auszug wird der erste geeignete Absatz ab 60 Zeichen verwendet und bei Bedarf auf 165 Zeichen plus Auslassungszeichen gekürzt. Ohne geeigneten Absatz entfällt die Beschreibung. Fehlt das Beitragsbild, entfällt die Bildangabe. Das Plugin führt keine Shortcodes aus. Google kann selbst einen anderen Ausschnitt auswählen.

## Abgrenzung

Nur die erste Seite eines veröffentlichten, nicht passwortgeschützten Standardbeitrags. Seiten, Archive, eigene Inhaltstypen, Feeds, Vorschauen und Einbettungen bleiben außen vor. Titel, Canonical, Robots, Sitemap und bestehende Weiterleitungen bleiben unverändert. Keine Rankinggarantie.

Die Ausgabe pausiert bei erkannten Versionskonstanten von Yoast SEO, Rank Math, The SEO Framework, AIOSEO und SEOPress. Prüfe auf doppelte Angaben aus Themes oder weiteren Plugins. Bei Bedarf lässt sich die Ausgabe über den Filter `wanderdu_seo_enabled` abschalten. Er erhält einen Wahrheitswert und das WP_Post-Objekt.

## Tests und Paket

In einer isolierten WordPress-Installation mit öffentlichem Beispielbeitrag ID 1 und aktiviertem Plugin aus der Quellversion je Fall einen eigenen Prozess starten.

```sh
for test in regular password fallback conflict
do
  wp eval-file wp-content/plugins/wanderdu-seo/tests/smoke.php "$test" || exit 1
done
```

Zum Erstellen des ZIP aus dem Repository-Stamm `python3 plugins/wanderdu-seo/build.py` ausführen. Der Build benötigt Git und Python ab 3.10 und enthält keine Tests. Vor einem Release je einen Beitrag mit und ohne Beitragsbild sowie die Startseite prüfen.
