# Wander Dude SEO

Kleines Plugin für WordPress ab 6.2 und PHP ab 7.4. Es ergänzt die WordPress-Beitragsbearbeitung um eigene SEO-Felder und erzeugt Meta Description, Open Graph, X Cards und BlogPosting strukturierte Daten. Die Felder werden als WordPress-Post-Metadaten gespeichert. Kein Tracking und kein externer Dienst.

## Installation und Prüfung

1. Lade das Plugin-ZIP aus den [SEO-Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-seo) herunter.
2. Öffne in WordPress **Plugins → Neues Plugin hinzufügen → Plugin hochladen** und wähle das ZIP.
3. Aktiviere Wander Dude SEO und leere gegebenenfalls aktive Seiten- und CDN-Caches.
4. Öffne einen veröffentlichten Beitrag ohne Anmeldung und prüfe den Seitenquelltext. Prüfe `<title>`, genau eine Meta Description, `og:title`, `twitter:card` und `BlogPosting`. Teste strukturierte Daten mit dem [Google-Test für Rich-Suchergebnisse](https://search.google.com/test/rich-results).

Nach Einrichtung des Wander Dude Updaters werden freigegebene neue Versionen über die reguläre WordPress-Updatefunktion angeboten. Ohne Updater können Releases weiterhin manuell installiert werden.

## SEO-Felder im Beitragseditor

Die Metabox **SweetChaos SEO** steht bei Standardbeiträgen zur Verfügung:

| Feld | Zweck |
|---|---|
| SEO-Titel | Überschreibt den Titel im HTML-`<title>`, Open Graph und X Cards. |
| Meta Description | Überschreibt den Textauszug bzw. die automatisch ermittelte Beschreibung. |
| Fokus-Schlüsselwort | Redaktionelle Orientierung. Es wird nicht als veraltetes `meta keywords` ausgegeben und beeinflusst kein Ranking automatisch. |

Leere Felder verwenden Rückfallwerte: SEO-Titel → WordPress-Beitragstitel; Meta Description → WordPress-Textauszug → erster geeigneter Absatz. Ein manuell gepflegter SEO-Textauszug wird für die Ausgabe auf 300 Zeichen begrenzt; der normale WordPress-Textauszug bleibt unverändert. Eingaben werden serverseitig bereinigt und nur mit gültigem Nonce sowie entsprechender Bearbeitungsberechtigung gespeichert. Die Metadaten sind für den WordPress-REST-Editor registriert.

Unterhalb der Felder zeigen zwei Vorschauen eine vereinfachte Google-Suchergebnis- und Social-Media-Karte. Sie aktualisieren sich beim Tippen. Sie sind eine redaktionelle Orientierung und keine pixelgenaue Wiedergabe: Suchmaschinen und soziale Netzwerke können Titel, Beschreibung, Bildausschnitt und Darstellung eigenständig verändern.

## Redaktionelle Hinweise

1. **Titel und URL** – Nenne Thema, Ort und konkreten Nutzen, soweit passend. Gleiche Zahlen und Karten mit dem aktuellen Inhalt ab. Bei Überarbeitungen den Permalink erhalten.
2. **SEO-Titel** – Formuliere verständlich und spezifisch. Vermeide Keyword-Aufzählungen. Als grobe Orientierung sind etwa 50–60 Zeichen sinnvoll; die Darstellung hängt aber von Pixelbreite und Suchanfrage ab.
3. **Meta Description** – Beschreibe den konkreten Inhalt und den Nutzen in ein bis zwei vollständigen Sätzen. Etwa 120–160 Zeichen sind ein Richtwert, keine technische Grenze. Google kann einen anderen Ausschnitt auswählen.
4. **Fokus-Schlüsselwort** – Verwende es als redaktionelle Prüfhilfe, nicht als Aufforderung zur künstlichen Wiederholung. Eine automatische Keyword-Dichtebewertung ist nicht Bestandteil des Plugins.
5. **Zuordnung und Bild** – Autor und öffentlichen Anzeigenamen prüfen, besonders bei Gastbeiträgen. Möglichst eine passende Kategorie und nur relevante Schlagwörter verwenden. Passendes Beitragsbild mit Nutzungsrechten auswählen und den Alt-Text in der Mediathek prüfen.
6. **Nach Veröffentlichung** – Erste Beitragsseite abgemeldet aufrufen. Titel, Beschreibung, URL, Autor und Vorschaubild prüfen. Bei Abweichungen zuerst Geltungsbereich, Plugin-Konflikte und vorhandene Caches kontrollieren.

## Redaktion und Ausgabe

| WordPress-Feld | Verwendung |
|---|---|
| SEO-Titel (falls gepflegt) | HTML-`<title>`, Open Graph und X Cards |
| WordPress-Beitragstitel | Rückfall für SEO-Titel und Überschrift in BlogPosting |
| Meta Description (falls gepflegt) | Beschreibung für Suchmaschinen, Open Graph, X und JSON-LD |
| Textauszug / erster geeigneter Absatz | Rückfallbeschreibung |
| Beitragsbild | Bild mit Abmessungen und vorhandenem Alternativtext für Social Media, Bild-URL für JSON-LD |
| Autor, Website-Name und Website-Logo | Öffentlicher Anzeigename, Herausgeber und optionales Logo |
| Sprache, Datum, Änderungsdatum | Sprach- und Zeitangaben |
| Kategorien und Schlagwörter | articleSection und keywords im BlogPosting |

Ohne manuellen Textauszug wird der erste geeignete Absatz ab 60 Zeichen verwendet und bei Bedarf auf 165 Zeichen plus Auslassungszeichen gekürzt. Ohne geeigneten Absatz entfällt die Beschreibung. Das Plugin führt keine Shortcodes oder dynamischen Blöcke aus. Fehlt das Beitragsbild, entfällt die Bildangabe.

## Abgrenzung

Nur die erste Seite eines veröffentlichten, nicht passwortgeschützten Standardbeitrags. Seiten, Archive, eigene Inhaltstypen, Feeds, Vorschauen und Einbettungen bleiben außen vor. Keine Canonical-, Robots- oder Sitemap-Steuerung und keine Rankinggarantie.

Die Ausgabe pausiert bei erkannten Versionskonstanten von Yoast SEO, Rank Math, The SEO Framework, AIOSEO und SEOPress. Prüfe auf doppelte Angaben aus Themes oder weiteren Plugins. Bei Bedarf lässt sich die Ausgabe über den Filter `wanderdu_seo_enabled` abschalten. Er erhält einen Wahrheitswert und das WP_Post-Objekt.

## Tests

In einer isolierten WordPress-Installation mit öffentlichem Beispielbeitrag ID 1 und aktiviertem Plugin aus der Quellversion je Fall einen eigenen Prozess starten:

```sh
for test in hooks editor-save editor-invalid-nonce editor-no-capability regular password fallback conflict
do
  wp eval-file wp-content/plugins/wanderdu-seo/tests/smoke.php "$test" || exit 1
done
```

Die Fälle `hooks`, `editor-save`, `editor-invalid-nonce` und `editor-no-capability` prüfen die registrierten Hooks, das Speichern und Bereinigen der drei Metafelder, das Entfernen leerer Werte sowie das Abweisen ungültiger Nonces und fehlender Bearbeitungsrechte. Die Editor-Fälle verändern Metadaten von Beitrag ID 1 nur vorübergehend und stellen den Ausgangszustand anschließend wieder her. Deshalb ausschließlich in einer entbehrlichen Testinstallation ausführen. Die Tests ersetzen nicht den manuellen Gutenberg-/REST-Test. Vor einem Release außerdem je einen Beitrag mit und ohne Beitragsbild sowie die Startseite prüfen.
