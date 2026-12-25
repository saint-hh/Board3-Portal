/**
*
* @package Board3 Portal v3.3 - javascript code of the image viewer
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

(function() {

"use strict";

var root = document.getElementById('portal-mobile'),
	TOUCH = '(max-width: 700px), (pointer: coarse)',
	// Images of the portal and images of posts
	PORTAL_IMAGES = '[data-portal-image]',
	POST_IMAGES = '.post .content img.postimage, .post .attachbox img.postimage',
	MIN_SIZE = 60,
	MAX_ZOOM = 5,
	TAP_ZOOM = 2.5,
	TAP_TIME = 300,
	SWIPE_START = 8,
	SWIPE_DISTANCE = 60,
	CLOSE_DISTANCE = 90;

if (!root || !root.hasAttribute('data-viewer') || !window.matchMedia || !document.createElement('dialog').showModal) {
	return;
}

function lang(key) {
	return root.getAttribute('data-lang-' + key) || '';
}

function limit(value, min, max) {
	return Math.max(min, Math.min(max, value));
}

/**
 * Get the data of an image
 *
 * @param {HTMLElement} element Element of the portal or image of a post
 * @return {Object|null} Null if there is nothing to show, e.g. for smilies and images with a link
 */
function getItem(element) {
	var image = element.matches('img') ? element : element.querySelector('img'),
		link = element.closest('a[href]'),
		post;

	if (!image || (image.complete && image.naturalWidth < MIN_SIZE)) {
		return null;
	}
	if (element.matches(PORTAL_IMAGES)) {
		return {
			element: element,
			url: new URL(element.getAttribute('data-portal-image') || image.currentSrc || image.src, window.location.href).href,
			preview: image.currentSrc || image.src,
			title: getTitle(element, image),
			link: link ? link.href : ''
		};
	}
	// Other extensions might have their own viewer
	if (element.closest('.signature, [data-lightbox], [data-fancybox], [data-fslightbox]')) {
		return null;
	}
	if (link && !link.closest('dl.thumbnail')) {
		return null;
	}
	post = element.closest('.post');
	return {
		element: element,
		url: link ? link.href : image.src,
		preview: image.src,
		title: image.alt === image.src || /^(image|bild)$/i.test(image.alt) ? '' : image.alt,
		link: post && post.id ? '#' + post.id : ''
	};
}

function getTitle(element, image) {
	var card = element.closest('.portal-card, .post'),
		title = card && card.querySelector('.portal-card-title, h3 a, h4 a');

	return (title ? title.textContent : element.title || image.alt).trim();
}

/**
 * Get all images that belong together
 */
function getItems(element) {
	var isPortal = element.matches(PORTAL_IMAGES),
		parent = isPortal ? element.closest('.portal-random-images, .portal-module, .portal-feed') : document;

	return Array.prototype.map.call((parent || document).querySelectorAll(isPortal ? PORTAL_IMAGES : POST_IMAGES), getItem).filter(Boolean);
}

