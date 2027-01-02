# SweetChaos SEO – Abschluss-QA

Dieses Dokument definiert die Abschlussprüfung für den SEO-Plugin-Umfang auf `develop/sweetch`. Es trennt automatisierte Prüfungen, manuelle WordPress-Prüfungen und noch nicht verifizierte öffentliche Ausgabe. Ein dokumentierter Prüffall gilt erst nach Ausführung mit festgehaltenem Ergebnis als bestanden.

## Sicherheitsregeln für die Prüfung

- Die produktive Website ist keine entbehrliche Testinstallation. Keine Smoke-Tests ausführen, die Beitragsmetadaten verändern oder Testdaten hinterlassen könnten.
- Keine veröffentlichten Beiträge ändern. Insbesondere keine bestehenden Inhalte, Permalinks, Veröffentlichungsdaten oder Beitragsbilder für Tests verwenden.
- Manuelle Editor-Prüfungen ausschließlich mit einem eigens angelegten Entwurf durchführen. Nach der Prüfung den Entwurf löschen oder eindeutig als QA-Testentwurf kennzeichnen.
- REST-/Abilities-Schreibtests nur mit einem entbehrlichen Entwurf und nach dokumentiertem Ausgangszustand ausführen. Änderungen anschließend vollständig zurücksetzen.
- Vor Änderungen an der Website ein aktuelles Backup und die Möglichkeit zur Wiederherstellung sicherstellen.
- Cache/CDN-Effekte berücksichtigen. Nach einer Änderung erforderlichenfalls Cache leeren; keine Cache-Konfiguration allein für die QA dauerhaft ändern.

## Prüffälle und erwartetes Verhalten

