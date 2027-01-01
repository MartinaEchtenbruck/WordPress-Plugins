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
| QA-05 | Fallback | SEO-Titel nicht setzen | WordPress-Beitragstitel wird verwendet. | Offen |
| QA-06 | Fallback | Meta Description nicht setzen | WordPress-Auszug, andernfalls erster geeigneter Absatz; ohne geeignete Quelle keine erfundene Beschreibung. | Offen |
| QA-07 | Canonical | Kein eigener Canonical-Wert | Aktueller WordPress-Permalink wird wirksam. | Bestanden – Live-Beitrag 2817 |
| QA-08 | Canonical | Gültige absolute HTTP-/HTTPS-Canonical-URL setzen | Eigener Wert wird als effektive Canonical-URL verwendet. | Offen |
| QA-09 | Canonical | Ungültige URL eingeben bzw. Override löschen | Ungültiger Wert wird nicht ausgegeben; nach Löschen greift wieder der Permalink-Fallback. | Offen |
| QA-10 | Robots | Noindex nicht aktivieren | Robots-Direktive bleibt `index,follow`. | Bestanden – Live-Beitrag 2817 |
| QA-11 | Robots | Noindex explizit aktivieren | Robots-Direktive lautet `noindex,follow`; Beitrag bleibt öffentlich erreichbar. | Offen |
| QA-12 | Social Image | Eigenes Social-Bild setzen | Ausgewähltes Bild wird in Vorschau und Social-Metadaten wirksam. | Offen |
| QA-13 | Social Image | Eigenes Social-Bild entfernen | Beitragsbild wird wieder als Fallback verwendet. | Bestanden – Live-Beitrag 2817 |
| QA-14 | Social Image | Weder eigenes Social-Bild noch Beitragsbild vorhanden | Es wird kein nicht vorhandenes Bild erfunden oder ausgegeben. | Offen |
| QA-15 | Social Metadata | Frontend-Quelltext eines geeigneten Beitrags prüfen | Open-Graph- und X-Metadaten verwenden dieselben wirksamen Titel-, Beschreibungs-, URL- und Bildwerte; keine widersprüchlichen Duplikate. | Bestanden – Live-Quelltext Ginger Bug |
| QA-16 | HTML | Frontend-Quelltext prüfen | Genau ein wirksamer Seitentitel und eine Meta Description; Canonical und Robots-Direktive entsprechen den gespeicherten Einstellungen. | Bestanden – Live-Quelltext Ginger Bug |
| QA-17 | Structured Data | JSON-LD im Frontend-Quelltext prüfen | Valides `BlogPosting`; URL und `mainEntityOfPage` entsprechen der effektiven Canonical-URL. | Teilweise – JSON-LD vorhanden; Validator-Prüfung offen |
| QA-18 | Structured Data | BlogPosting-Felder prüfen | Headline, Beschreibung, Veröffentlichungs-/Änderungsdatum, Sprache, Autor, Publisher sowie verfügbare Bild-, Kategorie- und Schlagwortwerte sind konsistent. Nicht verfügbare optionale Werte fehlen statt Platzhalter zu verwenden. | Teilweise – Quelltext geprüft; vollständige Feldvalidierung offen |
| QA-19 | Gutenberg | Entwurf speichern, Editor schließen und erneut öffnen | SEO-Metadaten, Canonical-, Noindex- und Bildauswahl bleiben korrekt erhalten; Vorschauen zeigen die wirksamen Werte. | Offen |
| QA-20 | REST | Berechtigte REST-Lese-/Schreibvorgänge am QA-Entwurf prüfen | Registrierte Metadaten sind lesbar/schreibbar; ungültige Canonicals werden abgewiesen bzw. bereinigt. | Offen |
| QA-21 | Abilities API | Berechtigungen und Eingabevalidierung prüfen | Objektbezogene `edit_post`-Prüfung greift; unberechtigte Benutzer können weder lesen noch schreiben; ungültige atomare Updates speichern keine Teiländerungen. | Offen |
| QA-22 | Konflikte | Aktive SEO-Plugins und Theme-Ausgabe inventarisieren | Bei erkannten Yoast-, Rank Math-, The SEO Framework-, AIOSEO- oder SEOPress-Konstanten pausiert die eigene Ausgabe. Theme-/sonstige Plugin-Duplikate separat kontrollieren. | Offen |
| QA-23 | Kompatibilität | Ausgabe mit aktivem Theme und tatsächlicher Plugin-Kombination prüfen | Keine doppelten oder widersprüchlichen SEO-Tags; Filter `wanderdu_seo_enabled` kann die Ausgabe bei Bedarf abschalten. | Offen |
| QA-24 | Grenzen | Seiten, Archive, CPTs, Feeds, Vorschauen und Einbettungen auf Plugin-Ausgabe prüfen | Plugin verwaltet ausschließlich die vorgesehenen veröffentlichten, nicht passwortgeschützten Standardbeiträge. | Offen |

## Bereits dokumentierte automatisierte Prüfungen

