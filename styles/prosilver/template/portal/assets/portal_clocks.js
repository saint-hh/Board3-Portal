/**
*
* @package Board3 Portal v3.3 - Clocks
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

(function() {

'use strict';

var NAMESPACE = 'http://www.w3.org/2000/svg',
	ACCENT = 'var(--portal-tab-background, #0076b1)',
	FONT = 'system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif',
	// Lit segments of the digits 0 to 9: top, top right, bottom right, bottom, bottom left, top left, middle
	SEGMENTS = [63, 6, 91, 79, 102, 109, 125, 7, 127, 111],
	reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
	clocks = [],
	timer = null,
	faces;

/**
 * Add an element to a drawing
 *
 * @param {Element} parent Parent element
 * @param {string} name Name of the element
 * @param {object} attributes Attributes, colours have to be set with "style" to support variables
 * @param {string} [text] Text
 * @returns {Element} Element
 */
function add(parent, name, attributes, text) {
	var element = document.createElementNS(NAMESPACE, name);

	Object.keys(attributes).forEach(function(key) {
		element.setAttribute(key, attributes[key]);
	});
	if (text !== undefined) {
		element.textContent = text;
	}
	parent.appendChild(element);
	return element;
}

function pad(number) {
	return (number < 10 ? '0' : '') + number;
}

function getTime(date, seconds) {
	return pad(date.getHours()) + ':' + pad(date.getMinutes()) + (seconds ? ':' + pad(date.getSeconds()) : '');
}

function getDate(date) {
	try {
		return date.toLocaleDateString(document.documentElement.lang || undefined, {weekday: 'long', day: 'numeric', month: 'long'});
	} catch (error) {
		return date.toLocaleDateString();
	}
}

function addText(svg, x, y, size, style, text) {
	return add(svg, 'text', {
		x: x,
		y: y,
		'text-anchor': 'middle',
		style: 'fill: currentColor; font: 600 ' + size + 'px ' + FONT + '; font-variant-numeric: tabular-nums; ' + (style || '')
	}, text);
}

/**
 * Add a line that starts near the centre of an analog clock and points to the top
 */
function addHand(svg, length, width, color, tail, cap) {
	var hand = add(svg, 'line', {
		x1: 50,
		y1: 50 + (tail || 0),
		x2: 50,
		y2: 50 - length,
		'stroke-width': width,
		'stroke-linecap': cap || 'round',
		style: 'stroke: ' + color + '; transform-origin: 50px 50px;'
	});

	return function(angle, animate) {
		hand.style.transition = animate && !reducedMotion ? 'transform 0.2s cubic-bezier(0.4, 2.1, 0.6, 1)' : 'none';
		hand.style.transform = 'rotate(' + angle + 'deg)';
	};
}

/**
 * Add the hands of an analog clock
 *
 * @param {Element} svg Drawing
 * @param {Array} hour Arguments of the hour hand, see addHand()
 * @param {Array} minute Arguments of the minute hand
 * @param {Array} second Arguments of the second hand
 * @returns {Function} Function that shows a time
 */
function addHands(svg, hour, minute, second) {
	var hands = [hour, minute, second].map(function(options) {
		return addHand.apply(null, [svg].concat(options));
	});

	return function(date, first) {
		// Local time in seconds, it always increases so the hands do not turn back at 12
		var seconds = Math.floor(date.getTime() / 1000) - date.getTimezoneOffset() * 60;

		// Large angles are not precise enough
		seconds %= 86400 * 1000;
		hands[0](seconds / 120, false);
		hands[1](Math.floor(seconds / 60) * 6, !first);
		hands[2](seconds * 6, !first);
	};
}

function addTicks(svg, count, skip, from, to, width, color, cap) {
	for (var i = 0; i < count; i++) {
		if (!skip || i % skip) {
			add(svg, 'line', {
				x1: 50,
				y1: 50 - from,
				x2: 50,
				y2: 50 - to,
				'stroke-width': width,
				'stroke-linecap': cap || 'butt',
				transform: 'rotate(' + (i * 360 / count) + ' 50 50)',
				style: 'stroke: ' + color
			});
		}
	}
}

