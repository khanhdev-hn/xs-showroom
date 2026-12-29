/* File: xs-showroom/assets/js/xs-forms.js — kiểm tra form ở phía trình duyệt (server vẫn kiểm tra lại) + hiện/ẩn mật khẩu. */
(function () {
	'use strict';

	var MESSAGES = {
		required: 'Vui lòng điền thông tin này.',
		email: 'Email không hợp lệ.',
		phone: 'Số điện thoại không hợp lệ. Ví dụ: 0901234567.',
		minlength: 'Vui lòng nhập ít nhất {n} ký tự.'
	};

	function messageFor(input) {
		var v = input.validity;
		if (v.valueMissing) { return MESSAGES.required; }
		if (v.typeMismatch && input.type === 'email') { return MESSAGES.email; }
		if (v.patternMismatch && input.type === 'tel') { return MESSAGES.phone; }
		if (v.tooShort) { return MESSAGES.minlength.replace('{n}', input.minLength); }
		return input.validationMessage;
	}

	function clear(input) {
		input.classList.remove('is-invalid');
		input.removeAttribute('aria-invalid');
		var next = input.closest('.xs-field');
		var err = next && next.querySelector('.xs-error');
		if (err) { err.remove(); }
	}

	function show(input) {
		clear(input);
		if (input.validity.valid) { return; }
		input.classList.add('is-invalid');
		input.setAttribute('aria-invalid', 'true');
		var host = input.closest('.xs-field');
		if (!host) { return; }
		var p = document.createElement('p');
		p.className = 'xs-error';
		p.setAttribute('role', 'alert');
		p.textContent = messageFor(input);
		host.appendChild(p);
	}

	document.querySelectorAll('form[data-xs-form]').forEach(function (form) {
		var inputs = form.querySelectorAll('input[required], input[pattern], input[minlength]');

		form.addEventListener('submit', function (e) {
			var firstBad = null;
			inputs.forEach(function (input) {
				show(input);
				if (!input.validity.valid && !firstBad) { firstBad = input; }
			});
			if (firstBad) {
				e.preventDefault();
				firstBad.focus();
			}
		});

		inputs.forEach(function (input) {
			input.addEventListener('blur', function () { if (input.value !== '') { show(input); } });
			input.addEventListener('input', function () { if (input.classList.contains('is-invalid')) { show(input); } });
		});
	});

	document.querySelectorAll('[data-xs-pw-toggle]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var input = btn.parentElement.querySelector('input');
			var show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			btn.textContent = show ? 'Ẩn' : 'Hiện';
		});
	});
})();
