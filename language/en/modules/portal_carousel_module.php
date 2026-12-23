<?php
/**
*
* @package Board3 Portal v3.3 - Carousel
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
	'PORTAL_CAROUSEL'						=> 'Carousel',
	'PORTAL_CAROUSEL_EMPTY'					=> 'There are no matching topics yet.',
	'PORTAL_CAROUSEL_PREV'					=> 'Previous topic',
	'PORTAL_CAROUSEL_NEXT'					=> 'Next topic',

	// ACP
	'ACP_PORTAL_CAROUSEL'					=> 'Carousel settings',
	'ACP_PORTAL_CAROUSEL_EXP'				=> 'This is where you customize the carousel. It shows the latest topics with the first image of the post (attachment or [img]).',
	'PORTAL_CAROUSEL_NUMBER'				=> 'Number of topics',
	'PORTAL_CAROUSEL_NUMBER_EXP'			=> '1 to 20 topics',
	'PORTAL_CAROUSEL_FORUM'					=> 'Forums',
	'PORTAL_CAROUSEL_FORUM_EXP'				=> 'Do not select anything to use all forums. Forums without read permission are always left out.<br>Select/deselect multiple forums by holding <samp>CTRL</samp> and clicking.',
	'PORTAL_CAROUSEL_EXCLUDE'				=> 'Exclude forums',
	'PORTAL_CAROUSEL_EXCLUDE_EXP'			=> 'If set to "Yes" the selected forums are left out, if set to "No" only they are used.',
	'PORTAL_CAROUSEL_IMAGES_ONLY'			=> 'Only topics with image',
	'PORTAL_CAROUSEL_IMAGES_ONLY_EXP'		=> 'If set to "No" topics without image will also be shown with a plain background.',
	'PORTAL_CAROUSEL_LENGTH'				=> 'Length of the text',
	'PORTAL_CAROUSEL_LENGTH_EXP'			=> 'Number of characters below the title, 0 for no text. The text is not shown on small screens.',
	'PORTAL_CAROUSEL_HEIGHT'				=> 'Height',
	'PORTAL_CAROUSEL_HEIGHT_EXP'			=> 'Height of the carousel, 100 to 800 pixels',
	'PORTAL_CAROUSEL_INTERVAL'				=> 'Automatic change',
	'PORTAL_CAROUSEL_INTERVAL_EXP'			=> 'Time in seconds until the next topic is shown, 0 disables the automatic change.',
]);
