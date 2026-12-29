/**
*
* @package Board3 Portal v3.3 - javascript code of the functions for phones
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

(function() {

"use strict";

var root = document.getElementById('portal-mobile'),
	feed = document.querySelector('[data-portal-feed]'),
	bar = root && root.querySelector('.portal-bar'),
	header = document.getElementById('portal-header'),
	PHONE = '(max-width: 700px)',
	HISTORY_KEY = 'board3_portal_history',
	FEED_KEY = 'board3_portal_feed_' + (root ? root.getAttribute('data-user') : ''),
	FEED_POSITION_KEY = 'board3_portal_feed_position',
	// Topics that are loaded again after going back to the list
	MAX_FEED_PAGES = 6,
	SWIPE_DISTANCE = 80,
	// Unread topics are only counted again after this time (milliseconds)
	COUNT_TIME = 60000,
	// Switching between apps should not cause too many requests
	RETURN_TIME = 10000,
	PULL_DISTANCE = 70,
	// Uploads of photos need more time on slow connections
	REQUEST_TIME = 90000,
	// Photos of phones are far too large for a board
	PHOTO_SIZE = 2048,
	PHOTO_QUALITY = 0.85,
	// phpBB does not accept forms that have been sent within the same second
	FORM_TIME = 1200,
	MAX_POSITIONS = 100,
	installPrompt = null;

if (!root) {
	return;
}

function each(parent, selector, callback) {
	Array.prototype.forEach.call(parent.querySelectorAll(selector), callback);
}

function lang(key) {
	return root.getAttribute('data-lang-' + key) || '';
}

function isPhone() {
	return !!window.matchMedia && window.matchMedia(PHONE).matches;
}

/**
 * Phones, and tablets unless they have been left out in the ACP
 */
function isMobile() {
	return document.documentElement.classList.contains('portal-app');
}

/**
 * Has the page been loaded again after going back?
 */
function isReturning() {
	var entry = window.performance && window.performance.getEntriesByType && window.performance.getEntriesByType('navigation')[0];

	return !!entry && entry.type === 'back_forward';
}

