<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

/**
* DO NOT CHANGE
*/
if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

// DEVELOPERS PLEASE NOTE
//
// All language files should use UTF-8 as their encoding and the files must not contain a BOM.
//
// Placeholders can now contain order information, e.g. instead of
// 'Page %s of %s' you can (and should) write 'Page %1$s of %2$s', this allows
// translators to re-order the output of data while ensuring it remains correct
//
// You do not need this where single placeholders are used, e.g. 'Message %d' is fine
// equally where a string contains only two placeholders which are used to wrap text
// in a url you again do not need to specify an order e.g., 'Click %sHERE%s' is fine

$lang = array_merge($lang, [
	// Portal Module
	'ACP_PORTAL_MODULES_EXP'	=> 'Sie können Ihre Portal Module hier verwalten. Falls Sie alle Module deaktivieren, dann deaktivieren Sie bitte auch das Portal.',

	'MODULE_POS_TOP'			=> 'Oben',
	'MODULE_POS_LEFT'			=> 'Linke Spalte',
	'MODULE_POS_RIGHT'			=> 'Rechte Spalte',
	'MODULE_POS_CENTER'			=> 'Mittlere Spalte',
	'MODULE_POS_BOTTOM'			=> 'Unten',
	'PORTAL_VIEW_DESKTOP'		=> 'PC',
	'PORTAL_VIEW_MOBILE'		=> 'Handys und Tablets',
	'PORTAL_VIEW_DESKTOP_EXP'	=> 'So stehen die Module am PC. Module lassen sich ziehen oder mit den Pfeilen verschieben. Mit dem Auge blenden Sie sie am PC aus, auf dem Handy bleiben sie sichtbar.',
	'PORTAL_VIEW_MOBILE_EXP'	=> 'Auf Handys und Tablets steht alles untereinander auf einer Seite, ohne Oben, Mitte und Unten. Links und rechts werden hereingewischt. Mit dem Auge blenden Sie Module nur hier aus.',
	'PORTAL_MOBILE_SAME'		=> 'Noch gilt die Anordnung vom PC. Sobald Sie hier etwas verschieben, ist sie unabhängig davon.',
	'PORTAL_MOBILE_SEPARATE'	=> 'Die Anordnung ist unabhängig vom PC.',
	'PORTAL_MOBILE_RESET'		=> 'Anordnung vom PC übernehmen',
	'PORTAL_MOBILE_RESET_CONFIRM'	=> 'Sind Sie sicher, dass Handys und Tablets wieder die Anordnung vom PC verwenden sollen? Ihre Änderungen für diese Geräte gehen verloren.',
	'PORTAL_MOBILE_CLASSIC_HINT'	=> 'Die Darstellung für Handys und Tablets steht auf „Klassisch“. Damit wirkt hier nur das Auge, die Reihenfolge und die Spalten sind die vom PC. Umstellen können Sie das in den allgemeinen Einstellungen.',
	'PORTAL_MOBILE_LEFT'		=> 'Von links hereinwischen',
	'PORTAL_MOBILE_PAGE'		=> 'Auf der Portalseite',
	'PORTAL_MOBILE_RIGHT'		=> 'Von rechts hereinwischen',
	'PORTAL_SHOW_DESKTOP'		=> 'Am PC einblenden',
	'PORTAL_HIDE_DESKTOP'		=> 'Am PC ausblenden',
	'PORTAL_SHOW_MOBILE'		=> 'Auf Handys und Tablets einblenden',
	'PORTAL_HIDE_MOBILE'		=> 'Auf Handys und Tablets ausblenden',
	'ADD_MODULE'				=> 'Modul Hinzufügen',
	'CHOOSE_MODULE'				=> 'Modul Auswählen',
	'CHOOSE_MODULE_EXP'			=> 'Wähle ein Modul von der Dropdown-Liste',
	'SUCCESS_ADD'				=> 'Das Modul wurde erfolgreich hinzugefügt.',
	'SUCCESS_DELETE'			=> 'Das Modul wurde erfolgreich entfernt.',
	'NO_MODULES'				=> 'Es wurden keine Module gefunden.',
	'MOVE_RIGHT'				=> 'Nach rechts',
	'MOVE_LEFT'					=> 'Nach links',
	'B3P_FILE_NOT_FOUND'		=> 'Die angegebene Datei konnte nicht gefunden werden',
	'UNABLE_TO_MOVE'			=> 'Es ist nicht möglich den Block in die gewählte Spalte zu verschieben.',
	'UNABLE_TO_MOVE_ROW'		=> 'Es ist nicht möglich den Block in die gewählte Reihe zu verschieben.',
	'UNABLE_TO_ADD_MODULE'		=> 'Es ist nicht möglich den Block in die gewählte Spalte hinzuzufügen.',
	'DELETE_MODULE_CONFIRM'		=> 'Sind Sie sicher, dass Sie das Modul "%1$s" löschen möchtest?',
	'MODULE_RESET_SUCCESS'		=> 'Modul Einstellungen erfolgreich zurückgesetzt.',
	'MODULE_RESET_CONFIRM'		=> 'Sind Sie sicher, dass Sie diese Einstellungen des Moduls "%1$s" zurücksetzen möchten?',
	'MODULE_NOT_EXISTS'			=> 'Das gewählte Modul existiert nicht.',
	'CLASS_NOT_FOUND'			=> 'Die Klasse des Moduls wurde nicht gefunden.',
	'PORTAL_MODULE_FAILED'		=> 'Das Modul hat einen Fehler gemeldet. Bitte wenden Sie sich an den Entwickler der Extension, zu der es gehört.',
	'PORTAL_MODULE_UNAVAILABLE'	=> 'nicht verfügbar',
	'PORTAL_MODULE_UNAVAILABLE_EXP'	=> 'Das Modul ist nicht verfügbar. Entweder ist die Extension, zu der es gehört, nicht aktiv, oder das Modul hat einen Fehler. Es kann in der Modulübersicht gelöscht werden.',
	'PORTAL_BROKEN_MODULES'		=> 'Defekte Module',
	'PORTAL_BROKEN_MODULES_EXP'	=> 'Diese Module lassen sich nicht laden und werden übersprungen. Das Portal läuft ohne sie weiter.',
	'B3P_TOO_MANY_FORUMS'		=> 'Es wurden zu viele Foren ausgewählt. Bitte wählen Sie weniger Foren aus oder kehren Sie die Auswahl über die Option zum Ausschließen von Foren um.',
	'B3P_TOO_MANY_SELECTED'		=> 'Es wurden zu viele Einträge ausgewählt. Bitte wählen Sie weniger Einträge aus.',

	'MODULE_OPTIONS'			=> 'Modul Optionen',
	'MODULE_NAME'				=> 'Modul Name',
	'MODULE_NAME_EXP'			=> 'Geben Sie hier den Namen ein der für das Modul in der Modul Konfiguration angezeigt werden soll.',
	'MODULE_IMAGE'				=> 'Modul Bild',
	'MODULE_IMAGE_EXP'			=> 'Geben Sie hier den Dateinamen des Modul Bildes ein. Das Bild muss sich im Verzeichnis styles/all/theme/images/portal/ befinden.',
	'MODULE_PERMISSIONS'		=> 'Modul Berechtigungen',
	'MODULE_PERMISSIONS_EXP'	=> 'Wählen Sie die Gruppen aus, die berechtigt sein sollen, das Modul zu sehen. Sollen alle Benutzer das Modul sehen können, wählen Sie nichts aus.<br>An- / abwählen mehrerer Gruppen indem man <samp>Strg</samp> gedrückt hält und klickt.',
	'MODULE_IMAGE_WIDTH'		=> 'Modul Bild Breite',
	'MODULE_IMAGE_WIDTH_EXP'	=> 'Geben Sie hier die Breite des Modul Bildes in Pixeln ein.<br>Wenn kein Modul Bild gewünscht, geben Sie <strong>0</strong> als Wert ein.',
	'MODULE_IMAGE_HEIGHT'		=> 'Modul Bild Höhe',
	'MODULE_IMAGE_HEIGHT_EXP'	=> 'Geben Sie hier die Höhe des Modul Bildes in Pixeln ein.',
	'MODULE_RESET'				=> 'Modul Einstellungen zurücksetzen',
	'MODULE_RESET_EXP'			=> 'Dies wird alle Einstellungen des Moduls auf die Standardeinstellungen zurücksetzen!',
	'MODULE_STATUS'				=> 'Aktiviere Modul',
	'MODULE_ADD_ONCE'			=> 'Diese Modul kann nur ein Mal hinzugefügt werden.',
	'MODULE_IMAGE_ERROR'		=> 'Während dem Prüfen des Modul Bildes sind ein oder mehrere Fehler aufgetreten:',
	'UNKNOWN_MODULE_METHOD'		=> 'Die Modul Methode des %1$s Moduls konnte nicht gefunden werden.',

	// general
	'ACP_PORTAL_CONFIG_INFO'			=> 'Allgemeine Einstellungen',
	'ACP_PORTAL_GENERAL_TITLE'			=> 'Portal Verwaltung',
	'ACP_PORTAL_GENERAL_TITLE_EXP'		=> 'Danke, dass Sie sich für Board3 Portal entschieden haben. Auf dieser Seite können Sie Ihr Portal verwalten. Diese Anzeige gibt Ihnen einen schnellen Überblick über die verschiedenen Portal-Einstellungen.',
	'ACP_PORTAL_SHOW_ALL'				=> 'Zeige portal auf allen Seiten',
	'PORTAL_SHOW_ALL_MOBILE'			=> 'Nur auf Handys und Tablets',
	'ACP_PORTAL_SHOW_ALL_EXP'			=> 'Zeigt die Seitenspalten auf allen Seiten des Forums an. Nur auf Handys und Tablets: Dort werden sie überall hereingewischt. Am PC erscheint auf den Forenseiten nichts, auch nicht in einem schmalen Fenster.',
	'PORTAL_ENABLE'						=> 'Portal aktivieren',
	'PORTAL_ENABLE_EXP'					=> 'Wenn deaktiviert, wird das komplette Portal abgeschaltet.',
	'PORTAL_LEFT_COLUMN'				=> 'Linke Spalte aktivieren',
	'PORTAL_LEFT_COLUMN_EXP'			=> 'Die Linke Spalte auf dem Portal anzeigen',
	'PORTAL_RIGHT_COLUMN'				=> 'Rechte Spalte aktivieren',
	'PORTAL_RIGHT_COLUMN_EXP'			=> 'Die Rechte Spalte auf dem Portal anzeigen',
	'ACP_PORTAL_COLUMN_WIDTH_SETTINGS'	=> 'Breiteneinstellung der rechten und linken Spalte',
	'PORTAL_LEFT_COLUMN_WIDTH'			=> 'Breite der linken Spalte',
	'PORTAL_LEFT_COLUMN_WIDTH_EXP'		=> 'Änderen Sie hier die Breite der linken Spalte in Pixel, empfohlener Wert 180',
	'PORTAL_RIGHT_COLUMN_WIDTH'			=> 'Breite der rechten Spalte',
	'PORTAL_RIGHT_COLUMN_WIDTH_EXP'		=> 'Änderen Sie hier die Breite der rechten Spalte in Pixel, empfohlener Wert 180',
	'PORTAL_DISPLAY_JUMPBOX'			=> 'Zeige Jumpbox',
	'PORTAL_DISPLAY_JUMPBOX_EXP'		=> 'Die Jumpbox auf dem Portal anzeigen. Die Jumpbox wird nur angezeigt, wenn sie gleichzeitig unter Server-Konfiguration/Serverlast aktiviert ist.',
	'PORTAL_ROOT_REDIRECT'				=> 'phpBB-Hauptverzeichnis auf das Portal umleiten',
	'PORTAL_ROOT_REDIRECT_EXP'			=> 'Bei Aufruf des Forums über das Hauptverzeichnis (ohne <code>index.php</code>), erfolgt eine Umleitung auf das Portal. Damit kann eine problematische serverseitige Umleitung wie z.B. <code>DirectoryIndex</code> in <code>.htaccess</code> vermieden werden.',
	'PORTAL_SHOW_ALL_SIDE'				=> 'Spalte die auf allen Seiten angezeigt werden soll',
	'PORTAL_SHOW_ALL_SIDE_EXP'			=> 'Wählen Sie aus welche Spalte auf allen seiten des Portals angezeigt werden soll.',
	'PORTAL_SHOW_ALL_LEFT'				=> 'Links',
	'PORTAL_SHOW_ALL_RIGHT'				=> 'Rechts',

	'LINK_ADDED'						=> 'Der Link wurde erfolgreich eingetragen',
	'LINK_UPDATED'						=> 'Der Link wurde erfolgreich geändert',

	// Install
	'PORTAL_BASIC_INSTALL'				=> 'Füge Basismodule hinzu',
	'PORTAL_BASIC_UNINSTALL'			=> 'Entferne Module von Datenbank',

	// Font Awesome
	'ACP_FA'							=> 'Font Awesome Styles',
	'ACP_FA_EXP'						=> 'Hier können Sie einstellen welche Styles Font Awesome Icons nutzen sollen.',
	'MODULE_FA'							=> 'Font Awesome Icon',
	'MODULE_FA_EXP'						=> 'Hier können Sie ein <a href="https://fontawesome.com/v4.7.0/icons/" target="_blank" rel="noopener noreferrer"><strong>Font Awesome</strong></a> Icon einstellen. Dieses wird verwendet wenn der Style Font Awesome verwendet.',
	'MODULE_FA_PORTAL_WIKI'				=> 'Passende Icons können der <a href="https://github.com/board3/Board3-Portal/wiki#empfohlene-fa-icons--recommended-fa-icons" target="_blank" rel="noopener noreferrer"><strong>Liste empfohlener FA-Icons</strong></a> entnommen werden.',
	'MODULE_FA_SIZE'					=> 'Font Awesome Icongröße',
	'MODULE_FA_SIZE_EXP'				=> 'Hier können Sie die Größe des Font Awesome Icons einstellen (in Pixel).',

	// Version 3.3
	'ACP_PORTAL_LINK_ICON'				=> 'Icon',
	'ACP_PORTAL_LINK_ICON_EXP'			=> 'Name eines <a href="https://fontawesome.com/v4.7.0/icons/" target="_blank" rel="noopener noreferrer">Font Awesome</a> Icons, z. B. <samp>fa-search</samp>. Wenn Sie das Feld leer lassen, wählt das Portal ein passendes Icon anhand der Adresse.',
	'PORTAL_SHOW_ALL_BOTH'					=> 'Beide',
	'ACP_PORTAL_DISPLAY_SETTINGS'			=> 'Darstellung des Portals',
	'PORTAL_COLLAPSE_MODULES'				=> 'Module einklappbar',
	'PORTAL_COLLAPSE_MODULES_EXP'			=> 'Jeder Besucher kann Module über einen Knopf in der Titelleiste ein- und ausklappen. Die Auswahl merkt sich der Browser.',
	'PORTAL_SHOW_TIME'						=> 'Uhrzeit und letzten Besuch anzeigen',
	'PORTAL_SHOW_TIME_EXP'					=> 'Zeigt oben auf dem Portal die aktuelle Zeit und den letzten Besuch an, so wie in der Foren-Übersicht.',
	'PORTAL_ICON'							=> 'Symbol des Portals',
	'PORTAL_ICON_EXP'						=> 'Wird in der Navigation, im Menü und in der Leiste auf Handys verwendet. Für ein eigenes Symbol geben Sie den Namen eines <a href="https://fontawesome.com/v4.7.0/icons/" target="_blank" rel="noopener noreferrer">Font Awesome</a> Icons ein, z. B. <samp>fa-home</samp>.',
	'PORTAL_ICON_MODERN'					=> 'Neu',
	'PORTAL_ICON_CLASSIC'					=> 'Bisher',
	'PORTAL_ICON_CUSTOM'					=> 'Eigenes',
	'PORTAL_ICON_INVALID'					=> 'Der Name des Symbols ist nicht gültig. Erlaubt sind Namen von Font Awesome, z. B. fa-home.',
	'PORTAL_HIDE_NAVBAR'					=> 'Navigationsleiste ausblenden',
	'PORTAL_HIDE_NAVBAR_EXP'				=> 'Blendet die Navigationsleiste im Kopfbereich auf der Portalseite aus. Achtung: Damit fehlen dort auch die Links zum Anmelden und zum persönlichen Bereich. Das Hauptmenü und das Benutzermenü sollten deshalb auf dem Portal aktiv sein.',
	'PORTAL_USER_HIDE'						=> 'Benutzer dürfen die Spalten selbst wählen',
	'PORTAL_USER_HIDE_EXP'					=> 'Benutzer können im persönlichen Bereich unter "Einstellungen" wählen, welche Spalten sie auf den Forenseiten sehen, oder das Portal dort ganz ausblenden. Dann gibt es auch keine Umleitung vom Hauptverzeichnis.',
	'MODULE_HIDE_TITLE'						=> 'Titelleiste ausblenden',
	'MODULE_HIDE_TITLE_EXP'					=> 'Zeigt nur den Inhalt des Moduls ohne Titel und Bild an. Das Modul kann dann nicht eingeklappt werden.',
	'B3P_USERS_NOT_FOUND'					=> 'Folgende Benutzer wurden nicht gefunden: %s',
	'PORTAL_LOGIN_REDIRECT'					=> 'Nach dem An- und Abmelden aufs Portal',
	'PORTAL_LOGIN_REDIRECT_EXP'				=> 'Benutzer landen danach auf dem Portal statt auf der Foren-Übersicht. Wer sich von einem Thema aus anmeldet, kommt weiterhin dorthin zurück. Nach dem Abmelden klappt das nur, wenn Gäste das Portal sehen dürfen (Berechtigung „Kann das Portal sehen“).',
	'MODULE_GROUP_MODE'						=> 'Sichtbar für',
	'MODULE_GROUP_MODE_EXP'					=> 'Gilt für die ausgewählten Gruppen. Ist keine Gruppe ausgewählt, sehen es alle.',
	'MODULE_GROUP_MODE_DEFAULT'				=> 'Benutzer, deren Hauptgruppe ausgewählt ist',
	'MODULE_GROUP_MODE_ANY'					=> 'Alle Mitglieder der ausgewählten Gruppen',
	'MODULE_GROUP_MODE_EXCLUDE'				=> 'Alle außer den Mitgliedern der ausgewählten Gruppen',
	'ACP_PORTAL_MOBILE'						=> 'Handys und Tablets',
	'PORTAL_MOBILE_LAYOUT'					=> 'Darstellung auf Handys und Tablets',
	'PORTAL_MOBILE_LAYOUT_EXP'				=> 'Kompakt: Der Inhalt nutzt die ganze Breite, die Seitenspalten werden von links und rechts über die Seite gewischt. Das geht auch auf den Forenseiten, wenn das Portal auf allen Seiten angezeigt wird. Klassisch: Die Seitenspalten stehen nebeneinander unter dem Inhalt, auf den Forenseiten fehlen sie auf Handys. Tablets im Querformat zeigen die Spalten auf dem Portal wie am PC. Welche Module wo stehen, wird in der Übersicht unter „Portal Module“ festgelegt.',
	'PORTAL_MOBILE_COMPACT'					=> 'Kompakt',
	'PORTAL_MOBILE_CLASSIC'					=> 'Klassisch',
	'PORTAL_MOBILE_BAR'						=> 'Leiste am unteren Rand',
	'PORTAL_MOBILE_BAR_EXP'					=> 'Zeigt auf allen Seiten eine Leiste mit Portal, Foren, neuen Beiträgen, Meldungen und persönlichem Menü. In Foren und Themen führt ein Zurück-Knopf zur vorherigen Seite. Das geht auch, wenn das Portal nicht auf allen Seiten angezeigt wird, und mit beiden Darstellungen.',
	'PORTAL_MOBILE_NAV'						=> 'Navigation des Boards ersetzen',
	'PORTAL_MOBILE_NAV_EXP'					=> 'Ersetzt auf Handys und Tablets den Kopf und die Navigation des Boards durch eine schmale Kopfzeile mit Logo oder dem Titel der Seite und Suche. In Foren und Themen steht der Titel nur dort, die Regeln des Forums sind eingeklappt. Die übrigen Links stehen im persönlichen Menü der Leiste unter „Mehr“, auch die von anderen Erweiterungen. Das gilt für alle Seiten des Boards, nicht nur für das Portal. Dafür muss die Leiste am unteren Rand eingeschaltet sein.',
	'PORTAL_MOBILE_TABLET'					=> 'Leiste und Kopfzeile auch auf Tablets',
	'PORTAL_MOBILE_TABLET_EXP'				=> 'Zeigt die Leiste und die schmale Kopfzeile auch auf Tablets, im Hoch- und im Querformat. Bei „Nein“ gibt es sie nur auf Handys. Computer sind nicht betroffen, auch keine Laptops mit Touchscreen.',
	'PORTAL_MOBILE_UNREAD'					=> 'Ungelesene Themen beim ersten neuen Beitrag öffnen',
	'PORTAL_MOBILE_UNREAD_EXP'				=> 'Gilt auf Handys und Tablets für die Themenlisten des Boards: Ein Tipp auf den Titel eines ungelesenen Themas öffnet es beim ersten neuen Beitrag statt am Anfang. Gelesene Themen öffnen sich wie bisher.',
	'PORTAL_ATTACHMENTS_LIMIT'				=> 'höchstens',
	'PORTAL_MOBILE_POST'					=> 'Knopf zum Schreiben',
	'PORTAL_MOBILE_POST_EXP'				=> 'Zeigt auf Handys und Tablets einen Stift: Auf dem Portal und der Seite mit neuen Beiträgen erstellt er ein neues Thema samt Fotos, in Foren ein neues Thema in diesem Forum, in Themen eine Antwort. Die Seite wird dabei nicht verlassen. Er erscheint nur, wenn der Benutzer dort schreiben darf.',
	'PORTAL_VIEWER'							=> 'Bilder im Vollbild',
	'PORTAL_VIEWER_EXP'						=> 'Ein Tipp auf ein Bild öffnet es auf Handys und Tablets im Vollbild, dort lässt es sich vergrößern und weiterwischen. Das gilt für das Portal und für Bilder in Themen. Andere Erweiterungen zum Vergrößern von Bildern haben Vorrang.',
	'PORTAL_RESUME'							=> 'In langen Themen weiterlesen',
	'PORTAL_RESUME_EXP'						=> 'Merkt sich auf Handys die Stelle, an der ein Thema verlassen wurde, und bietet beim nächsten Besuch an, dort weiterzulesen. Die Stelle wird nur im Browser des Besuchers gespeichert.',
	'PORTAL_APP'							=> 'Als App auf dem Startbildschirm',
	'PORTAL_APP_EXP'						=> 'Das Forum lässt sich auf Handys wie eine App zum Startbildschirm hinzufügen und startet dann mit dem Portal. Ist die offizielle phpBB-Erweiterung für Push-Benachrichtigungen aktiv, übernimmt sie diese Aufgabe.',
	'PORTAL_APP_ICON'						=> 'Bild der App',
	'PORTAL_APP_ICON_EXP'					=> 'Pfad zu einem quadratischen PNG-Bild im Verzeichnis des Forums, am besten mit 512 x 512 Pixeln und ohne Transparenz, z. B. <samp>images/app.png</samp>. Ist das Feld leer, wird ein neutrales Bild verwendet.',

	// Placeholders
	'PORTAL_PLACEHOLDERS'		=> 'Platzhalter',
	'PORTAL_PLACEHOLDERS_EXP'	=> 'Wählen Sie ein Forum und fügen Sie den Platzhalter an der Stelle des Cursors ein. <samp>{SEARCH:2}</samp> ist ein Suchfeld nur für Forum 2, <samp>{SEARCH:2,3}</samp> für mehrere und <samp>{SEARCH}</samp> für das ganze Board. <samp>{FORUM:2}</samp> ist ein Link mit dem Namen des Forums, <samp>{TOPICS:2:5}</samp> zeigt die fünf neuesten Themen. Benutzer sehen nur, wofür sie die Berechtigung haben. In der Vorschau werden Platzhalter nicht ersetzt.',
	'PORTAL_PLACEHOLDER_SEARCH'	=> 'Suchfeld',
	'PORTAL_PLACEHOLDER_FORUM'	=> 'Link zum Forum',
	'PORTAL_PLACEHOLDER_TOPICS'	=> 'Neueste Themen',
	'PORTAL_PLACEHOLDER_USERNAME'	=> 'Benutzername',

	// Export and import
	'PORTAL_EXPORT'				=> 'Modul exportieren',
	'PORTAL_EXPORT_EXP'			=> 'Speichert die Einstellungen eines Moduls als Datei, zum Beispiel als Sicherung oder für ein anderes Board. Die Datei enthält auch die Namen der ausgewählten Foren, aber nicht das Modul selbst.',
	'PORTAL_EXPORT_MODULE'		=> 'Modul',
	'PORTAL_EXPORT_BUTTON'		=> 'Exportieren',
	'PORTAL_IMPORT'				=> 'Modul importieren',
	'PORTAL_IMPORT_EXP'			=> 'Fügt ein Modul mit den Einstellungen aus einer Datei hinzu. Die Datei enthält nur die Einstellungen, das Modul selbst muss es auf diesem Board schon geben. Es ist zuerst deaktiviert, damit Sie es prüfen können. Importieren Sie nur Dateien, denen Sie vertrauen, denn eigene Blöcke können HTML und Skripte enthalten.',
	'PORTAL_IMPORT_FILE'		=> 'Datei',
	'PORTAL_IMPORT_COLUMN'		=> 'Spalte',
	'PORTAL_IMPORT_BUTTON'		=> 'Importieren',
	'PORTAL_IMPORT_NO_FILE'		=> 'Es wurde keine Datei hochgeladen, oder sie ist zu groß.',
	'PORTAL_IMPORT_INVALID'		=> 'Die Datei enthält kein Modul von Board3 Portal.',
	'PORTAL_IMPORT_UNKNOWN'		=> 'Das Modul <samp>%s</samp> gibt es auf diesem Board nicht. Möglicherweise fehlt eine Erweiterung.',
	'PORTAL_IMPORT_SUCCESS'		=> 'Das Modul wurde importiert und ist noch deaktiviert.',
	'PORTAL_IMPORT_EDIT'		=> 'Einstellungen prüfen und Modul aktivieren',
	'PORTAL_IMPORT_FORUMS'		=> 'Nicht alle Foren wurden hier gefunden. Bitte prüfen Sie die Auswahl der Foren und die Platzhalter.',
	'PORTAL_IMPORT_GROUPS'		=> 'Die Datei stammt von einem anderen Board. Bitte prüfen Sie die Berechtigungen des Moduls und seiner Links.',
	'PORTAL_IMPORT_SELECTIONS'	=> 'Ausgewählte Gruppen, Autoren und Themen-Symbole eines anderen Boards wurden nicht übernommen.',

	// Backup
	'PORTAL_BACKUP'					=> 'Portal sichern',
	'PORTAL_BACKUP_EXP'				=> 'Speichert die allgemeinen Einstellungen und alle Module mit ihrer Anordnung und ihren Einstellungen in einer Datei. Berechtigungen, hochgeladene Bilder und die persönlichen Einstellungen der Benutzer sind nicht enthalten. Ein Backup der Datenbank ersetzt das nicht.',
	'PORTAL_BACKUP_BUTTON'			=> 'Sichern',
	'PORTAL_RESTORE'				=> 'Portal wiederherstellen',
	'PORTAL_RESTORE_EXP'			=> 'Ersetzt die allgemeinen Einstellungen und alle Module durch die einer Sicherung. Vorher sehen Sie, was sie enthält. Verwenden Sie nur Dateien, denen Sie vertrauen, denn eigene Blöcke können HTML und Skripte enthalten.',
	'PORTAL_RESTORE_BUTTON'			=> 'Wiederherstellen',
	'PORTAL_RESTORE_INVALID'		=> 'Die Datei ist keine Sicherung von Board3 Portal oder sie ist beschädigt. Einzelne Module können Sie mit „Modul importieren“ hinzufügen.',
	'PORTAL_RESTORE_NEWER'			=> 'Die Sicherung stammt aus der neueren Version %s. Bitte aktualisieren Sie zuerst das Portal.',
	'PORTAL_RESTORE_CONFIRM'		=> 'Sicherung vom <strong>%1$s</strong> (Version %2$s) mit <strong>%3$d</strong> Modulen wiederherstellen?<br><br>Alle Module und die allgemeinen Einstellungen werden ersetzt. Der jetzige Stand wird vorher gespeichert, Sie können also wieder zurück.',
	'PORTAL_RESTORE_OTHER_BOARD'	=> 'Die Sicherung stammt von einem anderen Board. Foren werden anhand ihrer Namen gesucht. Module mit eingeschränkten Berechtigungen werden deaktiviert, damit Sie sie prüfen können.',
	'PORTAL_RESTORE_UNAVAILABLE'	=> 'Diese Module können nicht wiederhergestellt werden, möglicherweise fehlt eine Erweiterung: <strong>%s</strong>',
	'PORTAL_RESTORE_DISABLED'		=> 'Diese Module sind deaktiviert. Bitte prüfen Sie ihre Berechtigungen und die ausgewählten Gruppen, Autoren und Themen-Symbole: <strong>%s</strong>',
	'PORTAL_RESTORE_FORUMS'			=> 'Bei diesen Modulen wurden nicht alle Foren gefunden, bitte prüfen Sie die Auswahl: <strong>%s</strong>',
	'PORTAL_RESTORE_SUCCESS'		=> 'Das Portal wurde wiederhergestellt.',
	'PORTAL_RESTORE_FAILED'			=> 'Das Portal konnte nicht wiederhergestellt werden. Es wurde nichts geändert.',
	'PORTAL_UNDO_RESTORE'			=> 'Wiederherstellung rückgängig machen',
	'PORTAL_UNDO_RESTORE_EXP'		=> 'Stellt den Stand vom %s wieder her, der vor der letzten Wiederherstellung gespeichert wurde. Spätere Änderungen gehen verloren.',
	'PORTAL_UNDO_RESTORE_BUTTON'	=> 'Rückgängig machen',
]);