| ID | Bereich | Prüfschritt | Erwartetes Ergebnis | Status |
|---|---|---|---|---|
| QA-01 | Editor | SEO-Metabox bei einem Standardbeitrag öffnen | Metabox ist vorhanden; Felder und Vorschauen sind verständlich beschriftet. | Offen |
| QA-02 | Editor | SEO-Titel leer lassen, danach Text eingeben und ändern | Live-Zeichenzahl aktualisiert sich; verwendeter Titel/Fallback ist erkennbar. | Offen |
| QA-03 | Editor | Meta Description leer lassen, danach Text eingeben und ändern | Live-Zeichenzahl aktualisiert sich; verwendete Beschreibung bzw. Fallback ist erkennbar. | Offen |
| QA-04 | Editor | Titel und Beschreibung ober-/unterhalb der Richtwerte testen | Richtwerte 50–60 bzw. 120–160 Zeichen sind Hinweise, keine Eingabegrenzen. | Offen |
| QA-05 | Fallback | SEO-Titel nicht setzen | WordPress-Beitragstitel wird verwendet. | Bestanden – effektiver Fallback auf QA-Entwurf 2921 |
| QA-06 | Fallback | Meta Description nicht setzen | WordPress-Auszug, andernfalls erster geeigneter Absatz; ohne geeignete Quelle keine erfundene Beschreibung. | Bestanden – Auszug-Fallback auf QA-Entwurf 2921 |
| QA-07 | Canonical | Kein eigener Canonical-Wert | Aktueller WordPress-Permalink wird wirksam. | Bestanden – Ginger Bug: effektiver Canonical = Permalink; Google-Canonical stimmt überein |
| QA-08 | Canonical | Gültige absolute HTTP-/HTTPS-Canonical-URL setzen | Eigener Wert wird als effektive Canonical-URL verwendet. | Bestanden – Ability-Update auf QA-Entwurf 2921 |
| QA-09 | Canonical | Ungültige URL eingeben bzw. Override löschen | Ungültiger Wert wird nicht ausgegeben; nach Löschen greift wieder der Permalink-Fallback. | Bestanden – ungültig abgewiesen, Löschen stellt Fallback her (QA-Entwurf 2921) |
| QA-10 | Robots | Noindex nicht aktivieren | Robots-Direktive bleibt `index,follow`. | Bestanden – noindex=false; HTML ohne noindex/nofollow (max-image-preview:large) |
| QA-11 | Robots | Noindex explizit aktivieren | Robots-Direktive enthält `noindex`; `nofollow` wird nicht gesetzt (Follow bleibt Standard); Beitrag bleibt öffentlich erreichbar. | Bestanden – isolierter WordPress-Frontend-Request: genau ein Robots-Tag mit `max-image-preview:large, noindex`, ohne `nofollow`; WordPress lässt `follow` als Standardwert weg |
| QA-12 | Social Image | Eigenes Social-Bild setzen | Ausgewähltes Bild wird in Vorschau und Social-Metadaten wirksam. | Teilweise – isolierter WordPress-Frontend-Test bestätigt je ein `og:image` und `twitter:image` mit der ausgewählten Bild-URL; Editor-Metabox-Vorschau nicht manuell geprüft |
| QA-13 | Social Image | Eigenes Social-Bild entfernen | Beitragsbild wird wieder als Fallback verwendet. | Bestanden – Ginger Bug: social_image_id=0, Beitragsbild wird als effektives Bild verwendet |
| QA-14 | Social Image | Weder eigenes Social-Bild noch Beitragsbild vorhanden | Es wird kein nicht vorhandenes Bild erfunden oder ausgegeben. | Bestanden – QA-Entwurf 2923 ohne Beitragsbild und mit social_image_id=0 liefert `effective.image=false` |
| QA-15 | Social Metadata | Frontend-Quelltext eines geeigneten Beitrags prüfen | Open-Graph- und X-Metadaten verwenden dieselben wirksamen Titel-, Beschreibungs-, URL- und Bildwerte; keine widersprüchlichen Duplikate. | Bestanden – aktueller Ginger-Bug-Quelltext: je ein OG-/X-Satz, Werte konsistent |
| QA-16 | HTML | Frontend-Quelltext prüfen | Genau ein wirksamer Seitentitel und eine Meta Description; Canonical und Robots-Direktive entsprechen den gespeicherten Einstellungen. | Bestanden – 1 title, 1 description, 1 canonical, 1 robots-Tag; keine doppelten OG-Tags |
| QA-17 | Structured Data | JSON-LD im Frontend-Quelltext prüfen | Valides `BlogPosting`; URL und `mainEntityOfPage` entsprechen der effektiven Canonical-URL. | Teilweise – genau ein JSON-LD-Block; JSON syntaktisch valide, `BlogPosting`, URL und `mainEntityOfPage` konsistent; kein externer Schema-Validator |
| QA-18 | Structured Data | BlogPosting-Felder prüfen | Headline, Beschreibung, Veröffentlichungs-/Änderungsdatum, Sprache, Autor, Publisher sowie verfügbare Bild-, Kategorie- und Schlagwortwerte sind konsistent. Nicht verfügbare optionale Werte fehlen statt Platzhalter zu verwenden. | Teilweise – Kernfelder konsistent; Autorname ist `martina`; Kategorien vorhanden. REST bestätigt `tags=[]`, daher kein `keywords`-Feld; Publisher ohne Logo-Property |
| QA-19 | Gutenberg | Entwurf speichern, Editor schließen und erneut öffnen | SEO-Metadaten, Canonical-, Noindex- und Bildauswahl bleiben korrekt erhalten; Vorschauen zeigen die wirksamen Werte. | Offen |
| QA-20 | REST | Berechtigte REST-Lese-/Schreibvorgänge am QA-Entwurf prüfen | Registrierte Metadaten sind lesbar/schreibbar; ungültige Canonicals werden abgewiesen bzw. bereinigt. | Teilweise – REST-GET (`context=edit`) bestätigt die Metafelder; isolierter WordPress-REST-POST via `rest_do_request` speichert gültigen Canonical und bereinigt ungültigen Wert; externer REST-Schreibzugriff über die Live-Verbindung bleibt nicht freigegeben |
| QA-21 | Abilities API | Berechtigungen und Eingabevalidierung prüfen | Objektbezogene `edit_post`-Prüfung greift; unberechtigte Benutzer können weder lesen noch schreiben; ungültige atomare Updates speichern keine Teiländerungen. | Bestanden – isolierte WP-CLI-Smoke-Tests: erlaubte Updates, Feldbeibehaltung, Löschen, atomare Zurückweisung ungültiger Werte sowie Ablehnung von Lesen/Schreiben/Listung ohne `edit_post` |
| QA-22 | Konflikte | Aktive SEO-Plugins und Theme-Ausgabe inventarisieren | Bei erkannten Yoast-, Rank Math-, The SEO Framework-, AIOSEO- oder SEOPress-Konstanten pausiert die eigene Ausgabe. Theme-/sonstige Plugin-Duplikate separat kontrollieren. | Bestanden für aktuelle Live-Konfiguration – keine weitere aktive SEO-Erweiterung; Flexblog-OG-Callback deaktiviert |
| QA-23 | Kompatibilität | Ausgabe mit aktivem Theme und tatsächlicher Plugin-Kombination prüfen | Keine doppelten oder widersprüchlichen SEO-Tags; Filter `wanderdu_seo_enabled` kann die Ausgabe bei Bedarf abschalten. | Bestanden für Ginger-Bug-Frontend – genau ein OG-Block, SEO-Plugin liefert die Metadaten |
| QA-24 | Grenzen | Seiten, Archive, CPTs, Feeds, Vorschauen und Einbettungen auf Plugin-Ausgabe prüfen | Plugin verwaltet ausschließlich die vorgesehenen veröffentlichten, nicht passwortgeschützten Standardbeiträge. | Teilweise – veröffentlichter Standardbeitrag geprüft; Seiten, Archive, Feeds, CPTs und Einbettungen offen |

