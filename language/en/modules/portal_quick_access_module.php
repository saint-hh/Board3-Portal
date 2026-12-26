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
	'PORTAL_QUICK_ACCESS'					=> 'Shortcuts',
	'PORTAL_QUICK_UNREAD'					=> 'New for you',
	'PORTAL_QUICK_OWN'						=> 'My topics',
	'PORTAL_QUICK_WATCHED'					=> 'Watched',
	'PORTAL_QUICK_BOOKMARKS'				=> 'Bookmarks',
	'PORTAL_QUICK_MESSAGES'					=> 'Messages',
	'PORTAL_QUICK_NOTIFICATIONS'			=> 'Notifications',
	'PORTAL_QUICK_DRAFTS'					=> 'Drafts',
	'PORTAL_QUICK_SEARCH'					=> 'Search',
	'PORTAL_QUICK_FORUMS'					=> 'Forums',
	'PORTAL_QUICK_POST'						=> 'New topic',

	// ACP
	'ACP_PORTAL_QUICK_ACCESS'				=> 'Shortcuts settings',
	'ACP_PORTAL_QUICK_ACCESS_EXP'			=> 'This is where you select the tiles of the shortcuts.',
	'PORTAL_QUICK_TILES'					=> 'Tiles',
	'PORTAL_QUICK_TILES_EXP'				=> 'Users only see what they are allowed to use. Guests also get links to log in and to register.<br>“New topic” is only available on the portal and only if it is enabled in the general settings.',
]);
