/**
*
* @package Board3 Portal v3.3 - javascript code of the modules
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

(function() {

"use strict";

var STORAGE_KEY = 'board3_portal_collapsed',
	MAX_DOTS = 8,
	MAX_ENLARGEMENT = 1.25,
	IMAGES = '.portal-carousel-slide > img, .portal-thumbnail img, .portal-random-images img',
	// Same widths as in portal_responsive.css
	PHONE = '(max-width: 700px)',
	TABLET = '(max-width: 900px)',
	SMALL_DESKTOP = '(max-width: 1100px)',
	// Swipes that start at the edge of the screen belong to the browser, it goes back to the last page
	SCREEN_EDGE = 24,
	// Panels start at the top again after 30 minutes
	TAB_KEY = 'board3_portal_recent_tab',
	RELOAD_LINK = '.portal-reload-link',
	POSITION_TIME = 1800000,
	RESTORE_TIME = 3000,
	MIN_SCROLLBAR = 30,
	// Columns are only opened again right after the page has been loaded again
	REOPEN_KEY = 'board3_portal_reopen',
	REOPEN_TIME = 20000,
	// Time in which images change the height of a module (milliseconds)
	KEEP_TIME = 3000,
	MIN_INTERVAL = 3,
	SWIPE_START = 10,
	// Some pages of phpBB are a few pixels too wide
	PAGE_TOLERANCE = 10,
	portalBody = document.getElementById('portal-body'),
	panels = [];

if (!portalBody) {
	return;
}

/**
 * Run callback for all elements matching the selector
 */
function each(parent, selector, callback) {
	Array.prototype.forEach.call(parent.querySelectorAll(selector), callback);
}

function matches(query) {
	return !!window.matchMedia && window.matchMedia(query).matches;
}

/**
 * Tablets do not have columns on the pages of the board, no matter how they are held
 */
function isTablet() {
	return document.documentElement.classList.contains('portal-tablet');
}

function hasReducedMotion() {
	return matches('(prefers-reduced-motion: reduce)');
}

/**
 * Storage might be blocked by the browser, collapsing still works without it
 */
function getCollapsed() {
	try {
		return JSON.parse(window.localStorage.getItem(STORAGE_KEY)) || {};
	} catch (e) {
		return {};
	}
}

function isCollapsed(id) {
	return !!getCollapsed()[id];
}

function saveCollapsed(id, collapsed) {
	var list = getCollapsed();
	if (collapsed) {
		list[id] = 1;
	} else {
		delete list[id];
	}
	try {
		window.localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
	} catch (e) {}
}

/**
 * Add button for collapsing to the header of a module
 */
function initCollapse(module) {
	if (module.classList.contains('portal-module-no-title') || !portalBody.hasAttribute('data-portal-collapse')) {
		return;
	}

	var header = module.querySelector('.forabg > .inner > ul.topiclist:first-child > li.header'),
		id = module.getAttribute('data-module-id');

	// The headers inside of the forum list are categories
	if (!header || header.closest('#portal-forumlist')) {
		return;
	}

	var block = header.closest('.forabg'),
		button = document.createElement('button'),
		animation = null;

	/**
	 * Slide the content in or out, the class hides it afterwards
	 */
	function slide(collapsed) {
		var start = block.offsetHeight,
			end;

		if (animation) {
			animation.cancel();
		}
		block.classList.toggle('portal-collapsed', collapsed);
		if (hasReducedMotion() || !block.animate) {
			return;
		}

		end = block.offsetHeight;
		block.classList.remove('portal-collapsed');
		block.classList.add('portal-collapsing');
		animation = block.animate([{height: start + 'px'}, {height: end + 'px'}], {duration: 250, easing: 'ease-in-out'});
		animation.onfinish = animation.oncancel = function() {
			animation = null;
			block.classList.remove('portal-collapsing');
			block.classList.toggle('portal-collapsed', button.getAttribute('aria-expanded') === 'false');
		};
	}

	function update(collapsed) {
		var text = portalBody.getAttribute(collapsed ? 'data-lang-expand' : 'data-lang-collapse');
		button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
		button.setAttribute('aria-label', text + ': ' + module.getAttribute('data-title'));
		button.title = text;
		button.firstChild.className = 'icon fa-fw ' + (collapsed ? 'fa-plus-square-o' : 'fa-minus-square-o');
	}

	button.type = 'button';
	button.className = 'portal-collapse-button';
	button.innerHTML = '<i aria-hidden="true"></i>';
	button.addEventListener('click', function() {
		var collapsed = button.getAttribute('aria-expanded') === 'true';
		update(collapsed);
		slide(collapsed);
		saveCollapsed(id, collapsed);
	});

	header.classList.add('portal-collapsible');
	header.appendChild(button);
	// The header is not dark in every style, use the color of the title
	button.style.color = window.getComputedStyle(header.querySelector('dt') || header).color;
	block.classList.add('portal-collapsible-block');
	update(isCollapsed(id));
	block.classList.toggle('portal-collapsed', isCollapsed(id));
}

/**
 * Load one module of the portal. The server only runs the requested module.
 */
function loadModule(url, id, formData) {
	var moduleUrl = new URL(url, window.location.href);
	moduleUrl.searchParams.set('b3p_module', id);

	return window.fetch(moduleUrl.href, {
		method: formData ? 'POST' : 'GET',
		body: formData || undefined,
		credentials: 'same-origin',
		headers: {'X-Requested-With': 'XMLHttpRequest'}
	}).then(function(response) {
		// Messages of phpBB, e.g. if too many options of a poll have been selected
		if ((response.headers.get('Content-Type') || '').indexOf('application/json') === 0) {
			return response.json().then(function(data) {
				var error = new Error('Message');
				error.data = data;
				throw error;
			});
		}
		if (!response.ok) {
			throw new Error(response.status);
		}
		return response.text();
	}).then(function(html) {
		var module = new DOMParser().parseFromString(html, 'text/html').querySelector('.portal-module[data-module-id="' + id + '"]');
		if (!module) {
			throw new Error('Module not found');
		}
		return module;
	});
}