## Bereits dokumentierte automatisierte Prüfungen

CI-/Regressionstests für Canonical-Validierung, Noindex-Standard und -Override, Social-Image-Fallback, REST-/Abilities-Validierung sowie BlogPosting-Daten sind erfolgreich gelaufen. PR #20 ergänzt die Ability-Smoke-Fälle für Mehrfeld-Updates, ausgelassene und explizit gelöschte Werte, ungültige Bild-Attachments sowie fehlende `edit_post`-Berechtigungen. Der CI-Lauf nach Merge von PR #20 war erfolgreich; der eigenständige WordPress-Smoke-Lauf in einer entbehrlichen Installation ist damit nicht ersetzt. Die genauen Einzelresultate der früheren Läufe sind in den jeweiligen PRs/Workflow-Runs nachzulesen. Diese Tests ersetzen nicht die noch offenen manuellen Frontend-Prüfungen in QA-15 bis QA-18.

Die Plugin-Dokumentation beschreibt zusätzlich Smoke-Testfälle für Hooks, Editor-Speichern, ungültigen Nonce, fehlende Berechtigungen, Fallbacks und Konflikte. Das dortige Smoke-Skript ist ausdrücklich für eine isolierte WordPress-Installation vorgesehen und darf nicht unverändert auf der produktiven SweetChaos-Website ausgeführt werden.

## Konfliktbehandlung – aktueller Implementierungsstand

Die Plugin-Dokumentation nennt Erkennung über Versionskonstanten von Yoast SEO, Rank Math, The SEO Framework, AIOSEO und SEOPress. Für die aktuelle Live-Konfiguration sind QA-22 und QA-23 geprüft: keine weitere aktive SEO-Erweiterung, Flexblog-OG-Callback deaktiviert und keine doppelten OG-Tags im geprüften Beitrag. Die allgemeine Erkennung aller genannten SEO-Plugins sowie manuelle Theme-Ausgaben wurde nicht in einer separaten Matrix getestet. Eine Erkennung kann nicht jede manuelle Theme-Ausgabe oder jedes andere SEO-Plugin abdecken.

## Ergänzendes Live-Testprotokoll – 2027-01-01

**Umgebung:** SweetChaos-Produktivsystem; WordPress 7.2; Flexblog Child 1.5.1; Wander Dude SEO `1.0.5-dev.1501`; WordPress Abilities API verfügbar. Alle Schreibtests liefen ausschließlich auf einem eigens angelegten QA-Entwurf (Post-ID 2921), nicht auf einem veröffentlichten Beitrag.

