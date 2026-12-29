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
	'PORTAL_VIEW_MOBILE_EXP'	=> 'Phones and tablets show everything below each other on a single page, without top, center and bottom. The left and right columns are swiped in. The eye only hides modules on these devices.',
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
	'PORTAL_MODULE_FAILED'		=> 'The module has reported an error. Please contact the developer of the extension it belongs to.',
	'PORTAL_MODULE_UNAVAILABLE'	=> 'not available',
	'PORTAL_MODULE_UNAVAILABLE_EXP'	=> 'The module is not available. Either the extension it belongs to is not enabled, or there is an error in the module. It can be deleted in the overview of the modules.',
	'PORTAL_BROKEN_MODULES'		=> 'Broken modules',
	'PORTAL_BROKEN_MODULES_EXP'	=> 'These modules cannot be loaded and are skipped. The portal works without them.',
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
	'ACP_PORTAL_SHOW_ALL_EXP'			=> 'Shows the side columns on all pages of the board. Phones and tablets only: They are swiped in everywhere on these devices. Nothing is shown on the pages of the board on desktops, not even in a narrow window.',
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
	'MODULE_GROUP_MODE'						=> 'Visible to',
	'MODULE_GROUP_MODE_EXP'					=> 'Applies to the selected groups. Everyone is able to see it if no group is selected.',
	'MODULE_GROUP_MODE_DEFAULT'				=> 'Users whose default group is selected',
	'MODULE_GROUP_MODE_ANY'					=> 'All members of the selected groups',
	'MODULE_GROUP_MODE_EXCLUDE'				=> 'Everyone except the members of the selected groups',
	'ACP_PORTAL_MOBILE'						=> 'Phones and tablets',
	'PORTAL_MOBILE_LAYOUT'					=> 'Layout on phones and tablets',
	'PORTAL_MOBILE_LAYOUT_EXP'				=> 'Compact: The content uses the full width, the side columns are swiped in from the left and right. This also works on the pages of the board if the portal is shown on all pages. Classic: The side columns are next to each other below the content, they are not shown on the pages of the board on phones. Tablets in landscape mode show the columns of the portal like desktops. Which modules are shown where is set in the overview of the modules.',
	'PORTAL_MOBILE_COMPACT'					=> 'Compact',
	'PORTAL_MOBILE_CLASSIC'					=> 'Classic',
	'PORTAL_MOBILE_BAR'						=> 'Bar at the bottom',
	'PORTAL_MOBILE_BAR_EXP'					=> 'Shows a bar with the portal, forums, new posts, messages and personal menu on all pages. There is a button that goes back to the previous page in forums and topics. This also works if the portal is not shown on all pages, and with both layouts.',
	'PORTAL_MOBILE_NAV'						=> 'Replace the navigation of the board',
	'PORTAL_MOBILE_NAV_EXP'					=> 'Replaces the header and the navigation of the board on phones and tablets with a small header with the logo or the title of the page, and the search. The titles of forums and topics are only shown there, the rules of the forum are collapsed. All other links are in the personal menu of the bar under “More”, including the ones of other extensions. This applies to all pages of the board, not only to the portal. The bar at the bottom has to be enabled.',
	'PORTAL_MOBILE_TABLET'					=> 'Bar and header on tablets',
	'PORTAL_MOBILE_TABLET_EXP'				=> 'Also shows the bar and the small header on tablets, in portrait and landscape mode. They are only on phones if this is disabled. Computers are not affected, including laptops with a touchscreen.',
	'PORTAL_MOBILE_UNREAD'					=> 'Open unread topics at the first new post',
	'PORTAL_MOBILE_UNREAD_EXP'				=> 'Applies to the lists of topics of the board on phones and tablets: Tapping the title of an unread topic opens it at the first new post instead of the beginning. Topics that have been read open like before.',
	'PORTAL_ATTACHMENTS_LIMIT'				=> 'not more than',
	'PORTAL_MOBILE_POST'					=> 'Button for writing',
	'PORTAL_MOBILE_POST_EXP'				=> 'Shows a pencil on phones and tablets: It starts a new topic, including photos, on the portal and the page with new posts, a new topic in this forum in forums and a reply in topics. The page is not left. It is only shown if the user is allowed to post there.',
	'PORTAL_VIEWER'							=> 'View images on the full screen',
	'PORTAL_VIEWER_EXP'						=> 'Tapping an image on phones and tablets opens it on the full screen, where it can be zoomed and swiped. This applies to the portal and to the images in topics. Other extensions for enlarging images take precedence.',
	'PORTAL_RESUME'							=> 'Continue reading long topics',
	'PORTAL_RESUME_EXP'						=> 'Remembers where a topic was left on phones and offers to continue there on the next visit. The position is only saved in the browser of the visitor.',
	'PORTAL_APP'							=> 'App on the home screen',
	'PORTAL_APP_EXP'						=> 'The board can be added to the home screen of phones just like an app, it starts with the portal then. The official phpBB extension for push notifications does this job if it is enabled.',
	'PORTAL_APP_ICON'						=> 'Image of the app',
	'PORTAL_APP_ICON_EXP'					=> 'Path to a square PNG image in the directory of your board, ideally with 512 x 512 pixels and without transparency, e.g. <samp>images/app.png</samp>. A neutral image is used if the field is empty.',

	// Placeholders
	'PORTAL_PLACEHOLDERS'		=> 'Placeholders',
	'PORTAL_PLACEHOLDERS_EXP'	=> 'Select a forum and insert the placeholder at the position of the cursor. <samp>{SEARCH:2}</samp> is a search field for forum 2 only, <samp>{SEARCH:2,3}</samp> for several forums and <samp>{SEARCH}</samp> for the whole board. <samp>{FORUM:2}</samp> is a link with the name of the forum, <samp>{TOPICS:2:5}</samp> shows the five latest topics. Users only see what they have the permission for. Placeholders are not replaced in the preview.',
	'PORTAL_PLACEHOLDER_SEARCH'	=> 'Search field',
	'PORTAL_PLACEHOLDER_FORUM'	=> 'Link to the forum',
	'PORTAL_PLACEHOLDER_TOPICS'	=> 'Latest topics',
	'PORTAL_PLACEHOLDER_USERNAME'	=> 'Username',

	// Export and import
	'PORTAL_EXPORT'				=> 'Export module',
	'PORTAL_EXPORT_EXP'			=> 'Saves the settings of a module to a file, for example as a backup or for another board. The file also contains the names of the selected forums, but not the module itself.',
	'PORTAL_EXPORT_MODULE'		=> 'Module',
	'PORTAL_EXPORT_BUTTON'		=> 'Export',
	'PORTAL_IMPORT'				=> 'Import module',
	'PORTAL_IMPORT_EXP'			=> 'Adds a module with the settings of a file. The file only contains the settings, the module itself has to be available on this board. It is disabled at first, so you can check it. Only import files you trust, custom blocks are able to contain HTML and scripts.',
	'PORTAL_IMPORT_FILE'		=> 'File',
	'PORTAL_IMPORT_COLUMN'		=> 'Column',
	'PORTAL_IMPORT_BUTTON'		=> 'Import',
	'PORTAL_IMPORT_NO_FILE'		=> 'No file has been uploaded, or it is too large.',
	'PORTAL_IMPORT_INVALID'		=> 'The file does not contain a module of Board3 Portal.',
	'PORTAL_IMPORT_UNKNOWN'		=> 'The module <samp>%s</samp> does not exist on this board. An extension might be missing.',
	'PORTAL_IMPORT_SUCCESS'		=> 'The module has been imported and is still disabled.',
	'PORTAL_IMPORT_EDIT'		=> 'Check the settings and enable the module',
	'PORTAL_IMPORT_FORUMS'		=> 'Not all forums have been found here. Please check the selected forums and the placeholders.',
	'PORTAL_IMPORT_GROUPS'		=> 'The file is from another board. Please check the permissions of the module and its links.',
	'PORTAL_IMPORT_SELECTIONS'	=> 'Selected groups, authors and topic icons of another board have not been imported.',

	// Backup
	'PORTAL_BACKUP'					=> 'Back up the portal',
	'PORTAL_BACKUP_EXP'				=> 'Saves the general settings and all modules with their arrangement and settings to a file. Permissions, uploaded images and the personal settings of the users are not included. This does not replace a backup of the database.',
	'PORTAL_BACKUP_BUTTON'			=> 'Back up',
	'PORTAL_RESTORE'				=> 'Restore the portal',
	'PORTAL_RESTORE_EXP'			=> 'Replaces the general settings and all modules with the ones of a backup. You can see what it contains first. Only use files you trust, custom blocks can contain HTML and scripts.',
	'PORTAL_RESTORE_BUTTON'			=> 'Restore',
	'PORTAL_RESTORE_INVALID'		=> 'The file is not a backup of Board3 Portal or it is damaged. Use “Import module” to add single modules.',
	'PORTAL_RESTORE_NEWER'			=> 'The backup has been created with the newer version %s. Please update the portal first.',
	'PORTAL_RESTORE_CONFIRM'		=> 'Restore the backup of <strong>%1$s</strong> (version %2$s) with <strong>%3$d</strong> modules?<br><br>All modules and the general settings will be replaced. The current state will be saved first, so you are able to go back.',
	'PORTAL_RESTORE_OTHER_BOARD'	=> 'The backup is from another board. Forums are found by their names. Modules with limited permissions will be disabled so that you can check them.',
	'PORTAL_RESTORE_UNAVAILABLE'	=> 'These modules can not be restored, an extension might be missing: <strong>%s</strong>',
	'PORTAL_RESTORE_DISABLED'		=> 'These modules are disabled. Please check their permissions and the selected groups, authors and topic icons: <strong>%s</strong>',
	'PORTAL_RESTORE_FORUMS'			=> 'Not all forums of these modules have been found, please check the selection: <strong>%s</strong>',
	'PORTAL_RESTORE_SUCCESS'		=> 'The portal has been restored.',
	'PORTAL_RESTORE_FAILED'			=> 'The portal could not be restored. Nothing has been changed.',
	'PORTAL_UNDO_RESTORE'			=> 'Undo the restoration',
	'PORTAL_UNDO_RESTORE_EXP'		=> 'Restores the state of %s, which was saved before the last restoration. Later changes will be lost.',
	'PORTAL_UNDO_RESTORE_BUTTON'	=> 'Undo',
]);
