## 2027-01-02 – SweetChaos Stats: GSC-Abilities

- Neue Administrator-Ability `sweetchaos-stats/get-gsc-report` für aggregierte Landingpage- und Suchanfragenberichte mit Klicks, Impressionen, CTR und impressionsgewichteter Position.
- Neue Administrator-Ability `sweetchaos-stats/sync-gsc` zum Auslösen eines begrenzten Imports finalisierter GSC-Daten (maximal 90 Tage).
- Parallele Synchronisierungen werden über eine Datenbanksperre verhindert; Status-Ability listet die neuen Schnittstellen.
- Offline-Regressionstests für Berechtigungen, Eingabegrenzen, Aggregation, Synchronisierung und Lock-Verhalten ergänzt.
- Feature-Branch; noch nicht auf develop oder main veröffentlicht. Kein Live-WordPress-Zugriff durch die neuen Abilities bis zur Installation dieses Builds.

## 2027-01-02 – Release-Prozess und SEO-Abschluss-QA dokumentiert

- Stable-Promotion verbindlich an den unveränderlichen Dev-Tag und den tatsächlich live getesteten Build-Commit gebunden; keine pauschale Übernahme des aktuellen Entwicklungsbranch-Kopfs.
- Promotion-PRs müssen auf `main` basieren, ausschließlich freigegebene Änderungen enthalten und vor Merge mit dem getesteten Dev-Paket abgeglichen werden.
- Tag, Quellcommit, ZIP und SHA-256 müssen zusammenpassen; Tags werden nicht verschoben oder wiederverwendet.
- SEO-Abschluss-QA mit Live-Nachweisen, isolierten CI-Smoke-Tests, Grenzen der Prüfung und verbleibenden manuellen QA-Punkten konsolidiert. Keine Änderung an Plugin-Laufzeitcode und kein Release.

## 2027-01-02 – SweetChaos Stats: Google Search Console OAuth und Synchronisierung (Feature-Branch)\n\n- Direkte OAuth-2.0-Verbindung mit `webmasters.readonly` ergänzt; kein Windsor.ai-Zwischendienst.\n- Admin-Einstellungsseite, Redirect-URI, CSRF-State, Nonces, Property-Auswahl und Token-Erneuerung ergänzt.\n- OAuth-Secret und Tokens werden AES-256-GCM-verschlüsselt mit WordPress-`AUTH_KEY` gespeichert.\n- Separate GSC-Tabelle und wiederholbare manuelle/tägliche Synchronisierung der letzten 90 finalisierten Tage für Landingpages und Suchanfragen ergänzt; letzte drei Tage wegen API-Datenverzögerung ausgelassen.\n- Noch offen: Kennzahlen und Top-Ergebnisse im Stats-Dashboard, URL-Zuordnung, automatisierte GSC-Tests, CI und Dev-Release. Keine Änderung an `main` oder Live-WordPress.\n\n## 2027-01-02 – SweetChaos Stats: vollständige technische Umbenennung

- Plugin-Pfad und Einstiegspunkt auf `plugins/sweetchaos-stats/sweetchaos-stats.php` umgestellt.
- Datenbanktabelle `sweetchaos_stats`, REST-Namespace `sweetchaos-stats/v1`, Ability-Kategorie und Ability-IDs auf `sweetchaos-stats` umgestellt.
- Paketname und Release-Tags verwenden `sweetchaos-stats`; historische Tags `wander-dude-stats-v*` bleiben ausschließlich als Versionshistorie erhalten.
- Paketgenerator, Regressionstests, Dokumentation und Dev-Workflow auf den neuen Pfad ausgerichtet.
- Vor Veröffentlichung müssen Syntax-, Paket- und Workflowprüfungen erfolgreich sein.

## 2027-01-02 – Wander Dude Stats: datensparsame Basisstatistik (Dev 1.0.5-dev.2201 veröffentlicht)

- Plugin-Grundumfang auf aggregierte Tageswerte je öffentlicher Seite/Beitrag festgelegt; Erstaktivierung legt die Stats-Tabelle neu an. Auf SweetChaos war das Plugin zuvor nicht installiert, daher gibt es keine Stats-Alt-Tabelle und keine historischen Plugin-Spalten.
- Bot-Klassifizierung nach User-Agent im Arbeitsspeicher ergänzt: Suchmaschinen-, SEO-, Social-, sonstige bekannte Bots und fehlende Kennung. User-Agent, IP-Adresse, Cookies, Besucher-IDs und Einzelereignisse werden nicht gespeichert.
- Dashboard mit Tages-/Zeitraumsauswertung, Artikelvergleich, Bot-Kategorien und CSV-Export ergänzt. Read-only Abilities für Report und Plugin-Status ergänzt.
- Einwilligungsabhängige Nutzungsanalyse ist nicht enthalten.
- PR #28 per Squash-Merge nach `develop/sweetch` integriert (Commit `906fd04bf54493742556eb33c46a06980f6de5ac`). PR-CI erfolgreich: PHP-Syntax, Paketmanifest, ZIP-/Versionsregeln und Updater-Paket.
- Dev-Workflow erfolgreich (Run 53269871729); ausschließlich Stats-Dev-Release `wander-dude-stats-v1.0.5-dev.2201` mit ZIP und SHA-256 veröffentlicht.
- WordPress 7.2 auf SweetChaos erkannt. Das Plugin ist dort noch nicht installiert; der WordPress-Connector bietet keine Plugin-Upload-/Installations-Ability. Live-Integrationstests stehen nach manueller Installation des Dev-ZIPs aus.

