/* File: xs-showroom/assets/js/xs-catalog.js
 * Lọc xe bằng AJAX (REST /xs/v1/vehicles), cập nhật URL để chia sẻ được.
 * Khi JS lỗi hoặc tắt, form GET vẫn hoạt động bình thường.
 */
(function () {
	'use strict';

	var root = document.querySelector('[data-xs-catalog]');
	if (!root) { return; }

	var form = root.querySelector('.xs-filter__form');
	var details = root.querySelector('[data-xs-filter]');
	var results = root.querySelector('[data-xs-results]');
	var endpoint = root.getAttribute('data-endpoint');
	var pageUrl = root.getAttribute('data-page-url');
	var data = window.xsCatalog || { brands: [], allModels: 'Tất cả dòng xe' };
	var requestId = 0;
	var debounce;

	// Trên mobile thu gọn bộ lọc khi chưa lọc gì; trên desktop luôn mở.
	if (details && window.matchMedia('(max-width: 899px)').matches && details.getAttribute('data-active') === '0') {
		details.removeAttribute('open');
	}

	function toParams() {
		var usp = new URLSearchParams();
		new FormData(form).forEach(function (value, key) {
			if (value !== '') { usp.append(key, value); }
		});
		return usp;
	}

	function fetchResults(usp, push) {
		var id = ++requestId;
		results.classList.add('is-loading');
		results.setAttribute('aria-busy', 'true');

		var url = new URL(endpoint, window.location.href);
		usp.forEach(function (value, key) { url.searchParams.append(key, value); });

		fetch(url.toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
			.then(function (res) {
				if (!res.ok) { throw new Error('http ' + res.status); }
				return res.json();
			})
			.then(function (json) {
				if (id !== requestId) { return; } // Bỏ phản hồi cũ.
				results.innerHTML = json.html;
				results.classList.remove('is-loading');
				results.setAttribute('aria-busy', 'false');
				if (push) {
					var qs = usp.toString();
					window.history.pushState({ xs: true }, '', pageUrl + (qs ? (pageUrl.indexOf('?') > -1 ? '&' : '?') + qs : ''));
				}
			})
			.catch(function () {
				// Lỗi mạng/REST: quay về cách lọc thông thường.
				window.location.href = pageUrl + (usp.toString() ? '?' + usp.toString() : '');
			});
	}

	function refreshModels() {
		var brand = form.elements.hang ? form.elements.hang.value : '';
		var select = form.elements.dong;
		if (!select) { return; }
		var current = select.value;
		var models = [];
		data.brands.forEach(function (b) {
			if (!brand || b.slug === brand) { models = models.concat(b.models); }
		});
		select.innerHTML = '';
		var first = document.createElement('option');
		first.value = '';
		first.textContent = data.allModels;
		select.appendChild(first);
		models.forEach(function (m) {
			var o = document.createElement('option');
			o.value = m.slug;
			o.textContent = m.name;
			if (m.slug === current) { o.selected = true; }
			select.appendChild(o);
		});
	}

	function applyParamsToForm(usp) {
		Array.prototype.forEach.call(form.elements, function (el) {
			if (!el.name) { return; }
			if (el.type === 'checkbox') { el.checked = usp.get(el.name) === el.value; }
			else if (el.type !== 'submit' && el.type !== 'button') { el.value = usp.get(el.name) || ''; }
		});
		refreshModels();
		if (form.elements.dong) { form.elements.dong.value = usp.get('dong') || ''; }
	}

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		fetchResults(toParams(), true);
	});

	form.addEventListener('change', function (e) {
		if (e.target.name === 'hang') { refreshModels(); }
		if (e.target.name !== 'q') { fetchResults(toParams(), true); }
	});

	form.addEventListener('input', function (e) {
		if (e.target.name === 'q') {
			window.clearTimeout(debounce);
			debounce = window.setTimeout(function () { fetchResults(toParams(), true); }, 400);
		}
	});

	// Phân trang bằng AJAX.
	results.addEventListener('click', function (e) {
		var link = e.target.closest('.xs-pagination a, a.xs-btn[href]');
		if (!link || !results.contains(link)) { return; }
		var href = link.getAttribute('href') || '';
		var qIndex = href.indexOf('?');
		if (href.indexOf(pageUrl.split('?')[0]) !== 0) { return; }
		e.preventDefault();
		var usp = new URLSearchParams(qIndex > -1 ? href.slice(qIndex + 1) : '');
		applyParamsToForm(usp);
		fetchResults(usp, true);
		root.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
	});

	window.addEventListener('popstate', function () {
		var usp = new URLSearchParams(window.location.search);
		applyParamsToForm(usp);
		fetchResults(usp, false);
	});
})();
