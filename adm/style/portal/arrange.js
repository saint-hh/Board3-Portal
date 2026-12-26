(function($) { // Avoid conflicts with other libraries

"use strict";

var $form = $('#acp_portal_modules[data-place-url]'),
	$dragged = null;

/**
 * Get the rows of the modules in a column without the one that is dragged.
 */
function getRows($column) {
	return $column.find('.portal-module-row').closest('tr').not($dragged);
}

/**
 * Get the position in a column the pointer is at.
 */
function getPosition($column, y) {
	return getRows($column).filter(function() {
		var box = this.getBoundingClientRect();
		return y > box.top + box.height / 2;
	}).length;
}

function clearMarks() {
	$form.find('.portal-drop-before, .portal-drop-after').removeClass('portal-drop-before portal-drop-after');
}

/**
 * Show where the module gets dropped.
 */
function markPosition($column, position) {
	var $rows = getRows($column);

	clearMarks();
	if (position < $rows.length) {
		$rows.eq(position).addClass('portal-drop-before');
	} else {
		($rows.length ? $rows.last() : $column.find('tr').last()).addClass('portal-drop-after');
	}
}

function endDrag() {
	clearMarks();
	$form.removeClass('portal-dragging').find('.portal-drop-allowed').removeClass('portal-drop-allowed');
	if ($dragged) {
		$dragged.removeClass('portal-dragged');
		$dragged = null;
	}
}

/**
 * Store the new position. The page is only loaded again if the column has been changed, the module gets other buttons then.
 * The first change for phones and tablets also changes the text above.
 */
function place($row, $column, position) {
	var $source = $row.closest('.portal-modules-column'),
		isSameColumn = $source[0] === $column[0],
		$rows = getRows($column);

	if (position < $rows.length) {
		$row.insertBefore($rows.eq(position));
	} else {
		$row.insertAfter($rows.length ? $rows.last() : $column.find('tr').last());
	}
	$column.find('.module-overview-empty').remove();
	$form.find('.portal-modules-overview').first().trigger('portal-moved');

	$.ajax({
		url: $form.attr('data-place-url'),
		type: 'POST',
		dataType: 'json',
		data: {module_id: $row.attr('data-module-id'), column: $column.attr('data-column'), position: position}
	}).done(function(res) {
		if (res && res.success) {
			if (!isSameColumn || $form.attr('data-reload')) {
				window.location.reload();
			}
		} else {
			phpbb.alert((res && res.MESSAGE_TITLE) || '', (res && res.MESSAGE_TEXT) || '');
		}
	}).fail(function() {
		window.location.reload();
	});
}

$form.find('.portal-module-row').closest('tr').attr('draggable', 'true').find('a, img').attr('draggable', 'false');

$form.on('dragstart', 'tr[data-module-id]', function(event) {
	var columns = $(this).attr('data-columns').split(',');

	$dragged = $(this).addClass('portal-dragged');
	event.originalEvent.dataTransfer.effectAllowed = 'move';
	// Firefox needs any data
	event.originalEvent.dataTransfer.setData('text/plain', $(this).find('.portal-module-name').text().trim());

	$form.addClass('portal-dragging').find('.portal-modules-column').each(function() {
		$(this).toggleClass('portal-drop-allowed', columns.indexOf($(this).attr('data-column')) !== -1);
	});
}).on('dragover', '.portal-drop-allowed', function(event) {
	event.preventDefault();
	event.originalEvent.dataTransfer.dropEffect = 'move';
	markPosition($(this), getPosition($(this), event.originalEvent.clientY));
}).on('dragleave', '.portal-drop-allowed', function(event) {
	if (!this.contains(event.relatedTarget)) {
		clearMarks();
	}
}).on('drop', '.portal-drop-allowed', function(event) {
	var $row = $dragged,
		position = getPosition($(this), event.originalEvent.clientY);

	event.preventDefault();
	if ($row) {
		var $all = $(this).find('.portal-module-row').closest('tr'),
			isUnchanged = $row.closest('.portal-modules-column')[0] === this && $all.index($row) === position;

		if (!isUnchanged) {
			place($row, $(this), position);
		}
		endDrag();
	}
}).on('dragend', endDrag);

})(jQuery);