function hasReducedMotion() {
	return !!window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function isIos() {
	return /iPhone|iPad|iPod/.test(window.navigator.userAgent) || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
}

function isApp() {
	return window.navigator.standalone === true || (!!window.matchMedia && window.matchMedia('(display-mode: standalone)').matches);
}

function wait(time) {
	return new Promise(function(resolve) {
		window.setTimeout(resolve, time);
	});
}

function create(tag, className, html) {
	var element = document.createElement(tag);
	element.className = className || '';
	if (tag === 'button') {
		element.type = 'button';
	}
	if (html) {
		element.innerHTML = html;
	}
	return element;
}

/**
 * Storage might be blocked by the browser
 */
function read(storage, key) {
	try {
		return JSON.parse(window[storage].getItem(key));
	} catch (e) {
		return null;
	}
}

function write(storage, key, value) {
	try {
		if (value === null) {
			window[storage].removeItem(key);
		} else {
			window[storage].setItem(key, JSON.stringify(value));
		}
	} catch (e) {}
}

/**
 * Use the colors of the style
 */
function setColors() {
	var visible = function(color) {
			return color && !/^(transparent|rgba\(.*, 0\))$/.test(color);
		},
		icon = document.querySelector('.navbar a .icon') || document.querySelector('.navbar a'),
		link = document.querySelector('.navbar a'),
		page = '',
		accent;

	[document.getElementById('wrap'), document.body].some(function(element) {
		page = element ? window.getComputedStyle(element).backgroundColor : '';
		return visible(page);
	});
	accent = icon ? window.getComputedStyle(icon).color : '';
	// Gray icons are not suitable for highlighting
	if (/^rgb/.test(accent)) {
		var rgb = accent.match(/[\d.]+/g).map(Number);
		if (Math.max(rgb[0], rgb[1], rgb[2]) - Math.min(rgb[0], rgb[1], rgb[2]) < 25 && link) {
			accent = window.getComputedStyle(link).color;
		}
	}
	[root, feed].forEach(function(element) {
		if (element && visible(page)) {
			element.style.setProperty('--portal-page', page);
		}
		if (element && visible(accent)) {
			element.style.setProperty('--portal-accent', accent);
		}
	});
}

/**
 * Short message at the bottom of the screen
 */
function showToast(text, link, label, time) {
	each(document, '.portal-toast:not(.portal-resume)', function(old) {
		old.remove();
	});

	var toast = create('div', 'portal-toast'),
		span = create('span');
	span.textContent = text;
	toast.setAttribute('role', 'status');
	toast.appendChild(span);
	if (link) {
		var a = create('a');
		a.href = link;
		a.textContent = label;
		toast.appendChild(a);
	}
	root.appendChild(toast);
	window.setTimeout(function() {
		toast.remove();
	}, time || 6000);
}

/* ---------- sheets ---------- */

/**
 * Sheet at the bottom of the screen, it is closed by swiping it down, tapping next to it or going back
 */
function initSheet(dialog, onClose) {
	var closing = false,
		drag = null;

	function animate(from, to, time, callback) {
		if (!dialog.animate || hasReducedMotion()) {
			if (callback) {
				callback();
			}
			return;
		}
		var animation = dialog.animate([{transform: from}, {transform: to}], {duration: time, easing: 'cubic-bezier(0.2, 0.8, 0.3, 1)'});
		if (callback) {
			animation.onfinish = callback;
		}
	}

	dialog.portalOpen = function() {
		if (dialog.open) {
			return;
		}
		dialog.showModal();
		document.documentElement.style.overflow = 'hidden';
		animate('translateY(100%)', 'none', 280);
	};

	dialog.portalClose = function() {
		if (closing || !dialog.open) {
			return;
		}
		closing = true;
		animate(dialog.style.transform || 'none', 'translateY(100%)', 180, function() {
			dialog.close();
		});
	};

	dialog.addEventListener('close', function() {
		closing = false;
		dialog.style.transform = '';
		// Another sheet might still be open below this one
		document.documentElement.style.overflow = document.querySelector('dialog.portal-sheet[open]') ? 'hidden' : '';
		if (onClose) {
			onClose();
		}
	});
	dialog.addEventListener('cancel', function(event) {
		event.preventDefault();
		dialog.portalClose();
	});
	dialog.addEventListener('click', function(event) {
		// Click on the backdrop. Clicks caused by the keyboard do not have a position.
		if (event.target === dialog && event.clientY && event.clientY < dialog.getBoundingClientRect().top) {
			dialog.portalClose();
		}
	});

	dialog.addEventListener('touchstart', function(event) {
		var content = dialog.querySelector('.portal-sheet-content');
		drag = event.touches.length > 1 || event.target.closest('textarea, .portal-reply-photos') || content.scrollTop > 0 ? null : {
			x: event.touches[0].clientX,
			y: event.touches[0].clientY,
			distance: 0,
			active: false
		};
	}, {passive: true});
	dialog.addEventListener('touchmove', function(event) {
		if (!drag) {
			return;
		}
		var x = event.touches[0].clientX - drag.x,
			y = event.touches[0].clientY - drag.y;
		if (!drag.active) {
			if (Math.abs(x) < 8 && Math.abs(y) < 8) {
				return;
			}
			if (y <= 0 || Math.abs(x) > y) {
				drag = null;
				return;
			}
			drag.active = true;
		}
		if (event.cancelable) {
			event.preventDefault();
		}
		drag.distance = Math.max(0, y);
		dialog.style.transform = 'translateY(' + drag.distance + 'px)';
	}, {passive: false});
	['touchend', 'touchcancel'].forEach(function(name) {
		dialog.addEventListener(name, function() {
			if (drag && drag.active) {
				if (drag.distance > SWIPE_DISTANCE && name === 'touchend') {
					dialog.portalClose();
				} else {
					animate(dialog.style.transform, 'none', 150);
					dialog.style.transform = '';
				}
			}
			drag = null;
		});
	});
}

/**
 * Sheets that are part of the page and the buttons that open them
 */
function initSheets() {
	if (!document.createElement('dialog').showModal) {
		return;
	}
	each(document, 'dialog.portal-sheet', function(dialog) {
		initSheet(dialog);
	});
	each(document, '[data-portal-sheet]', function(button) {
		var dialog = document.getElementById(button.getAttribute('data-portal-sheet'));
		button.hidden = false;
		if (!dialog) {
			return;
		}
		button.addEventListener('click', function(event) {
			event.preventDefault();
			if (dialog.querySelector('[data-portal-more]')) {
				initMoreLinks(dialog);
			}
			dialog.portalOpen();
			// The keyboard of iOS is only shown if the field is focused by the tap itself
			var field = dialog.querySelector('input[type="search"]');
			if (field) {
				field.focus();
			}
		});
	});
}

/**
 * Links of the navigation of the board and of other extensions. Their HTML is made for the menus of phpBB.
 */
function initMoreLinks(dialog) {
	var list = dialog.querySelector('[data-portal-more]'),
		template = dialog.querySelector('template'),
		links = template && template.content;

	if (!template) {
		return;
	}
	template.remove();

	// Menus within the links are shown as part of the list
	each(links, '.dropdown-container', function(item) {
		var trigger = item.querySelector('.dropdown-trigger');
		each(item, '.dropdown-contents > li', function(child) {
			item.parentNode.insertBefore(child, item);
		});
		each(item, '.dropdown', function(menu) {
			menu.remove();
		});
		if (trigger && trigger.getAttribute('href') === '#') {
			trigger.remove();
		}
	});
	each(links, 'script, .separator, .badge.hidden', function(element) {
		element.remove();
	});
	each(links, 'a[href="#"], a:not([href]), a[href^="javascript:"], button', function(link) {
		// These links only work with the script of the extension, which knows the original
		var original = link.id && document.getElementById(link.id);
		if (!original) {
			link.remove();
			return;
		}
		link.addEventListener('click', function(event) {
			event.preventDefault();
			each(document, 'dialog.portal-sheet[open]', function(sheet) {
				sheet.close();
			});
			original.click();
		});
	});
	each(links, '[id]', function(element) {
		element.removeAttribute('id');
	});
	each(links, 'li', function(item) {
		if (!item.textContent.trim()) {
			item.remove();
			return;
		}
		item.removeAttribute('style');
		item.className = '';
	});
	list.appendChild(links);
}

/* ---------- bar ---------- */

function setCount(count) {
	each(document, '.portal-bar [data-portal-bar="feed"] .portal-count, [data-portal-unread]', function(badge) {
		badge.hidden = !count;
		badge.textContent = count > 99 ? '99+' : count;
	});
}

/**
 * Number of unread topics. It is loaded after the page, therefore the page itself is not slowed down.
 */
function loadCount(force) {
	var url = root.getAttribute('data-count-url'),
		key = 'board3_portal_count_' + root.getAttribute('data-user'),
		cache = read('sessionStorage', key),
		// The tile shows it on all devices, but desktops might not have it
		tile = document.querySelector('.portal-quick [data-portal-unread]'),
		isTileUsed = tile && (tile.closest('.portal-quick').offsetParent || window.matchMedia('(max-width: 900px)').matches);

	if (!url || (!isTileUsed && !feed && (!bar || !isMobile()))) {
		return;
	}
	if (cache) {
		setCount(cache.count);
		if (Date.now() - cache.time < (force === undefined ? COUNT_TIME : force)) {
			return;
		}
	}
	window.fetch(url, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}}).then(function(response) {
		return response.json();
	}).then(function(data) {
		setCount(data.count);
		write('sessionStorage', key, {count: data.count, time: Date.now()});
	}).catch(function() {});
}

/**
 * Is a text field focused? The keyboard needs the space of the bar then.
 */
function isTextField(element) {
	return !!element && element.matches && element.matches('textarea, input:not([type=checkbox]):not([type=radio]):not([type=submit]):not([type=button]):not([type=file])');
}

