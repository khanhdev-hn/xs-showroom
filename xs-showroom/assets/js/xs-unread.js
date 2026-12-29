/* File: xs-showroom/assets/js/xs-unread.js — cập nhật số tin chưa đọc trên thanh điều hướng dưới (mobile-nav). */
(function () {
	'use strict';
	var cfg = window.xsUnread;
	var badge = document.querySelector('[data-xs-unread]');
	if (!cfg || !badge) { return; }

	function tick() {
		fetch(cfg.rest, { headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (data) {
				if (!data) { return; }
				if (data.unread > 0) {
					badge.textContent = data.unread > 99 ? '99+' : String(data.unread);
					badge.hidden = false;
				} else {
					badge.hidden = true;
				}
			})
			.catch(function () {});
	}
	tick();
	window.setInterval(tick, 30000);
})();
