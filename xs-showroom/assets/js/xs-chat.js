/* File: xs-showroom/assets/js/xs-chat.js
 * Khung chat: tải tin nhắn, gửi tin (có thể kèm ảnh), polling mỗi 5 giây bằng cursor last_id.
 * Dùng chung cho khách (tài khoản) và nhân viên (trang quản trị) — cấu hình khác nhau qua window.xsChat.
 */
(function () {
	'use strict';

	var root = document.querySelector('[data-xs-chat]');
	var cfg = window.xsChat;
	if (!root || !cfg) { return; }

	var log = root.querySelector('[data-xs-chat-log]');
	var form = root.querySelector('[data-xs-chat-form]');
	var textarea = form.querySelector('textarea[name=body]');
	var fileInput = form.querySelector('input[name=file]');
	var filenameEl = root.querySelector('[data-xs-chat-filename]');
	var threadId = root.getAttribute('data-thread');
	var lastId = 0;
	var timer = null;
	var rendered = {};

	function esc(s) {
		var d = document.createElement('div');
		d.textContent = s || '';
		return d.innerHTML;
	}

	function append(list) {
		list.forEach(function (m) {
			if (rendered[m.id]) { return; }
			rendered[m.id] = true;
			var row = document.createElement('div');
			row.className = 'xs-chat__msg ' + (m.mine ? 'is-mine' : 'is-other');
			var html = '';
			if (m.body) { html += '<p>' + esc(m.body).replace(/\n/g, '<br>') + '</p>'; }
			if (m.attachment) { html += '<a href="' + m.attachment + '" target="_blank" rel="noopener"><img src="' + m.attachment + '" alt="" loading="lazy"></a>'; }
			html += '<time>' + esc(m.time) + '</time>';
			row.innerHTML = html;
			log.appendChild(row);
		});
		if (list.length) { log.scrollTop = log.scrollHeight; }
	}

	function url(path) {
		var u = new URL(cfg.rest + path, window.location.href);
		if (threadId && threadId !== '0') { u.searchParams.set('thread_id', threadId); }
		return u;
	}

	function poll() {
		var u = url('messages');
		u.searchParams.set('after', lastId);
		fetch(u.toString(), { headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (data) {
				if (!data) { return; }
				if (!threadId || threadId === '0') { threadId = String(data.thread_id); root.setAttribute('data-thread', threadId); }
				append(data.messages);
				lastId = data.last_id;
				if (data.messages.length) { markRead(); }
			})
			.catch(function () { /* thử lại ở lượt sau */ });
	}

	function markRead() {
		var u = url('messages/read');
		fetch(u.toString(), { method: 'POST', headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin' }).catch(function () {});
	}

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var body = textarea.value.trim();
		var file = fileInput.files[0];
		if (!body && !file) { return; }

		var fd = new FormData();
		fd.append('body', body);
		if (threadId && threadId !== '0') { fd.append('thread_id', threadId); }
		if (file) { fd.append('file', file); }
		if (cfg.productId) { fd.append('product_id', cfg.productId); }

		var btn = form.querySelector('button[type=submit]');
		btn.disabled = true;

		fetch(url('messages').toString(), { method: 'POST', headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin', body: fd })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) {
				btn.disabled = false;
				if (!res.ok) { window.alert(res.j.message || cfg.i18n.error); return; }
				textarea.value = '';
				fileInput.value = '';
				filenameEl.textContent = '';
				append([res.j]);
				lastId = res.j.id;
			})
			.catch(function () { btn.disabled = false; window.alert(cfg.i18n.error); });
	});

	fileInput.addEventListener('change', function () {
		filenameEl.textContent = fileInput.files[0] ? fileInput.files[0].name : '';
	});

	poll();
	timer = window.setInterval(poll, 5000);
	window.addEventListener('beforeunload', function () { window.clearInterval(timer); });
})();
