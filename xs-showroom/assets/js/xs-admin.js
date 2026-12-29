/* File: xs-showroom/assets/js/xs-admin.js — bảng hạng mục kiểm tra chất lượng (thêm/xóa dòng). */
(function () {
	'use strict';
	var body = document.getElementById('xs-insp-body');
	var tpl = document.getElementById('xs-insp-row');
	var add = document.getElementById('xs-insp-add');
	if (!body || !tpl || !add) { return; }

	var counter = body.querySelectorAll('tr').length + 100;

	add.addEventListener('click', function () {
		var html = tpl.innerHTML.replace(/__i__/g, String(counter++));
		body.insertAdjacentHTML('beforeend', html);
		var inputs = body.querySelectorAll('tr:last-child input');
		if (inputs[0]) { inputs[0].focus(); }
	});

	body.addEventListener('click', function (e) {
		var btn = e.target.closest('.xs-insp-remove');
		if (btn) { btn.closest('tr').remove(); }
	});
})();
