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
	'PORTAL_MY_TOPICS'						=> 'Meine Themen',
	'PORTAL_NO_MY_TOPICS'					=> 'Noch keine Themen. Schreiben Sie etwas oder beobachten Sie ein Thema, dann steht es hier.',

	// ACP
	'ACP_PORTAL_MY_TOPICS'					=> 'Meine Themen Einstellungen',
	'ACP_PORTAL_MY_TOPICS_EXP'				=> 'Hier können Sie den Block mit den Themen des Benutzers anpassen. Gäste sehen ihn nicht.',
	'PORTAL_MY_TOPICS_TYPE'					=> 'Themen',
	'PORTAL_MY_TOPICS_TYPE_EXP'				=> 'Das Thema mit dem neuesten Beitrag steht oben.',
	'PORTAL_MY_TOPICS_ALL'					=> 'Erstellt, mitgeschrieben oder beobachtet',
	'PORTAL_MY_TOPICS_OWN'					=> 'Nur erstellt oder mitgeschrieben',
	'PORTAL_MY_TOPICS_WATCHED'				=> 'Nur beobachtet',
	'PORTAL_MY_TOPICS_NUMBER'				=> 'Anzahl der Themen',
	'PORTAL_MY_TOPICS_NUMBER_EXP'			=> '1 bis 50 Themen',
	'PORTAL_MY_TOPICS_LENGTH'				=> 'Maximal angezeigte Länge der Titel',
	'PORTAL_MY_TOPICS_LENGTH_EXP'			=> '0 bedeutet unbegrenzt',
]);
