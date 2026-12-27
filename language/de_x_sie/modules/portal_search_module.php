<?php
/**
*
* @package Board3 Portal v2.4 - Search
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
	'PORTAL_SEARCH'			=> 'Suche',
	'PORTAL_SEARCH_SITE'	=> 'Foren',
	'PORTAL_SEARCH_POSTS'	=> 'Beiträge',
	'PORTAL_SEARCH_AUTHOR'	=> 'Autor',
	'PORTAL_SEARCH_ENGINE'	=> 'Suchmaschinen',
	// Search engines
	'PORTAL_WIKIPEDIA'		=> 'Wikipedia',
	'PORTAL_GOOGLE'			=> 'Google',
	'PORTAL_YAHOO'			=> 'Yahoo',
	'PORTAL_BING'			=> 'Bing',
	'PORTAL_SEARCH_ADV'		=> 'Erweiterte Suche',

	// ACP
	'ACP_PORTAL_SEARCH'				=> 'Suche',
	'PORTAL_SEARCH_FORUMS'			=> 'Foren',
	'PORTAL_SEARCH_FORUMS_EXP'		=> 'Nur in diesen Foren suchen. Ohne Auswahl wird das ganze Board durchsucht. Mehrere Foren wählen Sie aus, indem Sie beim Klicken die <samp>Strg</samp>-Taste drücken. Foren, die ein Benutzer nicht lesen oder durchsuchen darf, werden ausgelassen. Bleibt keins übrig, erscheint das Modul nicht.',
	'PORTAL_SEARCH_SUBFORUMS'		=> 'Unterforen durchsuchen',
	'PORTAL_SEARCH_SUBFORUMS_EXP'	=> 'Bezieht die Unterforen der ausgewählten Foren mit ein.',
	'PORTAL_SEARCH_LINK'				=> 'Link zu den Foren',
	'PORTAL_SEARCH_LINK_EXP'			=> 'Zeigt die Namen der ausgewählten Foren als Link über dem Suchfeld.',
	'PORTAL_SEARCH_PLACEHOLDER'		=> 'Text im leeren Suchfeld',
	'PORTAL_SEARCH_PLACEHOLDER_EXP'	=> 'Zum Beispiel „FAQ durchsuchen…“. Ohne Eingabe steht dort „Suche…“.',
	'PORTAL_SEARCH_TEXT'				=> 'Einleitung',
	'PORTAL_SEARCH_TEXT_EXP'			=> 'Text über dem Suchfeld, höchstens 255 Zeichen.',
	'PORTAL_SEARCH_HIDE_ENGINES'		=> 'Externe Suchmaschinen ausblenden',
	'PORTAL_SEARCH_HIDE_ENGINES_EXP'	=> 'Blendet Wikipedia, Google, Yahoo und Bing aus. Sind Foren ausgewählt, erscheinen sie nie.',
]);
