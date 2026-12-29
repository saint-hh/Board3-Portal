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

$lang = array_merge($lang, [
	'ACP_PORTAL_MODULES'		=> 'Portal Modules',
	'ACP_PORTAL'				=> 'Portal',
	'ACP_PORTAL_GENERAL_INFO'	=> 'General settings',
	'ACP_PORTAL_UPLOAD'			=> 'Upload module',

	// Portal logs
	'LOG_PORTAL_LINK_ADDED'		=> '<strong>Altered Portal settings</strong><br>&raquo; Link added: %s ',
	'LOG_PORTAL_LINK_UPDATED'	=> '<strong>Altered Portal settings</strong><br>&raquo; Link updated: %s ',
	'LOG_PORTAL_LINK_REMOVED'	=> '<strong>Altered Portal settings</strong><br>&raquo; Link removed: %s ',
	'LOG_PORTAL_EVENT_ADDED'	=> '<strong>Altered Portal settings</strong><br>&raquo; Event added: %s ',
	'LOG_PORTAL_EVENT_UPDATED'	=> '<strong>Altered Portal settings</strong><br>&raquo; Event updated: %s ',
	'LOG_PORTAL_EVENT_REMOVED'	=> '<strong>Altered Portal settings</strong><br>&raquo; Event removed: %s ',
	'LOG_PORTAL_GENERAL_SETTINGS'	=> '<strong>Altered Portal settings</strong><br>&raquo; %s',
	'LOG_PORTAL_MODUL_CONFIG'		=> '<strong>Altered Portal settings</strong><br>&raquo; Module: %s',
	'LOG_PORTAL_MODULE_IMPORTED'	=> '<strong>Imported portal module</strong><br>&raquo; %s',
	'LOG_PORTAL_RESTORED'			=> '<strong>Restored the portal</strong><br>&raquo; Backup of %s',
	'LOG_PORTAL_MODULE_ERROR'		=> '<strong>Error in a portal module</strong><br>&raquo; %1$s<br>%2$s',
	// Variable for Board3 Portal <=v2.3.0
	'LOG_PORTAL_CONFIG'			=> '<strong>Altered Portal settings</strong><br>&raquo; %s',
]);
