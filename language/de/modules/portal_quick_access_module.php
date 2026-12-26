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
	'PORTAL_QUICK_ACCESS'					=> 'Direktzugriff',
	'PORTAL_QUICK_UNREAD'					=> 'Neu für dich',
	'PORTAL_QUICK_OWN'						=> 'Meine Themen',
	'PORTAL_QUICK_WATCHED'					=> 'Beobachtet',
	'PORTAL_QUICK_BOOKMARKS'				=> 'Lesezeichen',
	'PORTAL_QUICK_MESSAGES'					=> 'Nachrichten',
	'PORTAL_QUICK_NOTIFICATIONS'			=> 'Mitteilungen',
	'PORTAL_QUICK_DRAFTS'					=> 'Entwürfe',
	'PORTAL_QUICK_SEARCH'					=> 'Suche',
	'PORTAL_QUICK_FORUMS'					=> 'Foren',
	'PORTAL_QUICK_POST'						=> 'Neues Thema',

	// ACP
	'ACP_PORTAL_QUICK_ACCESS'				=> 'Direktzugriff Einstellungen',
	'ACP_PORTAL_QUICK_ACCESS_EXP'			=> 'Hier kannst du die Kacheln des Direktzugriffs auswählen.',
	'PORTAL_QUICK_TILES'					=> 'Kacheln',
	'PORTAL_QUICK_TILES_EXP'				=> 'Jeder sieht nur, was er auch benutzen darf. Gäste bekommen zusätzlich Anmelden und Registrieren.<br>„Neues Thema“ gibt es nur auf dem Portal und nur, wenn es in den allgemeinen Einstellungen erlaubt ist.',
]);
