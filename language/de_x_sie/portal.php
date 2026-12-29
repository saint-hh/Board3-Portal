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

// Common
$lang = array_merge($lang, [
	'PORTAL'					=> 'Portal',
	'VIEWING_PORTAL'			=> 'Betrachtet das Portal',
	'BACK'						=> 'Zurück',
	'B3P_WRONG_METHOD_CALL'		=> 'Falscher Aufruf der Methode %s',

	// Version 3.3
	'PORTAL_REPLIES_LABEL'	=> [
		1	=> 'Antwort',
		2	=> 'Antworten',
	],
	'PORTAL_VIEWS_LABEL'	=> [
		1	=> 'Aufruf',
		2	=> 'Aufrufe',
	],
	// Separator of large numbers, e.g. 12.345
	'PORTAL_DECIMAL_SEPARATOR'		=> ',',
	'PORTAL_THOUSANDS_SEPARATOR'	=> '.',
	'PORTAL_COLLAPSE'						=> 'Einklappen',
	'PORTAL_EXPAND'							=> 'Ausklappen',
	'PORTAL_RELOAD'							=> 'Neu laden',
	'PORTAL_USER_HIDE_UCP'					=> 'Portal auf anderen Seiten',
	'PORTAL_USER_HIDE_UCP_EXP'				=> 'Welche Spalten des Portals möchten Sie auf den Forenseiten sehen?',
	'PORTAL_USER_DEFAULT'		=> 'Einstellung des Boards',
	'PORTAL_USER_NONE'		=> 'Portal nur auf der Portalseite',
	'PORTAL_USER_LEFT'		=> 'Linke Spalte',
	'PORTAL_USER_RIGHT'		=> 'Rechte Spalte',
	'PORTAL_USER_BOTH'		=> 'Beide Spalten',
	'PORTAL_PANEL_CLOSE'	=> 'Schließen',
	'PORTAL_FEED'							=> 'Neu',
	'PORTAL_FEED_UNREAD'					=> 'Ungelesen',
	'PORTAL_FEED_OWN'						=> 'Meine Themen',
	'PORTAL_FEED_WATCHED'					=> 'Beobachtet',
	'PORTAL_FEED_RECENT'					=> 'Alle',
	'PORTAL_FEED_EMPTY'						=> 'Hier gibt es im Moment nichts.',
	'PORTAL_FEED_DONE'						=> 'Alles gelesen!',
	'PORTAL_FEED_SHOW_ALL'					=> 'Alle Themen ansehen',
	'PORTAL_FEED_MORE'						=> 'Mehr laden',
	'PORTAL_FEED_REPLIED'					=> 'hat geantwortet',
	'PORTAL_FEED_STARTED'					=> 'hat ein Thema erstellt',
	'PORTAL_FEED_READ'						=> 'Gelesen',
	'PORTAL_BAR_FORUMS'						=> 'Foren',
	'PORTAL_BAR_BACK'						=> 'Zurück',
	'PORTAL_BAR_MESSAGES'					=> 'Meldungen',
	'PORTAL_BAR_ME'							=> 'Ich',
	'PORTAL_BAR_MORE'						=> 'Mehr',
	'PORTAL_BAR_NONE'						=> 'Keine neuen Meldungen',
	'PORTAL_REPLY'							=> 'Antworten',
	'PORTAL_REPLY_PLACEHOLDER'				=> 'Ihre Antwort …',
	'PORTAL_REPLY_SEND'						=> 'Senden',
	'PORTAL_REPLY_PHOTO'					=> 'Foto hinzufügen',
	'PORTAL_REPLY_REMOVE'					=> 'Foto entfernen',
	'PORTAL_REPLY_SENT'						=> 'Antwort gesendet',
	'PORTAL_REPLY_VIEW'						=> 'Ansehen',
	'PORTAL_REPLY_REVIEW'					=> 'Inzwischen gibt es neue Antworten. Tippen Sie noch einmal auf Senden, wenn Sie trotzdem antworten möchten.',
	'PORTAL_REPLY_ERROR'					=> 'Das hat nicht geklappt. Bitte versuchen Sie es noch einmal.',
	'PORTAL_REPLY_EDITOR'					=> 'Alle Optionen',
	'PORTAL_POST'							=> 'Neues Thema',
	'PORTAL_POST_FORUM'						=> 'Forum auswählen',
	'PORTAL_POST_TITLE'						=> 'Titel',
	'PORTAL_POST_TEXT'						=> 'Ihr Beitrag …',
	'PORTAL_POST_SENT'						=> 'Thema erstellt',
	'PORTAL_WATCH'							=> 'Thema beobachten',
	'PORTAL_WATCH_ON'						=> 'Sie werden über Antworten benachrichtigt',
	'PORTAL_WATCH_OFF'						=> 'Sie beobachten das Thema nicht mehr',
	'PORTAL_SHARE'							=> 'Teilen',
	'PORTAL_SHARE_COPIED'					=> 'Link kopiert',
	'PORTAL_FILTER'							=> 'Foren',
	'PORTAL_FILTER_HIDDEN'					=> [
		1	=> '1 Forum ausgeblendet',
		2	=> '%d Foren ausgeblendet',
	],
	'PORTAL_FILTER_EXPLAIN'					=> 'Ausgeschaltete Foren erscheinen nicht unter "Ungelesen" und "Alle", und die Leiste zählt ihre Themen nicht mit.',
	'PORTAL_FILTER_SAVE'					=> 'Speichern',
	'PORTAL_VIEWER_TITLE'					=> 'Bilder',
	'PORTAL_VIEWER_POST'					=> 'Beitrag ansehen',
	'PORTAL_VIEWER_PREV'					=> 'Vorheriges Bild',
	'PORTAL_VIEWER_NEXT'					=> 'Nächstes Bild',
	'PORTAL_VIEWER_ERROR'					=> 'Das Bild konnte nicht geladen werden.',
	'PORTAL_RESUME_READING'					=> 'Weiterlesen',
	'PORTAL_APP_INSTALL'					=> 'Als App installieren',
	'PORTAL_APP_INSTALL_IOS'				=> 'Tippen Sie in Safari auf Teilen und dann auf "Zum Home-Bildschirm".',
	'PORTAL_APP_INSTALL_OTHER'				=> 'Öffnen Sie das Menü Ihres Browsers und wählen Sie "Zum Startbildschirm hinzufügen" oder "App installieren".',
]);
