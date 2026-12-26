<?php
/**
*
* @package Board3 Portal v2.4 - Statistics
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
	'ST_TOP'					=> 'Insgesamt',
	'ST_TOP_ANNS'				=> 'Bekanntmachungen insgesamt:',
	'ST_TOP_STICKYS'			=> 'Wichtig insgesamt:',
	'ST_TOT_ATTACH'				=> 'Dateianhänge insgesamt:',
	'TOPICS_PER_DAY_OTHER'		=> 'Themen pro Tag: <strong>%d</strong>',
	'TOPICS_PER_DAY_ZERO'		=> 'Themen pro Tag: <strong>0</strong>',
	'POSTS_PER_DAY_OTHER'		=> 'Beiträge pro Tag: <strong>%d</strong>',
	'POSTS_PER_DAY_ZERO'		=> 'Beiträge pro Tag: <strong>0</strong>',
	'USERS_PER_DAY_OTHER'		=> 'Benutzer pro Tag: <strong>%d</strong>',
	'USERS_PER_DAY_ZERO'		=> 'Benutzer pro Tag: <strong>0</strong>',
	'TOPICS_PER_USER_OTHER'		=> 'Themen pro Benutzer: <strong>%d</strong>',
	'TOPICS_PER_USER_ZERO'		=> 'Themen pro Benutzer: <strong>0</strong>',
	'POSTS_PER_USER_OTHER'		=> 'Beiträge pro Benutzer: <strong>%d</strong>',
	'POSTS_PER_USER_ZERO'		=> 'Beiträge pro Benutzer: <strong>0</strong>',
	'POSTS_PER_TOPIC_OTHER'		=> 'Beiträge pro Thema: <strong>%d</strong>',
	'POSTS_PER_TOPIC_ZERO'		=> 'Beiträge pro Thema: <strong>0</strong>',

	// Version 3.3
	'PORTAL_STATS_POSTS'		=> 'Beiträge',
	'PORTAL_STATS_TOPICS'		=> 'Themen',
	'PORTAL_STATS_USERS'		=> 'Mitglieder',
	'PORTAL_STATS_ANNOUNCEMENTS'	=> 'Bekanntmachungen',
	'PORTAL_STATS_STICKIES'		=> 'Wichtig',
	'PORTAL_STATS_ATTACHMENTS'	=> 'Dateianhänge',
	'PORTAL_STATS_AVERAGE'		=> 'Im Schnitt',
	'PORTAL_STATS_PER_DAY'		=> 'pro Tag',
	'PORTAL_STATS_PER_USER'		=> 'pro Mitglied',
	'PORTAL_STATS_PER_TOPIC'	=> 'pro Thema',
	'PORTAL_STATS_NEWEST_USER'	=> 'Neuestes Mitglied',
	'PORTAL_STATS_STYLE'		=> 'Darstellung',
	'PORTAL_STATS_STYLE_EXP'	=> 'Modern: Kacheln mit den wichtigsten Zahlen, Durchschnitte als Tabelle und das neueste Mitglied mit Avatar. Klassisch: einfache Liste mit allen Werten.',
	'PORTAL_STATS_MODERN'	=> 'Modern',
	'PORTAL_STATS_CLASSIC'	=> 'Klassisch',
]);
