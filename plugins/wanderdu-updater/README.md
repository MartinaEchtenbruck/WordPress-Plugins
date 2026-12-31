# SweetChaos Updater

Der SweetChaos Updater bezieht stabile Releases von Wander Dude SEO, Stats und seiner eigenen Komponente aus dem öffentlichen Repository [MartinaEchtenbruck/WordPress-Plugins](https://github.com/MartinaEchtenbruck/WordPress-Plugins). WordPress installiert und aktualisiert die Plugins über seine reguläre Updatefunktion. Solange das Repository öffentlich ist, wird kein GitHub-Token benötigt. Der Updater kann sich selbst aktualisieren; sein GitHub-Lesetoken bleibt bei der von WordPress ausgelösten Deaktivierung während eines Updates erhalten. Keine Veröffentlichung auf WordPress.org und kein öffentlicher Upload-Endpunkt.

## Ersteinrichtung

1. Datenbank und Plugins sichern. Schreibrechte für das Plugin-Verzeichnis, ausgehendes HTTPS zu GitHub und funktionierendes WP-Cron prüfen.
2. [SweetChaos Updater-ZIP aus den Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-updater) unter Plugins → Plugin hinzufügen → Plugin hochladen installieren und aktivieren. Wenn bereits Updater 1.0.0 aus dem bisherigen Repository installiert ist, diese ZIP einmal manuell hochladen und das vorhandene Plugin ersetzen: Die alte Version kennt das neue Repository noch nicht und kann ihr erstes Update daher nicht selbst finden.
3. Unter Einstellungen → SweetChaos Updater **Speichern und prüfen** ausführen. Die aktuelle öffentliche Repository-Konfiguration benötigt keinen Token.
4. Falls das Repository später auf privat umgestellt wird, einen [Fine-grained Personal Access Token](https://github.com/settings/personal-access-tokens/new) erstellen. Resource owner MartinaEchtenbruck, Only select repositories → WordPress-Plugins, Repository permissions → Contents → Read-only. Metadata bleibt lesbar. Keine Schreib- oder Administrationsrechte. Den Token bevorzugt in wp-config.php als Konstante WANDERDU_GITHUB_TOKEN setzen oder über die Einstellungsseite speichern. Niemals ins Repository oder in den Chat kopieren.
5. Speichern und prüfen. SEO, Stats und Updater sollten mit ihren verfügbaren stabilen Versionen erscheinen. Unter Plugins → Installierte Plugins für alle drei Plugins automatische Aktualisierungen einschalten. Neue Plugins werden erst unterstützt, wenn sie in einer späteren Updater-Version ausdrücklich freigegeben wurden.
6. Versionen und Website nach dem ersten Update prüfen. Bis zur nächsten regulären WordPress-Prüfung können mehrere Stunden vergehen. Ohne Seitenabrufe kann WP-Cron später laufen.

## Selbstaktualisierung und Token

Der SweetChaos Updater wird wie SEO und Stats als reguläres Plugin-Update angeboten. WordPress deaktiviert das Plugin während des Austauschs der Dateien und aktiviert es anschließend wieder. Für diesen konkreten Selbstupdate-Vorgang wird kurzzeitig ein Ablauf-Transient gesetzt, damit der Deaktivierungshook den Token nicht löscht. Nach Abschluss des Upgrades wird die Markierung entfernt; bei einem abgebrochenen Update läuft sie nach zehn Minuten aus. Eine normale manuelle Deaktivierung entfernt einen in der Datenbank gespeicherten Token weiterhin. Eine Konstante WANDERDU_GITHUB_TOKEN in wp-config.php muss separat entfernt werden.

## Freigabe und Grenzen

Die Berechtigung, stabile GitHub-Releases zu veröffentlichen oder deren Assets zu ersetzen, ermöglicht faktisch Codeausführung auf der Website. Repository-Zugriff, Branch-Regeln, Tags und Workflow-Rechte entsprechend schützen. Eine Prüfsumme aus derselben Quelle schützt vor Übertragungsfehlern, nicht vor kompromittierten Herausgebern.

Bei der Prüfung erhält GitHub Verbindungsdaten des Servers. Falls ein Token konfiguriert ist, wird er ausschließlich an die GitHub-API übermittelt. Es werden keine Besucherstatistiken übertragen. Beim Download folgt das Plugin nur bekannten HTTPS-Downloadhosts; der Token wird niemals an die signierte CDN-URL weitergegeben. Pro Prüfung werden bis zu 250 Releases durchsucht. Erwartet werden stabile Tags nach dem Muster wander-dude-<plugin>-vX.Y.Z mit passender ZIP und SHA-256-Datei bis 8 MiB je Datei. Unterstützt sind derzeit SEO, Stats und Updater. Keine Entwürfe, Vorabversionen oder Downgrades.

Der SweetChaos Updater arbeitet nur auf einer WordPress-Einzelinstallation mit HTTPS. Die Repository-Quelle ist im Plugin fest hinterlegt; beliebige Download-URLs oder Repositorys lassen sich nicht über die Oberfläche hinzufügen. Neue Plugins werden erst durch eine geprüfte Aktualisierung des Updaters zugelassen.

Zum Pausieren die automatischen Updates der drei Plugins in WordPress ausschalten. Zum Entfernen der Zugangsdaten den Token über die Einstellungsseite entfernen oder die Konstante aus wp-config.php löschen. Bei Bedarf den Token auf GitHub widerrufen. Zum Rollback nach Abschalten der Automatik ein bekanntes ZIP manuell hochladen und erforderlichenfalls das Backup zurückspielen.

## Unabhängige Update-Kanäle

Unter **Einstellungen → SweetChaos Updater** lässt sich für jedes verwaltete Plugin separat **Stable** oder **Dev** auswählen. Stable ist der Standard und verwendet ausschließlich reguläre Releases aus `main`. Dev verwendet ausschließlich erfolgreich gebaute GitHub-Prereleases aus `develop/sweetch`, einschließlich ZIP und separater SHA-256-Prüfsumme. Ein Dev-Build wird mit `-dev.<Buildnummer>` gekennzeichnet. Unveränderte Plugins erhalten keinen neuen Dev-Build und keine neue Versionsnummer.

Beim Zurückschalten eines Plugins auf Stable wird das zuletzt veröffentlichte Stable-Paket auch dann als Update angeboten, wenn die installierte Dev-Version eine höhere Versionsnummer trägt. Das ermöglicht den gezielten Rückweg pro Plugin. Die Kanalwahl verändert weder den Kanal noch die Versionsnummern der anderen Plugins. Vor dem Test auf der Live-Website ein Backup erstellen; Dev-Versionen können Fehler enthalten.
