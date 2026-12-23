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
	$lang = [];}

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
	'PORTAL'				=> 'Portal',
	'VIEWING_PORTAL'		=> 'Portal page',
	'BACK'					=> 'Back',
	'B3P_WRONG_METHOD_CALL'	=> 'Incorrect call to method %s',

	// Version 3.3
	'PORTAL_COLLAPSE'						=> 'Collapse',
	'PORTAL_EXPAND'							=> 'Expand',
	'PORTAL_RELOAD'							=> 'Reload',
	'PORTAL_USER_HIDE_UCP'					=> 'Portal on other pages',
	'PORTAL_USER_HIDE_UCP_EXP'				=> 'Which columns of the portal would you like to see on the pages of the board?',
	'PORTAL_USER_DEFAULT'		=> 'Setting of the board',
	'PORTAL_USER_NONE'		=> 'Portal on its own page only',
	'PORTAL_USER_LEFT'		=> 'Left column',
	'PORTAL_USER_RIGHT'		=> 'Right column',
	'PORTAL_USER_BOTH'		=> 'Both columns',
]);
