/* SolarHub admin helpers: media pickers, proposal line editor, workflow field toggles. */
(function ($) {
	'use strict';

	// Document media pickers on the product screen.
	$(document).on('click', '.sh-media-pick', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.sh-media');
		var frame = wp.media({ title: 'انتخاب سند', button: { text: 'استفاده از این فایل' }, multiple: false });
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			$wrap.find('input[type=hidden]').val(att.id);
			$wrap.find('.sh-media-name').text(att.filename || att.title);
		});
		frame.open();
	});
	$(document).on('click', '.sh-media-clear', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.sh-media');
		$wrap.find('input[type=hidden]').val('');
		$wrap.find('.sh-media-name').text('بدون فایل');
	});

	// Proposal line rows.
	$(document).on('click', '.sh-line-add', function () {
		var tpl = document.getElementById('sh-line-template');
		if (!tpl) { return; }
		var index = Date.now();
		var html = tpl.innerHTML.replace(/__i__/g, index);
		$('.sh-lines-editor tbody').append(html);
	});
	$(document).on('click', '.sh-line-remove', function () {
		if ($('.sh-lines-editor tbody tr').length > 1) {
			$(this).closest('tr').remove();
		}
	});

	// Show the lost-reason fields only when "lost" is chosen.
	$(document).on('change', '#sh_new_status', function () {
		$('#sh_req_workflow').toggleClass('sh-show-lost', this.value === 'lost');
	});
})(jQuery);