/**
 * Other extensions are able to process the new content
 */
function contentLoaded(element) {
	if (window.jQuery) {
		window.jQuery(document).trigger('board3_portal_content_loaded', [element]);
	}
}

/**
 * The button to load a module again stays below the finger, no matter how high the new content is
 *
 * @param {HTMLElement} module Module
 * @param {HTMLElement} button Button of the new content
 * @param {number} top Position of the old button on the screen
 */
function keepPosition(module, button, top) {
	var content = button.previousElementSibling,
		panel = module.closest('.portal-panel-content'),
		observer = null,
		events = ['touchstart', 'pointerdown', 'wheel', 'keydown'];

	function getDistance() {
		return Math.round(button.getBoundingClientRect().top - top);
	}

	function update() {
		var distance = getDistance();

		if (Math.abs(distance) < 2) {
			return;
		}
		(panel || window).scrollBy({left: 0, top: distance, behavior: 'instant'});
		// There is nothing left to scroll, keep the space of the old content instead
		distance = getDistance();
		if (distance < -1 && content) {
			content.style.minHeight = content.offsetHeight - distance + 'px';
		} else if (distance > 1) {
			module.style.marginBottom = parseFloat(window.getComputedStyle(module).marginBottom) + distance + 'px';
			(panel || window).scrollBy({left: 0, top: distance, behavior: 'instant'});
		}
	}

	function stop() {
		if (observer) {
			observer.disconnect();
			observer = null;
		}
		events.forEach(function(name) {
			document.removeEventListener(name, stop, true);
		});
	}

	module.style.marginBottom = '';
	update();
	if (window.ResizeObserver) {
		observer = new ResizeObserver(update);
		observer.observe(module);
	}
	events.forEach(function(name) {
		document.addEventListener(name, stop, true);
	});
	window.setTimeout(stop, KEEP_TIME);
}

/**
 * Replace the content of a module without loading the page again
 *
 * @param {HTMLElement} module Module
 * @param {string} url URL of the new content
 * @param {string} focus Selector of the element that should get the focus
 * @param {FormData} formData Data of a form
 * @param {Function} fallback Called if the module could not be loaded
 */
function updateModule(module, url, focus, formData, fallback) {
	var id = module.getAttribute('data-module-id');

	module.classList.add('portal-loading');
	return loadModule(url, id, formData).then(function(newModule) {
		var button = focus === RELOAD_LINK && module.querySelector(focus),
			top = button && button.getBoundingClientRect().top;

		module.innerHTML = newModule.innerHTML;
		module.classList.remove('portal-loading');
		initCollapse(module);
		each(module, '.portal-language-select', initLanguageSelect);
		each(module, '.portal-carousel', initCarousel);
		each(module, '.portal-recent', initTabs);
		each(module, IMAGES, initImage);
		each(module, '[data-portal-interval]', initRandomImages);

		// Do not lose the position of keyboard users
		var target = focus && module.querySelector(focus);
		if (!target) {
			target = module;
			module.setAttribute('tabindex', '-1');
		}
		target.focus({preventScroll: true});
		if (button && target !== module) {
			keepPosition(module, target, top);
		}
		contentLoaded(module);
	}).catch(function(error) {
		module.classList.remove('portal-loading');
		if (error.data && window.phpbb && window.phpbb.alert) {
			// The message would be behind the column
			panels.forEach(function(panel) {
				panel.dialog.close();
			});
			window.phpbb.alert(error.data.MESSAGE_TITLE || '', error.data.MESSAGE_TEXT || error.data.message || '');
		} else {
			fallback();
		}
	});
}

/**
 * Show another page of the news or announcements
 */
function changePage(link, module) {
	updateModule(module, link.href, null, null, function() {
		window.location.href = link.href;
	}).then(function() {
		// Coming back from a topic should lead to the same page
		if (link.pathname === window.location.pathname && window.history.replaceState) {
			window.history.replaceState(window.history.state, '', link.href);
		}
		if (module.getBoundingClientRect().top < 0) {
			module.scrollIntoView();
		}
	});
}

/**
 * Show the full text of a post
 */
function readFull(link, module) {
	var post = link.closest('.post'),
		content = post.querySelector('.content'),
		attachments = post.querySelector('.attachbox'),
		text = link.textContent,
		full;

	function toggle(show) {
		content.hidden = show;
		full.hidden = !show;
		if (attachments) {
			attachments.hidden = show;
		}
		link.textContent = show ? link.parentNode.getAttribute('data-back') : text;
		link.portalToggle = function() {
			toggle(!show);
			// The end of a long post is far away from its beginning
			if (show && post.getBoundingClientRect().top < 0) {
				post.scrollIntoView();
			}
		};
	}

	module.classList.add('portal-loading');
	loadModule(link.href, module.getAttribute('data-module-id')).then(function(newModule) {
		var newContent = newModule.querySelector('.post .content'),
			newAttachments = newModule.querySelector('.post .attachbox');

		if (!newContent) {
			throw new Error('Post not found');
		}

		full = document.createElement('div');
		full.className = 'portal-full-text';
		full.appendChild(newContent);
		if (newAttachments) {
			full.appendChild(newAttachments);
		}
		content.parentNode.insertBefore(full, content.nextSibling);
		module.classList.remove('portal-loading');
		toggle(true);

		contentLoaded(full);
	}).catch(function() {
		window.location.href = link.href;
	});
}

/**
 * Links of the modules work without loading the page again.
 * They are still ordinary links if there is no JavaScript.
 */
