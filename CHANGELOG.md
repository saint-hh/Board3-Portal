# Changelog

All new settings are disabled after an update, the portal keeps its behaviour.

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
