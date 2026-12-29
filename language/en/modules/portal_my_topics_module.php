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
	'PORTAL_MY_TOPICS'						=> 'My topics',
	'PORTAL_NO_MY_TOPICS'					=> 'No topics yet. Write something or subscribe to a topic to see it here.',

	// ACP
	'ACP_PORTAL_MY_TOPICS'					=> 'My topics settings',
	'ACP_PORTAL_MY_TOPICS_EXP'				=> 'This is where you customize the block with the topics of the user. Guests do not see it.',
	'PORTAL_MY_TOPICS_TYPE'					=> 'Topics',
	'PORTAL_MY_TOPICS_TYPE_EXP'				=> 'The topic with the latest post is on top.',
	'PORTAL_MY_TOPICS_ALL'					=> 'Started, posted in or subscribed',
	'PORTAL_MY_TOPICS_OWN'					=> 'Started or posted in only',
	'PORTAL_MY_TOPICS_WATCHED'				=> 'Subscribed only',
	'PORTAL_MY_TOPICS_NUMBER'				=> 'Number of topics',
	'PORTAL_MY_TOPICS_NUMBER_EXP'			=> '1 to 50 topics',
	'PORTAL_MY_TOPICS_LENGTH'				=> 'Maximum length of the titles',
	'PORTAL_MY_TOPICS_LENGTH_EXP'			=> '0 means unlimited',
]);
