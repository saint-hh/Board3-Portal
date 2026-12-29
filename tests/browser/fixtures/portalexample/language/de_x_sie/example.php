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
	'PORTAL_EXAMPLE'			=> 'Beispiel',
	'PORTAL_EXAMPLE_TEXT'		=> 'Text',
	'PORTAL_EXAMPLE_TEXT_EXP'	=> 'Wird im Modul angezeigt.',
	'PORTAL_EXAMPLE_POSTS'		=> 'Anzahl der Beiträge anzeigen',
	'PORTAL_EXAMPLE_NUMBER'		=> [
		1	=> '%d Beitrag in diesem Board',
		2	=> '%d Beiträge in diesem Board',
	],
	'PORTAL_EXAMPLE_REPLACED'	=> 'Das Template dieses Moduls stammt aus der Beispiel-Extension.',
	'PORTAL_EXAMPLE_REQUIRES'	=> 'Diese Erweiterung benötigt Board3 Portal 3.3.0 oder neuer. Bitte installieren und aktivieren Sie es zuerst.',
]);
