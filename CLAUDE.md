# Board3 Portal

phpBB-Extension `board3/portal`. Der Hauptordner des Repos ist der Inhalt von `ext/board3/portal`. Entwickelt wird im Zweig `3.3.x`, Basis ist die 2.4.1. Unterstützt werden phpBB ab 3.3.8 und PHP 8.0 bis 8.6.

Mit Kevin auf Deutsch schreiben, kurz und trocken.

## Regeln
- Erst bauen, wenn Kevin es sagt. Rückmeldungen vorher sammeln. Nichts veröffentlichen und nichts auf seinen Boards ändern.
- Das Repo ist öffentlich: keine Zugangsdaten, Datenbanknamen, Mitgliederdaten oder Inhalte aus internen Foren.
- Während der Beta keine weitere Migration anlegen, sondern `migrations/v33x/v330.php` ändern. Boards mit früherer Beta brauchen dann eine SQL-Datei, darauf im Beitrag hinweisen. Veröffentlichte Migrationen (bis v241) nie ändern.
- Keine Felder ohne Vorgabewert in fremden Tabellen. Eine TEXT-Spalte in `users` hat in b10 bis b16 die Registrierung verhindert.
- Sprachen `de`, `de_x_sie` und `en` immer zusammen ändern.
- Neues für Handys und Tablets ist immer abschaltbar. Am PC ändert sich nach einem Update nichts von selbst.
- Nutzer namentlich nennen, wenn ein Punkt von ihnen kommt: „(Meldung von …)“, „(Vorschlag von …)“. Keine Danksagungen.
- Änderungen in `CHANGELOG.md` eintragen (Englisch), Version steht in `composer.json`.
- Die Uhren sind selbst gezeichnet, die Bahnhofsuhr bekommt nicht die rote Kelle der SBB-Uhr.

## Wo was steht
- `controller/main.php`: Portalseite und Spalten auf allen Seiten. `controller/feed.php`: Seite „Neu“, Zähler, ausgeblendete Foren.
- `portal/modules/guard.php`: fängt Fehler von Modulen ab, auch SQL- und Template-Fehler. Code von Modulen immer darüber aufrufen.
- `portal/modules/arrangement.php`: eigene Anordnung für Handys. `backup.php`, `transfer.php`: Sichern, Export. Neue allgemeine Einstellungen auch in `backup.php` eintragen.
- `styles/prosilver/template/portal/_mobile_device.html`: setzt am `html` die Klassen `portal-app` (Leiste und Kopfzeile) und `portal-tablet`. Windows und ChromeOS gelten nie als Tablet.
- `assets/portal_mobile.js`: Leiste, Zurück-Knopf, Antworten, „Neu“. `assets/portal_modules.js`: Spalten zum Hereinwischen, Nachladen einzelner Module.

## Testen
    bash tests/browser/setup.sh      # einmal: phpBB, Datenbank mit erfundenen Daten
    bash tests/browser/run.sh        # alle Tests, oder z. B. run.sh navigation acp
    php tools/check_language.php .   # fehlende oder überzählige Texte
    bash tools/package.sh            # Paket aus dem letzten Commit nach dist/

Die Tests laufen nur in Chromium, Safari und Firefox bitte auf echten Geräten ansehen. Vor einem Paket zusätzlich EPV und den Code-Stil von phpBB (`ruleset-php-extensions.xml`) laufen lassen.