function handleClick(event) {
	if (event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
		return;
	}

	var link = event.target.closest('.portal-module a[href]'),
		module = link && link.closest('.portal-module');

	if (!module || !window.fetch || link.origin !== window.location.origin) {
		return;
	}

	var id = module.getAttribute('data-module-id'),
		calendar = link.closest('.portal-calendar-go-previous, .portal-calendar-go-next, .portal-calendar-current-month'),
		fullText = link.closest('.portal-read-all-link'),
		load = function(focus) {
			updateModule(module, link.href, focus, null, function() {
				window.location.href = link.href;
			});
		},
		action;

	if (calendar) {
		action = function() {
			load('.' + calendar.className.trim().split(/\s+/).join('.') + ' a');
		};
	} else if (link.classList.contains('portal-reload-link')) {
		action = function() {
			load(RELOAD_LINK);
		};
	} else if (link.closest('.portal-poll-subtext') && /[?&]polls=/.test(link.search)) {
		action = function() {
			load();
		};
	} else if (link.closest('.pagination') && (link.hash === '#n_' + id || link.hash === '#a_' + id)) {
		action = function() {
			changePage(link, module);
		};
	} else if (fullText && link.portalToggle) {
		action = link.portalToggle;
	} else if (fullText && new RegExp('[?&](news|announcement)_' + id + '=').test(link.search)) {
		action = function() {
			readFull(link, module);
		};
	} else {
		return;
	}

	event.preventDefault();
	if (!module.classList.contains('portal-loading')) {
		action();
	}
}

/**
 * The selection of the search module: posts, authors or an external search engine
 */
function submitSearch(form, event) {
	var keywords = form.querySelector('[name=keywords], [name=author]'),
		select = form.querySelector('select'),
		url = select.options[select.selectedIndex].getAttribute('data-url');

	if (url) {
		event.preventDefault();
		window.open(url + encodeURIComponent(keywords.value), '_blank', 'noopener');
		return;
	}

	// The selection is not needed in the address, it has to work again after going back
	keywords.name = (select.value === 'author') ? 'author' : 'keywords';
	select.disabled = true;
	window.setTimeout(function() {
		select.disabled = false;
	}, 0);
}

/**
 * Vote without loading the page again
 */
function handleSubmit(event) {
	if (event.target.hasAttribute('data-portal-search')) {
		submitSearch(event.target, event);
		return;
	}

	var form = event.target,
		module = form.closest('.portal-module');

	if (event.defaultPrevented || !module || !window.fetch || !window.FormData || !form.elements.b3p_poll_vote) {
		return;
	}

	event.preventDefault();
	if (module.classList.contains('portal-loading')) {
		return;
	}

	var data = new FormData(form);
	data.append('update', '1');
	updateModule(module, form.action, null, data, function() {
		// The vote might have been counted already, therefore do not send it again
		window.location.reload();
	});
}

/**
 * Add buttons and automatic change to a carousel. It can also be scrolled without them.
 */
function initCarousel(carousel) {
	var track = carousel.querySelector('.portal-carousel-track'),
		slides = track.children,
		interval = parseInt(carousel.getAttribute('data-interval'), 10) * 1000,
		reducedMotion = hasReducedMotion(),
		dots = document.createElement('div'),
		width = track.clientWidth,
		active = 0,
		paused = false;

	if (slides.length < 2) {
		return;
	}

	function current() {
		return Math.round(Math.abs(track.scrollLeft) / track.clientWidth);
	}

	function show(index) {
		var position = ((index + slides.length) % slides.length) * track.clientWidth;
		track.scrollTo({
			left: document.body.classList.contains('rtl') ? -position : position,
			behavior: reducedMotion ? 'auto' : 'smooth'
		});
	}

	[['prev', -1, 'fa-chevron-left'], ['next', 1, 'fa-chevron-right']].forEach(function(data) {
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'portal-carousel-button portal-carousel-' + data[0];
		button.title = carousel.getAttribute('data-lang-' + data[0]);
		button.setAttribute('aria-label', button.title);
		button.innerHTML = '<i class="icon fa-fw ' + data[2] + '" aria-hidden="true"></i>';
		button.addEventListener('click', function() {
			show(current() + data[1]);
		});
		carousel.appendChild(button);
	});

	function updateDots() {
		var index = current();
		if (slides.length > MAX_DOTS) {
			dots.firstChild.textContent = (index || 0) + 1 + ' / ' + slides.length;
			return;
		}
		each(dots, 'i', function(dot, i) {
			dot.classList.toggle('portal-active', i === (index || 0));
		});
	}

	dots.className = 'portal-carousel-dots';
	dots.setAttribute('aria-hidden', 'true');
	if (slides.length > MAX_DOTS) {
		dots.innerHTML = '<span class="portal-carousel-counter"></span>';
	} else {
		Array.prototype.forEach.call(slides, function() {
			dots.appendChild(document.createElement('i'));
		});
	}
	carousel.appendChild(dots);
	track.addEventListener('scroll', function() {
		// The browser also scrolls if the size changes, the image that has been visible is still the current one then
		if (track.clientWidth === width) {
			active = current() || 0;
			updateDots();
		}
	}, {passive: true});
	// The position is between two images if the size changes, e.g. after turning a tablet
	window.addEventListener('resize', function() {
		if (track.clientWidth && track.clientWidth !== width) {
			width = track.clientWidth;
			track.scrollTo({
				left: (document.body.classList.contains('rtl') ? -1 : 1) * active * width,
				behavior: 'instant'
			});
			updateDots();
		}
	});
	updateDots();

	['mouseenter', 'focusin', 'touchstart'].forEach(function(name) {
		carousel.addEventListener(name, function() {
			paused = true;
		}, {passive: true});
	});
	['mouseleave', 'focusout'].forEach(function(name) {
		carousel.addEventListener(name, function() {
			paused = false;
		});
	});

	if (interval > 0 && !reducedMotion) {
		window.setInterval(function() {
			if (!paused && !document.hidden && track.clientWidth) {
				show(current() + 1);
			}
		}, interval);
	}
}

/**
 * Images of posts might be broken or too small for the space they should fill
 */
