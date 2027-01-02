# Wander Dude SEO – Zielbild und Umsetzungsplan

Dieses Dokument beschreibt den angestrebten Funktionsumfang des Plugins. Es trennt ausdrücklich zwischen bereits vorhandenem Umfang, geplanten Funktionen und dem jeweils laufenden Umsetzungsschritt.

## Leitlinien

- Das Plugin bleibt schlank, ohne Tracking und ohne externe SEO-Dienste.
- WordPress-Beiträge (Post Type `post`) sind der erste unterstützte Inhaltstyp. Seiten, Archive und Custom Post Types werden nicht stillschweigend mitverwaltet.
- SEO-Einstellungen sind redaktionelle Werkzeuge. Es gibt keinen künstlichen SEO-Score und keine automatische Veröffentlichung oder Änderung von Inhalten.
- Bestehende SEO-Plugins sollen nicht parallel dieselben Metadaten ausgeben. Bei erkannter Plugin-Kollision pausiert die eigene Ausgabe.
- Sitemap-Erstellung ist ausdrücklich kein Ziel dieses Plugins. Dafür bleibt WordPress Core bzw. ein separates Sitemap-Plugin zuständig.
- Standardverhalten muss suchmaschinenfreundlich und sicher sein: Inhalte bleiben indexierbar, sofern Redakteurinnen und Redakteure nicht bewusst etwas anderes festlegen.

## Zielumfang

| Bereich | Ziel |
|---|---|
| SEO-Metadaten | SEO-Titel, Meta Description und Fokus-Schlüsselwort mit nachvollziehbaren Fallbacks |
| Indexierung | Standardmäßig indexierbare Beiträge; gezielte Option, einen einzelnen Beitrag auf `noindex` zu setzen |
| Canonical | Standardmäßig die WordPress-Permalink-URL; optional eine explizit gepflegte Canonical-URL |
| Social Metadata | Open Graph und X Cards; optionales separates Social-Bild mit Fallback auf Beitragsbild |
| Vorschauen | Google-Suchergebnis- und Social-Vorschau mit wirksamer Bildauswahl und Fallback |
| Strukturierte Daten | Valides BlogPosting mit Titel, Beschreibung, URL, Bild, Autor, Publisher und Datumsangaben; Recipe-Schema nur als spätere, eigenständige Erweiterung |
| Redaktion | Zeichenhinweise, sichtbare Fallback-Informationen und verständliche Feldbeschreibungen; kein undurchsichtiger Gesamtscore |
| Schnittstellen | REST-Metadaten und eng begrenzte Abilities API mit objektbezogenen Berechtigungen |
| Kompatibilität | Keine doppelten oder widersprüchlichen SEO-Tags; definierte Konfliktbehandlung mit anderen SEO-Plugins und Themes |
| Qualität | Automatisierte Paket-/Regressionstests sowie manuelle Gutenberg-, REST- und Frontend-Prüfung |

## Bewusste Entscheidung zu Robots-Direktiven

- Der Normalfall bleibt `index,follow`; dafür soll kein zusätzlicher Schalter nötig sein.
- Eine explizite `noindex`-Option ist sinnvoll für einzelne Beiträge, die öffentlich erreichbar bleiben, aber nicht in Suchergebnissen erscheinen sollen, etwa vorübergehende Informationsseiten, sehr ähnliche Varianten oder Inhalte, die bewusst nicht über Suchmaschinen gefunden werden sollen.
- `nofollow` wird nicht als redaktioneller Standard-Schalter vorgesehen. Es steuert das Crawling von Links und ist für normale redaktionelle Blogbeiträge in der Regel nicht erforderlich. Es verhindert weder zuverlässig das Crawling einer URL noch ersetzt es `noindex`. Falls ein konkreter Anwendungsfall entsteht, wird die Notwendigkeit separat bewertet.
- Eine `noindex`-Einstellung darf nicht als Zugriffsschutz missverstanden werden. Vertrauliche Inhalte benötigen echte Zugriffsbeschränkung.
- Keine automatische `noindex`-Setzung allein aufgrund eines leeren SEO-Feldes oder fehlenden Fokus-Schlüsselworts.

## Reihenfolge

