# Änderungsverlauf

## 2026-12-31 – Wander Dude SEO: WordPress Abilities API (in Prüfung)

- Eigene Abilities für SEO-Daten lesen, SEO-Felder aktualisieren, Beiträge mit SEO-Daten auflisten und Plugin-Status prüfen ergänzt.
- Schreibzugriff auf SEO-Titel, Meta Description und Fokus-Schlüsselwort begrenzt; ausgelassene Felder bleiben unverändert, leere Werte löschen nur den jeweiligen SEO-Metawert.
- JSON-Schemas, serverseitige Bereinigung und Berechtigungsprüfung je Beitrag ergänzt. Keine Schnittstelle für Beitragstexte, Veröffentlichung oder sonstige Metadaten.
- Listenfunktion auf maximal 50 Beiträge pro Seite begrenzt und auf Beiträge mit tatsächlicher Bearbeitungsberechtigung beschränkt.
- Paketmanifest, Paketregressionstest und SEO-README aktualisiert.
- Noch nicht auf WordPress ausgeführt. PHP-/Paket-CI und MCP-Entdeckung nach Dev-Release stehen aus. Keine Änderung an der Live-WordPress-Installation und kein Merge nach `main`.

