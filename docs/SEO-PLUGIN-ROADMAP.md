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
| Social Metadata | Open Graph und X Cards; Featured Image als Standard, später optional ein separates Social-Bild |
| Vorschauen | Google-Suchergebnis- und Social-Vorschau; später klarere getrennte Plattformdarstellung |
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
2. **Social-Bild und Vorschauen**: optionales Social-Bild pro Beitrag, klare Open-Graph-/X-Vorschau und Fallback auf Beitragsbild.
3. **Strukturierte Daten**: BlogPosting-Ausgabe vervollständigen und validieren; Recipe-Schema separat entscheiden.
4. **Editor-Qualität**: Zeichenhinweise, Fallback-Status und verständlichere Vorschauen.
5. **Konfiguration**: nur falls nach den Kernfunktionen tatsächlich globale Einstellungen erforderlich sind.
6. **Abschluss-QA**: Gutenberg-/REST-Speichern, Frontend-Quelltext, strukturierte Daten, Konflikte mit anderen Plugins/Themes und Verhalten bei fehlenden Daten.

## Status

- Vorhanden: SEO-Titel, Meta Description, Fokus-Schlüsselwort, Fallbacks, einfache Google-/Social-Vorschau, Open Graph, X Cards, BlogPosting, REST-Metadaten und vier eng begrenzte Abilities.
- Implementiert auf `develop/sweetch`; Dev-Release `1.0.5-dev.901` veröffentlicht. In Arbeit: Praxistest in WordPress (Gutenberg, REST, Canonical-Ausgabe, Robots-Direktiven und Abilities).
- Geplant: Schritte 2 bis 6.
- Sitemap: ausdrücklich nicht Bestandteil des Zielumfangs.