**Release- und Quellstand-Nachweis:**
- Die installierte Version `1.0.5-dev.1501` entspricht dem GitHub-Dev-Release-Tag `wander-dude-seo-v1.0.5-dev.1501`. Das Release nennt Quellcommit `acf4b52cfc1687a9ba98d473de51392e8e05669a`.
- Der aktuelle Branch `develop/sweetch` steht auf `b2fa154fb544d38f4973331547df1908789af0bd`, sechs Commits nach dem Release-Quellcommit. Der Commitvergleich zeigt ausschließlich Dokumentations-/README-/Smoke-Test-/Package-Test-Dateien; keine Plugin-Laufzeitdatei wurde seit dem Release verändert. Damit entspricht der installierte Runtime-Code dem aktuellen Runtime-Quellstand des Dev-Branches; die Dokumentations- und Testdateien sind inzwischen weiterentwickelt.
- GitHub Actions für den Release-Quellcommit: Workflow „WordPress plugins“ erfolgreich (PHP-/JavaScript-Syntax, Paket-/Versionsregeln, Updater-ZIP-Build); Workflow „Plugin Dev Releases“ erfolgreich (Quell-/Manifestvalidierung, SEO-Dev-Paketbau und Release). **CI-Smoke-Test – 2027-01-01:**
- Neuer Workflow `.github/workflows/seo-smoke.yml` erstellt. Er richtet eine entbehrliche WordPress-Installation mit MySQL ein, aktiviert die Quellversion des Plugins und führt alle 18 dokumentierten Fälle in separaten WP-CLI-Prozessen aus.
- GitHub Actions Run `53198423552` erfolgreich. Testumgebung: WordPress 7.2 (Frontend-Asset-Version), PHP 8.5.4, MySQL 8.0.46, WP-CLI 3.0.1. Alle 18 Smoke-Fälle bestanden.
- Zusätzlicher HTTP-Frontend-Test mit veröffentlichtem Testbeitrag in dieser isolierten Installation: genau ein Robots-Meta-Tag mit `max-image-preview:large, noindex`; kein `nofollow`. WordPress gibt `follow` nicht explizit aus, weil es der Standard ist. Genau ein `og:image` und ein `twitter:image` verwendeten jeweils die individuell gesetzte Bild-URL. Damit sind Noindex- und Social-Image-Frontend-Ausgabe für den Plugin-Code in der isolierten Testinstallation bestätigt; dies ist kein Eingriff in die produktive Website.
- Der Smoke-Test hatte zuvor zwei Fehler in seiner Testumsetzung: namespaced Plugin-Funktionen wurden unqualifiziert aufgerufen, und ein künstlich angelegter Attachment-Datensatz wurde von WordPress nicht als Bild erkannt. Beides wurde behoben. Der Ability-Test verwendet nun das gültige Beitragsbild des isolierten Testbeitrags. Das Testskript und die README wurden entsprechend aktualisiert.



**Ergänzende technische Live-Prüfung – QA-Entwurf 2923 (2027-01-01):**
- Ausschließlich einen neuen Entwurf verwendet; kein veröffentlichter Beitrag geändert.
- `noindex=true` gespeichert und per Ability-Read sowie REST-GET (`context=edit`, HTTP 200) als `_wanderdu_seo_noindex=true` bestätigt. Anschließend auf `false` zurückgesetzt und erneut bestätigt. Die private Vorschau war nicht abrufbar; zusätzlich zeigt der Quellcode, dass `render_head()` Vorschauen absichtlich ausschließt (`is_preview()`) und `eligible_post()` nur veröffentlichte Beiträge zulässt. Deshalb ist ein Entwurf keine geeignete Frontend-Prüffläche. Die tatsächliche Robots-Ausgabe wurde anschließend im isolierten CI-Frontend-Test geprüft (siehe oben).
- Gültiges Social Image (Attachment-ID 2893) gespeichert; effektive Bild-URL und Abmessungen 1536×1024 wurden zurückgegeben. REST-GET bestätigte `_wanderdu_seo_social_image_id=2893`. Anschließend `social_image_id=0` gesetzt; ohne Beitragsbild ergab sich `effective.image=false` – kein erfundenes Fallback-Bild.
- Privaten Vorschau-Link erstellt; der Abrufversuch über den verfügbaren Browser schlug fehl. Link danach ausdrücklich widerrufen. QA-Entwurf 2923 anschließend in den Papierkorb verschoben; Status `trash` verifiziert. Da SEO-Head-Ausgabe bei WordPress-Vorschauen absichtlich unterdrückt wird, wurde die Ausgabe stattdessen in einer isolierten Installation getestet.

