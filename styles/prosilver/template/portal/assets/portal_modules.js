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
	IMAGES = '.portal-carousel-slide > img, .portal-thumbnail > img',
	portalBody = document.getElementById('portal-body');

if (!portalBody) {
	return;
}

/**
 * Run callback for all elements matching the selector
 */
function each(parent, selector, callback) {
	Array.prototype.forEach.call(parent.querySelectorAll(selector), callback);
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
	if (!portalBody.hasAttribute('data-portal-collapse') || module.classList.contains('portal-module-no-title')) {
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
		var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
			start = block.offsetHeight,
			end;

		if (animation) {
			animation.cancel();
		}
		block.classList.toggle('portal-collapsed', collapsed);
		if (reducedMotion || !block.animate) {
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
		button.setAttribute('aria-label', text);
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
	update(!!getCollapsed()[id]);
	block.classList.toggle('portal-collapsed', !!getCollapsed()[id]);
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
		module.innerHTML = newModule.innerHTML;
		module.classList.remove('portal-loading');
		initCollapse(module);
		each(module, '.portal-carousel', initCarousel);
		each(module, IMAGES, initImage);

		// Do not lose the position of keyboard users
		var target = focus && module.querySelector(focus);
		if (!target) {
			target = module;
			module.setAttribute('tabindex', '-1');
		}
		target.focus({preventScroll: true});
		contentLoaded(module);
	}).catch(function(error) {
		module.classList.remove('portal-loading');
		if (error.data && window.phpbb && window.phpbb.alert) {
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
			window.history.replaceState(null, '', link.href);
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
		calendar = link.closest('.portal-calendar-go-previous, .portal-calendar-go-next'),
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
			load('.portal-reload-link');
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
 * Vote without loading the page again
 */
function handleSubmit(event) {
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
		reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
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
	function check() {
		// Images that have been postponed by the browser do not have a size yet
		if (!image.complete || !image.currentSrc) {
			return;
		}

		if (!image.naturalWidth) {
			// Slides have got a background, a thumbnail does not make sense without image
			(image.closest('.portal-thumbnail') || image).hidden = true;
			if (image.closest('.portal-carousel')) {
				image.parentNode.classList.add('portal-carousel-no-image');
			}
		} else if (image.clientWidth && image.naturalWidth < image.clientWidth * 0.6) {
			image.classList.add('portal-image-small');
			if (image.closest('.portal-carousel')) {
				image.parentNode.style.setProperty('--portal-carousel-image', 'url(' + JSON.stringify(image.currentSrc) + ')');
			}
		}
	}

	image.addEventListener('load', check);
	image.addEventListener('error', check);
	check();
}

/**
 * Stay on the current page after changing the language
 */
function initLanguageSelect(form) {
	function submit(event) {
		var url = new URL(window.location.href);
		if (event) {
			event.preventDefault();
		}
		url.searchParams.set('language', form.elements.language.value);
		if (form.elements.portal_language_hash) {
			url.searchParams.set('portal_language_hash', form.elements.portal_language_hash.value);
		}
		window.location.href = url.href;
	}

	form.addEventListener('submit', submit);
}

each(document, '.portal-module', initCollapse);
each(document, '.portal-carousel', initCarousel);
each(document, IMAGES, initImage);
each(document, '.portal-language-select', initLanguageSelect);
document.addEventListener('click', handleClick);
document.addEventListener('submit', handleSubmit);

})();
