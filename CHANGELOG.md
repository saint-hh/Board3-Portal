# Changelog

All new settings are disabled after an update, the portal keeps its behaviour. The exceptions are the new layout and functions for phones and tablets as well as the look of icons, lists of users, the clock and the calendar.

## 3.3.0-b18

### Added
- Tablets: the bar at the bottom and the small header are also shown on tablets, in portrait and landscape mode. They can be limited to phones in the ACP. Computers are not affected, including laptops with a touchscreen
- Bar for phones and tablets: a button in forums and topics goes back to the previous page. Pages of the same topic and forms are skipped, the position is kept
- Header for phones and tablets: shows the title of the forum or topic with the page above it. The title is not repeated below if it fits, the rules of the forum are collapsed
- Button for writing: also available in topics (reply) and forums (new topic in this forum)
- Unread topics open at the first new post in the lists of the portal. Phones and tablets do the same in the lists of the board, this can be disabled in the ACP
- New posts: number of unread topics next to the tab
- Random images: the images are able to change automatically, this is disabled by default
- ACP: modules with errors are listed in the overview and can be deleted

### Changed
- Errors in modules of other extensions do not affect the portal or the board anymore. The module is left out and the error is added to the error log once a day
- The forums that are hidden on the page with new posts are saved in the new table `portal_feed_hide` instead of the column `user_b3p_feed_hide` of the users table. The migration of 3.3.0 has been changed, boards with an earlier beta have to be adapted
- Tablets in landscape mode: the columns are swiped in on the pages of the board, just like in portrait mode. They are also available if the portal is only shown on phones and tablets
- Phones: short dates in lists
- New posts: the bar opens the last tab again, the selected tab is always completely visible and the position in the list is kept after reading a topic
- The number of unread topics is updated after reading a topic and after returning to the board
- Random modules: the button to load them again stays at the same place on the screen
- Columns on phones and tablets stay open if the language or the style is changed or the page is loaded again
- News and announcements: attachments are enabled or disabled, the maximum number is a separate field
- ACP: export, import, backup and restore can be collapsed. Clearer explanations, headings on phones without capital letters

### Fixed
- Messages of phpBB were partly behind the header on phones
- Calendar: the last day belongs to an event if it is entered without the time
- Long titles of modules in the center are cut off instead of overlapping the columns next to them
- Modules without content have the same look
- ACP: long names of modules in the selection for the export made the overview of the modules wider than the screen
- ACP: name of the button for the placeholder of the username, missing graphic

### Removed
- Repair of the database of 3.3.0-b17

## 3.3.0-b17

### Fixed
- New users could not register on boards with MySQL or MariaDB (since 3.3.0-b10), the error was "Field 'user_b3p_feed_hide' doesn't have a default value". The database of these boards is repaired as soon as the portal is enabled again, all settings are kept

## 3.3.0-b16

### Added
- Search: the module can be limited to forums, for example to search a FAQ only. It has an introduction, links to the forums and its own text in the empty field. It can be added several times and to all columns, the external search engines can be hidden
- Placeholders in the welcome message and custom blocks: `{SEARCH:2}` for a search field, `{FORUM:2}` for a link to a forum and `{TOPICS:2:5}` for the latest topics. The permissions of the user apply. They can be inserted with buttons in the ACP, the preview shows a simplified version
- ACP: modules can be exported to a file with all of their settings and imported again, also on another board. Forums are found by their names. Imported modules are disabled until they have been checked
- ACP: the whole portal can be backed up to a file and restored again. This includes the general settings and all modules with their arrangement and settings. The state before the restoration is saved, so it is possible to undo it

### Changed
- Search: works without JavaScript on the board itself, the external search engines use secure addresses and Wikipedia the language of the user
- The dependencies of the modules search, custom block and welcome message have changed. Extensions that use their classes have to be adapted
- Styles: the form of the search module has the class `portal-search-form` instead of the ID `qsearch_form`, the content of the template `search_side.html` is in `_search.html`

### Removed
- Search: Lycos

### Fixed
- ACP: the first click after writing a custom block or the welcome message was lost because the size of the text box changed

## 3.3.0-b15

### Added
- Recent: the style on desktops can be selected in the ACP, modern (lists of topics, default) or classic (simple lists of the titles)

### Changed
- Redirect of the root directory to the portal: runs before the session is started again, like in version 2.4.0. This needs fewer database queries and there is no session ID in the address. It only runs later if users are allowed to hide the portal, because their setting is needed then
- Migration of 3.3.0: saves the version number of the release instead of the one of the beta. The entries of the betas before 3.3.0-b12 are not removed from the migrations table anymore
- ACP: the explanation of the setting that replaces the navigation mentions that it applies to all pages of the board

