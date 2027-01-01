# Wander Dude SEO

Kleines Plugin für WordPress ab 6.2 und PHP ab 7.4. Es ergänzt die WordPress-Beitragsbearbeitung um eigene SEO-Felder und erzeugt Meta Description, Open Graph, X Cards und BlogPosting strukturierte Daten. Die Felder werden als WordPress-Post-Metadaten gespeichert. Zusätzlich können pro Beitrag eine abweichende Canonical-URL, eine explizite Noindex-Anweisung und ein eigenes Social-Media-Bild gepflegt werden. Kein Tracking und kein externer Dienst.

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
| Canonical-URL | Das Plugin verwendet automatisch die aktuelle WordPress-Permalink-URL. Diese wird im Editor als aktuell verwendete Canonical-URL angezeigt. Das optionale Feld darunter überschreibt sie nur bei Bedarf. Wird die Überschreibung gelöscht, greift wieder automatisch der aktuelle Permalink. |
| Noindex | Optionaler Ausschluss dieses Beitrags aus Suchmaschinenindizes. Standard ist normales Indexieren. Der Beitrag bleibt öffentlich erreichbar. |
| Social-Media-Bild | Optionales eigenes Bild aus der WordPress-Mediathek für Open Graph und X Cards. Ohne Auswahl wird automatisch das Beitragsbild verwendet. Entfernen der Auswahl stellt den Rückfall auf das Beitragsbild wieder her. |

Leere Felder verwenden Rückfallwerte: SEO-Titel → WordPress-Beitragstitel; Meta Description → WordPress-Textauszug → erster geeigneter Absatz. Ein manuell gepflegter SEO-Textauszug wird für die Ausgabe auf 300 Zeichen begrenzt; der normale WordPress-Textauszug bleibt unverändert. Eingaben werden serverseitig bereinigt und nur mit gültigem Nonce sowie entsprechender Bearbeitungsberechtigung gespeichert. Die Metadaten sind für den WordPress-REST-Editor registriert.

Die Canonical-URL muss eine absolute HTTP- oder HTTPS-Adresse sein. Ungültige Eingaben werden nicht als Canonical ausgegeben; ohne gültigen Wert wird der Permalink verwendet. Noindex setzt ausschließlich die Robots-Direktive `noindex`; Links bleiben standardmäßig `follow`. `nofollow` ist bewusst kein Redaktionsschalter: Für normale Blogbeiträge ist es nicht erforderlich. Noindex ist kein Zugriffsschutz.

Unterhalb der Felder zeigen zwei Vorschauen eine vereinfachte Google-Suchergebnis- und Social-Media-Karte. Beim SEO-Titel und bei der Meta Description zeigt der Editor live die eingegebene Zeichenzahl sowie den jeweils verwendeten Wert oder automatischen Fallback an. Etwa 50–60 Zeichen beim Titel und 120–160 Zeichen bei der Beschreibung sind redaktionelle Richtwerte, keine festen technischen Grenzen. Die Vorschauen aktualisieren sich beim Tippen. Das Social-Media-Bild lässt sich über die WordPress-Mediathek auswählen; die Vorschau zeigt das wirksame Bild. Gespeichert wird ausschließlich die Attachment-ID, keine Bildkopie. Die Vorschauen sind eine redaktionelle Orientierung und keine pixelgenaue Wiedergabe: Suchmaschinen und soziale Netzwerke können Titel, Beschreibung, Bildausschnitt und Darstellung eigenständig verändern.

## Maschinenlesbare Schnittstelle (WordPress Abilities API)

Ab WordPress 6.9 registriert das Plugin vier eigene Abilities. Sie werden über die WordPress Abilities API bereitgestellt und können von kompatiblen MCP-Servern sowie über die zugehörigen REST-Endpunkte entdeckt und aufgerufen werden. Auf älteren WordPress-Versionen bleibt das übrige SEO-Plugin funktionsfähig; die Abilities werden dort nicht registriert.

| Ability | Berechtigung | Zweck |
|---|---|---|
| `wander-dude-seo/get-post-seo` | `edit_posts` und `edit_post` für den konkreten Beitrag | Gespeicherte SEO-Werte und wirksame Fallback-Werte lesen |
| `wander-dude-seo/update-post-seo` | `edit_posts` und `edit_post` für den konkreten Beitrag | Ausschließlich SEO-Titel, Meta Description, Fokus-Keyword, Canonical-URL, Noindex-Einstellung und Social-Media-Bild ändern |
| `wander-dude-seo/list-posts` | `edit_posts`; Ergebnisse zusätzlich je Beitrag auf `edit_post` geprüft | Bearbeitbare Beiträge mit SEO-Werten auflisten |
| `wander-dude-seo/get-plugin-status` | `manage_options` | Plugin-Version und registrierte Abilities prüfen |

