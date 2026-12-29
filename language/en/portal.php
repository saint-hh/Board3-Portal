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
	'PORTAL_REPLIES_LABEL'	=> [
		1	=> 'reply',
		2	=> 'replies',
	],
	'PORTAL_VIEWS_LABEL'	=> [
		1	=> 'view',
		2	=> 'views',
	],
	// Separator of large numbers, e.g. 12,345
	'PORTAL_DECIMAL_SEPARATOR'		=> '.',
	'PORTAL_THOUSANDS_SEPARATOR'	=> ',',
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
	'PORTAL_PANEL_CLOSE'	=> 'Close',
	'PORTAL_FEED'							=> 'New',
	'PORTAL_FEED_UNREAD'					=> 'Unread',
	'PORTAL_FEED_OWN'						=> 'My topics',
	'PORTAL_FEED_WATCHED'					=> 'Watched',
	'PORTAL_FEED_RECENT'					=> 'All',
	'PORTAL_FEED_EMPTY'						=> 'There is nothing here at the moment.',
	'PORTAL_FEED_DONE'						=> 'You are up to date!',
	'PORTAL_FEED_SHOW_ALL'					=> 'View all topics',
	'PORTAL_FEED_MORE'						=> 'Load more',
	'PORTAL_FEED_REPLIED'					=> 'replied',
	'PORTAL_FEED_STARTED'					=> 'started a topic',
	'PORTAL_FEED_READ'						=> 'Mark as read',
	'PORTAL_BAR_FORUMS'						=> 'Forums',
	'PORTAL_BAR_BACK'						=> 'Back',
	'PORTAL_BAR_MESSAGES'					=> 'Messages',
	'PORTAL_BAR_ME'							=> 'Me',
	'PORTAL_BAR_MORE'						=> 'More',
	'PORTAL_BAR_NONE'						=> 'No new messages',
	'PORTAL_REPLY'							=> 'Reply',
	'PORTAL_REPLY_PLACEHOLDER'				=> 'Your reply …',
	'PORTAL_REPLY_SEND'						=> 'Send',
	'PORTAL_REPLY_PHOTO'					=> 'Add photo',
	'PORTAL_REPLY_REMOVE'					=> 'Remove photo',
	'PORTAL_REPLY_SENT'						=> 'Reply sent',
	'PORTAL_REPLY_VIEW'						=> 'View',
	'PORTAL_REPLY_REVIEW'					=> 'There are new replies in the meantime. Tap send again if you would like to reply anyway.',
	'PORTAL_REPLY_ERROR'					=> 'This did not work. Please try again.',
	'PORTAL_REPLY_EDITOR'					=> 'All options',
	'PORTAL_POST'							=> 'New topic',
	'PORTAL_POST_FORUM'						=> 'Select a forum',
	'PORTAL_POST_TITLE'						=> 'Title',
	'PORTAL_POST_TEXT'						=> 'Your post …',
	'PORTAL_POST_SENT'						=> 'Topic posted',
	'PORTAL_WATCH'							=> 'Watch topic',
	'PORTAL_WATCH_ON'						=> 'You will be notified about replies',
	'PORTAL_WATCH_OFF'						=> 'You are not watching this topic anymore',
	'PORTAL_SHARE'							=> 'Share',
	'PORTAL_SHARE_COPIED'					=> 'Link copied',
	'PORTAL_FILTER'							=> 'Forums',
	'PORTAL_FILTER_HIDDEN'					=> [
		1	=> '1 forum hidden',
		2	=> '%d forums hidden',
	],
	'PORTAL_FILTER_EXPLAIN'					=> 'Forums that are switched off do not appear in "Unread" and "All", and the bar does not count their topics.',
	'PORTAL_FILTER_SAVE'					=> 'Save',
	'PORTAL_VIEWER_TITLE'					=> 'Images',
	'PORTAL_VIEWER_POST'					=> 'View post',
	'PORTAL_VIEWER_PREV'					=> 'Previous image',
	'PORTAL_VIEWER_NEXT'					=> 'Next image',
	'PORTAL_VIEWER_ERROR'					=> 'The image could not be loaded.',
	'PORTAL_RESUME_READING'					=> 'Continue reading',
	'PORTAL_APP_INSTALL'					=> 'Install as app',
	'PORTAL_APP_INSTALL_IOS'				=> 'Tap share in Safari and then "Add to Home Screen".',
	'PORTAL_APP_INSTALL_OTHER'				=> 'Open the menu of your browser and select "Add to home screen" or "Install app".',
]);
