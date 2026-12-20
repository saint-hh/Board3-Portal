(function($) { // Avoid conflicts with other libraries

"use strict";

/**
 * Update move up / down icons in all module areas.
 */
function updateModuleMoveIcons() {

	$('table.portal-modules-overview').each(function() {

		var $rows = $(this).find('a[data-ajax="b3p_delete_module"]').closest('tr');

		$rows.each(function(index) {

			var $row = $(this);

			$row.find('i.fa-arrow-circle-up.acp-icon-disabled').closest('span').toggle(index === 0);
			$row.find('i.fa-arrow-circle-up.acp-icon-move-up').closest('span').toggle(index !== 0);

			$row.find('i.fa-arrow-circle-down.acp-icon-disabled').closest('span').toggle(index === $rows.length - 1);
			$row.find('i.fa-arrow-circle-down.acp-icon-move-down').closest('span').toggle(index !== $rows.length - 1);

		});
	});
}


/**
 * Get the alternating-row class from a row.
 */
function getRowStripe($row) {
	if ($row.hasClass('row1')) {
		return 'row1';
	}

	if ($row.hasClass('row2')) {
		return 'row2';
	}

	if ($row.hasClass('row3')) {
		return 'row3';
	}

	return null;
}


/**
 * Set the alternating-row class without changing other classes.
 */
function setRowStripe($row, stripe) {
	$row.removeClass('row1 row2 row3');

	if (stripe) {
		$row.addClass(stripe);
	}
}


/**
 * Update alternating row classes.
 */
function updateRowClasses($row1, $row2) {

	var stripe1 = getRowStripe($row1),
		stripe2 = getRowStripe($row2);

	if (stripe1 === 'row3' || stripe2 === 'row3') {

		if (stripe1 === 'row3') {
			setRowStripe($row1, stripe2 === 'row1' ? 'row2' : 'row1');
		} else {
			setRowStripe($row2, stripe1 === 'row1' ? 'row2' : 'row1');
		}

	} else {

		setRowStripe($row1, stripe2);
		setRowStripe($row2, stripe1);
	}
}


/**
 * Move module up / down.
 */
function moveModule($row, direction) {

	var $otherRow = (direction === 'up') ? $row.prev() : $row.next();

	if (!$otherRow.length) {
		return;
	}

	if (direction === 'up') {
		$row.insertBefore($otherRow);
	} else {
		$row.insertAfter($otherRow);
	}

	updateRowClasses($row, $otherRow);
	updateModuleMoveIcons();
}


/**
 * Reorder rows.
 */
phpbb.addAjaxCallback('row_down', function(res) {

	if (res && res.success) {
		var $row = $(this).closest('tr'),
			$otherRow = $row.next();

		if ($otherRow.length) {
			$row.insertAfter($otherRow);
			updateRowClasses($row, $otherRow);
			updateModuleMoveIcons();
		}
	}
});


phpbb.addAjaxCallback('row_up', function(res) {

	if (res && res.success) {
		var $row = $(this).closest('tr'),
			$otherRow = $row.prev();

		if ($otherRow.length) {
			$row.insertBefore($otherRow);
			updateRowClasses($row, $otherRow);
			updateModuleMoveIcons();
		}
	}
});

/**
 * Move module to the right.
 */
phpbb.addAjaxCallback('b3p_move_module_right', function(res) {

	if (res && res.success) {
		window.location.reload();
	}
});

/**
 * Move module to the left.
 */
phpbb.addAjaxCallback('b3p_move_module_left', function(res) {

	if (res && res.success) {
		window.location.reload();
	}
});

/**
 * Move module up / down.
 */
phpbb.addAjaxCallback('b3p_move_module_up', function(res) {

	if (res && res.success) {
		moveModule($(this).closest('tr'), 'up');
	}
});


phpbb.addAjaxCallback('b3p_move_module_down', function(res) {

	if (res && res.success) {
		moveModule($(this).closest('tr'), 'down');
	}
});


/**
 * Delete module.
 */
phpbb.addAjaxCallback('b3p_delete_module', function(res) {

	if (!res || !res.success) {
		return;
	}

	var $deletedRow = $(this).closest('tr'),
		$table = $deletedRow.closest('table'),
		$nextRow = $deletedRow.next();

	$deletedRow.remove();

	// Show message if no modules remain
	if (!$table.find('a[data-ajax="b3p_delete_module"]').length) {

		$table.append(
			$('<tr>', { class: 'module-overview-empty' }).append(
				$('<td>', {
					class: 'row1',
					style: 'text-align: center;'
				}).text($table.attr('data-empty-message'))
			)
		);

		return;
	}

	// Fix classes of next elements
	while ($nextRow.length) {

		if (!$nextRow.hasClass('row3')) {
			setRowStripe($nextRow, $nextRow.hasClass('row1') ? 'row2' : 'row1');
		}

		$nextRow = $nextRow.next();
	}

	updateModuleMoveIcons();
});

})(jQuery);
