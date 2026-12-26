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
	// Portal Modules
	'ACP_PORTAL_MODULES_EXP'	=> 'You can manage your portal modules here. If you turn off all modules, please also disable the Portal.',

	'MODULE_POS_TOP'			=> 'Top',
	'MODULE_POS_LEFT'			=> 'Left column',
	'MODULE_POS_RIGHT'			=> 'Right column',
	'MODULE_POS_CENTER'			=> 'Center column',
	'MODULE_POS_BOTTOM'			=> 'Bottom',
	'PORTAL_VIEW_DESKTOP'		=> 'Desktops',
	'PORTAL_VIEW_MOBILE'		=> 'Phones and tablets',
	'PORTAL_VIEW_DESKTOP_EXP'	=> 'This is the arrangement on desktops. Drag the modules or move them with the arrows. The eye hides them on desktops, they stay visible on phones.',
	'PORTAL_VIEW_MOBILE_EXP'	=> 'This is the arrangement on phones and tablets with a width of up to 900 pixels. The left and right columns are swiped in, also on the pages of the board if the portal is shown on all pages. The eye only hides modules on these devices.',
	'PORTAL_MOBILE_SAME'		=> 'The arrangement of desktops is still in use. It is independent as soon as you move something here.',
	'PORTAL_MOBILE_SEPARATE'	=> 'The arrangement is independent of desktops.',
	'PORTAL_MOBILE_RESET'		=> 'Use the arrangement of desktops',
	'PORTAL_MOBILE_RESET_CONFIRM'	=> 'Are you sure that phones and tablets should use the arrangement of desktops again? Your changes for these devices will be lost.',
	'PORTAL_MOBILE_CLASSIC_HINT'	=> 'The layout for phones and tablets is set to “Classic”. Only the eye has an effect here, the order and the columns are the ones of desktops. You can change this in the general settings.',
	'PORTAL_MOBILE_LEFT'		=> 'Swiped in from the left',
	'PORTAL_MOBILE_PAGE'		=> 'On the portal page',
	'PORTAL_MOBILE_RIGHT'		=> 'Swiped in from the right',
	'PORTAL_SHOW_DESKTOP'		=> 'Show on desktops',
	'PORTAL_HIDE_DESKTOP'		=> 'Hide on desktops',
	'PORTAL_SHOW_MOBILE'		=> 'Show on phones and tablets',
	'PORTAL_HIDE_MOBILE'		=> 'Hide on phones and tablets',
	'ADD_MODULE'				=> 'Add module',
	'CHOOSE_MODULE'				=> 'Choose module',
	'CHOOSE_MODULE_EXP'			=> 'Choose a module from the drop-down list',
	'SUCCESS_ADD'				=> 'The module was added successfully.',
	'SUCCESS_DELETE'			=> 'The module was removed successfully.',
	'NO_MODULES'				=> 'No modules have been detected.',
	'MOVE_RIGHT'				=> 'Move right',
	'MOVE_LEFT'					=> 'Move left',
	'B3P_FILE_NOT_FOUND'		=> 'The requested file could not be found',
	'UNABLE_TO_MOVE'			=> 'It is not possible to move the block to the selected column.',
	'UNABLE_TO_MOVE_ROW'		=> 'It is not possible to move the block to the selected row.',
	'UNABLE_TO_ADD_MODULE'		=> 'It is not possible to add the module to the selected column.',
	'DELETE_MODULE_CONFIRM'		=> 'Are you sure you wish to delete the module "%1$s"?',
	'MODULE_RESET_SUCCESS'		=> 'Successfully reset the module settings.',
	'MODULE_RESET_CONFIRM'		=> 'Are you sure you wish to reset the settings of the module "%1$s"?',
	'MODULE_NOT_EXISTS'			=> 'The selected module does not exist.',
	'CLASS_NOT_FOUND'			=> 'The class of the module could not be found.',
	'B3P_TOO_MANY_FORUMS'		=> 'You have selected too many forums. Please select fewer forums or invert the selection by using the option to exclude forums.',
	'B3P_TOO_MANY_SELECTED'		=> 'You have selected too many entries. Please select fewer entries.',

	'MODULE_OPTIONS'			=> 'Module options',
	'MODULE_NAME'				=> 'Module name',
	'MODULE_NAME_EXP'			=> 'Enter the name of the Module that should be displayed in the Module configuration.',
	'MODULE_IMAGE'				=> 'Module image',
	'MODULE_IMAGE_EXP'			=> 'Enter the filename of the module image. Images need to be in the styles/all/theme/images//portal/ folder.',
	'MODULE_PERMISSIONS'		=> 'Module permissions',
	'MODULE_PERMISSIONS_EXP'	=> 'Select the groups that should be authorized to view the module. If you want all users to be able to view the module, don’t select anything.<br>Select/Deselect multiple groups by holding <samp>CTRL</samp> and clicking.',
	'MODULE_IMAGE_WIDTH'		=> 'Module image width',
	'MODULE_IMAGE_WIDTH_EXP'	=> 'Enter the width of the module image in pixels.<br>If you do not want a module image, enter <strong>0</strong> as the value.',
	'MODULE_IMAGE_HEIGHT'		=> 'Module image height',
	'MODULE_IMAGE_HEIGHT_EXP'	=> 'Enter the height of the module image in pixels.',
	'MODULE_RESET'				=> 'Reset module configuration',
	'MODULE_RESET_EXP'			=> 'This will reset all settings to the default!',
	'MODULE_STATUS'				=> 'Enable module',
	'MODULE_ADD_ONCE'			=> 'This module can only be added once.',
	'MODULE_IMAGE_ERROR'		=> 'There was an error while checking for the module image:',
	'UNKNOWN_MODULE_METHOD'		=> 'The %1$s module’s module method couldn’t be resolved.',

	// general
	'ACP_PORTAL_CONFIG_INFO'			=> 'General settings',
	'ACP_PORTAL_GENERAL_TITLE'			=> 'Portal Administration',
	'ACP_PORTAL_GENERAL_TITLE_EXP'		=> 'Thank you for choosing Board3 Portal! This is where you can manage your portal page. The options below let you customize the various general settings.',
	'ACP_PORTAL_SHOW_ALL'				=> 'Show portal on all pages',
	'PORTAL_SHOW_ALL_MOBILE'			=> 'Phones and tablets only',
	'ACP_PORTAL_SHOW_ALL_EXP'			=> 'Shows the side columns on all pages of the board. Phones and tablets only: They are swiped in everywhere on these devices, the board does not change on desktops.',
	'PORTAL_ENABLE'						=> 'Enable Portal',
	'PORTAL_ENABLE_EXP'					=> 'Turns the whole portal on or off',
	'PORTAL_LEFT_COLUMN'				=> 'Enable left column',
	'PORTAL_LEFT_COLUMN_EXP'			=> 'Switch to no if you wish to turn off the left column',
	'PORTAL_RIGHT_COLUMN'				=> 'Enable right column',
	'PORTAL_RIGHT_COLUMN_EXP'			=> 'Switch to no if you wish to turn off the right column',
	'ACP_PORTAL_COLUMN_WIDTH_SETTINGS'	=> 'Left and right column width settings',
	'PORTAL_LEFT_COLUMN_WIDTH'			=> 'Width of the left column',
	'PORTAL_LEFT_COLUMN_WIDTH_EXP'		=> 'Change the width of the left column in pixels; recommended value is 180',
	'PORTAL_RIGHT_COLUMN_WIDTH'			=> 'Width of the right column',
	'PORTAL_RIGHT_COLUMN_WIDTH_EXP'		=> 'Change the width of the right column in pixels; recommended value is 180',
	'PORTAL_DISPLAY_JUMPBOX'			=> 'Display jumpbox',
	'PORTAL_DISPLAY_JUMPBOX_EXP'		=> 'Display the jumpbox on the portal. The jumpbox will only be displayed if it is also enabled in Server configuration/Load settings.',
	'PORTAL_ROOT_REDIRECT'				=> 'Redirecting the phpBB root directory to the Portal',
	'PORTAL_ROOT_REDIRECT_EXP'			=> 'When the forum is accessed via the root directory (without <code>index.php</code>), a redirect to the portal occurs. This avoids problematic server-side redirects, such as using <code>DirectoryIndex</code> in <code>.htaccess</code>.',
	'PORTAL_SHOW_ALL_SIDE'				=> 'Column to display on all pages',
	'PORTAL_SHOW_ALL_SIDE_EXP'			=> 'Choose which column should be shown on all pages.',
	'PORTAL_SHOW_ALL_LEFT'				=> 'Left',
	'PORTAL_SHOW_ALL_RIGHT'				=> 'Right',

	'LINK_ADDED'						=> 'The link has been successfully added',
	'LINK_UPDATED'						=> 'The link has been successfully updated',

	// Install
	'PORTAL_BASIC_INSTALL'					=> 'Adding basic set of modules',
	'PORTAL_BASIC_UNINSTALL'				=> 'Removing modules from database',

	// Font Awesome
	'ACP_FA'				=> 'Font Awesome styles',
	'ACP_FA_EXP'			=> 'Here you can define which styles should use the Font Awesome icons.',
	'MODULE_FA'				=> 'Font Awesome icon',
	'MODULE_FA_EXP'			=> 'Here you can select a <a href="https://fontawesome.com/v4.7.0/icons/" target="_blank" rel="noopener noreferrer"><strong>Font Awesome</strong></a> icon. This will be used when your selected style uses Font Awesome icons.',
	'MODULE_FA_PORTAL_WIKI'	=> 'Fitting icons can be selected from the <a href="https://github.com/board3/Board3-Portal/wiki#empfohlene-fa-icons--recommended-fa-icons" target="_blank" rel="noopener noreferrer"><strong>list of recommended FA icons</strong></a>.',
	'MODULE_FA_SIZE'		=> 'Font Awesome icon size',
	'MODULE_FA_SIZE_EXP'	=> 'Here you can change the size of the Font Awesome icon in pixel.',

	// Version 3.3
	'ACP_PORTAL_LINK_ICON'				=> 'Icon',
	'ACP_PORTAL_LINK_ICON_EXP'			=> 'Name of a <a href="https://fontawesome.com/v4.7.0/icons/" target="_blank" rel="noopener noreferrer">Font Awesome</a> icon, e.g. <samp>fa-search</samp>. If the field is empty, the portal selects an icon that suits the address.',
	'PORTAL_SHOW_ALL_BOTH'					=> 'Both',
	'ACP_PORTAL_DISPLAY_SETTINGS'			=> 'Portal display',
	'PORTAL_COLLAPSE_MODULES'				=> 'Collapsible modules',
	'PORTAL_COLLAPSE_MODULES_EXP'			=> 'Visitors are able to collapse and expand modules with a button in the title bar. The browser remembers the selection.',
	'PORTAL_SHOW_TIME'						=> 'Show time and last visit',
	'PORTAL_SHOW_TIME_EXP'					=> 'Shows the current time and the last visit at the top of the portal, just like on the board index.',
	'PORTAL_ICON'							=> 'Icon of the portal',
	'PORTAL_ICON_EXP'						=> 'It is used in the navigation, the menu and the bar for phones. For your own icon, enter the name of a <a href="https://fontawesome.com/v4.7.0/icons/" target="_blank" rel="noopener noreferrer">Font Awesome</a> icon, e.g. <samp>fa-home</samp>.',
	'PORTAL_ICON_MODERN'					=> 'New',
	'PORTAL_ICON_CLASSIC'					=> 'Previous',
	'PORTAL_ICON_CUSTOM'					=> 'Custom',
	'PORTAL_ICON_INVALID'					=> 'The name of the icon is not valid. Only names of Font Awesome icons are allowed, e.g. fa-home.',
	'PORTAL_HIDE_NAVBAR'					=> 'Hide navigation bar',
	'PORTAL_HIDE_NAVBAR_EXP'				=> 'Hides the navigation bar of the page header on the portal page. Please note: This also removes the links for logging in and to the user control panel. The main menu and user menu modules should therefore be enabled.',
	'PORTAL_USER_HIDE'						=> 'Users are able to select the columns',
	'PORTAL_USER_HIDE_EXP'					=> 'Users are able to select in the board preferences of the user control panel which columns they see on the pages of the board, or to hide the portal there. In this case there is no redirect from the root directory either.',
	'MODULE_HIDE_TITLE'						=> 'Hide title bar',
	'MODULE_HIDE_TITLE_EXP'					=> 'Only shows the content of the module without title and image. The module is not collapsible then.',
	'B3P_USERS_NOT_FOUND'					=> 'The following users could not be found: %s',
	'PORTAL_LOGIN_REDIRECT'					=> 'Go to the portal after login and logout',
	'PORTAL_LOGIN_REDIRECT_EXP'				=> 'Users get to the portal instead of the board index. Users who log in while reading a topic still return to it. After logging out, this only works if guests are allowed to see the portal (permission “Can view the Portal”).',
	'MODULE_GROUP_MODE'						=> 'How to use the groups',
	'MODULE_GROUP_MODE_EXP'					=> 'Defines the meaning of the selected groups. Everyone is able to see the module if no group is selected.',
	'MODULE_GROUP_MODE_DEFAULT'				=> 'Only the default group counts',
	'MODULE_GROUP_MODE_ANY'					=> 'All members of these groups see the module',
	'MODULE_GROUP_MODE_EXCLUDE'				=> 'Members of these groups do not see the module',
	'ACP_PORTAL_MOBILE'						=> 'Phones and tablets',
	'PORTAL_MOBILE_LAYOUT'					=> 'Layout on phones and tablets',
	'PORTAL_MOBILE_LAYOUT_EXP'				=> 'Compact: The content uses the full width, the side columns are swiped in from the left and right. This also works on the pages of the board if the portal is shown on all pages. Classic: The side columns are next to each other below the content, they are not shown on the pages of the board on phones. Tablets in landscape mode show the columns like desktops. Which modules are shown where is set in the overview of the modules.',
	'PORTAL_MOBILE_COMPACT'					=> 'Compact',
	'PORTAL_MOBILE_CLASSIC'					=> 'Classic',
	'PORTAL_MOBILE_BAR'						=> 'Bar at the bottom',
	'PORTAL_MOBILE_BAR_EXP'					=> 'Shows a bar with the portal, forums, new posts, messages and personal menu on all pages on phones. This also works if the portal is not shown on all pages, and with both layouts.',
	'PORTAL_MOBILE_NAV'						=> 'Replace the navigation of the board',
	'PORTAL_MOBILE_NAV_EXP'					=> 'Replaces the header and the navigation of the board on phones with a small header with the logo or a link to go back, and the search. All other links are in the personal menu of the bar under “More”, including the ones of other extensions. This applies to all pages of the board, not only to the portal. The bar at the bottom has to be enabled.',
	'PORTAL_MOBILE_POST'					=> 'Start topics from the portal',
	'PORTAL_MOBILE_POST_EXP'				=> 'Shows a button on the portal and the page with new posts on phones. It starts a new topic, including photos, without leaving the page. Users only see the forums in which they are allowed to post.',
	'PORTAL_VIEWER'							=> 'View images on the full screen',
	'PORTAL_VIEWER_EXP'						=> 'Tapping an image on phones and tablets opens it on the full screen, where it can be zoomed and swiped. This applies to the portal and to the images in topics. Other extensions for enlarging images take precedence.',
	'PORTAL_RESUME'							=> 'Continue reading long topics',
	'PORTAL_RESUME_EXP'						=> 'Remembers where a topic was left on phones and offers to continue there on the next visit. The position is only saved in the browser of the visitor.',
	'PORTAL_APP'							=> 'App on the home screen',
	'PORTAL_APP_EXP'						=> 'The board can be added to the home screen of phones just like an app, it starts with the portal then. The official phpBB extension for push notifications does this job if it is enabled.',
	'PORTAL_APP_ICON'						=> 'Image of the app',
	'PORTAL_APP_ICON_EXP'					=> 'Path to a square PNG image in the directory of your board, ideally with 512 x 512 pixels and without transparency, e.g. <samp>images/app.png</samp>. A neutral image is used if the field is empty.',
]);