1. **Canonical und Indexierungssteuerung**: Canonical-Fallback auf Permalink, optionales Canonical-Feld, explizites Noindex pro Beitrag, Editor-/REST-/Abilities-API-Unterstützung, Tests und Dokumentation.
2. **Social-Bild und Vorschauen**: optionales Social-Bild pro Beitrag, klare Open-Graph-/X-Vorschau und Fallback auf Beitragsbild. Abgeschlossen auf `develop/sweetch` mit PR #13 und PR #14; Dev-Release `1.0.5-dev.1301` manuell in WordPress geprüft.
3. **Strukturierte Daten**: BlogPosting-Ausgabe vervollständigen und validieren; Recipe-Schema separat entscheiden. Auf `develop/sweetch` umgesetzt (PR #16, Dev-Release `1.0.5-dev.1401`); automatisierte Regressionstests erfolgreich. Die öffentliche JSON-LD-Ausgabe bleibt bis zur manuellen Frontend-Prüfung offen.
4. **Editor-Qualität**: Zeichenhinweise und Fallback-Status für SEO-Titel und Meta Description sowie verständlichere Vorschauen. Auf `develop/sweetch` umgesetzt (PR #17, Dev-Release `1.0.5-dev.1501`); Live-Zeichenzähler und dynamische Hinweise auf Eigenwert/Fallback. Richtwerte sind keine harten Grenzen.
5. **Konfiguration**: nur falls nach den Kernfunktionen tatsächlich globale Einstellungen erforderlich sind.
6. **Abschluss-QA**: Gutenberg-/REST-Speichern, Frontend-Quelltext, strukturierte Daten, Konflikte mit anderen Plugins/Themes und Verhalten bei fehlenden Daten.

## Optionaler Backlog – nicht releasekritisch

- [ ] **Separate Social-Titel und Social-Beschreibung pro Beitrag**: Derzeit verwenden Open Graph und X Cards die wirksamen SEO-Werte für Titel und Beschreibung. Bei nachgewiesenem redaktionellem Bedarf können eigenständige Felder ergänzt werden. Dann Editor-Vorschau, REST-/Abilities-Schnittstelle, Fallbacks und Tests gemeinsam erweitern. Bis dahin keine parallelen oder redundanten Felder einführen.

**Bewusste Abgrenzung:** Der Alternativtext des Beitragsbildes wird in der WordPress-Mediathek gepflegt und vom Plugin nur übernommen, sofern vorhanden. Das ist keine fehlende SEO-Plugin-Funktion. Die bestehende Redaktionscheckliste weist bereits auf die Prüfung des Alt-Textes hin; deshalb wird dafür kein Plugin-Todo angelegt. Die übergreifende redaktionelle Prüfung wird im SweetChaos-Blog-Arbeitsplan geführt.

## Status

- Vorhanden: SEO-Titel, Meta Description, Fokus-Schlüsselwort, Fallbacks, einfache Google-/Social-Vorschau, Open Graph, X Cards, BlogPosting, REST-Metadaten und vier eng begrenzte Abilities.
- Schritt 1 (Canonical und Indexierungssteuerung): auf `develop/sweetch` implementiert; Dev-Release `1.0.5-dev.1101`. API-Tests für gültige/ungültige Canonicals, atomare Ability-Updates und Noindex erfolgreich. Canonical-Editor zeigt die effektive URL und ein optionales Override. Die visuelle Editor-Darstellung wurde in Gutenberg bestätigt. Live-HTML-Quelltext konnte nicht unabhängig geprüft werden.
- Schritt 2 (Social-Bild und Vorschauen): auf `develop/sweetch` implementiert; PR #13 und Korrektur PR #14. Dev-Release `1.0.5-dev.1301` installiert und geprüft. API-Tests für eigenes Bild setzen/entfernen, Auflösung der Bild-URL und Fallback auf Beitragsbild erfolgreich. Die Gutenberg-Vorschau wurde manuell geprüft: Nach Entfernen des eigenen Social-Bildes springt sie korrekt auf das Beitragsbild zurück. Die tatsächliche Ausgabe der OG-/X-Tags im öffentlichen HTML ist noch nicht unabhängig verifiziert.
- Schritt 3 (strukturierte Daten / BlogPosting): auf `develop/sweetch` umgesetzt; Dev-Release `1.0.5-dev.1401`. CI und automatisierte Regressionstests erfolgreich. Die WordPress-Metadaten des veröffentlichten Beitrags wurden geprüft; die tatsächliche JSON-LD-Ausgabe im öffentlichen HTML konnte nicht unabhängig gelesen werden und wird bis zur Abschluss-QA als ungeprüft geführt.
- Schritt 4 (Editor-Qualität): auf `develop/sweetch` abgeschlossen; PR #17 gemergt (Merge-Commit `acf4b52cfc1687a9ba98d473de51392e8e05669a`). CI und Dev-Release-Workflow erfolgreich; Release `1.0.5-dev.1501` mit ZIP- und SHA-256-Asset veröffentlicht.
- PR #19 korrigiert den dokumentierten Smoke-Testaufruf und hält das statische Code-Review fest. PR #20 ergänzt die Abilities-Smoke-Fälle für Mehrfeld-Updates, ausgelassene/gelöschte Werte, ungültige Social-Image-Attachments und fehlende `edit_post`-Berechtigungen; Merge-CI erfolgreich. PR #21 erweitert die Paketregression um diese Testfallnamen; CI erfolgreich. Der Dev-Release-Workflow nach PR #20 lief erfolgreich, übersprang den Build erwartungsgemäß, da keine Plugin-Laufzeitdateien geändert wurden.
- Paket-Audit auf Code-/Workflow-Ebene dokumentiert: explizite Paket-Allowlist, Ausschluss von Tests/Build-Werkzeugen, ZIP-Integritäts- und Inhaltsprüfung, reproduzierbare ZIP-Erzeugung sowie SHA-256-Verifikation vor Release. Ein konkretes neues SEO-ZIP wurde nicht binär inspiziert.
- Aktueller Schwerpunkt: Abschluss-QA gemäß `docs/SEO-PLUGIN-QA.md`. Die zusätzlichen Smoke-Fälle sind implementiert und CI-geprüft, aber noch nicht in einer entbehrlichen WordPress-Installation ausgeführt. Öffentliche HTML-/JSON-LD-Ausgabe, Theme-/Plugin-Konflikte und manuelle Gutenberg-/REST-Prüfungen bleiben offen. Die dokumentierten Fälle sind Prüfvorgaben, keine Behauptung bereits bestandener Laufzeit- oder manueller Frontend-Tests.
- Konfiguration (Schritt 5) wird nur begonnen, wenn die QA einen konkreten globalen Konfigurationsbedarf belegt. Ansonsten bleibt sie bewusst außerhalb des Umfangs.
- Recipe-Schema bleibt eine spätere, eigenständige Erweiterung.
- Sitemap: ausdrücklich nicht Bestandteil des Zielumfangs.
