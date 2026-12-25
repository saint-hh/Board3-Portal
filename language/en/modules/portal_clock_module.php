<?php
/**
*
* @package Board3 Portal v2.4 - Clock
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
	'CLOCK'							=> 'Clock',

	// ACP
	'ACP_PORTAL_CLOCK_SETTINGS'		=> 'Clock Settings',
	'ACP_PORTAL_CLOCK_SETTINGS_EXP'	=> 'This is where you customize your clock',
	'ACP_PORTAL_CLOCK_STYLE'		=> 'Clock',
	'ACP_PORTAL_CLOCK_STYLE_EXP'	=> 'Select the clock that should be displayed. Add the module several times to show more than one clock.',
	'PORTAL_CLOCK_FLIP'				=> 'Flip clock',
	'PORTAL_CLOCK_DIGITAL'			=> 'Digital',
	'PORTAL_CLOCK_SEGMENT'			=> 'Seven-segment display',
	'PORTAL_CLOCK_BINARY'			=> 'Binary',
	'PORTAL_CLOCK_RINGS'				=> 'Rings',
	'PORTAL_CLOCK_ANALOG'			=> 'Analog, modern',
	'PORTAL_CLOCK_NUMERALS'			=> 'Analog, with numerals',
	'PORTAL_CLOCK_STATION'			=> 'Station clock',
	'PORTAL_CLOCK_NIGHT'				=> 'Analog, dark',
]);
