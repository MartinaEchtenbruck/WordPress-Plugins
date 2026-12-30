# Prüffälle für 1.0.1

- Installation auf separater WordPress-Instanz ohne Seiten-Cache. Abgemeldet einen Beitrag laden, im Dashboard einen Abruf erwarten. Angemeldet darf der Zähler nicht steigen.
- Googlebot-Kennung simulieren. hits und bots steigen jeweils um eins, filtered bleibt gleich.
- Freiwillige Statistik einschalten. Vor der Zustimmung und nach Ablehnung kein Mess-POST. Zustimmen, 16 Sekunden sichtbar lassen, neu laden und 4 Sekunden sichtbar lassen. Zwei views, ein firsts, ein twice und ein interested erwarten. Widerrufen, erneut laden und unveränderte views prüfen.
- Nach 30 Sekunden und halber Inhaltshöhe engaged prüfen, nach 60 Sekunden und Erreichen des Endes endread. Karten- und Topo-Link je zweimal anklicken, pro Seitenaufruf jeweils höchstens ein Ereignis erwarten.
- Tageswechsel, abgelaufene Nonce, deaktivierte Cookies und blockiertes JavaScript prüfen. Keine erweiterten Signale ohne Zustimmung.
- Artikel bearbeiten und orange Markierung prüfen. REST anonym abgewiesen, als Administrator gleiche Summen wie im Dashboard. CSV auf Datum, Spalten und Summen prüfen.
