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
	'PORTAL_SEARCH'			=> 'Search',
	'PORTAL_SEARCH_SITE'	=> 'Forums',
	'PORTAL_SEARCH_POSTS'	=> 'Posts',
	'PORTAL_SEARCH_AUTHOR'	=> 'Author',
	// Search engines
	'PORTAL_WIKIPEDIA'		=> 'Wikipedia',
	'PORTAL_GOOGLE'			=> 'Google',
	'PORTAL_YAHOO'			=> 'Yahoo',
	'PORTAL_BING'			=> 'Bing',
	'PORTAL_SEARCH_ENGINE'	=> 'Search engines',
	'PORTAL_SEARCH_ADV'		=> 'Advanced search',

	// ACP
	'ACP_PORTAL_SEARCH'				=> 'Search',
	'PORTAL_SEARCH_FORUMS'			=> 'Forums',
	'PORTAL_SEARCH_FORUMS_EXP'		=> 'Only search in these forums. The whole board is searched if nothing is selected. Select multiple forums by holding <samp>CTRL</samp> and clicking. Forums a user is not allowed to read or search are left out. The module is not shown if there is none left.',
	'PORTAL_SEARCH_SUBFORUMS'		=> 'Search subforums',
	'PORTAL_SEARCH_SUBFORUMS_EXP'	=> 'Includes the subforums of the selected forums.',
	'PORTAL_SEARCH_LINK'				=> 'Link to the forums',
	'PORTAL_SEARCH_LINK_EXP'			=> 'Shows the names of the selected forums as links above the search field.',
	'PORTAL_SEARCH_PLACEHOLDER'		=> 'Text in the empty search field',
	'PORTAL_SEARCH_PLACEHOLDER_EXP'	=> 'For example “Search the FAQ…”. The text is “Search…” if this is empty.',
	'PORTAL_SEARCH_TEXT'				=> 'Introduction',
	'PORTAL_SEARCH_TEXT_EXP'			=> 'Text above the search field, up to 255 characters.',
	'PORTAL_SEARCH_HIDE_ENGINES'		=> 'Hide external search engines',
	'PORTAL_SEARCH_HIDE_ENGINES_EXP'	=> 'Hides Wikipedia, Google, Yahoo and Bing. They are never shown if forums are selected.',
]);
