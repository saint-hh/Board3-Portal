<?php
/**
*
* @package Board3 Portal v3.3 - Random images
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
	'PORTAL_RANDOM_IMAGES'					=> 'Random images',
	'PORTAL_NO_RANDOM_IMAGES'				=> 'No images available',

	// ACP
	'ACP_PORTAL_RANDOM_IMAGES'				=> 'Random images settings',
	'ACP_PORTAL_RANDOM_IMAGES_EXP'			=> 'This is where you customize the random images. The module shows images that were uploaded as attachments of posts and that the visitor is allowed to see.',
	'PORTAL_RANDOM_IMAGES_NUMBER'			=> 'Number of images',
	'PORTAL_RANDOM_IMAGES_NUMBER_EXP'		=> '1 to 20 images',
	'PORTAL_RANDOM_IMAGES_INTERVAL'			=> 'Change automatically',
	'PORTAL_RANDOM_IMAGES_INTERVAL_EXP'		=> 'Shows new images after this number of seconds, at least 3. 0 disables it. It pauses while the module is touched or not visible.',
	'PORTAL_RANDOM_IMAGES_FORUM'			=> 'Forums',
	'PORTAL_RANDOM_IMAGES_FORUM_EXP'		=> 'Do not select anything to use all forums. Forums without read permission are always left out.<br>Select/deselect multiple forums by holding <samp>CTRL</samp> and clicking.',
	'PORTAL_RANDOM_IMAGES_EXCLUDE'			=> 'Exclude forums',
	'PORTAL_RANDOM_IMAGES_EXCLUDE_EXP'		=> 'If set to "Yes" the selected forums are left out, if set to "No" only they are used.',
]);
