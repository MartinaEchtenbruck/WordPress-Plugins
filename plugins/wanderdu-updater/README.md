# Wander Dude Updater

Der Blog holt die stabilen Releases von Wander Dude SEO und Stats aus dem privaten Repository mfriese/wordpress. WordPress installiert sie über seine reguläre Updatefunktion. GitHub Actions benötigt keinen Serverzugang. Keine Veröffentlichung auf WordPress.org, kein öffentlicher Upload-Endpunkt. Nur für die Einzelinstallation auf wanderdu.de und www.wanderdu.de. Der Updater selbst wird manuell aktualisiert.

## Ersteinrichtung

1. Datenbank und Plugins sichern. Schreibrechte für das Plugin-Verzeichnis, ausgehendes HTTPS zu GitHub und funktionierendes WP-Cron prüfen. Die automatischen Aktualisierungen dürfen nicht per Konfiguration deaktiviert sein.
2. [Updater-ZIP](https://github.com/mfriese/wordpress/releases?q=wander-dude-updater) unter Plugins → Plugin hinzufügen → Plugin hochladen installieren und aktivieren.
3. [Fine-grained Personal Access Token](https://github.com/settings/personal-access-tokens/new) erstellen. Resource owner mfriese, Only select repositories → wordpress, Repository permissions → Contents → Read-only. Metadata bleibt lesbar. Keine Schreib- oder Administrationsrechte. Ablaufdatum zur Erneuerung vormerken.
4. Bevorzugt den Token außerhalb des Repositories in wp-config.php als Konstante WANDERDU_GITHUB_TOKEN setzen. Alternativ unter Einstellungen → Wander Dude Updater über HTTPS speichern. Im zweiten Fall liegt das Geheimnis in der WordPress-Datenbank und gegebenenfalls in Backups. Niemals ins Repository oder in den Chat kopieren.
5. Speichern und prüfen. Sind beide Versionen sichtbar, unter Plugins → Installierte Plugins für SEO und Stats jeweils automatische Aktualisierungen einschalten. Für das erste Update kann auch direkt Jetzt aktualisieren verwendet werden. Bereits installierte Versionen mit den bisherigen Ordnernamen werden erkannt.
6. Versionen und Website nach dem ersten Update prüfen. Bis zur nächsten regulären WordPress-Prüfung können mehrere Stunden vergehen. Ohne Seitenabrufe kann WP-Cron später laufen.

## Freigabe und Grenzen

Die Berechtigung, stabile GitHub-Releases zu veröffentlichen oder deren Assets zu ersetzen, ermöglicht faktisch Codeausführung auf der Website. Repository-Zugriff, Branch-Regeln, Tags und Workflow-Rechte entsprechend schützen. Eine Prüfsumme aus derselben Quelle schützt vor Übertragungsfehlern, nicht vor kompromittierten Herausgebern.

Bei der Prüfung erhält GitHub Verbindungsdaten des Servers und den Token. Es werden keine Besucherstatistiken übertragen. Beim Download folgt das Plugin nur bekannten HTTPS-Downloadhosts und übermittelt den Token ausschließlich an die GitHub-API. Pro Prüfung werden bis zu 250 Releases durchsucht. Erwartet werden die stabilen Tags wander-dude-seo-vX.Y.Z und wander-dude-stats-vX.Y.Z mit passender ZIP und SHA-256-Datei bis 8 MiB je Datei. Keine Entwürfe, Vorabversionen oder Downgrades.

Zum Pausieren die automatischen Updates beider Plugins in WordPress ausschalten. Bei Deaktivierung des Updaters wird der in WordPress hinterlegte Token entfernt. Eine Konstante in wp-config.php muss separat entfernt werden. Bei Bedarf den Token auf GitHub widerrufen. Zum Rollback nach Abschalten der Automatik ein bekanntes ZIP manuell hochladen und erforderlichenfalls das Backup zurückspielen.
