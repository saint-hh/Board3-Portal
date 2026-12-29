# Board3 Portal Beispiel

Ein Beispiel für alle, die Board3 Portal 3.3 erweitern wollen, ohne dessen Dateien zu ändern. Alles hier drin übersteht Updates des Portals.

## Was es macht

1. **Ein eigenes Modul:** fügt das Modul „Beispiel“ mit zwei Einstellungen hinzu.
2. **Ein eigenes Template für ein vorhandenes Modul:** ersetzt das Template der Willkommens-Nachricht.

## Ausprobieren

1. Ordner nach `ext/board3/portalexample` kopieren
2. ACP → Anpassen → Erweiterungen verwalten → „Board3 Portal Example“ aktivieren
3. Die Willkommens-Nachricht hat jetzt eine zusätzliche Zeile
4. ACP → Erweiterungen → Portal → Portal Module → Modul hinzufügen → „Beispiel“

Bitte auf einem Testboard ausprobieren. Bevor du die Erweiterung deaktivierst, lösche das Modul „Beispiel“ in der Übersicht.

## Eine eigene Erweiterung daraus machen

Such dir einen eigenen Namen aus, z. B. `acme/meinportal`, nur mit Kleinbuchstaben und Ziffern. Ersetze dann in allen Dateien

| Alt | Neu |
|---|---|
| Ordner `ext/board3/portalexample` | `ext/acme/meinportal` |
| `board3/portalexample` | `acme/meinportal` |
| `board3\portalexample` | `acme\meinportal` |
| `board3.portalexample` | `acme.meinportal` |
| `@board3_portalexample` | `@acme_meinportal` |

### Nur ein Template ersetzen

Du brauchst `composer.json`, `ext.php`, `config/services.yml` (Teil 2), `event/listener.php` und dein Template. Kopiere die Originaldatei aus `ext/board3/portal/styles/prosilver/template/portal/modules/` und trage beide Namen in `TEMPLATES` in der `event/listener.php` ein. Mit `MODULE_IDS` gilt das nur für einzelne Module, z. B. für einen von mehreren eigenen Blöcken.

Vergleiche deine Kopie nach einem Update des Portals mit dem neuen Original. Deine Datei funktioniert weiter, aber neue Funktionen des Moduls könnten darin fehlen.

### Nur ein Modul hinzufügen

Du brauchst `composer.json`, `ext.php`, `config/services.yml` (Teil 1), `modules/`, die Sprachdateien und die Templates. Die Namen der Einstellungen müssen mit `board3_` anfangen und mit der Modul-ID aufhören, sonst nimmt der Export des Portals sie nicht mit.

Leere den Cache nach jeder Änderung an der `services.yml`, und bei Templates, falls phpBB sie nicht automatisch neu kompiliert.

## Lizenz

GPL-2.0-only