### Fixed
- Search: the icon in the text field is in the right position on desktops

## 3.3.0-b14

### Added
- Phones: the portal can replace the header and the navigation of the board with a small header. It has the logo, which is large at the top of the page and small after scrolling, or a link to the page above, and the search. All other links are in the menu "More" of the bar, including the ones other extensions add with the template events of phpBB. The setting is disabled by default and requires the bar at the bottom
- Bar for phones: links to the private messages and, on all pages, to the moderation in the personal menu
- Statistics: the style can be selected in the ACP, modern (tiles, default) or classic (list of all values)

### Changed
- Phones: no empty space at the end of the portal anymore, the button for new topics is hidden there instead
- ACP on phones: the settings need less space, the buttons for yes and no are next to the name of the setting
- Calendar: smaller name of the month
- Recent: more compact on desktops. Titles take a single line, the number of replies is at the end of the row and there are no links to the pages of the topic. Phones and tablets are not changed

### Fixed
- ACP: settings that do not exist in the database yet can be saved

## 3.3.0-b13

### Added
- Portal on all pages: can be limited to phones and tablets (up to 900 pixels). The columns are swiped in everywhere there, the board does not change on desktops
- ACP: the overview of the modules has two views, one for desktops and one for phones and tablets. Both have their own columns, order and visibility. Phones and tablets use the arrangement of desktops until something is moved there, and can return to it later. Modules that are added in the view for phones are hidden on desktops
- ACP: modules can be dragged to another position or column
- New module "Shortcuts": tiles with large icons and counters, e.g. for unread topics, messages, bookmarks and new topics. The tiles can be selected in the ACP
- New module "My topics": topics the user has posted in or subscribed to, the ones with the latest posts first. The links lead to the first unread post
- The icon of the portal in the navigation, the menu and the bar for phones can be selected in the ACP: the new one (default), the previous one or any other Font Awesome icon

### Changed
- ACP: the position on phones is not part of the settings of each module anymore, it is set in the overview of the modules. Settings of earlier betas are kept
- Statistics: new design with tiles, icons, the averages in a small table and the avatar of the newest member. Averages have a decimal place, the number of users per day has been removed
- Carousel: images in portrait mode are shown completely instead of being enlarged to the full width
- Recent and most viewed topics: same look as the lists of topics of phpBB, with the icon of the topic, the title and one line with details. All of them show the author, the date and the forum. Popular topics highlight the number of replies, most viewed topics the number of views. Topics with several pages have links to them
- Recent: the lists are tabs if there is not enough space to show them next to each other, e.g. on phones and tablets. The selected tab is remembered
- Tablets: the side columns are swiped in from the left and right like on phones, they are not shown below the content anymore. This applies to windows with a width of up to 900 pixels, the classic layout is still available in the ACP. The display setting of the modules applies to tablets as well
- ACP: the overview of the modules is optimised for phones. Each module takes a single line with buttons that are large enough for fingers, and the columns can be closed. The general settings and the settings of the modules have the same look, with large fields, buttons for yes and no, and the button to save always at the bottom of the screen. Nothing changes on desktops
- Most viewed topics: the length of the titles is unlimited for new modules, titles that are too long for the line are cut off by the browser

### Fixed
- Carousel: the current image stays in place if the size of the window changes, e.g. after turning a tablet
- Replies from the cards: special characters in the title of the topic are not escaped twice
- Calendar: events that end at midnight do not mark the next day anymore
- Calendar: no additional empty days on the right if the month ends on the last day of a week
- Calendar: the names of the weekdays are bold, and the number of the current day is readable on all colors of the settings
- Collapsed modules are transparent right away, without a hover effect. There is no frame around the button after clicking on it, it is still shown for the keyboard
- Menu and links: icons and texts are on the same line
- Menu and links: addresses that contain a script (e.g. `javascript:`) are rejected in the ACP
- ACP: the arrows of the center and right columns point to the correct side with right-to-left languages
- Lists of users: more space between the users, and the space between avatars and names is the same for all names

## 3.3.0-b12

### Changed
- The migration of 3.3.0 is in the folder `migrations/v33x` now. It removes the entries of all earlier betas from the migrations table, so deleting the data of the extension does not leave anything behind
- Page with new posts: the space of attached images is reserved, the cards do not move anymore while the images are loading
- Language selection: shorter English title, it was too long for the side columns

## 3.3.0-b11

