(function($) { // Avoid conflicts with other libraries

"use strict";

/**
 * Show the icon while its name is entered
 */
$('[data-portal-icon]').on('input', function() {
	var name = this.value.trim().toLowerCase().replace(/^(?:fa )?(?:fa-)?/, ''),
		$radio = $(this).closest('dd').find('input[type="radio"][value="custom"]');

	$radio.prop('checked', true);
	$radio.siblings('.icon').attr('class', 'icon fa-fw fa-' + (/^[a-z0-9-]+$/.test(name) ? name : 'pencil'));
});

})(jQuery);