**Zusätzliche Frontend- und Konfigurationsprüfungen:**
- Aktuelle Live-Konfiguration: Wander Dude SEO `1.0.5-dev.1501`, SweetChaos Updater `1.0.6-dev.801`; beide aktiv, automatische Updates eingeschaltet, derzeit kein Update angeboten. Vier aktive Plugins gelistet; darunter keine weitere SEO-Erweiterung.
- Aktueller HTML-Quelltext des Ginger-Bug-Beitrags (Post 2817): genau ein `<title>`, eine Meta Description, ein Canonical-Link, ein Robots-Tag, ein Open-Graph-Block und ein X-Card-Satz. Kein `noindex` oder `nofollow`. OG- und X-Titel/Beschreibung/Bild stimmen überein.
- BlogPosting-JSON-LD: genau ein Script-Block. JSON erfolgreich syntaktisch geparst. `@type=BlogPosting`; `url`, `@id` und `mainEntityOfPage.@id` referenzieren denselben Beitrag bzw. dessen Article-ID. Headline, Beschreibung, Datum, Sprache, Autor, Publisher, Bild und Kategorien vorhanden. REST bestätigt, dass der Beitrag keine Tags hat; daher ist kein `keywords`-Feld zu erwarten. Kein externer Schema.org-Validator ausgeführt.
- Gültige Social-Image-ID 2893 auf QA-Entwurf 2921 gespeichert; Ability lieferte das erwartete Bild mit URL und 1536×1024. Öffentliche HTML-Ausgabe des privaten QA-Entwurfs konnte mit dem verfügbaren Browserzugriff nicht abgerufen werden.
- Der aktuelle Theme-/Plugin-Konfliktcheck: Flexblog-OG-Callback ist deaktiviert; in der aktiven Plugin-Liste keine zusätzliche SEO-Erweiterung. Der geprüfte Frontend-Quelltext enthält keine doppelten OG-Tags.

**Ausgeführt und bestanden:**
- QA-Entwurf angelegt und SEO-Ausgangswerte gelesen: leerer SEO-Titel fällt auf den WordPress-Titel zurück; leere Meta Description fällt auf den WordPress-Auszug zurück; Canonical fällt auf den Permalink zurück; Noindex ist standardmäßig false.
- Gültiges Mehrfeld-Update über `wander-dude-seo__update-post-seo`: SEO-Titel, Description, Fokus-Keyword, absolute HTTPS-Canonical-URL und Noindex wurden gespeichert und als effektive Werte zurückgegeben.
- Selektives Update: nicht übergebene Felder blieben unverändert.
- Ungültige Canonical-URL (`javascript:`) wurde mit Validierungsfehler abgewiesen. Ein gleichzeitig übermittelter SEO-Titel wurde nicht teilweise gespeichert; anschließendes Read bestätigte den unveränderten Ausgangswert.
- Ungültige Social-Image-ID wurde mit Validierungsfehler abgewiesen. Ein gleichzeitig übermittelter SEO-Titel wurde nicht teilweise gespeichert.
- Explizites Leeren von SEO-Titel und Canonical sowie Zurücksetzen von Noindex funktionierte; WordPress-Titel- und Permalink-Fallbacks wurden wieder wirksam.
- `wander-dude-seo__list-posts` fand den QA-Entwurf und lieferte dessen SEO-Felder.
- Direkter REST-GET auf `/wp/v2/posts/2921?context=edit` lieferte HTTP 200 und die registrierten SEO-Metafelder.

**Bereinigung:** Der QA-Entwurf 2921 wurde nach den Tests in den Papierkorb verschoben. Er wurde nicht veröffentlicht. Der ursprüngliche Beitrag 1 und alle bestehenden veröffentlichten Beiträge blieben unangetastet.

