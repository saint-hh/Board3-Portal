<?php
/**
*
* @package Board3 Portal v3.3 - Carousel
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
	'PORTAL_CAROUSEL'						=> 'Karussell',
	'PORTAL_CAROUSEL_EMPTY'					=> 'Es gibt noch keine passenden Themen.',
	'PORTAL_CAROUSEL_PREV'					=> 'Vorheriges Thema',
	'PORTAL_CAROUSEL_NEXT'					=> 'Nächstes Thema',

	// ACP
	'ACP_PORTAL_CAROUSEL'					=> 'Karussell Einstellungen',
	'ACP_PORTAL_CAROUSEL_EXP'				=> 'Hier können Sie das Karussell anpassen. Es zeigt die neuesten Themen mit dem ersten Bild des Beitrags (Dateianhang oder [img]).',
	'PORTAL_CAROUSEL_NUMBER'				=> 'Anzahl der Themen',
	'PORTAL_CAROUSEL_NUMBER_EXP'			=> '1 bis 20 Themen',
	'PORTAL_CAROUSEL_FORUM'					=> 'Foren',
	'PORTAL_CAROUSEL_FORUM_EXP'				=> 'Nichts auswählen, um alle Foren zu verwenden. Foren ohne Leserechte sind immer ausgeschlossen.<br>Wählen Sie mehrere Foren aus/ab, indem Sie beim Klicken die <samp>Strg</samp>-Taste drücken.',
	'PORTAL_CAROUSEL_EXCLUDE'				=> 'Foren ausschließen',
	'PORTAL_CAROUSEL_EXCLUDE_EXP'			=> 'Bei "Ja" werden die ausgewählten Foren ausgeschlossen, bei "Nein" nur sie verwendet.',
	'PORTAL_CAROUSEL_IMAGES_ONLY'			=> 'Nur Themen mit Bild',
	'PORTAL_CAROUSEL_IMAGES_ONLY_EXP'		=> 'Bei "Nein" werden auch Themen ohne Bild mit einem einfarbigen Hintergrund angezeigt.',
	'PORTAL_CAROUSEL_LENGTH'				=> 'Länge des Textes',
	'PORTAL_CAROUSEL_LENGTH_EXP'			=> 'Anzahl der Zeichen unter dem Titel, 0 für keinen Text. Auf kleinen Bildschirmen wird der Text nicht angezeigt.',
	'PORTAL_CAROUSEL_HEIGHT'				=> 'Höhe',
	'PORTAL_CAROUSEL_HEIGHT_EXP'			=> 'Höhe des Karussells, 100 bis 800 Pixel',
	'PORTAL_CAROUSEL_INTERVAL'				=> 'Automatischer Wechsel',
	'PORTAL_CAROUSEL_INTERVAL_EXP'			=> 'Zeit in Sekunden bis zum nächsten Thema, 0 für keinen automatischen Wechsel.',
]);