/**
 * All clocks. The functions draw the clock and return a function that shows a time.
 */
faces = {
	// The regular clock of the portal uses its own script, this is the preview for the ACP
	flip: {
		size: [150, 56],
		draw: function(svg) {
			var texts = [27, 75, 123].map(function(x) {
				var text;

				add(svg, 'rect', {x: x - 21, y: 9, width: 42, height: 38, rx: 4, style: 'fill: #e4e4e4; stroke: #888;'});
				text = addText(svg, x, 38, 29, 'fill: #222; font-weight: 700;');
				add(svg, 'line', {x1: x - 21, y1: 28, x2: x + 21, y2: 28, style: 'stroke: #888;'});
				return text;
			});

			return function(date) {
				[date.getHours(), date.getMinutes(), date.getSeconds()].forEach(function(value, i) {
					texts[i].textContent = pad(value);
				});
			};
		}
	},

	digital: {
		size: [160, 68],
		draw: function(svg) {
			var time = addText(svg, 66, 40, 42, 'font-weight: 300; letter-spacing: -1px;'),
				seconds = addText(svg, 138, 40, 17, 'fill: ' + ACCENT + ';'),
				day = addText(svg, 80, 61, 11, 'font-weight: 400; opacity: 0.75;');

			return function(date) {
				time.textContent = getTime(date);
				seconds.textContent = pad(date.getSeconds());
				day.textContent = getDate(date);
			};
		}
	},

	segment: {
		size: [160, 52],
		draw: function(svg) {
			var digits,
				dots = [];

			add(svg, 'rect', {x: 1, y: 1, width: 158, height: 50, rx: 7, style: 'fill: #15181c;'});
			digits = [9, 32, 62, 85, 116, 135].map(function(x, i) {
				var scale = i < 4 ? 1 : 0.8,
					group = add(svg, 'g', {transform: 'translate(' + x + ' ' + (i < 4 ? 9 : 15.8) + ') scale(' + scale + ')'});

				return ['3 0h12l-2.6 3h-6.8z', '16 1v15l-1.4 .8L13 15V4z', '16 18v15l-3-3V19l1.6-1.8z', '3 34h12l-2.6-3H5.6z',
					'2 18v15l3-3V19l-1.6-1.8z', '2 1v15l1.4 .8L5 15V4z', '4.4 17l1.6-1.5h6l1.6 1.5L12 18.5H6z'].map(function(path) {
					return add(group, 'path', {d: 'M' + path, style: 'fill: #ff5a4d;'});
				});
			});
			[20, 32].forEach(function(y) {
				dots.push(add(svg, 'circle', {cx: 56.5, cy: y, r: 2, style: 'fill: #ff5a4d;'}));
			});

			return function(date) {
				var time = getTime(date, true).replace(/:/g, '');

				digits.forEach(function(segments, i) {
					segments.forEach(function(segment, bit) {
						segment.style.opacity = SEGMENTS[time[i]] & (1 << bit) ? 1 : 0.1;
					});
				});
				dots.forEach(function(dot) {
					dot.style.opacity = reducedMotion || date.getSeconds() % 2 === 0 ? 1 : 0.15;
				});
			};
		}
	},

	binary: {
		size: [160, 92],
		draw: function(svg) {
			var columns = [18, 40, 69, 91, 120, 142].map(function(x, i) {
				var dots = [];

				// The first digit needs less dots
				for (var bit = 0; bit < [2, 4, 3, 4, 3, 4][i]; bit++) {
					dots.push(add(svg, 'circle', {cx: x, cy: 68 - bit * 19, r: 7, style: 'fill: currentColor;'}));
				}
				return {dots: dots, text: addText(svg, x, 88, 10, 'font-weight: 400; opacity: 0.75;')};
			});

			return function(date) {
				var time = getTime(date, true).replace(/:/g, '');

				columns.forEach(function(column, i) {
					column.text.textContent = time[i];
					column.dots.forEach(function(dot, bit) {
						var active = time[i] & (1 << bit);

						dot.style.fill = active ? ACCENT : 'currentColor';
						dot.style.opacity = active ? 1 : 0.14;
					});
				});
			};
		}
	},

	rings: {
		size: [100, 100],
		draw: function(svg) {
			var rings = [46, 38.5, 31].map(function(radius, i) {
					var style = 'fill: none; stroke: ' + (i < 2 ? ACCENT : 'currentColor') + '; stroke-width: 5.5;',
						ring;

					add(svg, 'circle', {cx: 50, cy: 50, r: radius, style: style + ' stroke: currentColor; opacity: 0.12;'});
					ring = add(svg, 'circle', {
						cx: 50,
						cy: 50,
						r: radius,
						pathLength: 1,
						'stroke-linecap': 'round',
						transform: 'rotate(-90 50 50)',
						style: style + ' opacity: ' + [1, 0.65, 0.45][i] + ';'
					});
					return ring;
				}),
				time = addText(svg, 50, 55.5, 16);

			return function(date) {
				var seconds = date.getSeconds(),
					minutes = date.getMinutes() + seconds / 60;

				[(date.getHours() % 12 + minutes / 60) / 12, minutes / 60, seconds / 60].forEach(function(value, i) {
					rings[i].setAttribute('stroke-dasharray', value + ' 2');
					rings[i].style.visibility = value ? '' : 'hidden';
				});
				time.textContent = getTime(date);
			};
		}
	},

	analog: {
		size: [100, 100],
		draw: function(svg) {
			var update;

			add(svg, 'circle', {cx: 50, cy: 50, r: 48, style: 'fill: none; stroke: currentColor; stroke-width: 1.5; opacity: 0.25;'});
			addTicks(svg, 12, 3, 42, 39.5, 1.5, 'currentColor', 'round');
			addTicks(svg, 4, 0, 42, 36, 2.5, 'currentColor', 'round');
			update = addHands(svg, [23, 4, 'currentColor'], [35, 3, 'currentColor'], [39, 1.3, ACCENT, 9]);
			add(svg, 'circle', {cx: 50, cy: 50, r: 3.2, style: 'fill: ' + ACCENT + ';'});
			return update;
		}
	},

	numerals: {
		size: [100, 100],
		draw: function(svg) {
			var update;

			add(svg, 'circle', {cx: 50, cy: 50, r: 47.5, style: 'fill: #fffdf7; stroke: ' + ACCENT + '; stroke-width: 3;'});
			addTicks(svg, 60, 5, 44, 42.5, 0.6, '#555');
			addTicks(svg, 12, 0, 44, 41.5, 1.4, '#222');
			for (var i = 1; i <= 12; i++) {
				addText(svg, 50 + 34 * Math.sin(i * Math.PI / 6), 53.3 - 34 * Math.cos(i * Math.PI / 6), 9.5,
					'fill: #222; font-family: Georgia, "Times New Roman", serif; font-variant-numeric: lining-nums;', i);
			}
			update = addHands(svg, [20, 3, '#222', 5], [30, 2, '#222', 6], [36, 0.9, '#c0392b', 9]);
			add(svg, 'circle', {cx: 50, cy: 50, r: 2.4, style: 'fill: #c0392b;'});
			return update;
		}
	},

	station: {
		size: [100, 100],
		draw: function(svg) {
			var update;

			add(svg, 'circle', {cx: 50, cy: 50, r: 47, style: 'fill: #fff; stroke: #2b2f33; stroke-width: 4;'});
			addTicks(svg, 60, 5, 42.5, 39.5, 1.2, '#111');
			addTicks(svg, 12, 0, 42.5, 32.5, 3.6, '#111');
			update = addHands(svg, [26, 6, '#111', 9, 'butt'], [39, 4.6, '#111', 9, 'butt'], [40, 1.4, '#d32f2f', 13, 'butt']);
			add(svg, 'circle', {cx: 50, cy: 50, r: 2.6, style: 'fill: #d32f2f;'});
			return update;
		}
	},

	night: {
		size: [100, 100],
		draw: function(svg) {
			var update;

			add(svg, 'circle', {cx: 50, cy: 50, r: 48, style: 'fill: #12161c; stroke: #3a424d; stroke-width: 2;'});
			addTicks(svg, 60, 5, 43, 41.5, 0.7, '#77818d');
			addTicks(svg, 12, 3, 43, 38, 2, '#b9f5d0', 'round');
			[[50, 18.5, 12], [81.5, 53.6, 3], [50, 88.2, 6], [18.5, 53.6, 9]].forEach(function(numeral) {
				addText(svg, numeral[0], numeral[1], 11, 'fill: #b9f5d0;', numeral[2]);
			});
			update = addHands(svg, [21, 4, '#b9f5d0', 0], [32, 3, '#b9f5d0', 0], [38, 1.1, '#ff7a45', 9]);
			add(svg, 'circle', {cx: 50, cy: 50, r: 3, style: 'fill: #ff7a45;'});
			return update;
		}
	}
};