function initImage(image) {
	var isSlide = !!image.closest('.portal-carousel');

	/**
	 * Images always fill the whole space. This enlarges small ones, and only a part of images in portrait mode is visible,
	 * e.g. of screenshots of phones.
	 */
	function isUnsuitable() {
		var scale = Math.max(image.clientWidth / image.naturalWidth, image.clientHeight / image.naturalHeight),
			isPortrait = image.naturalHeight > image.naturalWidth;

		return scale > MAX_ENLARGEMENT || (isPortrait && image.clientHeight / (image.naturalHeight * scale) < 0.5);
	}

	function check() {
		var randomImage = image.closest('.portal-random-images a');

		// Images that have been postponed by the browser do not have a size yet
		if (!image.complete || !image.currentSrc) {
			return;
		}

		if (randomImage) {
			randomImage.hidden = !image.naturalWidth;
			image.classList.add('portal-loaded');
		} else if (!image.naturalWidth) {
			// Slides have got a background, a thumbnail does not make sense without image
			(image.closest('.portal-thumbnail') || image).hidden = true;
			if (isSlide) {
				image.parentNode.classList.add('portal-carousel-no-image');
			}
		} else if (!image.clientWidth) {
			// The module is collapsed or part of a closed column, check again as soon as it is visible
			return;
		} else if (isSlide) {
			image.classList.toggle('portal-image-small', isUnsuitable());
			image.parentNode.style.setProperty('--portal-carousel-image', isUnsuitable() ? 'url(' + JSON.stringify(image.currentSrc) + ')' : 'none');
		} else if (image.naturalWidth < image.clientWidth * 0.6) {
			image.classList.add('portal-image-small');
		}
	}

	image.addEventListener('load', check);
	image.addEventListener('error', check);
	if (window.ResizeObserver) {
		new ResizeObserver(check).observe(image);
	}
	check();
}

/**
 * Change the language as soon as it has been selected and stay on the current page
 */
function initLanguageSelect(form) {
	form.elements.language.addEventListener('change', function() {
		var url = new URL(window.location.href);
		url.searchParams.set('language', form.elements.language.value);
		if (form.elements.portal_language_hash) {
			url.searchParams.set('portal_language_hash', form.elements.portal_language_hash.value);
		}
		rememberPage();
		window.location.href = url.href;
	});
}

/**
 * Change the style as soon as it has been selected
 */
function handleChange(event) {
	if (event.target.matches('.portal-stylechanger-select') && !event.target.hasAttribute('onchange')) {
		rememberPage();
		window.location.href = event.target.value;
	}
}

/**
 * Show new images after a while. The height never changes, therefore nothing moves while reading.
 */
function initRandomImages(container) {
	var module = container.closest('.portal-module'),
		link = module.querySelector(RELOAD_LINK),
		time = Math.max(MIN_INTERVAL, parseInt(container.getAttribute('data-portal-interval'), 10)) * 1000,
		isTouched = false;

	if (!link || !window.fetch || hasReducedMotion()) {
		return;
	}

	function isVisible() {
		var box = container.getBoundingClientRect();

		return document.visibilityState === 'visible' && !!container.offsetParent && box.height > 0 && box.bottom > 0 && box.top < window.innerHeight;
	}

	function isPaused() {
		var dialog = document.querySelector('dialog[open]');

		return isTouched || !isVisible() || module.classList.contains('portal-loading') || (matches('(hover: hover)') && module.matches(':hover')) || !!module.querySelector(':focus-visible') || !!module.querySelector('.portal-collapsed, .portal-collapsing') ||
			(dialog && !dialog.contains(module));
	}

	/**
	 * Keep the space that is needed for most images
	 */
	function setHeight() {
		var limit, height;

		if (container.children.length > 1) {
			container.style.minHeight = container.offsetHeight + 'px';
			return;
		}
		limit = parseFloat(window.getComputedStyle(container.firstElementChild).maxHeight) || container.offsetWidth * 0.75;
		height = Math.round(Math.min(limit, container.offsetWidth * 0.75, module.closest('.portal-panel') ? window.innerHeight * 0.55 : 180));
		container.style.height = height + 'px';
		container.style.setProperty('--portal-image-limit', height + 'px');
	}

	function loadImages(images) {
		return Promise.all(Array.prototype.map.call(images, function(image) {
			return new Promise(function(resolve) {
				var copy = new Image();
				copy.onload = copy.onerror = resolve;
				copy.src = image.src;
			});
		}));
	}

	function next() {
		if (!document.contains(container)) {
			return;
		}
		if (isPaused()) {
			window.setTimeout(next, 1000);
			return;
		}
		loadModule(link.href, module.getAttribute('data-module-id')).then(function(newModule) {
			var images = newModule.querySelector('.portal-random-images');

			return loadImages(images.querySelectorAll('img')).then(function() {
				if (isPaused() || !document.contains(container)) {
					return;
				}
				setHeight();
				container.innerHTML = images.innerHTML;
				each(container, 'img', initImage);
				if (container.animate) {
					container.animate([{opacity: 0}, {opacity: 1}], {duration: 400});
				}
				contentLoaded(container);
			});
		}).then(function() {
			window.setTimeout(next, time);
		}, function() {
			// E.g. there is no connection, do not try it again
		});
	}

	module.addEventListener('touchstart', function() {
		isTouched = true;
	}, {passive: true});
	['touchend', 'touchcancel'].forEach(function(name) {
		module.addEventListener(name, function() {
			isTouched = false;
		}, {passive: true});
	});
	if (isVisible() && container.firstElementChild) {
		setHeight();
	}
	window.setTimeout(next, time);
}

/**
 * Lists that are next to each other on large screens are tabs if there is not enough space
 *
 * @param {Element} container Element with the lists
 */
