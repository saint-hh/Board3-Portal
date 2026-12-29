<?php
/**
*
* @package Board3 Portal Example
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'PORTAL_EXAMPLE'			=> 'Example',
	'PORTAL_EXAMPLE_TEXT'		=> 'Text',
	'PORTAL_EXAMPLE_TEXT_EXP'	=> 'Shown in the module.',
	'PORTAL_EXAMPLE_POSTS'		=> 'Show number of posts',
	'PORTAL_EXAMPLE_NUMBER'		=> [
		1	=> '%d post on this board',
		2	=> '%d posts on this board',
	],
	'PORTAL_EXAMPLE_REPLACED'	=> 'The template of this module is part of the example extension.',
	'PORTAL_EXAMPLE_REQUIRES'	=> 'This extension requires Board3 Portal 3.3.0 or later. Please install and enable it first.',
]);