## 2027-01-01 – Wander Dude SEO: Canonical und Indexierungssteuerung (Dev 1.0.5-dev.901 veröffentlicht)

- Zielumfang und Umsetzungsreihenfolge in `docs/SEO-PLUGIN-ROADMAP.md` festgehalten.
- Pro Beitrag optionale Canonical-URL ergänzt; ohne gültige Angabe bleibt der WordPress-Permalink maßgeblich.
- Explizite Noindex-Einstellung ergänzt. Standard bleibt indexierbar; Links bleiben follow. Kein nofollow-Schalter und keine Sitemap-Funktion.
- Editor-, REST-Metadaten- und Abilities-API-Felder ergänzt; Schreibzugriff bleibt auf SEO-Metadaten begrenzt.
- PR #10 wurde nach erfolgreicher CI per Squash-Merge in `develop/sweetch` integriert. CI nach dem Merge erfolgreich; Dev-Release `wander-dude-seo-v1.0.5-dev.901` mit ZIP und SHA-256 veröffentlicht.
- Zentralisierte Canonical-Validierung ergänzt; Abilities-Updates validieren alle Felder vor dem Schreiben und verhindern Teiländerungen bei ungültiger Canonical-URL.
- Zusätzliche Regressionstests für REST-Metadaten, Core-Canonical, Open Graph, BlogPosting, Robots-Direktiven und atomare Abilities-Updates ergänzt.
- Gutenberg-/REST-/Frontend-Praxistests auf WordPress stehen noch aus. Live-Installation ist weiterhin auf `1.0.5-dev.801`; kein Merge nach `main` und kein Stable-Release.

# Änderungsverlauf

## 2026-12-31 – Wander Dude SEO: WordPress Abilities API (in Prüfung)

- Eigene Abilities für SEO-Daten lesen, SEO-Felder aktualisieren, Beiträge mit SEO-Daten auflisten und Plugin-Status prüfen ergänzt.
- Schreibzugriff auf SEO-Titel, Meta Description und Fokus-Schlüsselwort begrenzt; ausgelassene Felder bleiben unverändert, leere Werte löschen nur den jeweiligen SEO-Metawert.
- JSON-Schemas, serverseitige Bereinigung und Berechtigungsprüfung je Beitrag ergänzt. Keine Schnittstelle für Beitragstexte, Veröffentlichung oder sonstige Metadaten.
- Listenfunktion auf maximal 50 Beiträge pro Seite begrenzt und auf Beiträge mit tatsächlicher Bearbeitungsberechtigung beschränkt.
- Paketmanifest, Paketregressionstest und SEO-README aktualisiert.
- Noch nicht auf WordPress ausgeführt. PHP-/Paket-CI und MCP-Entdeckung nach Dev-Release stehen aus. Keine Änderung an der Live-WordPress-Installation und kein Merge nach `main`.


## 2026-12-31 – Wander Dude SEO: Editor-Felder und Vorschauen (Dev)

- PR #7 per Squash-Merge nach `develop/sweetch` integriert (Commit `dc38d3e63cf5b2ccd215a21e28ec5230c87149fe`).
- SEO-Titel, Meta Description und Fokus-Schlüsselwort als Felder im Beitragseditor ergänzt; Google-Suchergebnis- und Social-Media-Vorschau mit Live-Aktualisierung.
- REST-Metadatenregistrierung sowie serverseitige Bereinigung und Berechtigungs-/Nonce-Prüfung ergänzt.
- Regressionstests für Hook-Registrierung, Speichern, leere Werte, ungültige Nonces und fehlende Bearbeitungsrechte erweitert.
- Paketmanifest um `includes/editor.php` erweitert; Plugin-README aktualisiert.
- PR-CI 52975375939 und CI nach Merge 52976595056 erfolgreich.
- Dev-Workflow 52976594908 erfolgreich; Dev-Prereleases mit ZIP und SHA-256 für SEO (`wander-dude-seo-v1.0.5-dev.701`), Stats (`wander-dude-stats-v1.0.5-dev.701`) und Updater (`wander-dude-updater-v1.0.6-dev.701`) veröffentlicht.
- Manueller Gutenberg-/REST-Test in WordPress steht noch aus. Keine Freigabe nach `main`; Live-Installation unverändert.

