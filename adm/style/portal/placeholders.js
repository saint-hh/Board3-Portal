/**
*
* @package Board3 Portal v3.3 - insert placeholders into texts
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

(function() {

"use strict";

document.addEventListener('click', function(event) {
	var placeholder = event.target.getAttribute('data-placeholder'),
		box = event.target.closest('.portal-placeholders'),
		textarea,
		text;

	if (!placeholder || !box) {
		return;
	}

	textarea = document.getElementById(box.getAttribute('data-textarea'));
	text = placeholder.replace('%d', box.querySelector('select').value);
	textarea.setRangeText(text, textarea.selectionStart, textarea.selectionEnd, 'end');
	textarea.focus();
});

})();