function openViewer(items, index) {
	var dialog = document.createElement('dialog'),
		overflow = document.documentElement.style.overflow,
		slides = [],
		zoom = {scale: 1, x: 0, y: 0},
		gesture = null,
		lastTap = {time: 0, x: 0, y: 0},
		track, stage, counter, caption;

	dialog.className = 'portal-viewer';
	dialog.setAttribute('aria-label', lang('viewer'));
	dialog.innerHTML = '<div class="portal-viewer-header"><span class="portal-viewer-count" aria-live="polite"></span>' +
		'<button type="button" class="portal-viewer-close"><i class="icon fa-times fa-fw" aria-hidden="true"></i></button></div>' +
		'<div class="portal-viewer-stage"><div class="portal-viewer-track"></div>' +
		'<button type="button" class="portal-viewer-previous"><i class="icon fa-chevron-left fa-fw" aria-hidden="true"></i></button>' +
		'<button type="button" class="portal-viewer-next"><i class="icon fa-chevron-right fa-fw" aria-hidden="true"></i></button></div>' +
		'<div class="portal-viewer-footer"><span></span><a></a></div>';
	stage = dialog.querySelector('.portal-viewer-stage');
	track = dialog.querySelector('.portal-viewer-track');
	counter = dialog.querySelector('.portal-viewer-count');
	caption = dialog.querySelector('.portal-viewer-footer');
	caption.lastChild.textContent = lang('open');

	items.forEach(function() {
		var slide = document.createElement('div');
		slide.className = 'portal-viewer-slide';
		track.appendChild(slide);
		slides.push(slide);
	});

	/**
	 * Load an image, the preview is shown until the large one is available
	 */
	function load(position) {
		var slide = slides[position],
			item = items[position],
			image, large;

		if (!slide || slide.firstChild) {
			return;
		}
		image = document.createElement('img');
		image.alt = item.title;
		image.draggable = false;
		image.src = item.preview || item.url;
		slide.appendChild(image);
		if (image.src === item.url) {
			image.addEventListener('error', showError);
			return;
		}
		slide.classList.add('portal-loading');
		large = new Image();
		large.addEventListener('load', function() {
			image.src = item.url;
			slide.classList.remove('portal-loading');
		});
		large.addEventListener('error', function() {
			// The preview is better than nothing
			slide.classList.remove('portal-loading');
			if (!image.naturalWidth) {
				showError();
			}
		});
		large.src = item.url;

		function showError() {
			slide.textContent = lang('broken');
		}
	}

	function getImage() {
		return slides[index].querySelector('img');
	}

	/**
	 * Move the image, it always covers as much of the screen as possible
	 */
	function setZoom(scale, x, y) {
		var image = getImage(),
			maxX, maxY;

		if (!image) {
			return;
		}
		maxX = Math.max(0, (image.offsetWidth * scale - stage.clientWidth) / 2);
		maxY = Math.max(0, (image.offsetHeight * scale - stage.clientHeight) / 2);
		zoom = {scale: scale, x: limit(x, -maxX, maxX), y: limit(y, -maxY, maxY)};
		image.style.transform = scale === 1 ? '' : 'translate(' + zoom.x + 'px, ' + zoom.y + 'px) scale(' + scale + ')';
	}

	/**
	 * Zoom and keep the position below the finger
	 */
	function zoomTo(scale, point) {
		var ratio = scale / zoom.scale;
		setZoom(scale, point.x - (point.x - zoom.x) * ratio, point.y - (point.y - zoom.y) * ratio);
	}

	/**
	 * Position in relation to the center of the stage
	 */
	function getPoint(x, y) {
		var rect = stage.getBoundingClientRect();
		return {x: x - rect.left - rect.width / 2, y: y - rect.top - rect.height / 2};
	}

	function moveTrack(distance) {
		track.style.transform = 'translateX(calc(' + (-100 * index) + '% + ' + distance + 'px))';
	}

	function show(position) {
		if (getImage()) {
			setZoom(1, 0, 0);
		}
		index = limit(position, 0, items.length - 1);
		load(index);
		load(index + 1);
		load(index - 1);
		moveTrack(0);
		slides.forEach(function(slide, i) {
			slide.setAttribute('aria-hidden', i === index ? 'false' : 'true');
		});
		counter.textContent = items.length > 1 ? (index + 1) + ' / ' + items.length : '';
		caption.firstChild.textContent = items[index].title;
		caption.lastChild.hidden = !items[index].link;
		caption.lastChild.href = items[index].link || '#';
		dialog.querySelector('.portal-viewer-previous').hidden = index === 0;
		dialog.querySelector('.portal-viewer-next').hidden = index === items.length - 1;
	}

	function close() {
		dialog.close();
	}

	function toggleZoom(x, y) {
		track.classList.remove('portal-moving');
		if (zoom.scale > 1) {
			setZoom(1, 0, 0);
		} else {
			zoomTo(TAP_ZOOM, getPoint(x, y));
		}
	}

	function getPinch(touches) {
		return {
			distance: Math.hypot(touches[0].clientX - touches[1].clientX, touches[0].clientY - touches[1].clientY),
			point: getPoint((touches[0].clientX + touches[1].clientX) / 2, (touches[0].clientY + touches[1].clientY) / 2)
		};
	}

	/**
	 * Start a gesture, also if one of two fingers has been lifted
	 */
	function start(touches, moved) {
		track.classList.add('portal-moving');
		gesture = {
			type: touches.length > 1 ? 'pinch' : (zoom.scale > 1 ? 'pan' : ''),
			moved: moved,
			x: touches[0].clientX,
			y: touches[0].clientY,
			distance: 0,
			zoom: zoom,
			pinch: touches.length > 1 ? getPinch(touches) : null
		};
	}

	stage.addEventListener('touchstart', function(event) {
		if (!event.target.closest('button')) {
			start(event.touches, event.touches.length > 1);
		}
	}, {passive: true});

	stage.addEventListener('touchmove', function(event) {
		var x, y, pinch, scale, ratio;

		if (!gesture) {
			return;
		}
		if (event.cancelable) {
			event.preventDefault();
		}
		if (gesture.type === 'pinch') {
			if (event.touches.length > 1) {
				pinch = getPinch(event.touches);
				scale = limit(gesture.zoom.scale * pinch.distance / gesture.pinch.distance, 1, MAX_ZOOM);
				ratio = scale / gesture.zoom.scale;
				setZoom(scale, pinch.point.x - (gesture.pinch.point.x - gesture.zoom.x) * ratio, pinch.point.y - (gesture.pinch.point.y - gesture.zoom.y) * ratio);
			}
			return;
		}

		x = event.touches[0].clientX - gesture.x;
		y = event.touches[0].clientY - gesture.y;
		if (!gesture.moved && Math.abs(x) < SWIPE_START && Math.abs(y) < SWIPE_START) {
			return;
		}
		gesture.moved = true;
		if (gesture.type === 'pan') {
			setZoom(zoom.scale, gesture.zoom.x + x, gesture.zoom.y + y);
			return;
		}
		gesture.type = gesture.type || (Math.abs(x) > Math.abs(y) ? 'swipe' : 'close');
		if (gesture.type === 'swipe') {
			// There is nothing beyond the first and last image
			gesture.distance = (x > 0 && index === 0) || (x < 0 && index === items.length - 1) ? x / 4 : x;
			moveTrack(gesture.distance);
		} else {
			gesture.distance = Math.max(0, y);
			stage.style.transform = 'translateY(' + gesture.distance + 'px)';
			dialog.style.setProperty('--portal-viewer-opacity', 1 - limit(gesture.distance / 500, 0, 0.6));
		}
	}, {passive: false});

	stage.addEventListener('touchend', function(event) {
		var current = gesture,
			touch = event.changedTouches[0];

		if (!current) {
			return;
		}
		if (event.touches.length) {
			start(event.touches, true);
			return;
		}
		gesture = null;
		track.classList.remove('portal-moving');
		if (current.type === 'swipe') {
			show(Math.abs(current.distance) > SWIPE_DISTANCE ? index - Math.sign(current.distance) : index);
			return;
		}
		if (current.type === 'close') {
			if (current.distance > CLOSE_DISTANCE) {
				close();
			} else {
				reset();
			}
			return;
		}
		if (!current.moved) {
			// The browser must not add a click or a double click
			if (event.cancelable) {
				event.preventDefault();
			}
			if (event.timeStamp - lastTap.time < TAP_TIME && Math.hypot(touch.clientX - lastTap.x, touch.clientY - lastTap.y) < 40) {
				toggleZoom(touch.clientX, touch.clientY);
				lastTap.time = 0;
			} else {
				lastTap = {time: event.timeStamp, x: touch.clientX, y: touch.clientY};
			}
		}
	});
	stage.addEventListener('touchcancel', function() {
		gesture = null;
		track.classList.remove('portal-moving');
		reset();
		moveTrack(0);
	});

	function reset() {
		stage.style.transform = '';
		dialog.style.removeProperty('--portal-viewer-opacity');
	}

	stage.addEventListener('dblclick', function(event) {
		if (!event.target.closest('button')) {
			toggleZoom(event.clientX, event.clientY);
		}
	});
	[['close', close, 'close'], ['previous', function() {
		show(index - 1);
	}, 'previous'], ['next', function() {
		show(index + 1);
	}, 'next']].forEach(function(row) {
		var button = dialog.querySelector('.portal-viewer-' + row[0]);
		button.setAttribute('aria-label', lang(row[2]));
		button.addEventListener('click', row[1]);
	});
	caption.lastChild.addEventListener('click', function() {
		// Links to a post on the same page
		window.setTimeout(close, 0);
	});
	dialog.addEventListener('keydown', function(event) {
		var step = {ArrowLeft: -1, ArrowRight: 1}[event.key];
		if (step) {
			event.preventDefault();
			show(index + step);
		}
	});
	dialog.addEventListener('close', function() {
		document.documentElement.style.overflow = overflow;
		dialog.remove();
		items[index].element.scrollIntoView({block: 'nearest', inline: 'nearest'});
	});

	document.body.appendChild(dialog);
	document.documentElement.style.overflow = 'hidden';
	track.classList.add('portal-moving');
	dialog.showModal();
	show(index);
	// Do not animate the first position
	track.getBoundingClientRect();
	track.classList.remove('portal-moving');
}

// The images of phpBB have got a click handler of their own
document.addEventListener('click', function(event) {
	var element = event.target.closest && event.target.closest(PORTAL_IMAGES + ', ' + POST_IMAGES),
		items, index;

	if (!element || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !window.matchMedia(TOUCH).matches) {
		return;
	}
	items = getItems(element);
	index = items.findIndex(function(item) {
		return item.element === element;
	});
	if (index === -1) {
		return;
	}
	event.preventDefault();
	event.stopPropagation();
	openViewer(items, index);
}, true);

})();
