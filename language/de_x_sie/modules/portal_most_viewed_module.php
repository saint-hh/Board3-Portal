<?php
/**
*
* @package Board3 Portal v3.3 - Most viewed topics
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
	'PORTAL_MOST_VIEWED'					=> 'Meistgelesene Themen',
	'PORTAL_NO_MOST_VIEWED'					=> 'Keine Themen vorhanden',

	// ACP
	'ACP_PORTAL_MOST_VIEWED'				=> 'Meistgelesene Themen Einstellungen',
	'ACP_PORTAL_MOST_VIEWED_EXP'			=> 'Hier können Sie den Block mit den meistgelesenen Themen anpassen.',
	'PORTAL_MOST_VIEWED_NUMBER'				=> 'Anzahl der Themen',
	'PORTAL_MOST_VIEWED_NUMBER_EXP'			=> '1 bis 50 Themen',
	'PORTAL_MOST_VIEWED_DAYS'				=> 'Zeitraum in Tagen',
	'PORTAL_MOST_VIEWED_DAYS_EXP'			=> 'Zeigt nur Themen, die in den letzten Tagen erstellt wurden. 0 bedeutet alle Themen.',
	'PORTAL_MOST_VIEWED_LENGTH'				=> 'Maximal angezeigte Länge der Titel',
	'PORTAL_MOST_VIEWED_LENGTH_EXP'			=> '0 bedeutet unbegrenzt',
	'PORTAL_MOST_VIEWED_FORUM'				=> 'Foren',
	'PORTAL_MOST_VIEWED_FORUM_EXP'			=> 'Nichts auswählen, um alle Foren zu verwenden. Foren ohne Leserechte sind immer ausgeschlossen.<br>Wählen Sie mehrere Foren aus/ab, indem Sie beim Klicken die <samp>Strg</samp>-Taste drücken.',
	'PORTAL_MOST_VIEWED_EXCLUDE'			=> 'Foren ausschließen',
	'PORTAL_MOST_VIEWED_EXCLUDE_EXP'		=> 'Bei "Ja" werden die ausgewählten Foren ausgeschlossen, bei "Nein" nur sie verwendet.',
]);