function initTabs(container) {
	// The new topics are the last list on large screens, but they are the most interesting one
	var lists = Array.prototype.slice.call(container.querySelectorAll('[data-portal-tab]')).reverse(),
		bar = document.createElement('div'),
		buttons, selected;

	if (lists.length < 2) {
		return;
	}

	function select(index) {
		lists.forEach(function(list, i) {
			list.classList.toggle('portal-active', i === index);
			buttons[i].setAttribute('aria-selected', String(i === index));
			buttons[i].tabIndex = i === index ? 0 : -1;
		});
	}

	bar.className = 'portal-recent-tabs';
	bar.setAttribute('role', 'tablist');
	buttons = lists.map(function(list) {
		var button = document.createElement('button');

		button.type = 'button';
		button.setAttribute('role', 'tab');
		button.textContent = list.getAttribute('data-portal-tab');
		button.addEventListener('click', function() {
			select(buttons.indexOf(button));
			try {
				window.localStorage.setItem(TAB_KEY, button.textContent);
			} catch (e) {
				// The first tab is shown on the next page again
			}
		});
		button.addEventListener('keydown', function(event) {
			var step = {ArrowLeft: -1, ArrowRight: 1}[event.key],
				next = step && buttons[buttons.indexOf(button) + step * (document.body.classList.contains('rtl') ? -1 : 1)];

			if (next) {
				next.focus();
				next.click();
			}
		});
		return button;
	});
	buttons.forEach(function(button) {
		bar.appendChild(button);
	});
	container.insertBefore(bar, container.firstChild);

	try {
		selected = window.localStorage.getItem(TAB_KEY);
	} catch (e) {
		selected = null;
	}
	select(Math.max(0, buttons.map(function(button) {
		return button.textContent;
	}).indexOf(selected)));
}

/**
 * Get the first visible color of the elements
 */
function getColor(elements, property) {
	var color = '';
	elements.some(function(element) {
		color = element ? window.getComputedStyle(element)[property] : '';
		return color && !/^(transparent|rgba\(.*, 0\))$/.test(color);
	});
	return color;
}

function getBrightness(color) {
	var rgb = (color.match(/[\d.]+/g) || []).map(Number);
	return rgb.length < 3 ? 0 : rgb[0] * 0.3 + rgb[1] * 0.59 + rgb[2] * 0.11;
}

/**
 * Set the colors of the panels and their tabs
 */
function setColors() {
	var header = portalBody.querySelector('.portal-module li.header dt'),
		colors = header ? [
			getColor([header.closest('li.header'), header.closest('.forabg')], 'backgroundColor'),
			window.getComputedStyle(header).color
		] : [],
		page = getColor([document.getElementById('wrap'), document.body], 'backgroundColor'),
		column = portalBody.querySelector('.portal-side'),
		link = document.createElement('a');

	if (column) {
		// Colour of links that are not touched
		link.href = '#';
		column.appendChild(link);
		portalBody.style.setProperty('--portal-link-color', window.getComputedStyle(link).color);
		column.removeChild(link);
	}
	if (colors[0] && colors[1]) {
		// The tabs should stand out, even if the headers of the style are bright
		if (getBrightness(colors[0]) > getBrightness(colors[1])) {
			colors.reverse();
		}
		portalBody.style.setProperty('--portal-tab-background', colors[0]);
		portalBody.style.setProperty('--portal-tab-color', colors[1]);
	}
	if (page) {
		portalBody.style.setProperty('--portal-panel-background', page);
	}
}

/**
 * Column that slides over the page from one side of the screen
 *
 * @param {string} name Column, left or right
 * @param {boolean} fromLeft Side of the screen, both are swapped in RTL languages
 */