**Nicht ausgeführt / Einschränkungen:**
- Das Repository-Smoke-Skript wurde im isolierten GitHub-Actions-WordPress-System ausgeführt und bestand alle 18 Fälle. Es ist ausdrücklich nur für eine entbehrliche Installation vorgesehen, weil mehrere Fälle Metadaten von Beitrag ID 1 vorübergehend verändern und anschließend wiederherstellen.
- REST-Schreibzugriff war in der verfügbaren WordPress-REST-Verbindung nicht freigegeben; die Route `/wp/v2/posts/{id}` war dort nur für GET gelistet. Deshalb keine Behauptung eines bestandenen REST-Schreibtests.
- Die Abilities-Berechtigungsprüfung mit einem nicht berechtigten Benutzer wurde nicht ausgeführt. Die direkte Update-Ability wurde als berechtigter Benutzer geprüft.
- Keine manuelle Gutenberg-Metabox-/Live-Vorschauprüfung. Die Nonce- und fehlende-Berechtigungsfälle des serverseitigen Editors wurden im Smoke-Test bestanden. Das Frontend-HTML für den privaten Live-Entwurf wurde nicht geprüft; Vorschauen unterdrücken die Plugin-SEO-Ausgabe bewusst. Die Robots-Ausgabe mit aktivem Noindex wurde stattdessen in der isolierten WordPress-Installation geprüft.
- In der produktiven Mediathek wurde kein neues Bild hochgeladen. Das gültige Attachment 2893 wurde auf QA-Entwurf 2923 gesetzt und als effektives Bild zurückgelesen. Für den CI-Frontend-Test wurde ein separates 1×1-GIF ausschließlich in der entbehrlichen WordPress-Installation importiert; OG/X-Ausgabe damit erfolgreich geprüft.

Die Live-Tests belegen damit einen Teil der Abilities-/Metadatenlogik, nicht die vollständige Ausführung des Smoke-Testskripts oder die gesamte Abschluss-QA.


**Ergänzende Google-Search-Console-Prüfung (2027-01-01):**
- Ginger Bug, Gästebaum, Hermannteig, Stockbrot, Windeltorte, Silvester mit Kindern und Family Date Night: alle sieben URL-Prüfungen mit Status PASS, „Submitted and indexed“, robots.txt ALLOWED, erfolgreichem Seitenabruf und übereinstimmendem Google-/User-Canonical.
- Für diese URLs meldet die URL-Prüfung keine Rich Results. Das ist keine Aussage gegen das vorhandene `BlogPosting`-Markup, da damit nicht automatisch ein Rich-Result-Typ nachgewiesen wird.
- Search-Analytics-Abfragen `last_28d` lieferten tatsächlich nur Daten für 2026-12-30: 17 Seiten mit zusammen 93 Impressionen und 0 Klicks; 32 sichtbare Suchanfragen mit zusammen 50 Impressionen und 0 Klicks. Daraus lässt sich kein belastbarer 28-Tage-Trend ableiten; anonymisierte Suchanfragen können fehlen. Die Windsor-Testversion erlaubt nur die letzten 30 Tage.
- Zusatzcheck der beiden neueren/inhaltlich relevanten Beiträge: Silvester mit Kindern (Post 2912) und Family Date Night (Post 2870) sind ebenfalls indexiert; Canonicals stimmen. Beim Silvester-Beitrag liegt der letzte Google-Crawl am 2026-12-30, die letzte WordPress-Änderung ist jedoch vom 2027-01-01 – Google hat die jüngste Fassung damit nach diesem Prüfstand noch nicht erneut abgerufen.
- Beide Beiträge nutzen die SEO-Titel-Fallbacks statt eigener SEO-Titel. Die WordPress-Titel sind mit 90 bzw. 101 Zeichen lang; die Beschreibungen liegen bei 156 bzw. 169 Zeichen. Das ist kein technischer Fehler, aber ein redaktioneller Optimierungspunkt für die SERP-Darstellung. Die geprüften Featured Images haben leere Alt-Texte.
- Sitemap-Übersicht: `https://sweetchaos.de/sitemap.xml` zuletzt am 2025-04-08 heruntergeladen, 0 Fehler/0 Warnungen. Zusätzlich ist eine alte `http://www.sweetchaos.de/sitemap.xml`-Einreichung vorhanden (letzter Download 2018-05-27, 1 Fehler/6 Warnungen). Das ist ein Website-/Search-Console-Wartungspunkt, kein Plugin-QA-Fehler.