Laut bisherigem Entwicklungsstand sind CI-/Regressionstests für Canonical-Validierung, Noindex-Standard und -Override, Social-Image-Fallback, REST-/Abilities-Validierung sowie BlogPosting-Daten erfolgreich gelaufen. Die genauen Einzelresultate der früheren Läufe sind in den jeweiligen PRs/Workflow-Runs nachzulesen. Diese Tests ersetzen nicht die noch offenen manuellen Frontend-Prüfungen in QA-15 bis QA-18.

Die Plugin-Dokumentation beschreibt zusätzlich Smoke-Testfälle für Hooks, Editor-Speichern, ungültigen Nonce, fehlende Berechtigungen, Fallbacks und Konflikte. Das dortige Smoke-Skript ist ausdrücklich für eine isolierte WordPress-Installation vorgesehen und darf nicht unverändert auf der produktiven SweetChaos-Website ausgeführt werden.

## Konfliktbehandlung – aktueller Implementierungsstand

Die Plugin-Dokumentation nennt Erkennung über Versionskonstanten von Yoast SEO, Rank Math, The SEO Framework, AIOSEO und SEOPress. Bei erkannter Kollision soll die eigene Ausgabe pausieren. Das ist der dokumentierte Soll-/Implementierungsstand; QA-22 und QA-23 müssen das Verhalten in der tatsächlich installierten Plugin- und Theme-Kombination noch bestätigen. Eine Erkennung kann nicht jede manuelle Theme-Ausgabe oder jedes andere SEO-Plugin abdecken.

## Ausführungsprotokoll – 2027-01-01

Die folgenden Prüfungen wurden am 2027-01-01 mit dem produktiven SweetChaos-System bzw. dessen öffentlichem HTML durchgeführt. Es wurden keine schreibenden Tests auf veröffentlichten Beiträgen ausgeführt.

**Umgebung:** WordPress 7.2; PHP-Version in dieser Prüfung nicht verlässlich ausgelesen; Theme Flexblog Child 1.5.1 (Parent Flexblog); Plugin Wander Dude SEO `1.0.5-dev.1501`; WordPress Abilities API verfügbar, alle vier SEO-Abilities registriert. Geprüfter Beitrag: ID 2817 („Ginger Bug selber machen: Ingwerstarter für fermentierte Limonade“).

**Direkt verifiziert:**
- Plugin-Status-Ability liefert Version `1.0.5-dev.1501` und die vier erwarteten registrierten Abilities.
- Read-Ability für Beitrag 2817 liefert die gespeicherten und effektiven SEO-Werte. Der Canonical-Override ist leer; die effektive Canonical-URL entspricht dem Permalink. `noindex` ist deaktiviert. `social_image_id` ist 0; das Beitragsbild wird als wirksames Bild geliefert.
- Der aktuelle öffentliche Quelltext des Ginger-Bug-Beitrags enthält genau einen Open-Graph-Metadatenblock, eine Meta Description und einen Canonical-Verweis. Die X-Metadaten verwenden die wirksamen SEO-Werte. Der zuvor doppelte Flexblog-Open-Graph-Block ist nach Entfernung der Theme-Callback-Registrierung nicht mehr vorhanden.
- Der öffentliche Quelltext enthält BlogPosting-JSON-LD. Die strukturierte Ausgabe wurde gesichtet, aber in diesem Durchlauf nicht mit einem externen Schema-/Rich-Results-Validator validiert.
- Der Child-Theme-Fix wurde separat live veröffentlicht; der temporäre Diagnosecode ist entfernt. Frontend-Aufrufe nach Veröffentlichung waren erfolgreich.

**Automatisierte CI:** Workflow-Lauf `#119` (Run `53159401532`) auf Commit `ebae06c183f7b68fbbf64da4b44ea67dbd921f4c` war erfolgreich. Der Job `check` bestand PHP-/JavaScript-Syntax sowie Paket- und Versionsprüfungen. Der SEO-Release-Schritt wurde übersprungen. Dieser Workflow-Lauf belegt weder die Ausführung der WordPress-Smoke-Tests noch die manuelle Gutenberg-/REST-QA.

**Bewusst nicht auf Produktion ausgeführt:** Editor-Speicher-/Nonce-/Berechtigungstests, REST-Schreibtests, Ability-Schreibtests, ungültige Eingaben, Noindex-Aktivierung, Änderung von Social-Bildern und Testfälle, die Metadaten oder Anhänge verändern. Das Smoke-Skript arbeitet mit dem fest codierten Beitrag ID 1 und ist laut Plugin-Dokumentation ausschließlich für eine entbehrliche WordPress-Installation vorgesehen. Eine solche isolierte WordPress-Umgebung steht in diesem Durchlauf nicht zur Verfügung.

**Verbleibend:** QA-01 bis QA-06, QA-08 bis QA-09, QA-11 bis QA-12, QA-14, QA-19 bis QA-24 sowie die vollständige Validator-Prüfung zu QA-17/QA-18. Insbesondere sind REST-/Abilities-Schreibrechte und atomare Fehlerbehandlung noch nicht als Laufzeitergebnis nachgewiesen. Die Abschluss-QA ist daher ausdrücklich nicht bestanden/freigegeben; ein Stable-Release ist aus diesen Ergebnissen nicht abzuleiten.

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
