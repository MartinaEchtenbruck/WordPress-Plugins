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
| QA-07 | Canonical | Kein eigener Canonical-Wert | Aktueller WordPress-Permalink wird wirksam. | Offen |
| QA-08 | Canonical | Gültige absolute HTTP-/HTTPS-Canonical-URL setzen | Eigener Wert wird als effektive Canonical-URL verwendet. | Bestanden – Ability-Update auf QA-Entwurf 2921 |
| QA-09 | Canonical | Ungültige URL eingeben bzw. Override löschen | Ungültiger Wert wird nicht ausgegeben; nach Löschen greift wieder der Permalink-Fallback. | Bestanden – ungültig abgewiesen, Löschen stellt Fallback her (QA-Entwurf 2921) |
| QA-10 | Robots | Noindex nicht aktivieren | Robots-Direktive bleibt `index,follow`. | Offen |
| QA-11 | Robots | Noindex explizit aktivieren | Robots-Direktive lautet `noindex,follow`; Beitrag bleibt öffentlich erreichbar. | Offen |
| QA-12 | Social Image | Eigenes Social-Bild setzen | Ausgewähltes Bild wird in Vorschau und Social-Metadaten wirksam. | Offen |
| QA-13 | Social Image | Eigenes Social-Bild entfernen | Beitragsbild wird wieder als Fallback verwendet. | Offen |
| QA-14 | Social Image | Weder eigenes Social-Bild noch Beitragsbild vorhanden | Es wird kein nicht vorhandenes Bild erfunden oder ausgegeben. | Offen |
| QA-15 | Social Metadata | Frontend-Quelltext eines geeigneten Beitrags prüfen | Open-Graph- und X-Metadaten verwenden dieselben wirksamen Titel-, Beschreibungs-, URL- und Bildwerte; keine widersprüchlichen Duplikate. | Offen |
| QA-16 | HTML | Frontend-Quelltext prüfen | Genau ein wirksamer Seitentitel und eine Meta Description; Canonical und Robots-Direktive entsprechen den gespeicherten Einstellungen. | Offen |
| QA-17 | Structured Data | JSON-LD im Frontend-Quelltext prüfen | Valides `BlogPosting`; URL und `mainEntityOfPage` entsprechen der effektiven Canonical-URL. | Offen |
| QA-18 | Structured Data | BlogPosting-Felder prüfen | Headline, Beschreibung, Veröffentlichungs-/Änderungsdatum, Sprache, Autor, Publisher sowie verfügbare Bild-, Kategorie- und Schlagwortwerte sind konsistent. Nicht verfügbare optionale Werte fehlen statt Platzhalter zu verwenden. | Offen |
| QA-19 | Gutenberg | Entwurf speichern, Editor schließen und erneut öffnen | SEO-Metadaten, Canonical-, Noindex- und Bildauswahl bleiben korrekt erhalten; Vorschauen zeigen die wirksamen Werte. | Offen |
| QA-20 | REST | Berechtigte REST-Lese-/Schreibvorgänge am QA-Entwurf prüfen | Registrierte Metadaten sind lesbar/schreibbar; ungültige Canonicals werden abgewiesen bzw. bereinigt. | Teilweise – REST-GET (context=edit) bestätigt Metadaten; REST-Schreibroute hier nicht freigegeben |
| QA-21 | Abilities API | Berechtigungen und Eingabevalidierung prüfen | Objektbezogene `edit_post`-Prüfung greift; unberechtigte Benutzer können weder lesen noch schreiben; ungültige atomare Updates speichern keine Teiländerungen. | Teilweise – gültige Updates, Feldbeibehaltung, Löschen und atomare Ablehnung ungültiger Canonical-/Bildwerte bestanden; Rechteprüfung offen |
| QA-22 | Konflikte | Aktive SEO-Plugins und Theme-Ausgabe inventarisieren | Bei erkannten Yoast-, Rank Math-, The SEO Framework-, AIOSEO- oder SEOPress-Konstanten pausiert die eigene Ausgabe. Theme-/sonstige Plugin-Duplikate separat kontrollieren. | Offen |
| QA-23 | Kompatibilität | Ausgabe mit aktivem Theme und tatsächlicher Plugin-Kombination prüfen | Keine doppelten oder widersprüchlichen SEO-Tags; Filter `wanderdu_seo_enabled` kann die Ausgabe bei Bedarf abschalten. | Offen |
| QA-24 | Grenzen | Seiten, Archive, CPTs, Feeds, Vorschauen und Einbettungen auf Plugin-Ausgabe prüfen | Plugin verwaltet ausschließlich die vorgesehenen veröffentlichten, nicht passwortgeschützten Standardbeiträge. | Offen |