function initBar() {
	var lastScroll = window.pageYOffset,
		path = window.location.pathname.replace(/\/$/, '');

	each(bar, 'a[data-portal-bar]', function(link) {
		var name = link.getAttribute('data-portal-bar'),
			linkPath = link.pathname.replace(/\/$/, ''),
			// Forums and topics belong to the forums
			active = link.classList.contains('portal-active') || linkPath === path || (name === 'index' && /\/posting\.\w+$/.test(path));

		if (name === 'back') {
			link.addEventListener('click', goBack);
			return;
		}
		if (name === 'feed') {
			initFeedLink(link);
		}
		if (name === 'login') {
			active = /\/ucp\.\w+$/.test(path);
		}
		if (active) {
			link.classList.add('portal-active');
			link.setAttribute('aria-current', 'page');
		}
		link.addEventListener('click', function(event) {
			// The icon of the current page goes back to the top first
			if (linkPath === path && window.pageYOffset > 200 && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
				event.preventDefault();
				window.scrollTo({top: 0, behavior: hasReducedMotion() ? 'auto' : 'smooth'});
			}
		});
	});

	window.addEventListener('scroll', function() {
		var scroll = Math.max(0, window.pageYOffset),
			atEnd = scroll + window.innerHeight >= document.documentElement.scrollHeight - 40;
		if (header) {
			header.classList.toggle('portal-header-small', scroll > 40);
		}
		if (Math.abs(scroll - lastScroll) > 10 || atEnd) {
			bar.classList.toggle('portal-away', scroll > lastScroll && scroll > 100 && !atEnd);
			if (header) {
				header.classList.toggle('portal-away', scroll > lastScroll && scroll > 100 && !atEnd);
			}
			lastScroll = scroll;
		}
	}, {passive: true});
	document.addEventListener('focusin', function(event) {
		if (isTextField(event.target)) {
			bar.classList.add('portal-away');
		}
	});
	document.addEventListener('focusout', function(event) {
		if (isTextField(event.target)) {
			bar.classList.remove('portal-away');
		}
	});

}

/**
 * Keep the number of unread topics up to date without asking the server all the time
 */
function initCount() {
	// The topic of this page has just been read
	loadCount(root.hasAttribute('data-topic') ? 0 : undefined);
	// Pages that are restored by the browser after going back show old numbers
	window.addEventListener('pageshow', function(event) {
		if (event.persisted) {
			loadCount(0);
		}
	});
	document.addEventListener('visibilitychange', function() {
		if (document.visibilityState === 'visible') {
			loadCount(RETURN_TIME);
		}
	});
}

/* ---------- back button ---------- */

/**
 * Name of a page, the pages of a topic or forum have the same one
 */
function getPageName() {
	var path = window.location.pathname,
		params = new URLSearchParams(window.location.search);

	if (root.hasAttribute('data-topic')) {
		return 't' + root.getAttribute('data-topic');
	}
	if (root.hasAttribute('data-forum')) {
		return 'f' + root.getAttribute('data-forum');
	}
	// Nobody wants to get back to a form that has been sent
	if (/\/posting\.\w+$/.test(path) || (/\/ucp\.\w+$/.test(path) && /^(login|logout|register|confirm)$/.test(params.get('mode')))) {
		return '';
	}
	params.delete('sid');
	return path + '?' + params.toString();
}

/**
 * Remember the pages of this tab, the browser does not tell which ones are in its history.
 * The number of the current page is part of the state of its entry.
 */
function trackHistory() {
	var state = window.history.state,
		data = read('sessionStorage', HISTORY_KEY) || {index: -1, pages: []},
		name = getPageName(),
		index;

	if (state && typeof state.portalIndex === 'number' && state.portalIndex <= data.pages.length) {
		index = state.portalIndex;
	} else {
		// The browser replaces the entry if the same address is opened again
		index = data.length === window.history.length && data.url === window.location.href ? Math.max(0, data.index) : data.index + 1;
		data.pages.length = Math.max(0, index);
		try {
			state = Object.assign({}, state, {portalIndex: index});
			window.history.replaceState(state, '');
		} catch (e) {
			return;
		}
	}
	data.pages[index] = name;
	data.index = index;
	data.length = window.history.length;
	data.url = window.location.href;
	write('sessionStorage', HISTORY_KEY, data);
}

function initHistory() {
	// The forum might have been opened in a new tab, which gets a copy of the storage
	if (window.history.length < 2) {
		write('sessionStorage', HISTORY_KEY, null);
	}
	trackHistory();
	window.addEventListener('pageshow', function(event) {
		if (event.persisted) {
			trackHistory();
		}
	});
	// Links to a post on the same page
	window.addEventListener('hashchange', trackHistory);
}

/**
 * Go back to the page the visitor came from, the browser restores its position.
 * The link leads to the page above and is used if there is no other page.
 */
function goBack(event) {
	var data = read('sessionStorage', HISTORY_KEY),
		current = getPageName(),
		index;

	if (!data || event.ctrlKey || event.metaKey || event.shiftKey) {
		return;
	}
	for (index = data.index - 1; index >= 0; index--) {
		if (data.pages[index] && data.pages[index] !== current) {
			event.preventDefault();
			window.history.go(index - data.index);
			return;
		}
	}
}

/* ---------- pages of the board ---------- */

/**
 * Titles of unread topics lead to the first new post
 */
function initUnread() {
	if (!root.hasAttribute('data-unread') || !isMobile()) {
		return;
	}
	each(document, '.topiclist.topics li.row a.unread', function(link) {
		var title = link.closest('li.row').querySelector('a.topictitle');
		if (title && !link.closest('.portal-module')) {
			title.href = link.href;
		}
	});
}

/**
 * Dates in lists are as short as possible on phones
 */
function shortenDates(parent) {
	var language = document.documentElement.lang || undefined,
		now = new Date();

	if (!isPhone() || !window.Intl || !window.Intl.RelativeTimeFormat) {
		return;
	}
	each(parent, '.topiclist li.row time[datetime]', function(element) {
		var date = new Date(element.getAttribute('datetime')),
			days = Math.round((new Date(now.getFullYear(), now.getMonth(), now.getDate()) - new Date(date.getFullYear(), date.getMonth(), date.getDate())) / 86400000),
			options = {day: 'numeric', month: 'short'};

		// phpBB shows the minutes within the first hour
		if (element.title || isNaN(date) || now - date < 3600000) {
			return;
		}
		element.title = element.textContent.trim();
		try {
			if (days === 0) {
				element.textContent = date.toLocaleTimeString(language, {hour: 'numeric', minute: '2-digit'});
			} else if (days === 1) {
				element.textContent = new Intl.RelativeTimeFormat(language, {numeric: 'auto'}).format(-1, 'day');
			} else {
				if (date.getFullYear() !== now.getFullYear()) {
					options = {day: 'numeric', month: 'numeric', year: '2-digit'};
				}
				element.textContent = date.toLocaleDateString(language, options);
			}
		} catch (e) {
			// Languages of phpBB do not always have a valid code
		}
	});
}

/**
 * The rules of a forum are a single line until they are needed
 */