function createPanel(name, fromLeft) {
	var dialog = document.createElement('dialog'),
		content = document.createElement('div'),
		header = document.createElement('div'),
		tab = document.createElement('button'),
		side = fromLeft ? 'left' : 'right',
		sign = fromLeft ? -1 : 1,
		animation = null,
		positionKey = 'board3_portal_panel_' + side,
		scrollbar = document.createElement('div'),
		position = null,
		restoring = null,
		observer, title;

	/**
	 * Phones only show their own scrollbar while scrolling
	 */
	function updateScrollbar() {
		var height = content.clientHeight,
			total = content.scrollHeight,
			size;

		scrollbar.hidden = total <= height + 1;
		if (scrollbar.hidden) {
			return;
		}
		size = Math.max(MIN_SCROLLBAR, height * height / total);
		scrollbar.style.top = content.offsetTop + 'px';
		scrollbar.style.height = height + 'px';
		scrollbar.firstChild.style.height = size + 'px';
		// Safari scrolls beyond the ends
		scrollbar.firstChild.style.transform = 'translateY(' + Math.max(0, Math.min(1, content.scrollTop / (total - height))) * (height - size) + 'px)';
	}

	function updateSize() {
		if (restoring && dialog.open) {
			applyPosition();
		}
		updateScrollbar();
	}

	/**
	 * Remember the module at the top, the height of the modules above it might change
	 */
	function rememberPosition() {
		var top = content.getBoundingClientRect().top,
			module = Array.prototype.filter.call(content.querySelectorAll('[data-module-id]'), function(element) {
				return element.getBoundingClientRect().bottom > top;
			})[0];

		position = content.scrollTop > 0 && module ? {
			id: module.getAttribute('data-module-id'),
			offset: Math.round(top - module.getBoundingClientRect().top)
		} : null;
	}

	/**
	 * The position is kept for the following pages in the same tab
	 */
	function savePosition() {
		try {
			if (position) {
				position.time = Date.now();
				window.sessionStorage.setItem(positionKey, JSON.stringify(position));
			} else {
				window.sessionStorage.removeItem(positionKey);
			}
		} catch (e) {
			// It is still kept until the page is left
		}
	}

	function loadPosition() {
		try {
			position = JSON.parse(window.sessionStorage.getItem(positionKey));
			if (position && Date.now() - position.time > POSITION_TIME) {
				position = null;
			}
		} catch (e) {
			position = null;
		}
	}

	function applyPosition() {
		var module = position && content.querySelector('[data-module-id="' + parseInt(position.id, 10) + '"]');

		if (module) {
			content.scrollTop += module.getBoundingClientRect().top - content.getBoundingClientRect().top + position.offset;
		}
	}

	function stopRestoring() {
		window.clearTimeout(restoring);
		restoring = null;
	}

	/**
	 * Continue where the user stopped. Images might still be loading, and Safari starts at the top again after going back.
	 * Therefore keep the position until the column is touched.
	 */
	function restorePosition() {
		stopRestoring();
		if (position) {
			restoring = window.setTimeout(stopRestoring, RESTORE_TIME);
			applyPosition();
		}
	}

	/**
	 * Remember in the history whether the panel is open, so it is opened again after going back
	 */
	function saveState(opened) {
		var state = {};

		try {
			Object.keys(window.history.state || {}).forEach(function(key) {
				state[key] = window.history.state[key];
			});
			if (opened) {
				state.portalPanel = side;
			} else if (state.portalPanel === side) {
				delete state.portalPanel;
			} else {
				return;
			}
			window.history.replaceState(state, '');
		} catch (e) {
			// The panel is closed after going back
		}
	}

	loadPosition();

	/**
	 * Position of the panel: 0 is outside of the screen, 1 is completely visible
	 */
	function setProgress(progress) {
		dialog.style.transform = progress < 1 ? 'translateX(' + sign * (1 - progress) * 100 + '%)' : '';
		dialog.style.setProperty('--portal-panel-progress', progress);
	}

	function show() {
		if (animation) {
			animation.cancel();
			animation = null;
		}
		if (!dialog.open) {
			dialog.showModal();
			title.focus({preventScroll: true});
			document.documentElement.style.overflow = 'hidden';
			tab.setAttribute('aria-expanded', 'true');
			saveState(true);
			// Modules are not able to calculate their size as long as they are hidden
			window.dispatchEvent(new Event('resize'));
			restorePosition();
			updateScrollbar();
		}
	}

	/**
	 * Move the panel to its final position
	 */
	function settle(opened) {
		var from = dialog.style.transform || 'none',
			to = opened ? 'none' : 'translateX(' + sign * 100 + '%)';

		function finish() {
			animation = null;
			dialog.classList.remove('portal-moving');
			setProgress(1);
			if (!opened) {
				dialog.close();
			}
		}

		if (!dialog.animate || hasReducedMotion()) {
			finish();
			return;
		}
		dialog.classList.add('portal-moving');
		dialog.style.setProperty('--portal-panel-progress', opened ? 1 : 0);
		animation = dialog.animate([{transform: from}, {transform: to}], {duration: opened ? 260 : 200, easing: 'cubic-bezier(0.2, 0.8, 0.3, 1)', fill: 'forwards'});
		animation.onfinish = function() {
			var finished = animation;
			finish();
			finished.cancel();
		};
	}

	function open() {
		setProgress(0);
		show();
		settle(true);
	}

	function close() {
		if (dialog.open && !animation) {
			settle(false);
		}
	}

	dialog.className = 'portal-panel portal-touch portal-panel-' + side;
	dialog.setAttribute('aria-label', portalBody.getAttribute('data-lang-' + name));
	header.className = 'portal-panel-header';
	header.innerHTML = '<span class="portal-panel-title" tabindex="-1"></span>' +
		'<button type="button" class="portal-panel-close"><i class="icon fa-times fa-fw" aria-hidden="true"></i></button>';
	title = header.firstChild;
	title.textContent = portalBody.getAttribute('data-lang-portal');
	header.lastChild.setAttribute('aria-label', portalBody.getAttribute('data-lang-close'));
	header.lastChild.addEventListener('click', close);
	content.className = 'portal-panel-content';
	dialog.appendChild(header);
	dialog.appendChild(content);
	scrollbar.className = 'portal-panel-scrollbar';
	scrollbar.setAttribute('aria-hidden', 'true');
	scrollbar.appendChild(document.createElement('span'));
	dialog.appendChild(scrollbar);

	tab.type = 'button';
	tab.className = 'portal-tab portal-tab-' + side;
	tab.title = portalBody.getAttribute('data-lang-' + name);
	tab.setAttribute('aria-label', tab.title);
	tab.setAttribute('aria-haspopup', 'dialog');
	tab.setAttribute('aria-expanded', 'false');
	tab.innerHTML = '<i class="icon ' + (fromLeft ? 'fa-chevron-right' : 'fa-chevron-left') + '" aria-hidden="true"></i>';
	tab.addEventListener('click', open);

	content.addEventListener('scroll', function() {
		// The browser starts at the top again as soon as the panel is hidden
		if (dialog.open) {
			if (restoring) {
				applyPosition();
			} else {
				rememberPosition();
			}
			updateScrollbar();
		}
	}, {passive: true});
	['touchstart', 'pointerdown', 'wheel', 'keydown'].forEach(function(type) {
		dialog.addEventListener(type, stopRestoring, {passive: true});
	});
	// Modules are collapsed or load their content
	content.addEventListener('load', updateSize, true);
	window.addEventListener('resize', updateSize);
	if (window.ResizeObserver) {
		observer = new ResizeObserver(updateSize);
		observer.observe(content);
		new MutationObserver(function() {
			Array.prototype.forEach.call(content.children, function(element) {
				observer.observe(element);
			});
		}).observe(content, {childList: true});
	}
	window.addEventListener('pagehide', function() {
		if (dialog.open) {
			savePosition();
		}
	});
	window.addEventListener('pageshow', function(event) {
		// The page has been kept while another one was visible
		if (event.persisted) {
			// Safari has already moved the column to the top
			loadPosition();
			if (dialog.open) {
				restorePosition();
				window.requestAnimationFrame(updateSize);
				window.setTimeout(updateSize, 100);
			}
		}
	});
	dialog.addEventListener('close', function() {
		stopRestoring();
		savePosition();
		saveState(false);
		if (animation) {
			animation.cancel();
			animation = null;
		}
		dialog.classList.remove('portal-moving');
		setProgress(1);
		document.documentElement.style.overflow = '';
		tab.setAttribute('aria-expanded', 'false');
	});
	// Back button of the phone
	dialog.addEventListener('cancel', function(event) {
		event.preventDefault();
		close();
	});
	// Browsers limit how often the event above can be stopped, therefore handle Esc on its own
	dialog.addEventListener('keydown', function(event) {
		if (event.key === 'Escape') {
			event.preventDefault();
			close();
		}
	});
	dialog.addEventListener('click', function(event) {
		var box = dialog.getBoundingClientRect();
		// Click on the backdrop. Clicks caused by the keyboard do not have a position.
		if (event.target === dialog && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom)) {
			close();
		}
	});

	portalBody.appendChild(tab);
	portalBody.appendChild(dialog);

	return {
		name: name,
		side: side,
		dialog: dialog,
		content: content,
		tab: tab,
		sign: sign,
		show: show,
		settle: settle,
		setProgress: setProgress,
		isMoving: function() {
			return !!animation;
		}
	};
}

