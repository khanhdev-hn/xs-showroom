/* File: xs-showroom/assets/js/xs-booking.js
 * Trang đặt lịch: chọn ngày → tải khung giờ còn chỗ qua REST (/xs/v1/slots).
 * Khi JS lỗi/tắt, form GET "Xem giờ trống" vẫn hoạt động (server hiển thị khung giờ).
 */
(function () {
	'use strict';

	var root = document.querySelector('[data-xs-booking]');
	var cfg = window.xsBooking;
	if (!root || !cfg) { return; }

	var dateForm = root.querySelector('[data-xs-date-form]');
	var dateInput = dateForm && dateForm.querySelector('input[name=ngay]');
	var vehicleSelect = dateForm && dateForm.querySelector('select[name=xe]');
	var vehicleMirror = root.querySelector('[data-xs-vehicle-mirror]');
	var bookForm = root.querySelector('[data-xs-book-form]');
	var slotsBox = root.querySelector('[data-xs-slots]');
	var errorBox = root.querySelector('[data-xs-slots-error]');
	var hiddenDate = bookForm && bookForm.querySelector('input[name=xs_date]');
	var type = root.getAttribute('data-type');
	var reqId = 0;

	if (!dateInput || !bookForm || !slotsBox) { return; }

	if (vehicleSelect) {
		vehicleSelect.addEventListener('change', function () {
			if (vehicleMirror) { vehicleMirror.value = vehicleSelect.value; }
			var u = new URL(window.location.href);
			u.searchParams.set('xe', vehicleSelect.value);
			window.history.replaceState({}, '', u.toString());
		});
	}

	function showError(msg) {
		errorBox.textContent = msg || '';
		errorBox.hidden = !msg;
	}

	function render(data, date) {
		slotsBox.innerHTML = '';
		if (vehicleSelect && !vehicleSelect.value) {
			bookForm.hidden = true;
			showError('');
			return;
		}
		if (!data.open || !data.slots.length) {
			bookForm.hidden = true;
			showError(data.message || cfg.i18n.none);
			return;
		}
		showError('');
		hiddenDate.value = date;
		data.slots.forEach(function (s) {
			var label = document.createElement('label');
			label.className = 'xs-slot' + (s.bookable ? '' : ' is-disabled');
			var input = document.createElement('input');
			input.type = 'radio';
			input.name = 'xs_slot';
			input.value = s.start;
			input.required = true;
			input.disabled = !s.bookable;
			var span = document.createElement('span');
			span.textContent = s.start + ' – ' + s.end;
			var small = document.createElement('small');
			small.textContent = s.bookable ? cfg.i18n.left.replace('%d', s.remaining) : cfg.i18n.unavailable;
			label.appendChild(input);
			label.appendChild(span);
			label.appendChild(small);
			slotsBox.appendChild(label);
		});
		bookForm.hidden = false;
	}

	function load() {
		var date = dateInput.value;
		if (!date) { return; }
		var id = ++reqId;
		slotsBox.setAttribute('aria-busy', 'true');
		var url = new URL(cfg.rest + 'slots', window.location.href);
		url.searchParams.set('date', date);
		url.searchParams.set('type', type);

		fetch(url.toString(), { headers: { 'X-WP-Nonce': cfg.nonce, 'Accept': 'application/json' }, credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) { throw new Error('http'); } return r.json(); })
			.then(function (data) {
				if (id !== reqId) { return; }
				slotsBox.removeAttribute('aria-busy');
				render(data, date);
				var u = new URL(window.location.href);
				u.searchParams.set('ngay', date);
				window.history.replaceState({}, '', u.toString());
			})
			.catch(function () {
				// Dự phòng: tải lại trang theo cách không dùng JS.
				dateForm.submit();
			});
	}

	dateInput.addEventListener('change', load);
	dateForm.addEventListener('submit', function (e) { e.preventDefault(); load(); });
})();
