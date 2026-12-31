# SweetChaos Updater

Der SweetChaos Updater verwaltet die Installation und Aktualisierung aller im Repository freigegebenen SweetChaos-Plugins. Aktuell umfasst der feste Katalog **SweetChaos SEO**, **SweetChaos Stats** und **SweetChaos Updater**. Auf jeder Website kann ausgewählt werden, welche davon installiert werden. Die Installation mehrerer Plugins ist in einem Vorgang möglich; eine automatische Aktivierung findet nicht statt.

## Ersteinrichtung und Plugin-Auswahl

1. Datenbank und Plugins sichern. Schreibrechte für das Plugin-Verzeichnis, ausgehendes HTTPS zu GitHub und funktionierendes WP-Cron prüfen.
2. Den [SweetChaos Updater aus den Releases](https://github.com/MartinaEchtenbruck/WordPress-Plugins/releases?q=wander-dude-updater) unter **Plugins → Plugin hinzufügen → Plugin hochladen** installieren und aktivieren.
3. **Einstellungen → SweetChaos Updater** öffnen. Unter „Verfügbare Plugins“ die gewünschten Komponenten auswählen. Nicht benötigte Plugins bleiben unangetastet.
4. **Ausgewählte Plugins installieren** ausführen. Die Installation nutzt WordPress' Plugin-Upgrader, prüft vor dem Entpacken das Release und seine SHA-256-Prüfsumme und akzeptiert ausschließlich die fest im Updater freigegebenen Pakete. Die installierten Plugins werden nicht automatisch aktiviert.
5. Die benötigten Plugins unter **Plugins → Installierte Plugins** aktivieren. Dort lassen sich außerdem automatische Updates pro Plugin einschalten.
6. Versionen und Website nach der Einrichtung prüfen.

Wenn bereits Updater 1.0.0 aus dem früheren Repository installiert ist, muss der aktuelle Updater zunächst einmal manuell hochgeladen und als vorhandenes Plugin ersetzt werden: Die alte Version kennt die neue Quelle nicht und kann ihr erstes Update daher nicht selbst finden.

## GitHub-Zugang und privates Repository

Das Repository kann öffentlich oder privat betrieben werden. Bei einem öffentlichen Repository ist kein Token nötig. Für ein privates Repository muss ein Fine-grained Personal Access Token mit Leserechten konfiguriert werden.

1. Unter [Fine-grained personal access tokens](https://github.com/settings/personal-access-tokens/new) einen Token erstellen.
2. Resource owner **MartinaEchtenbruck** auswählen.
3. **Only select repositories** wählen und ausschließlich **WordPress-Plugins** freigeben.
4. Unter Repository permissions **Contents → Read-only** setzen. Keine Schreib- oder Administrationsrechte vergeben.
5. Token unter **Einstellungen → SweetChaos Updater → Repository-Zugang** speichern. Alternativ den Token als Konstante `WANDERDU_GITHUB_TOKEN` in `wp-config.php` hinterlegen. Die Konstante hat Vorrang.

Ein in der Datenbank gespeicherter Token kann in Datenbank-Backups enthalten sein. Niemals den Token in das Repository oder in Tickets kopieren. Der Token wird nur an die GitHub-API übermittelt und nicht an die signierte Download-CDN-Adresse weitergegeben.

## Updates und Sicherheit

WordPress installiert und aktualisiert Plugins über seine reguläre Updatefunktion. Der Updater stellt für installierte unterstützte Plugins Updateinformationen bereit; die automatischen Updates werden weiterhin pro Plugin in WordPress gesteuert. Der Updater kann sich selbst aktualisieren und erhält seinen gespeicherten Token während des eigenen Updates.

Die Installation und Aktualisierung akzeptiert ausschließlich stabile Releases aus dem fest hinterlegten Repository. Erwartet werden Tags nach dem Muster `wander-dude-<plugin>-vX.Y.Z`, ein passendes ZIP und eine SHA-256-Datei. Die Prüfsumme schützt vor Übertragungsfehlern, nicht vor einem kompromittierten Repository oder Herausgeber. Repository-Zugriff, Branch-Regeln, Tags und Workflow-Rechte müssen entsprechend geschützt werden.

Der Updater arbeitet nur auf einer WordPress-Einzelinstallation über HTTPS. Beliebige Repositorys, Download-URLs oder ZIP-Dateien können nicht über die Oberfläche hinzugefügt werden. Neue Plugins müssen ausdrücklich in den Katalog und die Release-Pipeline aufgenommen werden. Eine normale manuelle Deaktivierung entfernt einen in der Datenbank gespeicherten Token; eine Konstante in `wp-config.php` muss separat entfernt werden.

## Technische Grenzen

Der feste Plugin-Katalog enthält aktuell SweetChaos SEO, SweetChaos Stats und SweetChaos Updater. Nicht ausgewählte Plugins werden weder installiert noch aktiviert. Die Oberfläche bietet keine Deinstallation; vorhandene Plugins werden weiterhin über WordPress verwaltet. Vor Updates Datenbank und Plugins sichern. Die Pipeline greift nicht auf die WordPress-Website zu.