/**
 * Is there something else below the finger that has to be moved to the side?
 */
function isSwipeable(target) {
	var element, overflow;

	if (!target.closest || target.closest('input, textarea, select, video, audio, [contenteditable], [draggable=true]')) {
		return true;
	}
	for (element = target; element && element !== document.body; element = element.parentElement) {
		if (element.scrollWidth > element.clientWidth + 1) {
			overflow = window.getComputedStyle(element).overflowX;
			if (overflow === 'auto' || overflow === 'scroll') {
				return true;
			}
		}
	}
	return false;
}

/**
 * Pull the columns over the page with a finger and push them back again
 */
function initSwipe() {
	var root = document.documentElement,
		swipe = null;

	/**
	 * The browser has to be able to scroll to the side if a page is too wide, e.g. because of a large table
	 */
	function checkWidth() {
		root.classList.toggle('portal-swipe', root.scrollWidth <= root.clientWidth + PAGE_TOLERANCE);
	}
	checkWidth();
	window.addEventListener('load', checkWidth);
	window.addEventListener('resize', checkWidth);

	function getOpenPanel() {
		return panels.filter(function(panel) {
			return panel.dialog.open;
		})[0];
	}

	document.addEventListener('touchstart', function(event) {
		var touch = event.touches[0],
			selection = window.getSelection && window.getSelection();

		swipe = null;
		if (event.touches.length > 1 || document.querySelector('dialog[open]:not(.portal-panel)') ||
			!root.classList.contains('portal-swipe') || touch.clientX < SCREEN_EDGE || touch.clientX > window.innerWidth - SCREEN_EDGE ||
			(selection && !selection.isCollapsed) || (window.visualViewport && window.visualViewport.scale > 1.05) || isSwipeable(event.target)) {
			return;
		}
		swipe = {x: touch.clientX, y: touch.clientY, time: event.timeStamp, panel: getOpenPanel(), active: false, progress: 0, speed: 0};
		swipe.wasOpen = !!swipe.panel;
	}, {passive: true});

	document.addEventListener('touchmove', function(event) {
		if (!swipe) {
			return;
		}

		var touch = event.touches[0],
			x = touch.clientX - swipe.x,
			y = touch.clientY - swipe.y,
			previous = swipe.progress;

		if (!swipe.active) {
			if (Math.abs(x) < SWIPE_START && Math.abs(y) < SWIPE_START) {
				return;
			}
			// The page is scrolled
			if (Math.abs(x) < Math.abs(y) * 1.5) {
				swipe = null;
				return;
			}
			if (!swipe.wasOpen) {
				swipe.panel = panels.filter(function(panel) {
					return !panel.tab.hidden && panel.sign * x < 0;
				})[0];
			} else if (swipe.panel.sign * x < 0) {
				swipe.panel = null;
			}
			if (!swipe.panel || swipe.panel.isMoving()) {
				swipe = null;
				return;
			}
			swipe.active = true;
			// Start at the finger without a jump
			swipe.x = touch.clientX;
			x = 0;
			previous = swipe.progress = swipe.wasOpen ? 1 : 0;
			swipe.panel.setProgress(swipe.progress);
			swipe.panel.show();
			swipe.width = swipe.panel.dialog.offsetWidth;
		}

		swipe.progress = Math.max(0, Math.min(1, (swipe.wasOpen ? 1 : 0) - swipe.panel.sign * x / swipe.width));
		swipe.speed = (swipe.progress - previous) / Math.max(1, event.timeStamp - swipe.time);
		swipe.time = event.timeStamp;
		swipe.panel.setProgress(swipe.progress);
	}, {passive: true});

	function end(event) {
		var current = swipe;
		swipe = null;
		if (!current || !current.active) {
			return;
		}
		if (event.type === 'touchcancel') {
			current.panel.settle(current.wasOpen);
		} else if (Math.abs(current.speed) > 0.0008 && event.timeStamp - current.time < 100) {
			// A quick swipe does not have to be long
			current.panel.settle(current.speed > 0);
		} else {
			current.panel.settle(current.progress > (current.wasOpen ? 0.7 : 0.3));
		}
	}
	document.addEventListener('touchend', end, {passive: true});
	document.addEventListener('touchcancel', end, {passive: true});
}

/**
 * Compact layout: There is no space for the columns on small screens, they are swiped in from the sides
 */