function initRules() {
	if (!header || !isMobile() || !document.documentElement.classList.contains('portal-nav')) {
		return;
	}
	each(document, '#page-body > .rules:not(.rules-link) > .inner', function(rules) {
		var title = rules.querySelector('strong'),
			button = create('button', 'portal-rules-button', '<span></span><i class="icon fa-angle-down fa-fw" aria-hidden="true"></i>'),
			content = create('div');

		if (!title || title.parentNode !== rules) {
			return;
		}
		button.firstChild.textContent = title.textContent;
		if (title.nextElementSibling && title.nextElementSibling.tagName === 'BR') {
			title.nextElementSibling.remove();
		}
		title.remove();
		while (rules.firstChild) {
			content.appendChild(rules.firstChild);
		}
		content.hidden = true;
		button.setAttribute('aria-expanded', 'false');
		button.addEventListener('click', function() {
			content.hidden = !content.hidden;
			button.setAttribute('aria-expanded', String(!content.hidden));
		});
		rules.appendChild(button);
		rules.appendChild(content);
	});
}

/**
 * The button for new topics must not cover the end of the page
 */
function initNewTopic() {
	var button = root.querySelector('.portal-new-topic');

	function update() {
		var scroll = Math.max(0, window.pageYOffset);
		button.classList.toggle('portal-end', scroll > 0 && scroll + window.innerHeight >= document.documentElement.scrollHeight - 100);
	}

	if (button) {
		window.addEventListener('scroll', update, {passive: true});
		window.addEventListener('resize', update);
		update();
	}
}

/* ---------- app ---------- */

function initApp() {
	var button = root.querySelector('[data-portal-install]');

	window.addEventListener('beforeinstallprompt', function(event) {
		installPrompt = event;
	});

	if (isApp()) {
		// The space around the home indicator is only known to pages that use the whole screen
		var viewport = document.querySelector('meta[name="viewport"]');
		if (viewport && viewport.content.indexOf('viewport-fit') === -1) {
			viewport.content += ', viewport-fit=cover';
		}
		return;
	}
	if (!button) {
		return;
	}

	button.parentNode.hidden = false;
	button.addEventListener('click', function() {
		button.closest('dialog').portalClose();
		if (installPrompt) {
			installPrompt.prompt();
			installPrompt = null;
			return;
		}
		// Browsers without a dialog of their own
		showToast(lang(isIos() ? 'ios' : 'other'), '', '', 10000);
	});
}

/* ---------- cards ---------- */

function initImages(parent) {
	each(parent, '.portal-card-image img', function(image) {
		var width = parseInt(image.getAttribute('width'), 10);

		function check() {
			if (!image.complete || !image.currentSrc) {
				return;
			}
			if (image.naturalWidth < 60) {
				// Broken image or a smiley
				image.parentNode.hidden = true;
			} else if (image.naturalWidth < image.parentNode.clientWidth * 0.7) {
				image.classList.add('portal-small');
			}
		}
		image.addEventListener('load', check);
		image.addEventListener('error', function() {
			image.parentNode.hidden = true;
		});
		if (width < image.parentNode.clientWidth * 0.7) {
			// Reserve the space until the image has been loaded
			image.classList.add('portal-small');
			image.style.width = width + 'px';
		}
		check();
	});
}

/**
 * Load the next cards as soon as the end of the list is near
 */
function initMore() {
	var more = feed.querySelector('.portal-feed-more');

	if (!more || !window.fetch) {
		return;
	}

	function load() {
		if (more.classList.contains('portal-loading')) {
			return Promise.resolve();
		}
		more.classList.add('portal-loading');
		return window.fetch(more.querySelector('a').href, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}}).then(function(response) {
			if (!response.ok) {
				throw new Error(response.status);
			}
			return response.text();
		}).then(function(html) {
			var list = feed.querySelector('.portal-feed-list'),
				content = new DOMParser().parseFromString(html, 'text/html').body;

			more.remove();
			Array.prototype.slice.call(content.children).forEach(function(element) {
				// The order might have changed because of new posts
				var id = element.getAttribute('data-topic-id');
				if (!id || !list.querySelector('[data-topic-id="' + id + '"]')) {
					list.appendChild(document.importNode(element, true));
				}
			});
			initImages(list);
			initMore();
		}).catch(function() {
			// The link still works
			more.classList.remove('portal-loading');
			if (observer) {
				observer.disconnect();
			}
		});
	}
	more.portalLoad = load;

	var observer = window.IntersectionObserver ? new window.IntersectionObserver(function(entries) {
		if (entries.some(function(entry) {
			return entry.isIntersecting;
		})) {
			observer.disconnect();
			load();
		}
	}, {rootMargin: '600px'}) : null;

	if (observer) {
		observer.observe(more);
	}
	more.addEventListener('click', function(event) {
		event.preventDefault();
		load();
	});
}

/**
 * Load the cards again without reloading the page
 */
function refreshFeed() {
	return window.fetch(window.location.href, {credentials: 'same-origin'}).then(function(response) {
		if (!response.ok) {
			throw new Error(response.status);
		}
		return response.text();
	}).then(function(html) {
		var content = feed.querySelector('.portal-feed-content'),
			newContent = new DOMParser().parseFromString(html, 'text/html').querySelector('.portal-feed-content');

		if (!newContent) {
			throw new Error('No cards');
		}
		content.replaceWith(document.importNode(newContent, true));
		initImages(feed);
		initMore();
		loadCount(0);
	});
}

/**
 * Pull down the list to load it again. Safari has got the same function,
 * but it is missing if the board has been added to the home screen.
 */
function initPull() {
	var pull = null,
		loading = false,
		indicator;

	if (!window.fetch || !('ontouchstart' in window) || (isIos() && !isApp())) {
		return;
	}
	// Do not reload the whole page
	document.documentElement.style.overscrollBehaviorY = 'contain';
	indicator = create('div', 'portal-pull', '<i class="icon fa-refresh fa-fw" aria-hidden="true"></i>');
	feed.insertBefore(indicator, feed.firstChild);

	function setDistance(distance) {
		indicator.style.height = distance + 'px';
		indicator.firstChild.style.transform = 'rotate(' + Math.round(distance * 4) + 'deg)';
		indicator.classList.toggle('portal-active', distance >= PULL_DISTANCE);
	}

	document.addEventListener('touchstart', function(event) {
		pull = event.touches.length > 1 || loading || window.pageYOffset > 0 || document.querySelector('dialog[open]') ? null : {
			x: event.touches[0].clientX,
			y: event.touches[0].clientY,
			distance: 0,
			active: false
		};
	}, {passive: true});
	document.addEventListener('touchmove', function(event) {
		if (!pull) {
			return;
		}
		var x = event.touches[0].clientX - pull.x,
			y = event.touches[0].clientY - pull.y;
		if (!pull.active) {
			if (Math.abs(x) < 8 && Math.abs(y) < 8) {
				return;
			}
			if (y <= 0 || Math.abs(x) > y || window.pageYOffset > 0) {
				pull = null;
				return;
			}
			pull.active = true;
			indicator.classList.add('portal-moving');
		}
		if (event.cancelable) {
			event.preventDefault();
		}
		pull.distance = Math.min(PULL_DISTANCE * 1.4, Math.max(0, y) * 0.5);
		setDistance(pull.distance);
	}, {passive: false});
	['touchend', 'touchcancel'].forEach(function(name) {
		document.addEventListener(name, function() {
			if (!pull || !pull.active) {
				pull = null;
				return;
			}
			var refresh = pull.distance >= PULL_DISTANCE && name === 'touchend';

			pull = null;
			indicator.classList.remove('portal-moving');
			setDistance(refresh ? 50 : 0);
			if (refresh) {
				loading = true;
				indicator.classList.add('portal-loading');
				refreshFeed().catch(function() {
					showToast(lang('error'));
				}).then(function() {
					loading = false;
					indicator.classList.remove('portal-loading');
					setDistance(0);
				});
			}
		});
	});
}