### Added
- The swiped columns open at the position where they have been left, also on the next page. After going back, a column that has been open is opened again. They start at the top again after 30 minutes
- Lists of users show the avatars on all devices, users without an avatar get their initial: top posters, latest members, birthdays, friends and the team. The settings of phpBB for avatars apply, the icon is shown if they are disabled
- Links of the menu, the links module, the user menu and the recent module have matching icons instead of the same arrow for all of them. The icon is selected by the address, each link of the menu and the links module can get its own icon in the ACP
- Clock: choose from nine clocks with a preview in the ACP, digital (flip clock, modern, seven-segment, binary, rings) and analog (modern, with numerals, station clock, dark). The rings in the color of the style are the default. The module can be added several times now
- Calendar: days with events are marked, the name of the month leads back to the current month
- Latest bots: icons of the large companies, e.g. Google, Facebook or Bing, all other bots get their initial
- Language selection: flags in front of the languages. Windows shows the letters of the country in most browsers, because it does not have these emojis
- Random member: reload link, like the other random modules
- The swiped columns show the current position with a slim scrollbar that is always visible

### Changed
- Calendar: new design with round days, the current day is highlighted and events are shown with their date like on a calendar sheet. The event times use the time format of the user
- More suitable default icons for modules: top posters, team, link to us, welcome, recent, news, poll, who is online, friends, random member, custom block and list of forums. Icons that have been changed in the ACP are kept
- Font Awesome icons are used for the titles of the modules if this setting has never been saved before. The images can be enabled again in the general settings of the portal
- The portal has the same icon in the navigation and in the bar for phones, and the calendar has the same arrows as the other modules
- Clock: Flash files are not supported anymore, browsers have not been able to show them since 2021. The new default clock is used instead
- All database changes of 3.3.0 are in a single migration (v330) now, the migrations of the previous beta versions have been removed. Updating from a beta version is still possible

## 3.3.0-b10

### Added
- Images are opened on the full screen on phones and tablets: zoom with two fingers or a double tap, swipe to the next image, swipe down to close. This applies to random images, news, announcements, the cards of new posts and images in topics. Can be disabled in the ACP, extensions with their own viewer take precedence
- New topics can be started from the portal and the page with new posts on phones, including photos. Only the forums in which the user is allowed to post are available. Can be disabled in the ACP
- New topics and replies: "All options" continues in the regular form of phpBB, the text and the photos are kept
- Cards of new posts: watch a topic and share it, the link does not contain the session ID
- Users can hide forums from the page with new posts. They are not included in the number of unread topics of the bar either. Whole categories can be switched as well. The selection is saved in the profile
- Pull down the page with new posts to refresh it. Safari uses its own function for that, unless the board has been added to the home screen

### Changed

- Links of the menus in the swiped columns: bold like on desktops, less space between them, with a mouse only the text is clickable

### Fixed

- Random topic, carousel and cards: posts that only contain code or a quote were shown without text

## 3.3.0-b9

### Changed
- Random images: the original is used instead of the thumbnail (up to 2 MiB), so the images are not blurred anymore. They are never displayed larger than the original, and icons and other small images are only used if there are no other images
- Carousel: small images were enlarged and blurred if the module had been collapsed while loading the page. The size is checked again now if the space changes
- Common look of all modules of the columns on phones and in the swiped columns: one font size, the same distances, lines and headings, values at the end of the line, form elements with the same size
- Random topic: looks like a quoted post on all devices, with the author above the text
- Links in the swiped columns do not stay underlined after they have been touched
- Poll in the columns: the options were missing in narrow columns and on phones (only in the previous beta versions)
- News and announcements: phones use the original for the large images of the cards, too
- The bar at the bottom of the pages is also available with the layout "Classic". It stays disabled after an update if this layout has been selected before
- Page numbers of news and announcements are large enough for fingers on phones and always include the last page
- The page numbers of news and announcements have the same size in the compact and normal style
- The tabs of the swiped columns stay visible while scrolling if a mouse is used
- Recent: only the text of the links is clickable on desktops, not the whole line, and the links have the same size as in 2.4.1 again
- The explanation of the redirect after logging out mentions the required permission for guests
- The explanation of the bar mentions that it does not depend on the portal being shown on all pages

## 3.3.0-b8

The portal has got a completely new layout and new functions for phones and tablets. The desktop version looks like before.

