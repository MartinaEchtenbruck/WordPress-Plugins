# Wander Dude Updater

Der Updater bezieht stabile Releases von Wander Dude SEO, Stats und seiner eigenen Komponente aus dem Repository [MartinaEchtenbruck/WordPress-Plugins](https://github.com/MartinaEchtenbruck/WordPress-Plugins). WordPress installiert und aktualisiert die Plugins über seine reguläre Updatefunktion. Der Updater kann sich selbst aktualisieren; sein GitHub-Lesetoken bleibt bei der von WordPress ausgelösten Deaktivierung während eines Updates erhalten. Keine Veröffentlichung auf WordPress.org und kein öffentlicher Upload-Endpunkt.

## Ersteinrichtung

1. Datenbank und Plugins sichern. Schreibrechte für das Plugin-Verzeichnis, ausgehendes HTTPS zu GitHub und funktionierendes WP-Cron prüfen.
2. [Updater-ZIP aus den Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-updater) unter Plugins → Plugin hinzufügen → Plugin hochladen installieren und aktivieren.
3. [Fine-grained Personal Access Token](https://github.com/settings/personal-access-tokens/new) erstellen. Resource owner MartinaEchtenbruck, Only select repositories → WordPress-Plugins, Repository permissions → Contents → Read-only. Metadata bleibt lesbar. Keine Schreib- oder Administrationsrechte. Ablaufdatum zur Erneuerung vormerken.
4. Bevorzugt den Token außerhalb des Repositories in wp-config.php als Konstante WANDERDU_GITHUB_TOKEN setzen. Alternativ unter Einstellungen → Wander Dude Updater über HTTPS speichern. Im zweiten Fall liegt das Geheimnis in der WordPress-Datenbank und gegebenenfalls in Backups. Niemals ins Repository oder in den Chat kopieren.
5. Speichern und prüfen. SEO, Stats und Updater sollten mit ihren verfügbaren stabilen Versionen erscheinen. Unter Plugins → Installierte Plugins für alle drei Plugins automatische Aktualisierungen einschalten. Neue Plugins werden erst unterstützt, wenn sie in einer späteren Updater-Version ausdrücklich freigegeben wurden.
6. Versionen und Website nach dem ersten Update prüfen. Bis zur nächsten regulären WordPress-Prüfung können mehrere Stunden vergehen. Ohne Seitenabrufe kann WP-Cron später laufen.

## Selbstaktualisierung und Token

Der Updater wird wie SEO und Stats als reguläres Plugin-Update angeboten. WordPress deaktiviert das Plugin während des Austauschs der Dateien und aktiviert es anschließend wieder. Für diesen konkreten Selbstupdate-Vorgang wird kurzzeitig ein Ablauf-Transient gesetzt, damit der Deaktivierungshook den Token nicht löscht. Nach Abschluss des Upgrades wird die Markierung entfernt; bei einem abgebrochenen Update läuft sie nach zehn Minuten aus. Eine normale manuelle Deaktivierung entfernt den in der Datenbank gespeicherten Token weiterhin. Eine Konstante WANDERDU_GITHUB_TOKEN in wp-config.php muss separat entfernt werden.

## Freigabe und Grenzen

Die Berechtigung, stabile GitHub-Releases zu veröffentlichen oder deren Assets zu ersetzen, ermöglicht faktisch Codeausführung auf der Website. Repository-Zugriff, Branch-Regeln, Tags und Workflow-Rechte entsprechend schützen. Eine Prüfsumme aus derselben Quelle schützt vor Übertragungsfehlern, nicht vor kompromittierten Herausgebern.

Bei der Prüfung erhält GitHub Verbindungsdaten des Servers und den Token. Es werden keine Besucherstatistiken übertragen. Beim Download folgt das Plugin nur bekannten HTTPS-Downloadhosts und übermittelt den Token ausschließlich an die GitHub-API. Pro Prüfung werden bis zu 250 Releases durchsucht. Erwartet werden stabile Tags nach dem Muster wander-dude-<plugin>-vX.Y.Z mit passender ZIP und SHA-256-Datei bis 8 MiB je Datei. Unterstützt sind derzeit SEO, Stats und Updater. Keine Entwürfe, Vorabversionen oder Downgrades.

Der Updater arbeitet nur auf einer WordPress-Einzelinstallation mit HTTPS. Die Repository-Quelle ist im Plugin fest hinterlegt; beliebige Download-URLs oder Repositorys lassen sich nicht über die Oberfläche hinzufügen. Neue Plugins werden erst durch eine geprüfte Aktualisierung des Updaters zugelassen.

Zum Pausieren die automatischen Updates der drei Plugins in WordPress ausschalten. Zum Entfernen der Zugangsdaten den Token über die Einstellungsseite entfernen oder die Konstante aus wp-config.php löschen. Bei Bedarf den Token auf GitHub widerrufen. Zum Rollback nach Abschalten der Automatik ein bekanntes ZIP manuell hochladen und erforderlichenfalls das Backup zurückspielen.