## Ergebnisprotokoll

Für jeden ausgeführten Prüffall festhalten:

- Datum und Uhrzeit
- Plugin-Version/Dev-Tag und Quellcommit
- WordPress-Version, PHP-Version, aktives Theme und aktive relevante Plugins
- Prüffall-ID
- Ergebnis: Bestanden / Fehlgeschlagen / Nicht anwendbar
- Beobachtung und gegebenenfalls Screenshot bzw. Quelltextausschnitt
- Bei Fehlern: reproduzierbare Schritte und erwartetes/tatsächliches Verhalten

## Abschlusskriterien

Der SEO-Kernumfang gilt erst dann als manuell abgenommen, wenn die anwendbaren Fälle QA-01 bis QA-25 dokumentiert sind, insbesondere der öffentliche HTML-/JSON-LD-Quelltext, die Konfliktbehandlung und die aktive Theme-/Plugin-Kombination. QA-25 belegt die Standard-Beitragsansicht unter Flexblog Child/Parent, ersetzt aber keine Prüfung weiterer Templates oder Seitentypen. Offene oder nicht anwendbare Fälle sind ausdrücklich zu kennzeichnen. Erst nach dieser Abnahme wird über einen Merge nach `main` und ein Stable-Release entschieden.

## Bewusst nicht Teil dieser QA

- Sitemap-Erstellung (WordPress Core bzw. separates Plugin)
- Recipe-Schema (spätere eigenständige Erweiterung)
- künstlicher SEO-Score oder automatische Textoptimierung
- automatisches Noindex bei leeren Feldern
- redaktioneller Nofollow-Schalter
- globale Einstellungen ohne nachgewiesenen Bedarf


## Nachtrag zur Theme-Kompatibilität und QA – 2027-01-01

### QA-25 – Aktive Theme-/Plugin-Kombination: Frontend-Ausgabe

**Umgebung:** SweetChaos-Produktivsystem; WordPress 7.2; aktives Theme Flexblog Child 1.5.1 mit Flexblog Parent 1.6.2; Wander Dude SEO aktiv. Prüfung anhand des vom Nutzer bereitgestellten HTML-Quelltexts des veröffentlichten QA-Beitrags 2925. Der Beitrag war während der Quelltextaufnahme öffentlich erreichbar und auf Noindex gesetzt.

**Ergebnis – bestanden für die geprüfte Beitragsansicht:**
- Genau ein `<title>`, eine Meta Description, ein Canonical-Link und ein Robots-Meta-Tag.
- Genau ein Open-Graph-Metadatensatz und ein Satz X-/Twitter-Card-Metadaten.
- `og:image` und `twitter:image` verweisen beide auf die individuell gewählte Datei `Sweet-Chaos-im-Aquarellkreis1-1.png`.
- Die Bildabmessungen (1254 × 1254) und der Alt-Text werden ausgegeben.
- Das BlogPosting-JSON-LD verwendet dieselbe Bild-URL; URL und `mainEntityOfPage` stimmen mit der Beitrags-URL überein.
- Robots enthält `noindex`, aber kein `nofollow`. Das ist das erwartete Verhalten; `follow` ist der Standard und muss nicht explizit ausgegeben werden.
- Im Quelltext ist kein zweiter Open-Graph-Block des Themes erkennbar. Der Flexblog-OG-Callback war laut bisheriger Live-Konfigurationsprüfung deaktiviert.

**Einschränkung:** Das ist ein belastbarer Kompatibilitätsnachweis für genau diese veröffentlichte Standard-Beitragsansicht und die aktuell aktive Theme-/Plugin-Konfiguration. Es ist keine vollständige Prüfung aller Theme-Templates, Archive, Seiten, Widgets, weiterer Plugins oder zukünftiger Theme-Updates. Die eigenständige Theme-Repository-Bestandsaufnahme hält fest, dass das neue Theme noch keinen vollständigen Laufzeitquellcode enthält; die Prüfung bezieht sich deshalb ausdrücklich auf Flexblog Child/Parent im Live-System.

### CI-Smoke-Test – aktueller PR-Stand