function initPanels() {
	var rtl = document.body.classList.contains('rtl'),
		isPortal = portalBody.classList.contains('portal-page'),
		modules = [],
		lastScroll = window.pageYOffset;

	// The columns are for phones and tablets only, the window of a computer might be small as well
	if (portalBody.classList.contains('portal-mobile-only') && !window.navigator.maxTouchPoints) {
		return;
	}
	if (!portalBody.classList.contains('portal-compact') || !document.createElement('dialog').showModal || !window.matchMedia) {
		return;
	}

	/**
	 * Get the panel of a module at the current size of the window
	 */
	function getPanel(module, column) {
		var list = module.classList,
			isRight = column.id === 'portal-right';

		if (!matches(TABLET) && (isPortal || !isTablet())) {
			// Only the right column is missing if there is not enough space for both of them next to the content of the board
			return !isPortal && isRight && matches(SMALL_DESKTOP) && portalBody.classList.contains('portal-has-left') &&
				!portalBody.classList.contains('portal-left-mobile') && !portalBody.classList.contains('portal-mobile-only') &&
				!list.contains('portal-desktop-hidden') ? panels[1] : null;
		}
		if (list.contains('portal-mobile-left')) {
			return panels[0];
		}
		return list.contains('portal-mobile-right') ? panels[1] : null;
	}

	/**
	 * Move a module without loading its frames again, if this is supported by the browser
	 */
	function move(parent, module, before) {
		if (parent.moveBefore) {
			try {
				parent.moveBefore(module, before);
				return;
			} catch (e) {}
		}
		parent.insertBefore(module, before);
	}

	function update() {
		// Modules of the columns that stay on the page look like the ones in the panels
		portalBody.classList.toggle('portal-touch', matches(PHONE));
		panels.forEach(function(panel) {
			panel.last = null;
		});
		modules.forEach(function(entry) {
			var panel = getPanel(entry.module, entry.column);

			if (panel) {
				if (entry.module.parentNode !== panel.content) {
					move(panel.content, entry.module, panel.last ? panel.last.nextSibling : panel.content.firstChild);
				}
				panel.last = entry.module;
			} else if (entry.module.parentNode !== entry.column) {
				move(entry.column, entry.module, entry.position);
			}
		});
		panels.forEach(function(panel) {
			panel.tab.hidden = !panel.last;
			if (!panel.last && panel.dialog.open) {
				panel.dialog.close();
			}
		});
	}

	each(portalBody, '.portal-module', function(module) {
		// There is nothing to show, e.g. the login form on the login page
		if (!module.children.length) {
			return;
		}
		var position = document.createComment('');
		module.parentNode.insertBefore(position, module.nextSibling);
		modules.push({module: module, column: module.parentNode, position: position});
	});

	// The order on phones and tablets might be another one
	modules.sort(function(a, b) {
		return (a.module.style.getPropertyValue('--portal-position') || 0) - (b.module.style.getPropertyValue('--portal-position') || 0);
	});

	panels = [createPanel('left', !rtl), createPanel('right', rtl)];
	update();
	initSwipe();

	[PHONE, TABLET, SMALL_DESKTOP].forEach(function(query) {
		var list = window.matchMedia(query);
		if (list.addEventListener) {
			list.addEventListener('change', update);
		}
	});

	var mouse = window.matchMedia('(hover: hover) and (pointer: fine)');

	function hideTabs(hide) {
		panels.forEach(function(panel) {
			// Without a touchscreen, the tabs are the only way to open the columns
			panel.tab.classList.toggle('portal-away', hide && !mouse.matches);
		});
	}

	// Do not cover the text while reading, the tabs are back as soon as the page is scrolled up
	window.addEventListener('scroll', function() {
		var scroll = Math.max(0, window.pageYOffset),
			atEnd = scroll + window.innerHeight >= document.documentElement.scrollHeight - 40;
		if (Math.abs(scroll - lastScroll) > 10 || atEnd) {
			hideTabs(scroll > lastScroll && scroll > 100 && !atEnd);
			lastScroll = scroll;
		}
	}, {passive: true});
	// The keyboard needs the space while writing
	['focusin', 'focusout'].forEach(function(name) {
		document.addEventListener(name, function(event) {
			if (event.target.matches && event.target.matches('textarea, input:not([type=checkbox]):not([type=radio]):not([type=submit]):not([type=button])')) {
				hideTabs(name === 'focusin');
			}
		});
	});
}

/**
 * The page is loaded again because of a setting. It should look like it has been before.
 */
function rememberPage() {
	var open = panels.filter(function(panel) {
		return panel.dialog.open;
	})[0];

	try {
		window.sessionStorage.setItem(REOPEN_KEY, JSON.stringify({side: open ? open.side : '', top: window.pageYOffset, time: Date.now()}));
	} catch (e) {
		// The page starts at the top
	}
}

/**
 * Open the panel again that was open when the page was left. This is only necessary if the browser loads the page again.
 */
function reopenPanel() {
	var entry = window.performance && window.performance.getEntriesByType && window.performance.getEntriesByType('navigation')[0],
		page = null,
		side = '';

	try {
		page = JSON.parse(window.sessionStorage.getItem(REOPEN_KEY));
		window.sessionStorage.removeItem(REOPEN_KEY);
	} catch (e) {
		// There is nothing to open
	}
	if (page && Date.now() - page.time < REOPEN_TIME) {
		side = page.side;
		window.scrollTo(0, page.top);
	} else if (entry && (entry.type === 'back_forward' || entry.type === 'reload') && window.history.state) {
		side = window.history.state.portalPanel;
	}
	panels.forEach(function(panel) {
		if (!panel.tab.hidden && panel.side === side) {
			panel.setProgress(1);
			panel.show();
		}
	});
}

setColors();
initPanels();
each(document, '.portal-module', initCollapse);
each(document, '.portal-carousel', initCarousel);
each(document, '.portal-recent', initTabs);
each(document, IMAGES, initImage);
each(document, '.portal-language-select', initLanguageSelect);
reopenPanel();
each(document, '[data-portal-interval]', initRandomImages);
document.addEventListener('change', handleChange);
document.addEventListener('click', handleClick);
document.addEventListener('submit', handleSubmit);

})();