/**
 * Choose the forums whose topics are shown
 */
function initFilter() {
	var form = feed.querySelector('[data-portal-filter]');

	if (!form || !window.fetch) {
		return;
	}
	/**
	 * Get the switches of the forums that belong to a category
	 */
	function getForums(group) {
		var item = group.closest('li'),
			level = Number(item.getAttribute('data-level')),
			forums = [];

		while ((item = item.nextElementSibling) && Number(item.getAttribute('data-level')) > level) {
			forums = forums.concat(Array.prototype.slice.call(item.querySelectorAll('[name]')));
		}
		return forums;
	}

	function updateGroups() {
		each(form, '[data-portal-group]', function(group) {
			var forums = getForums(group),
				shown = forums.filter(function(forum) {
					return forum.checked;
				}).length;
			group.checked = shown > 0;
			group.classList.toggle('portal-partly', shown > 0 && shown < forums.length);
		});
	}

	form.addEventListener('change', function(event) {
		if (event.target.hasAttribute('data-portal-group')) {
			getForums(event.target).forEach(function(forum) {
				forum.checked = event.target.checked;
			});
		}
		updateGroups();
	});
	updateGroups();
	form.addEventListener('submit', function(event) {
		var button = form.querySelector('.portal-button');

		event.preventDefault();
		button.disabled = true;
		window.fetch(form.getAttribute('data-portal-filter'), {
			method: 'POST',
			body: new FormData(form),
			credentials: 'same-origin',
			headers: {'X-Requested-With': 'XMLHttpRequest'}
		}).then(function(response) {
			return response.json();
		}).then(function(data) {
			if (!data.success) {
				throw new Error('Not saved');
			}
			write('sessionStorage', 'board3_portal_count_' + root.getAttribute('data-user'), null);
			window.location.reload();
		}).catch(function() {
			button.disabled = false;
			form.closest('dialog').portalClose();
			showToast(lang('error'));
		});
	});
}

/**
 * Get notified about replies or not
 */
function toggleWatch(button) {
	var watch = button.getAttribute('aria-pressed') !== 'true',
		url = button.getAttribute('data-portal-watch');

	function update(watched) {
		button.setAttribute('aria-pressed', watched ? 'true' : 'false');
		button.firstElementChild.className = 'icon fa-fw ' + (watched ? 'fa-bell' : 'fa-bell-o');
	}

	button.disabled = true;
	update(watch);
	window.fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'watch=' + (watch ? 1 : 0), {
		method: 'POST',
		credentials: 'same-origin',
		headers: {'X-Requested-With': 'XMLHttpRequest'}
	}).then(function(response) {
		return response.json();
	}).then(function(data) {
		if (!data.success) {
			throw new Error('Not changed');
		}
		showToast(lang(data.watched ? 'watched' : 'unwatched'), '', '', 3000);
	}).catch(function() {
		update(!watch);
		showToast(lang('error'));
	}).then(function() {
		button.disabled = false;
	});
}

/**
 * Use the dialog of the phone, other browsers copy the link
 */
function share(url, title) {
	if (window.navigator.share) {
		window.navigator.share({title: title, url: url}).catch(function() {});
		return;
	}
	if (window.navigator.clipboard) {
		window.navigator.clipboard.writeText(url).then(function() {
			showToast(lang('copied'), '', '', 3000);
		}).catch(function() {
			showToast(url, '', '', 10000);
		});
		return;
	}
	showToast(url, '', '', 10000);
}

function markRead(card, button) {
	card.classList.remove('portal-card-unread');
	button.disabled = true;
	window.fetch(button.getAttribute('data-portal-read'), {method: 'POST', credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}}).then(function(response) {
		return response.json();
	}).then(function(data) {
		if (!data.success) {
			throw new Error('Not marked');
		}
		button.remove();
		loadCount(0);
		// Only the unread topics are shown there
		if (feed.querySelector('.portal-feed-mark')) {
			card.classList.add('portal-gone');
			wait(200).then(function() {
				card.remove();
				if (!feed.querySelector('.portal-card, .portal-feed-more')) {
					window.location.reload();
				}
			});
		}
	}).catch(function() {
		card.classList.add('portal-card-unread');
		button.disabled = false;
	});
}

function initFeed() {
	initImages(feed);
	initMore();
	feed.addEventListener('click', function(event) {
		var button = event.target.closest('[data-portal-read]');
		if (button) {
			markRead(button.closest('.portal-card'), button);
		}
		button = event.target.closest('[data-portal-watch]');
		if (button) {
			toggleWatch(button);
		}
		button = event.target.closest('[data-portal-share]');
		if (button) {
			share(button.getAttribute('data-portal-share'), button.getAttribute('data-title'));
		}
	});
	initFilter();
	initPull();

	initFeedTabs();
	initFeedPosition();
}

/**
 * The last tab is opened again by the bar
 */
function initFeedLink(link) {
	var tab = read('localStorage', FEED_KEY);

	if (!feed && typeof tab === 'string' && /^\w+$/.test(tab)) {
		link.href = link.href.replace(/\/(?=\?|$)|(?=\?|$)/, '/' + tab);
	}
}

