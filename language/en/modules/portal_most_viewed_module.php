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
	'PORTAL_MOST_VIEWED'					=> 'Most viewed topics',
	'PORTAL_NO_MOST_VIEWED'					=> 'No topics available',

	// ACP
	'ACP_PORTAL_MOST_VIEWED'				=> 'Most viewed topics settings',
	'ACP_PORTAL_MOST_VIEWED_EXP'			=> 'This is where you customize the block with the most viewed topics.',
	'PORTAL_MOST_VIEWED_NUMBER'				=> 'Number of topics',
	'PORTAL_MOST_VIEWED_NUMBER_EXP'			=> '1 to 50 topics',
	'PORTAL_MOST_VIEWED_DAYS'				=> 'Period in days',
	'PORTAL_MOST_VIEWED_DAYS_EXP'			=> 'Only shows topics that were created during the last days. 0 shows all topics.',
	'PORTAL_MOST_VIEWED_LENGTH'				=> 'Maximum length of the titles',
	'PORTAL_MOST_VIEWED_LENGTH_EXP'			=> '0 means unlimited',
	'PORTAL_MOST_VIEWED_FORUM'				=> 'Forums',
	'PORTAL_MOST_VIEWED_FORUM_EXP'			=> 'Do not select anything to use all forums. Forums without read permission are always left out.<br>Select/deselect multiple forums by holding <samp>CTRL</samp> and clicking.',
	'PORTAL_MOST_VIEWED_EXCLUDE'			=> 'Exclude forums',
	'PORTAL_MOST_VIEWED_EXCLUDE_EXP'		=> 'If set to "Yes" the selected forums are left out, if set to "No" only they are used.',
]);