## 2026-12-31 – Arbeitsregel: Änderungen strikt nacheinander

- Verbindlich festgelegt: Es wird jeweils nur ein Feature bzw. eine zusammenhängende Änderung gleichzeitig bearbeitet; keine parallelen Feature-Branches oder unabhängigen PRs.
- Der aktuelle Vorgang wird bis zur vereinbarten Prüf-/Freigabestufe abgeschlossen und dokumentiert, bevor der nächste beginnt. Zugehöriger Code, Tests und Dokumentation bleiben Teil desselben Vorgangs.
- Die Regel ist in `AGENTS.md` und `docs/DEVELOPMENT.md` festgehalten.

## 2026-12-31 – Plugin-spezifische Dev-Releases (in Prüfung)

- Merge-Trigger für `develop/sweetch` mit Erkennung geänderter Plugin-Verzeichnisse ergänzt.
- Pro betroffenem Plugin separates WordPress-installierbares GitHub-Prerelease mit ZIP und SHA-256.
- Manuelle Wiederholung mit Plugin-Auswahl vorgesehen; GitHub macht `workflow_dispatch` erst verfügbar, wenn die Workflow-Datei im Default-Branch liegt.
- Dev-Versionierung `X.Y.Z-dev.N` und kanalgetrennte Updater-Auslieferung je Plugin.
- PR-CI erfolgreich (Syntax, Paket-/Versionsprüfungen, Updater-ZIP); Dev-Workflow selbst noch nicht ausgeführt.
- Review-Nachbesserungen: gemeinsamer Paketgenerator baut alle Plugins neu; reine Tests/Markdown-Dateien lösen keinen Plugin-Release aus; Updater-Übersicht und Statushinweise berücksichtigen den pro Plugin gewählten Kanal.
- Kritischen Routingfehler im Updater korrigiert: Release-Abfragen und Asset-Downloads verwenden jetzt die korrekten GitHub-API-Endpunkte. Regressionstest ergänzt; PR-CI-Lauf 52973971120 erfolgreich.
- PR #8 nach erfolgreicher CI nach `develop/sweetch` integriert. Dev-Workflow Run 52974100222 erfolgreich; SEO, Stats und Updater als getrennte Dev-Prereleases mit ZIP und SHA-256 veröffentlicht. WordPress-Installation und Updater-End-to-End-Test stehen noch aus.

## 2026-12-30 – SweetChaos Updater 1.0.2 (Entwicklung auf develop/sweetch)

- Updatequelle auf MartinaEchtenbruck/WordPress-Plugins umgestellt.
- Anzeigename in SweetChaos Updater geändert und Version auf 1.0.2 erhöht; technischer Plugin-Pfad bleibt aus Kompatibilitätsgründen unverändert.
- Selbstaktualisierung als drittes verwaltetes Plugin aufgenommen.
- Token bleibt bei der Deaktivierung während eines WordPress-Pluginupdates erhalten; explizites Entfernen bleibt über die Einstellungsseite möglich.
- Domainbindung an wanderdu.de entfernt; weiterhin nur Einzelinstallationen mit HTTPS.
- Paketgenerator, Plugin-Anleitungen und Repository-Übersicht auf das Zielrepository umgestellt.
- Paketregressionstest um die Updater-Selbstaktualisierung und Repository-Links ergänzt.
- Noch nicht veröffentlicht. Die Änderungen müssen auf WordPress-Testinstallation und im GitHub-Actions-Lauf geprüft werden.

## 2026-12-29 – Wander Dude Updater 1.0.0

Separater Release für die einmalige Einrichtung privater Updates auf wanderdu.de. WordPress lädt stabile SEO- und Stats-Releases aus dem privaten GitHub-Repository und prüft die SHA-256-Datei. Keine Veröffentlichung auf WordPress.org. Live-Einrichtung und Test mit dem persönlichen Lesetoken stehen aus.

## 2026-12-29 – Automatische Plugin-Releases

GitHub Actions prüft beide Plugins und veröffentlicht pro geändertem Plugin eine versionierte ZIP, SHA-256 und Release-Hinweise. Startversion 1.0.2. Alte Downloads bleiben im Archiv.

## 2026-12-29 – Migration

Wander Dude SEO und Wander Dude Stats unverändert aus [wanderdude](https://github.com/mfriese/wanderdude/tree/7bee135c970fcc635738e474b0829c665306e8b7/plugins) übernommen. Der verlinkte Stand enthält die bisherige Historie. Aktuelle Version jeweils 1.0.1, zusätzlich sind die Pakete 1.0.0 archiviert. Keine Änderung an der WordPress-Installation.
