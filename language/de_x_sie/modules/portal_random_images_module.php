<?php
/**
*
* @package Board3 Portal v3.3 - Random images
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
	'PORTAL_RANDOM_IMAGES'					=> 'Zufallsbilder',
	'PORTAL_NO_RANDOM_IMAGES'				=> 'Keine Bilder vorhanden',

	// ACP
	'ACP_PORTAL_RANDOM_IMAGES'				=> 'Zufallsbilder Einstellungen',
	'ACP_PORTAL_RANDOM_IMAGES_EXP'			=> 'Hier können Sie die Zufallsbilder anpassen. Angezeigt werden Bilder, die in Beiträgen als Dateianhang hochgeladen wurden und die der Besucher sehen darf.',
	'PORTAL_RANDOM_IMAGES_NUMBER'			=> 'Anzahl der Bilder',
	'PORTAL_RANDOM_IMAGES_NUMBER_EXP'		=> '1 bis 20 Bilder',
	'PORTAL_RANDOM_IMAGES_INTERVAL'			=> 'Automatisch wechseln',
	'PORTAL_RANDOM_IMAGES_INTERVAL_EXP'		=> 'Zeigt nach so vielen Sekunden neue Bilder an, mindestens 3. 0 schaltet den Wechsel ab. Er pausiert, solange das Modul berührt wird oder nicht zu sehen ist.',
	'PORTAL_RANDOM_IMAGES_FORUM'			=> 'Foren',
	'PORTAL_RANDOM_IMAGES_FORUM_EXP'		=> 'Nichts auswählen, um alle Foren zu verwenden. Foren ohne Leserechte sind immer ausgeschlossen.<br>Wählen Sie mehrere Foren aus/ab, indem Sie beim Klicken die <samp>Strg</samp>-Taste drücken.',
	'PORTAL_RANDOM_IMAGES_EXCLUDE'			=> 'Foren ausschließen',
	'PORTAL_RANDOM_IMAGES_EXCLUDE_EXP'		=> 'Bei "Ja" werden die ausgewählten Foren ausgeschlossen, bei "Nein" nur sie verwendet.',
]);