function initFeedTabs() {
	var active = feed.querySelector('.portal-feed-tabs .portal-active');

	function show() {
		var tabs = active.parentNode,
			box = active.getBoundingClientRect(),
			outer = tabs.getBoundingClientRect();
		tabs.scrollLeft += box.left + box.width / 2 - outer.left - outer.width / 2;
	}

	if (!active) {
		return;
	}
	write('localStorage', FEED_KEY, active.getAttribute('data-portal-tab'));
	show();
	// The font of the style and the number of unread topics change the width
	window.addEventListener('load', show);
	if (window.ResizeObserver) {
		new ResizeObserver(show).observe(active);
	}
}

/**
 * Coming back from a topic leads to the same position, even if more topics had been loaded
 */
function initFeedPosition() {
	var saved = read('sessionStorage', FEED_POSITION_KEY),
		pages = 0;

	function getCount() {
		return feed.querySelectorAll('.portal-card').length;
	}

	function restore() {
		var more = feed.querySelector('.portal-feed-more');

		if (getCount() < saved.count && more && more.portalLoad && pages++ < MAX_FEED_PAGES) {
			more.portalLoad().then(restore);
			return;
		}
		window.scrollTo(0, saved.top);
	}

	window.addEventListener('pagehide', function() {
		write('sessionStorage', FEED_POSITION_KEY, {url: window.location.href, count: getCount(), top: window.pageYOffset});
	});
	if (saved && saved.url === window.location.href && isReturning() && getCount() < saved.count) {
		restore();
	}
}

/* ---------- replies and new topics ---------- */

/**
 * Like fetch, but the user is able to try it again if the server does not answer
 */
function fetchWithTimeout(url, options) {
	var controller = window.AbortController ? new AbortController() : null,
		timer;

	if (controller) {
		options.signal = controller.signal;
		timer = window.setTimeout(function() {
			controller.abort();
		}, REQUEST_TIME);
	}
	return window.fetch(url, options).then(function(response) {
		return response.text().then(function(html) {
			window.clearTimeout(timer);
			return {ok: response.ok, status: response.status, url: response.url, html: html};
		});
	});
}

/**
 * Make a photo smaller. This also removes the place where it has been taken.
 */
