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
	PHONE = '(max-width: 700px)',
	SWIPE_DISTANCE = 80,
	// Unread topics are only counted again after this time (milliseconds)
	COUNT_TIME = 60000,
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

function hasReducedMotion() {
	return !!window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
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
		document.documentElement.style.overflow = '';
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

/* ---------- bar ---------- */

function setCount(count) {
	var badge = bar.querySelector('[data-portal-bar="feed"] .portal-count');
	badge.hidden = !count;
	badge.textContent = count > 99 ? '99+' : count;
}

/**
 * Number of unread topics. It is loaded after the page, therefore the page itself is not slowed down.
 */
function loadCount(force) {
	var url = root.getAttribute('data-count-url'),
		key = 'board3_portal_count_' + root.getAttribute('data-user'),
		cache = read('sessionStorage', key);

	if (!bar || !url || !isPhone()) {
		return;
	}
	if (cache) {
		setCount(cache.count);
		if (!force && Date.now() - cache.time < COUNT_TIME) {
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
			active = link.classList.contains('portal-active') || linkPath === path || (name === 'index' && /\/(viewforum|viewtopic|posting)\.\w+$/.test(path));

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

	each(root, '.portal-sheet', function(dialog) {
		initSheet(dialog);
	});
	each(bar, '[data-portal-sheet]', function(button) {
		var dialog = document.getElementById(button.getAttribute('data-portal-sheet'));
		button.addEventListener('click', function() {
			dialog.portalOpen();
		});
	});

	window.addEventListener('scroll', function() {
		var scroll = Math.max(0, window.pageYOffset),
			atEnd = scroll + window.innerHeight >= document.documentElement.scrollHeight - 40;
		if (Math.abs(scroll - lastScroll) > 10 || atEnd) {
			bar.classList.toggle('portal-away', scroll > lastScroll && scroll > 100 && !atEnd);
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

	loadCount();
	// Pages that are restored by the browser after going back show old numbers
	window.addEventListener('pageshow', function(event) {
		if (event.persisted) {
			loadCount(true);
		}
	});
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
		var isIos = /iPhone|iPad|iPod/.test(window.navigator.userAgent) || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
		showToast(lang(isIos ? 'ios' : 'other'), '', '', 10000);
	});
}

/* ---------- cards ---------- */

function initImages(parent) {
	each(parent, '.portal-card-image img', function(image) {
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
			return;
		}
		more.classList.add('portal-loading');
		window.fetch(more.querySelector('a').href, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}}).then(function(response) {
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
		loadCount(true);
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
	});

	var active = feed.querySelector('.portal-feed-tabs .portal-active');
	if (active) {
		active.parentNode.scrollLeft = active.offsetLeft - 60;
	}
}

/* ---------- reply ---------- */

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
 * Reply without leaving the page. The form of phpBB is loaded in the background and sent again,
 * therefore all permissions, limits and other extensions still work.
 */
function openReply(link) {
	var url = link.href,
		draftKey = 'board3_portal_draft_' + url.replace(/[?&]sid=\w+/, '').replace(/^.*[?&]t=(\d+).*$/, '$1'),
		dialog = create('dialog', 'portal-sheet'),
		content = create('div', 'portal-sheet-content'),
		form = null,
		formTime = 0,
		photos = [],
		// The server has to handle one request after the other, each answer contains the data for the next one
		queue = Promise.resolve(),
		busy = 0,
		sending = false,
		text, message, list, add, input, send;

	content.innerHTML = '<h3></h3><p class="portal-reply-topic"></p><textarea class="portal-reply-text"></textarea>' +
		'<p class="portal-reply-message" role="alert" hidden></p><div class="portal-reply-photos"></div>' +
		'<div class="portal-reply-buttons"><label class="portal-reply-add" hidden><i class="icon fa-camera fa-fw" aria-hidden="true"></i><span></span>' +
		'<input type="file" accept="image/*" multiple></label><button type="button" class="portal-button" disabled></button></div>';
	content.querySelector('h3').textContent = lang('reply');
	content.querySelector('.portal-reply-topic').textContent = link.getAttribute('data-portal-reply');
	text = content.querySelector('textarea');
	text.placeholder = lang('placeholder');
	text.setAttribute('aria-label', lang('reply'));
	text.value = read('sessionStorage', draftKey) || '';
	message = content.querySelector('.portal-reply-message');
	list = content.querySelector('.portal-reply-photos');
	add = content.querySelector('.portal-reply-add');
	add.querySelector('span').textContent = lang('photo');
	input = add.querySelector('input');
	send = content.querySelector('.portal-button');
	send.textContent = lang('send');
	dialog.setAttribute('aria-label', lang('reply'));
	dialog.appendChild(content);
	root.appendChild(dialog);

	function leave() {
		// Something is needed that is only available on the page of phpBB, e.g. signing in or a CAPTCHA
		window.location.href = url;
	}

	function update() {
		send.disabled = !form || !!busy || sending || !(text.value.trim() || photos.length);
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
		return response.text().then(function(html) {
			var page = new DOMParser().parseFromString(html, 'text/html'),
				newForm = page.getElementById('postform'),
				error = page.querySelector('#postform .error, .error');

			if (newForm) {
				form = newForm;
				formTime = Date.now();
			}
			return {page: page, form: newForm, error: newForm && error ? error.textContent.trim() : '', url: response.url};
		});
	}

	function request(name, value, file) {
		return wait(Math.max(0, FORM_TIME - (Date.now() - formTime))).then(function() {
			var data = new FormData(form);
			data.delete('fileupload');
			data.set('message', text.value);
			data.set(name, value);
			if (file) {
				data.set('fileupload', file, file.name);
			}
			return window.fetch(new URL(form.getAttribute('action'), url).href, {method: 'POST', body: data, credentials: 'same-origin'});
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
		var card = link.closest('.portal-card'),
			info = result.page.querySelector('#message p');

		write('sessionStorage', draftKey, null);
		text.value = '';
		dialog.portalClose();
		if (/\/viewtopic\./.test(result.url)) {
			showToast(lang('sent'), result.url, lang('view'));
		} else {
			// E.g. posts that have to be approved
			showToast(info && info.firstChild ? info.firstChild.textContent.trim() : lang('sent'));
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
			loadCount(true);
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
	input.addEventListener('change', function() {
		showMessage('');
		Array.prototype.forEach.call(input.files, addPhoto);
		input.value = '';
	});

	initSheet(dialog, function() {
		dialog.remove();
	});
	dialog.portalOpen();
	text.focus();

	window.fetch(url, {credentials: 'same-origin'}).then(parse).then(function() {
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
	}).catch(leave);
}

function initReply() {
	if (!window.fetch || !window.FormData || !window.URL || !document.createElement('dialog').showModal) {
		return;
	}
	document.addEventListener('click', function(event) {
		var link = event.target.closest('a[data-portal-reply]');
		if (link && isPhone() && !event.defaultPrevented && !event.button && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
			event.preventDefault();
			openReply(link);
		}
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
	if (!topic || !isPhone() || (isLastPage && isFirstPage && posts.length < 8)) {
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
if (bar) {
	initBar();
}
initApp();
if (feed) {
	initFeed();
}
initReply();
initResume();

})();