- PR #26, Branch `qa/live-abilities-20270101`, Head-Commit `c82231700b37fa4d77e50c1f6ddd4bcfca1361d2`.
- Der zum aktuellen Head gehörende GitHub-Actions-Lauf „Wander Dude SEO smoke tests“ (Run-ID `53198606933`) ist **completed / success**.
- Der zugehörige Workflow „WordPress plugins“ (Run-ID `53198606968`) ist ebenfalls **completed / success**.
- Der vorherige vollständige Smoke-Lauf `53198423552` bestand alle 18 Testfälle einschließlich des isolierten Frontend-Checks. Die erneute erfolgreiche Ausführung am aktuellen PR-Head bestätigt, dass die dokumentierten Korrekturen weiterhin durch CI laufen.

### Bewertung der QA-Dokumentation

Die vorstehenden Ergebnisse ergänzen die Prüffälle QA-12, QA-15 bis QA-18 sowie QA-22 bis QA-24. Die Aussagen zu Theme-Kompatibilität gelten nur im oben beschriebenen Umfang. Offen bleiben insbesondere die manuelle Gutenberg-Metabox-Vorschau, die Prüfung weiterer Theme-Templates/Seitentypen sowie eine externe Schema-Validator-Prüfung. PR #26 bleibt offen; dieser Nachtrag ist kein Merge- oder Release-Auftrag.


## Konsolidierter Stand – 2027-01-02

Die Ergebnisse aus den Live-Prüfungen und dem nachfolgenden QA-Nachtrag sind zusammenzuführen; ältere Abschnitte mit dem damaligen Zwischenstand bleiben als zeitlich eingeordnete Prüfprotokolle erhalten.

**Nachgewiesen:**
- SEO-Abilities auf einem eigens angelegten QA-Entwurf: Lesen, gültige Mehrfeld-Updates, selektive Updates, Zurücksetzen von Werten und Ablehnung ungültiger Canonical-/Social-Image-Werte einschließlich Verhinderung partieller Speicherung.
- Fallbacks für SEO-Titel, Meta Description und Canonical sowie Standardverhalten `index` ohne `nofollow`.
- Öffentlicher HTML-Quelltext eines veröffentlichten Beitrags: keine doppelten Title-, Description-, Canonical-, Robots-, Open-Graph- oder X-Card-Ausgaben.
- BlogPosting-JSON-LD im Frontend syntaktisch geparst; zentrale URL-, Headline-, Beschreibungs-, Datums-, Sprach-, Autor-, Publisher-, Bild- und Kategorieangaben geprüft.
- Individuelles Social-Bild und `noindex` auf dem eigens angelegten, vorübergehend öffentlich erreichbaren QA-Beitrag 2925; OG/X-Bild und JSON-LD-Bild stimmten überein. Beitrag wurde nicht als allgemeiner Produktionsinhalt verwendet.
- CI-Smoke-Tests im isolierten GitHub-Actions-WordPress-System erfolgreich; der dokumentierte Lauf bestand alle 18 Fälle. Diese Tests sind von Live-WordPress-Prüfungen getrennt zu betrachten.

**Weiterhin offen bzw. nicht vollständig nachgewiesen:**
- Manuelle Gutenberg-Metabox- und Vorschauprüfung im aktuellen Pluginstand.
- Direkter REST-Schreibzugriff über die WordPress-REST-Route; in der verfügbaren Verbindung war nur GET freigegeben.
- Berechtigungsprüfung mit einem nicht berechtigten Benutzer.
- Externe Schema.org-/Rich-Results-Validator-Prüfung des BlogPosting-Markups.
- Prüfung weiterer Theme-Templates, Archive, Seiten, Widgets und möglicher zukünftiger Plugin-/Theme-Konflikte. QA-25 gilt nur für die dort beschriebene Beitragsansicht.
- Vollständige QA aller anwendbaren Prüffälle QA-01 bis QA-25.

**Freigabestatus:** Die QA enthält belastbare positive Nachweise für den zentralen SEO-Ausgabeumfang und die getesteten Abilities. Sie ist dennoch nicht als vollständig abgeschlossen oder als formale Stable-Freigabe zu kennzeichnen, solange die oben genannten relevanten Punkte offen sind. Die Dokumentation ändert weder Plugin-Code noch den bereits veröffentlichten Stable-Stand.