function resizePhoto(file) {
	if (!window.createImageBitmap || !/^image\/(?!gif|svg)/.test(file.type)) {
		return Promise.resolve(file);
	}
	return window.createImageBitmap(file, {imageOrientation: 'from-image'}).then(function(bitmap) {
		var scale = Math.min(1, PHOTO_SIZE / Math.max(bitmap.width, bitmap.height)),
			canvas = document.createElement('canvas'),
			context = canvas.getContext('2d');

		canvas.width = Math.round(bitmap.width * scale);
		canvas.height = Math.round(bitmap.height * scale);
		context.fillStyle = '#fff';
		context.fillRect(0, 0, canvas.width, canvas.height);
		context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
		return new Promise(function(resolve) {
			canvas.toBlob(function(blob) {
				resolve(blob ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', {type: 'image/jpeg'}) : file);
			}, 'image/jpeg', PHOTO_QUALITY);
		});
	}).catch(function() {
		return file;
	});
}

/**
 * Write a post without leaving the page. The form of phpBB is loaded in the background and sent again,
 * therefore all permissions, limits and other extensions still work.
 *
 * @param {HTMLElement} link Link to the form for replies or for topics in a certain forum, empty for all other topics
 */
function openEditor(link) {
	var url = link ? link.href : '',
		isReply = !!link && link.hasAttribute('data-portal-reply'),
		title = lang(isReply ? 'reply' : 'topic'),
		draftKey = 'board3_portal_draft_' + (link ? (isReply ? '' : 'topic_') + url.replace(/[?&]sid=\w+/, '').replace(/^.*[?&][tf]=(\d+).*$/, '$1') : 'topic'),
		forumKey = 'board3_portal_forum_' + root.getAttribute('data-user'),
		dialog = create('dialog', 'portal-sheet'),
		content = create('div', 'portal-sheet-content'),
		form = null,
		formTime = 0,
		photos = [],
		// The server has to handle one request after the other, each answer contains the data for the next one
		queue = Promise.resolve(),
		busy = 0,
		sending = false,
		text, message, list, add, input, send, options, forum, subject;

	content.innerHTML = '<h3></h3>' + (link ? '<p class="portal-reply-topic"></p>' : '<select class="portal-reply-field"></select>') +
		(isReply ? '' : '<input type="text" class="portal-reply-field" maxlength="120">') + '<textarea class="portal-reply-text"></textarea>' +
		'<p class="portal-reply-message" role="alert" hidden></p><div class="portal-reply-photos"></div>' +
		'<div class="portal-reply-buttons"><label class="portal-reply-add" hidden><i class="icon fa-camera fa-fw" aria-hidden="true"></i><span></span>' +
		'<input type="file" accept="image/*" multiple></label><button type="button" class="portal-reply-options" disabled></button>' +
		'<button type="button" class="portal-button" disabled></button></div>';
	content.querySelector('h3').textContent = title;
	if (link) {
		content.querySelector('.portal-reply-topic').textContent = link.getAttribute(isReply ? 'data-portal-reply' : 'data-portal-topic');
	} else {
		forum = content.querySelector('select');
		forum.setAttribute('aria-label', lang('topic-forum'));
	}
	if (!isReply) {
		subject = content.querySelector('input[type="text"]');
		subject.placeholder = lang('topic-title');
		subject.setAttribute('aria-label', lang('topic-title'));
		subject.value = read('sessionStorage', draftKey + '_title') || '';
	}
	text = content.querySelector('textarea');
	text.placeholder = lang(isReply ? 'placeholder' : 'topic-text');
	text.setAttribute('aria-label', title);
	text.value = read('sessionStorage', draftKey) || '';
	message = content.querySelector('.portal-reply-message');
	list = content.querySelector('.portal-reply-photos');
	add = content.querySelector('.portal-reply-add');
	add.querySelector('span').textContent = lang('photo');
	input = add.querySelector('input');
	send = content.querySelector('.portal-button');
	send.textContent = lang('send');
	options = content.querySelector('.portal-reply-options');
	options.textContent = lang('editor');
	dialog.setAttribute('aria-label', title);
	dialog.appendChild(content);
	root.appendChild(dialog);

	function leave() {
		// Something is needed that is only available on the page of phpBB, e.g. signing in or a CAPTCHA
		window.location.href = url;
	}

	function update() {
		send.disabled = !form || !!busy || sending || !(text.value.trim() || photos.length) || (!!subject && !subject.value.trim());
		options.disabled = !form || !!busy || sending;
		if (forum) {
			forum.disabled = !!busy || sending;
		}
		// Shows that the server is working
		send.classList.toggle('portal-loading', !!busy || sending);
		send.setAttribute('aria-busy', !!busy || sending ? 'true' : 'false');
	}

	function showMessage(value) {
		message.textContent = value || '';
		message.hidden = !value;
	}

	/**
	 * Read the answer of the server
	 */
	function parse(response) {
		if (!response.ok && response.status !== 403) {
			throw new Error(response.status);
		}
		var page = new DOMParser().parseFromString(response.html, 'text/html'),
			newForm = page.getElementById('postform'),
			error = page.querySelector('#postform .error, .error');

		if (newForm) {
			form = newForm;
			formTime = Date.now();
		}
		return {page: page, form: newForm, error: newForm && error ? error.textContent.trim() : '', url: response.url};
	}

	/**
	 * Fields of the form as soon as phpBB accepts it
	 */
	function getData() {
		return wait(Math.max(0, FORM_TIME - (Date.now() - formTime))).then(function() {
			var data = new FormData(form);
			data.delete('fileupload');
			data.set('message', text.value);
			if (subject) {
				data.set('subject', subject.value);
			}
			return data;
		});
	}

	/**
	 * Continue on the page of phpBB with all of its options, the text and the photos are kept
	 */
	function openFullEditor() {
		sending = true;
		update();
		getData().then(function(data) {
			var page = create('form');

			page.method = 'post';
			page.action = new URL(form.getAttribute('action'), url).href;
			page.hidden = true;
			data.set('preview', '1');
			data.forEach(function(value, name) {
				var field = document.createElement('input');
				if (typeof value !== 'string') {
					return;
				}
				field.type = 'hidden';
				field.name = name;
				field.value = value;
				page.appendChild(field);
			});
			document.body.appendChild(page);
			clearDraft();
			page.submit();
			page.remove();
		}).catch(unlock);
	}

	/**
	 * Browsers show the page like it was left after going back, the post can be sent again then
	 */
	function unlock() {
		sending = false;
		text.readOnly = false;
		write('sessionStorage', draftKey, text.value || null);
		if (subject) {
			write('sessionStorage', draftKey + '_title', subject.value || null);
		}
		update();
	}

	function onPageShow(event) {
		if (event.persisted) {
			unlock();
		}
	}

	function clearDraft() {
		write('sessionStorage', draftKey, null);
		if (subject) {
			write('sessionStorage', draftKey + '_title', null);
		}
	}

	function request(name, value, file) {
		return getData().then(function(data) {
			data.set(name, value);
			if (file) {
				data.set('fileupload', file, file.name);
			}
			return fetchWithTimeout(new URL(form.getAttribute('action'), url).href, {method: 'POST', body: data, credentials: 'same-origin'});
		}).then(parse);
	}

	function enqueue(callback) {
		busy++;
		update();
		queue = queue.then(callback).catch(function() {
			showMessage(lang('error'));
		}).then(function() {
			busy--;
			update();
		});
	}

	function addPhoto(file) {
		var item = create('div', 'portal-reply-photo portal-loading'),
			image = document.createElement('img'),
			button = create('button', '', '<i class="icon fa-times-circle" aria-hidden="true"></i>');

		// The photos are uploaded again if another forum is selected
		item.portalFile = file;
		image.alt = '';
		image.src = URL.createObjectURL(file);
		button.setAttribute('aria-label', lang('remove'));
		item.appendChild(image);
		list.appendChild(item);

		function drop() {
			URL.revokeObjectURL(image.src);
			item.remove();
		}

		enqueue(function() {
			return resizePhoto(file).then(function(photo) {
				return request('add_file', '1', photo);
			}).then(function(result) {
				if (result.error || !result.form) {
					drop();
					showMessage(result.error || lang('error'));
					return;
				}
				// phpBB puts new attachments at the beginning
				photos.unshift(item);
				item.classList.remove('portal-loading');
				item.appendChild(button);
			}, function(error) {
				drop();
				throw error;
			});
		});
		button.addEventListener('click', function() {
			button.disabled = true;
			enqueue(function() {
				return request('delete_file[' + photos.indexOf(item) + ']', '1').then(function() {
					photos.splice(photos.indexOf(item), 1);
					drop();
				});
			});
		});
	}

	function finish(result) {
		var card = link && link.closest('.portal-card'),
			info = result.page.querySelector('#message p'),
			sent = lang(isReply ? 'sent' : 'topic-sent'),
			post = result.url.match(/[?&]p=(\d+)/);

		clearDraft();
		text.value = '';
		// The new post belongs to this topic or forum
		if (link && !card && /\/viewtopic\./.test(result.url)) {
			window.location.href = result.url.replace(/#.*$/, '') + (post ? '#p' + post[1] : '');
			return;
		}
		dialog.portalClose();
		if (/\/viewtopic\./.test(result.url)) {
			showToast(sent, result.url, lang('view'));
		} else {
			// E.g. posts that have to be approved
			showToast(info && info.firstChild ? info.firstChild.textContent.trim() : sent);
		}
		if (!link && feed) {
			refreshFeed().catch(function() {});
		}
		if (card) {
			var replies = card.querySelector('.portal-card-replies'),
				button = card.querySelector('[data-portal-read]');
			if (/\/viewtopic\./.test(result.url)) {
				replies.textContent = parseInt(replies.textContent, 10) + 1;
			}
			// phpBB marks the topic as read
			card.classList.remove('portal-card-unread');
			if (button) {
				button.remove();
			}
			loadCount(0);
		}
	}

	send.addEventListener('click', function() {
		sending = true;
		showMessage('');
		text.readOnly = true;
		update();
		request('post', '1').then(function(result) {
			if (!result.form) {
				finish(result);
			} else {
				showMessage(result.error || lang('review'));
			}
		}).catch(function() {
			showMessage(lang('error'));
		}).then(function() {
			sending = false;
			text.readOnly = false;
			update();
		});
	});
	text.addEventListener('input', function() {
		write('sessionStorage', draftKey, text.value || null);
		update();
	});
	options.addEventListener('click', openFullEditor);
	input.addEventListener('change', function() {
		showMessage('');
		Array.prototype.forEach.call(input.files, addPhoto);
		input.value = '';
	});

	window.addEventListener('pageshow', onPageShow);
	initSheet(dialog, function() {
		window.removeEventListener('pageshow', onPageShow);
		dialog.remove();
	});
	dialog.portalOpen();

	/**
	 * Load the form of phpBB
	 */
	function loadForm() {
		return fetchWithTimeout(url, {credentials: 'same-origin'}).then(parse).then(checkForm).catch(leave);
	}

	function checkForm() {
		if (!form || form.querySelector('input[name="username"], [name="confirm_code"], [name="confirm_id"], [name^="qa_"], .g-recaptcha, .cf-turnstile, .h-captcha')) {
			leave();
			return;
		}
		add.hidden = !form.querySelector('input[name="fileupload"]');
		// Drafts and quotes of the server are kept
		if (!text.value) {
			var field = form.querySelector('[name="message"]');
			text.value = field ? field.value : '';
		}
		update();
	}

	if (subject) {
		subject.addEventListener('input', function() {
			write('sessionStorage', draftKey + '_title', subject.value || null);
			update();
		});
	}
	if (link) {
		(subject || text).focus();
		loadForm();
		return;
	}

	function selectForum() {
		var files = Array.prototype.map.call(list.children, function(item) {
			return item.portalFile;
		});

		url = forum.selectedOptions[0].getAttribute('data-url') || '';
		form = null;
		photos = [];
		list.innerHTML = '';
		add.hidden = true;
		showMessage('');
		if (!url) {
			update();
			return;
		}
		write('localStorage', forumKey, forum.value);
		enqueue(function() {
			return loadForm().then(function() {
				if (form && !add.hidden) {
					files.forEach(addPhoto);
				}
			});
		});
	}

	forum.appendChild(new Option(lang('topic-forum'), ''));
	forum.disabled = true;
	forum.addEventListener('change', selectForum);
	window.fetch(root.getAttribute('data-forums-url'), {credentials: 'same-origin'}).then(function(response) {
		return response.json();
	}).then(function(data) {
		var last = String(read('localStorage', forumKey) || '');

		var parent = forum;

		data.forums.forEach(function(row) {
			var option;

			if (!row.level) {
				parent = forum;
				if (!row.id) {
					parent = document.createElement('optgroup');
					parent.label = row.name;
					forum.appendChild(parent);
					return;
				}
			}
			option = new Option('\u2013 '.repeat(Math.max(0, row.level - 1)) + row.name, row.id || '');
			option.disabled = !row.id;
			option.setAttribute('data-url', row.url);
			parent.appendChild(option);
		});
		forum.disabled = false;
		if (last && Array.prototype.some.call(forum.options, function(option) {
			return option.value === last;
		})) {
			forum.value = last;
			selectForum();
		}
		subject.focus();
	}).catch(function() {
		showMessage(lang('error'));
	});
}

function initEditor() {
	if (!window.fetch || !window.FormData || !window.URL || !document.createElement('dialog').showModal) {
		return;
	}
	document.addEventListener('click', function(event) {
		var link = event.target.closest('a[data-portal-reply], a[data-portal-topic]');
		if (link && isMobile() && !event.defaultPrevented && !event.button && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
			event.preventDefault();
			openEditor(link);
		}
	});
	each(document, '[data-portal-new]', function(button) {
		button.addEventListener('click', function() {
			openEditor(null);
		});
	});
}

/* ---------- continue reading ---------- */

/**
 * Remember the position in long topics. It never leaves the browser.
 */
function initResume() {
	var topic = root.getAttribute('data-topic'),
		key = 'board3_portal_read_' + root.getAttribute('data-user'),
		posts = document.querySelectorAll('.post[id^="p"]'),
		params = new URLSearchParams(window.location.search),
		pagination = document.querySelector('.action-bar .pagination'),
		isLastPage = !pagination || !pagination.querySelector('.next'),
		isFirstPage = !pagination || !pagination.querySelector('.previous'),
		positions = read('localStorage', key) || {},
		saved = positions[topic],
		chip = null,
		timer = null;

	// Short topics do not need a bookmark
	if (!topic || !lang('resume') || !isMobile() || (isLastPage && isFirstPage && posts.length < 8)) {
		return;
	}

	function save() {
		var limit = window.innerHeight * 0.5,
			index = -1,
			last = posts[posts.length - 1];

		timer = null;
		Array.prototype.forEach.call(posts, function(post, i) {
			if (post.getBoundingClientRect().top < limit) {
				index = i;
			}
		});
		// Do not replace the old position before the visitor started to read
		if (index < 0 || (chip && index < 2)) {
			return;
		}
		hideChip();

		positions = read('localStorage', key) || {};
		if ((isLastPage && last.getBoundingClientRect().bottom < window.innerHeight + 100) || (isFirstPage && index < 2)) {
			delete positions[topic];
		} else {
			positions[topic] = {p: parseInt(posts[index].id.substr(1), 10), t: Date.now()};
		}
		// Only keep the newest ones
		Object.keys(positions).sort(function(a, b) {
			return positions[b].t - positions[a].t;
		}).slice(MAX_POSITIONS).forEach(function(id) {
			delete positions[id];
		});
		write('localStorage', key, positions);
	}

	function hideChip() {
		if (chip) {
			chip.remove();
			chip = null;
		}
	}

	window.addEventListener('scroll', function() {
		timer = timer || window.setTimeout(save, 400);
	}, {passive: true});

	// Links to a certain post or page are more important
	if (saved && isFirstPage && !window.location.hash && !params.has('p') && !params.has('view') && !params.get('start')) {
		var post = document.getElementById('p' + saved.p),
			url = new URL(window.location.pathname, window.location.href),
			link = create('a', '', '<i class="icon fa-bookmark fa-fw" aria-hidden="true"></i><span></span>'),
			close = create('button', '', '<i class="icon fa-times fa-fw" aria-hidden="true"></i>');

		url.searchParams.set('p', saved.p);
		if (params.get('sid')) {
			url.searchParams.set('sid', params.get('sid'));
		}
		url.hash = 'p' + saved.p;
		link.href = post ? '#p' + saved.p : url.href;
		link.lastChild.textContent = lang('resume');
		link.addEventListener('click', function() {
			window.setTimeout(hideChip, 0);
		});
		close.setAttribute('aria-label', lang('close'));
		close.addEventListener('click', hideChip);
		chip = create('div', 'portal-toast portal-resume');
		chip.appendChild(link);
		chip.appendChild(close);
		root.appendChild(chip);
	}
}

setColors();
initSheets();
if (bar) {
	initHistory();
	initBar();
}
initCount();
initUnread();
shortenDates(document);
initRules();
if (window.jQuery) {
	// Modules that have been loaded again
	window.jQuery(document).on('board3_portal_content_loaded', function(event, element) {
		shortenDates(element);
	});
}
initNewTopic();
initApp();
if (feed) {
	initFeed();
}
initEditor();
initResume();

})();