/**
 * Draw a clock
 *
 * @param {Element} element Element with the name of the clock
 */
function initClock(element) {
	var face = faces[element.getAttribute('data-portal-clock')],
		svg,
		update;

	if (!face || element.portalClock) {
		return;
	}

	svg = add(element, 'svg', {viewBox: '0 0 ' + face.size.join(' '), 'aria-hidden': 'true'});
	svg.style.cssText = 'display: block; width: 100%; max-width: ' + (face.size[0] === 100 ? 130 : 170) + 'px; margin: 0 auto; direction: ltr;';
	update = face.draw(svg);
	update(new Date(), true);
	element.portalClock = true;
	clocks.push({element: element, update: update});
}

/**
 * Update all clocks at the beginning of every second
 */
function tick(first) {
	var now = new Date();

	window.clearTimeout(timer);
	clocks = clocks.filter(function(clock) {
		return document.documentElement.contains(clock.element);
	});
	clocks.forEach(function(clock) {
		clock.update(now, first === true);
	});
	if (clocks.length && !document.hidden) {
		timer = window.setTimeout(tick, 1005 - now.getMilliseconds());
	}
}

/**
 * Show all clocks below the select box of the ACP
 *
 * @param {Element} select Select box
 */
function initPreview(select) {
	var list = document.createElement('div'),
		buttons;

	list.className = 'portal-clock-preview';
	buttons = [].map.call(select.options, function(option) {
		var button = document.createElement('button'),
			clock = document.createElement('span'),
			title = document.createElement('span');

		button.type = 'button';
		button.value = option.value;
		clock.setAttribute('data-portal-clock', option.value);
		title.textContent = option.text;
		button.appendChild(clock);
		button.appendChild(title);
		button.addEventListener('click', function() {
			select.value = option.value;
			mark();
		});
		list.appendChild(button);
		initClock(clock);
		return button;
	});

	function mark() {
		buttons.forEach(function(button) {
			button.setAttribute('aria-pressed', String(button.value === select.value));
		});
	}

	select.addEventListener('change', mark);
	select.form.addEventListener('reset', function() {
		window.setTimeout(mark);
	});
	select.parentNode.appendChild(list);
	mark();
}

[].forEach.call(document.querySelectorAll('[data-portal-clock]'), initClock);
[].forEach.call(document.querySelectorAll('select[id^="board3_clock_style_"]'), initPreview);
document.addEventListener('visibilitychange', function() {
	tick(true);
});
tick(true);

})();
