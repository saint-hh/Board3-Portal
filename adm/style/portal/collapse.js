(function($) { // Avoid conflicts with other libraries

"use strict";

var CLOSED_KEY = 'board3_portal_acp_closed';

/**
 * Get the names of the sections that are closed on phones.
 */
function getClosed() {
	try {
		return JSON.parse(window.localStorage.getItem(CLOSED_KEY)) || [];
	} catch (e) {
		return [];
	}
}

/**
 * Open and close a section on phones with its title.
 *
 * @param {jQuery} $section Element with the title and the content
 * @param {jQuery} $title Element with the title
 * @param {string} name Name to remember the state
 */
function addToggle($section, $title, name) {
	var $button = $('<button>', {type: 'button', class: 'portal-column-toggle'}),
		closed = getClosed().indexOf(name) !== -1;

	function update() {
		$section.toggleClass('portal-closed', closed);
		$button.attr('aria-expanded', String(!closed));
	}

	$button.append(
		$('<span>').text($title.text()),
		$('<span>', {class: 'portal-column-count'}),
		$('<i>', {class: 'icon fa-chevron-down fa-fw', 'aria-hidden': 'true'})
	);

	$button.on('click', function() {
		var list = getClosed().filter(function(item) {
			return item !== name;
		});

		closed = !closed;
		update();
		if (closed) {
			list.push(name);
		}
		try {
			window.localStorage.setItem(CLOSED_KEY, JSON.stringify(list));
		} catch (e) {
			// All sections are open on the next page again
		}
	});

	// The browser is not able to show its message for fields that are not visible
	if ($section[0].addEventListener) {
		$section[0].addEventListener('invalid', function() {
			closed = false;
			update();
		}, true);
	}

	$title.wrapInner('<span class="portal-column-title"></span>').append($button);
	update();
}

// Overview of the modules
$('.portal-modules-column').each(function() {
	addToggle($(this), $(this).find('th').first(), $(this).attr('data-column'));
});

// Settings
$('.portal-settings > fieldset').each(function() {
	var $legend = $(this).children('legend').first();

	if ($legend.length) {
		addToggle($(this), $legend, 'settings:' + $legend.text().trim());
	}
});

})(jQuery);