### Added
- Setting for the layout on phones and tablets: "Compact" (default) or "Classic", the latter is the arrangement of the previous versions
- Compact: The side columns are swiped over the page from the left and right, just like in an app. They follow the finger and can be scrolled. Tabs at the edges of the screen open them as well
- The columns are also available on the pages of the board if the portal is shown on all pages. They have been missing on phones so far
- Bar at the bottom of all pages on phones: portal, forums, new posts, messages and personal menu, including the number of unread topics and messages
- New page with new posts as cards: unread topics, own topics, watched topics and all topics. More cards are loaded while scrolling, topics can be marked as read
- Reply to the cards, news and announcements without leaving the page, including photos. Photos are made smaller before the upload, this also removes the place where they have been taken. The form of phpBB is used in the background, therefore all permissions, limits and other extensions still work
- Long topics offer to continue reading where they have been left. The position is only saved in the browser
- The board can be added to the home screen of phones and is opened like an app then, with a custom icon. The official phpBB extension for push notifications does this job if it is enabled
- Setting for each module: automatic, on the portal page, swipe in from the left or right, or not shown on phones
- News and announcements are cards with large images on phones, attachments and random images can be swiped
- The carousel shows its position

### Changed
- The layout uses CSS grid instead of floats, the modules adapt to the width of their column (container queries)
- Tablets show the columns side by side below the center, on the pages of the board they are swiped in
- All columns of the module "Recent" are shown on phones, not only the topics

### Fixed
- Random images do not move the content of the page anymore while they are loaded
- The login form of the user menu is not shown on the login page anymore, there have been two forms next to each other
- After closing the full text of a post, the page returns to its beginning
- Numbers of votes were wrapped on phones if a poll option only got a few votes

### Breaking changes for styles with own templates of the portal
- The body of the portal has got the class `portal-compact` or `portal-classic`
- `portal_body.html` and the event templates use the new files `portal/_module.html` and `portal/_body_attributes.html`
- `#portal-center-wrapper`, `.portal-body-wrapper`, `#portal-page-body` and `.portal-both-columns` do not exist anymore. The width of the columns is defined by the CSS variables `--portal-left`, `--portal-right` and `--portal-gap` of `#portal-body`
- `portal_all.css`, `portal_all_responsive.css`, `portal.js` and `jquery.getscrollbarwidth.js` have been removed, `BLOCK_DISTANCE` and the column width settings in `_block_config.html` as well

## 3.3.0-b7

### Changed
- The language selection is applied immediately, the button is only shown without JavaScript (idea by Kirk)

## 3.3.0-b5

### Changed
- The language selection is available for registered users too, their choice is saved in the profile

## 3.3.0-b4

### Changed
- Carousel and random images need fewer database queries, the attachments of all topics are read at once
- Hiding the navigation bar uses a CSS file instead of inline CSS

### Fixed
- The module "Random member" caused an SQL error on the whole portal page with SQLite

## 3.3.0-b3

### Added
- Module permissions: choose for each module whether only the default group counts, all members of the selected groups see the module or members of the selected groups do not see it. Existing modules keep "only the default group"
- Option to get to the portal instead of the board index after login and logout
- Placeholder `{USERNAME}` in the welcome message and in custom blocks
- New module: most viewed topics
- Top posters of the last days, e.g. of a week or a month
- The modules "Recent" and "Top posters" can be added multiple times with different settings

## 3.3.0-b2

### Added
- Users are able to select which columns they see on the pages of the board
- Default Font Awesome icons for new modules and after resetting a module

### Changed
- Smooth animation while collapsing modules, collapsed modules are translucent
- Slides without image show their title in the center of the carousel
- Small images are not enlarged in the carousel, broken images are hidden

### Fixed
- Missing space between the modules of the side columns on small screens (since 3.3.0-b1)
- Collapse button was not visible in styles with a bright title bar (since 3.3.0-b1)
- Second session for visitors without cookies when redirecting the root directory to the portal (since 2.4.1)

## 3.3.0-b1

### Added
- Both side columns on all pages
- Collapsible modules
- Hide the title bar of modules
- Hide the navigation bar on the portal page
- Time and last visit on the portal page
- News: thumbnails, filter by author and topic icon, limit for attachments
- Announcements: only global announcements, thumbnails, limit for attachments
- Recent: filter by topic icon
- Team: select the groups
- Calendar: events of the selected month
- New modules: carousel, random images, random topic, language selection
- Paging, calendar, "read all", polls and random modules work without loading the page again
- Events for other extensions: `board3.portal.modules_load`, `board3.portal.assign_module_vars`, `board3.portal.assign_template_vars`, `board3.portal.fetch_posts_row`, template events `board3_portal_body_before` and `board3_portal_body_after`

### Fixed
- Order of the birthdays, age of users with a birthday in the next year
- Links of the calendar, news and polls for visitors without cookies
- "Read all" if the number of news is unlimited
- Settings of the modules were not removed when deleting the data of the extension