## Bereits dokumentierte automatisierte Prüfungen

Laut bisherigem Entwicklungsstand sind CI-/Regressionstests für Canonical-Validierung, Noindex-Standard und -Override, Social-Image-Fallback, REST-/Abilities-Validierung sowie BlogPosting-Daten erfolgreich gelaufen. Die genauen Einzelresultate der früheren Läufe sind in den jeweiligen PRs/Workflow-Runs nachzulesen. Diese Tests ersetzen nicht die noch offenen manuellen Frontend-Prüfungen in QA-15 bis QA-18.

Die Plugin-Dokumentation beschreibt zusätzlich Smoke-Testfälle für Hooks, Editor-Speichern, ungültigen Nonce, fehlende Berechtigungen, Fallbacks und Konflikte. Das dortige Smoke-Skript ist ausdrücklich für eine isolierte WordPress-Installation vorgesehen und darf nicht unverändert auf der produktiven SweetChaos-Website ausgeführt werden.

## Konfliktbehandlung – aktueller Implementierungsstand

Die Plugin-Dokumentation nennt Erkennung über Versionskonstanten von Yoast SEO, Rank Math, The SEO Framework, AIOSEO und SEOPress. Bei erkannter Kollision soll die eigene Ausgabe pausieren. Das ist der dokumentierte Soll-/Implementierungsstand; QA-22 und QA-23 müssen das Verhalten in der tatsächlich installierten Plugin- und Theme-Kombination noch bestätigen. Eine Erkennung kann nicht jede manuelle Theme-Ausgabe oder jedes andere SEO-Plugin abdecken.

## Ergänzendes Live-Testprotokoll – 2027-01-01

**Umgebung:** SweetChaos-Produktivsystem; WordPress 7.2; Flexblog Child 1.5.1; Wander Dude SEO `1.0.5-dev.1501`; WordPress Abilities API verfügbar. Alle Schreibtests liefen ausschließlich auf einem eigens angelegten QA-Entwurf (Post-ID 2921), nicht auf einem veröffentlichten Beitrag.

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
- Das Repository-Smoke-Skript wurde nicht auf Produktion gestartet. Es setzt WP-CLI (`wp eval-file`) voraus; diese Verbindung stellt keinen Server-Shell-/WP-CLI-Zugang bereit. Außerdem erstellt der Ability-Smoke-Fall ein temporäres Attachment ohne Dateiinhalt und verlangt anschließend `wp_attachment_is_image()`. Dieses Setup ist nicht ohne Vorprüfung als produktionssicher anzusehen.
- REST-Schreibzugriff war in der verfügbaren WordPress-REST-Verbindung nicht freigegeben; die Route `/wp/v2/posts/{id}` war dort nur für GET gelistet. Deshalb keine Behauptung eines bestandenen REST-Schreibtests.
- Die Abilities-Berechtigungsprüfung mit einem nicht berechtigten Benutzer wurde nicht ausgeführt. Die direkte Update-Ability wurde als berechtigter Benutzer geprüft.
- Keine Gutenberg-UI-/Nonce-Tests und kein öffentliches HTML für den temporären Entwurf; kein Test der tatsächlichen Robots-Ausgabe bei aktiviertem Noindex.
- Kein Social-Image-Upload-/gültiges Attachment-Setzen. Der ungültige Attachment-Wert wurde getestet.

Die Live-Tests belegen damit einen Teil der Abilities-/Metadatenlogik, nicht die vollständige Ausführung des Smoke-Testskripts oder die gesamte Abschluss-QA.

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

Der SEO-Kernumfang gilt erst dann als manuell abgenommen, wenn die anwendbaren Fälle QA-01 bis QA-24 dokumentiert sind, insbesondere der öffentliche HTML-/JSON-LD-Quelltext und die Konfliktbehandlung. Offene oder nicht anwendbare Fälle sind ausdrücklich zu kennzeichnen. Erst nach dieser Abnahme wird über einen Merge nach `main` und ein Stable-Release entschieden.

## Bewusst nicht Teil dieser QA

- Sitemap-Erstellung (WordPress Core bzw. separates Plugin)
- Recipe-Schema (spätere eigenständige Erweiterung)
- künstlicher SEO-Score oder automatische Textoptimierung
- automatisches Noindex bei leeren Feldern
- redaktioneller Nofollow-Schalter
- globale Einstellungen ohne nachgewiesenen Bedarf
