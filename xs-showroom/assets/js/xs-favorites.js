/* File: xs-showroom/assets/js/xs-favorites.js
 * Nút Yêu thích trên trang chi tiết xe. Khách đã đăng nhập: lưu qua REST (bảng xs_favorites).
 * Khách vãng lai: lưu tạm vào localStorage, gộp vào tài khoản ngay sau khi đăng nhập thành công.
 */
(function () {
	'use strict';
	var cfg = window.xsFavorites;
	if (!cfg) { return; }

	var STORAGE_KEY = 'xs_favorites_guest';

	function guestList() {
		try { return JSON.parse(window.localStorage.getItem(STORAGE_KEY) || '[]'); } catch (e) { return []; }
	}
	function saveGuestList(list) {
		try { window.localStorage.setItem(STORAGE_KEY, JSON.stringify(list)); } catch (e) { /* bỏ qua nếu storage bị chặn */ }
	}

	// Đã đăng nhập và có danh sách chờ gộp từ lúc còn là khách vãng lai.
	if (cfg.loggedIn) {
		var pending = guestList();
		if (pending.length) {
			fetch(cfg.rest + 'favorites/merge', {
				method: 'POST', credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: JSON.stringify({ ids: pending })
			}).then(function () { saveGuestList([]); }).catch(function () {});
		}
	}

	document.querySelectorAll('[data-xs-favorite]').forEach(function (btn) {
		var pid = parseInt(btn.getAttribute('data-xs-favorite'), 10);
		var labelEl = btn.querySelector('[data-xs-favorite-label]');

		function setState(on) {
			btn.setAttribute('aria-pressed', on ? 'true' : 'false');
			btn.classList.toggle('is-active', on);
			if (labelEl) { labelEl.textContent = on ? cfg.i18n.remove : cfg.i18n.add; }
		}

		if (cfg.loggedIn) {
			fetch(cfg.rest + 'favorites', { headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin' })
				.then(function (r) { return r.ok ? r.json() : { ids: [] }; })
				.then(function (data) { setState((data.ids || []).indexOf(pid) > -1); })
				.catch(function () {});
		} else {
			setState(guestList().indexOf(pid) > -1);
		}

		btn.addEventListener('click', function () {
			var next = btn.getAttribute('aria-pressed') !== 'true';
			setState(next);

			if (cfg.loggedIn) {
				fetch(cfg.rest + 'favorites', {
					method: 'POST', credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
					body: JSON.stringify({ product_id: pid, state: next })
				}).catch(function () { setState(!next); });
			} else {
				var list = guestList();
				var idx = list.indexOf(pid);
				if (next && idx === -1) { list.push(pid); }
				if (!next && idx > -1) { list.splice(idx, 1); }
				saveGuestList(list);
			}
		});
	});
})();