Die Schreib-Ability akzeptiert nur `post_id`, `seo_title`, `meta_description`, `focus_keyword`, `canonical_url`, `noindex` und `social_image_id`. Nicht übergebene Felder bleiben unverändert; explizit leere Werte löschen den jeweiligen gespeicherten SEO-Wert und aktivieren damit den normalen Fallback. Beitragstext, WordPress-Titel, Veröffentlichungsstatus und andere Metadaten sind nicht Teil dieser Schnittstelle. Eingaben werden anhand von JSON-Schemas validiert und zusätzlich serverseitig bereinigt. Die Beitragsberechtigung wird beim Aufruf erneut geprüft.

Die Listenfunktion liefert maximal 50 Beiträge pro Seite und keine Beitragstexte. Sie gibt nur Beiträge zurück, für die der aufrufende Benutzer `edit_post` besitzt. Die Plugin-Statusabfrage ist Administratoren vorbehalten.

**MCP-Freigabe:** Die Abilities sind als öffentlich entdeckbare Integrationsfunktionen registriert; das bedeutet keine anonyme Ausführungsberechtigung. Der Secure MCP Server muss die gewünschten Funktionen für die verwendete WordPress-Rolle freigeben. Schreibzugriff sollte nur für eine Rolle aktiviert werden, deren Benutzer die betreffenden Beiträge bearbeiten darf. Die OAuth-/Rollenfreigaben des MCP-Servers bleiben eine zusätzliche Zugriffsebene.

Das BlogPosting-Markup verwendet die Canonical-URL als Artikel-URL und als `mainEntityOfPage`, ergänzt Autorname und Autorenarchiv-URL, Herausgeber-Identität, Veröffentlichungs- und Änderungsdatum, normalisierte Sprachkennung sowie – sofern vorhanden – Beitrags-/Social-Bild und Website-Logo. Kategorie und Schlagwörter werden als `articleSection` und `keywords` ausgegeben. Optionale Werte, die nicht verfügbar sind, werden weggelassen.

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

Nur die erste Seite eines veröffentlichten, nicht passwortgeschützten Standardbeitrags. Seiten, Archive, eigene Inhaltstypen, Feeds, Vorschauen und Einbettungen bleiben außen vor. Keine Sitemap-Erstellung und keine Rankinggarantie. Canonical und Noindex gelten ausschließlich für geeignete veröffentlichte Standardbeiträge, wenn kein anderes erkanntes SEO-Plugin die Ausgabe übernimmt.

Die Ausgabe pausiert bei erkannten Versionskonstanten von Yoast SEO, Rank Math, The SEO Framework, AIOSEO und SEOPress. Prüfe auf doppelte Angaben aus Themes oder weiteren Plugins. Bei Bedarf lässt sich die Ausgabe über den Filter `wanderdu_seo_enabled` abschalten. Er erhält einen Wahrheitswert und das WP_Post-Objekt.

## Tests

In einer isolierten, entbehrlichen WordPress-Installation mit veröffentlichtem Standardbeitrag ID 1, gültigem Beitragsbild und aktiviertem Plugin aus der Quellversion je Fall einen eigenen Prozess starten. Die Schleife führt alle derzeit implementierten Smoke-Testfälle aus:

```sh
for test in hooks editor-save editor-invalid-nonce editor-no-capability rest-canonical-sanitizer rest-canonical canonical robots-noindex social-image schema-article ability-invalid-canonical ability-update ability-invalid-social-image ability-forbidden regular password fallback conflict
do
  wp eval-file wp-content/plugins/wanderdu-seo/tests/smoke.php "$test" || exit 1
done
```

Die Fälle `hooks`, `editor-save`, `editor-invalid-nonce` und `editor-no-capability` prüfen die registrierten Hooks, das Speichern und Bereinigen der SEO-Metafelder einschließlich Canonical und Noindex, das Entfernen leerer Werte sowie das Abweisen ungültiger Nonces und fehlender Bearbeitungsrechte. `rest-canonical-sanitizer` prüft erlaubte und ungültige Canonical-Adressen, `rest-canonical` prüft das Speichern über die WordPress-REST-API und verwirft ungültige Werte, `canonical` prüft Core-Canonical, Open Graph, BlogPosting und Permalink-Fallback, `robots-noindex` prüft `index,follow` als Standard und `noindex,follow` als explizite Einstellung. `social-image` prüft die Attachment-ID und den Rückfall auf das Beitragsbild. `ability-invalid-canonical` und `ability-invalid-social-image` prüfen atomare Zurückweisungen ungültiger Eingaben. `ability-update` prüft ein Mehrfeld-Update, das Beibehalten nicht übergebener Felder, explizites Löschen und die Zuordnung eines gültigen Bild-Attachments vom Beitragsbild des Testbeitrags. `ability-forbidden` prüft Lese-/Schreibzugriff und die Beitragsliste ohne `edit_post`-Berechtigung. Die Editor- und Abilities-Fälle verändern Metadaten von Beitrag ID 1 nur vorübergehend und stellen den Ausgangszustand anschließend wieder her. Der Smoke-Test löscht das Beitragsbild nicht; die Testinstallation selbst muss entbehrlich sein. Deshalb ausschließlich in einer entbehrlichen Testinstallation ausführen. Die Tests ersetzen nicht den manuellen Gutenberg-/REST-Test. Vor einem Release außerdem je einen Beitrag mit und ohne Beitragsbild sowie die Startseite prüfen.
