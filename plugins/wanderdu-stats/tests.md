# Prüffälle für die datensparsame Statistik

- Installation auf separater WordPress-Instanz ohne Seiten-Cache. Abgemeldet einen veröffentlichten Beitrag laden; im Dashboard muss hits um eins steigen.
- Angemeldet denselben Beitrag laden; kein neuer Statistikdatensatz.
- Googlebot-Kennung simulieren; hits, bots und bot_search steigen jeweils um eins, filtered bleibt unverändert.
- AhrefsBot und SemrushBot simulieren; bot_seo steigt.
- FacebookExternalHit, Pinterestbot und Twitterbot simulieren; bot_social steigt.
- curl, wget, Headless oder allgemeines crawler-Muster simulieren; bot_other steigt.
- Request ohne User-Agent simulieren; suspected_bots steigt.
- Normalen Browser-User-Agent verwenden; hits steigt, bots nicht. UI bezeichnet das Ergebnis nicht als verifizierte menschliche Besucher.
- Prüfen, dass weder IP-Adresse noch vollständiger User-Agent, Cookie, Besucher-ID oder Einzelereignis in der Plugin-Tabelle gespeichert wird.
- REST anonym abgewiesen; als Administrator gleiche aggregierte Summen wie im Dashboard.
- Abilities API auf WordPress 6.9+: beide Stats-Abilities registriert, Report für Administrator lesbar, ohne manage_options abgewiesen; keine Schreib-Ability vorhanden.
- WordPress vor 6.9: Plugin funktioniert ohne Abilities-Registrierung.
- Upgrade von älterer Tabellenstruktur: dbDelta ergänzt neue Bot-Spalten automatisch; historische Summen bleiben erhalten und Schema-Version wird aktualisiert.
- CSV auf Datum, Spalten, Bot-Kategorien und Summen prüfen.
- Tageswechsel, Zeitzone, vollständige Seiten-Caches und deaktivierte Plugin-Aktivierung prüfen.
