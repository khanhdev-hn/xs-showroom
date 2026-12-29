/* File: xs-showroom/assets/js/xs-vehicle.js
 * Trang chi tiết xe: gallery vuốt/thumbnail, lightbox, tab, chia sẻ, in phiếu kiểm tra, thông báo "sắp có".
 */
(function () {
	'use strict';

	var i18n = (window.xsVehicle && window.xsVehicle.i18n) || {};
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function toast(msg) {
		var old = document.querySelector('.xs-toast');
		if (old) { old.remove(); }
		var el = document.createElement('div');
		el.className = 'xs-toast';
		el.setAttribute('role', 'status');
		el.textContent = msg;
		document.body.appendChild(el);
		window.setTimeout(function () { el.remove(); }, 3200);
	}

	/* ---------- Gallery ---------- */
	var gallery = document.querySelector('[data-xs-gallery]');
	var lightbox = null;
	var current = 0;
	if (gallery) {
		var track = gallery.querySelector('.xs-gallery__track');
		var slides = gallery.querySelectorAll('.xs-gallery__slide');
		var zooms = gallery.querySelectorAll('.xs-gallery__zoom');
		var thumbs = gallery.querySelectorAll('.xs-gallery__thumb');
		var counter = gallery.querySelector('[data-xs-gallery-index]');

		var setActive = function (i) {
			current = i;
			if (counter) { counter.textContent = String(i + 1); }
			thumbs.forEach(function (t, idx) { t.classList.toggle('is-active', idx === i); });
		};

		if (track && slides.length > 1) {
			track.addEventListener('scroll', function () {
				var i = Math.round(track.scrollLeft / track.clientWidth);
				if (i !== current) { setActive(i); }
			}, { passive: true });

			track.addEventListener('keydown', function (e) {
				if (e.key === 'ArrowRight') { goTo(current + 1); }
				if (e.key === 'ArrowLeft') { goTo(current - 1); }
			});
		}

		var goTo = function (i) {
			i = Math.max(0, Math.min(slides.length - 1, i));
			track.scrollTo({ left: track.clientWidth * i, behavior: reduce ? 'auto' : 'smooth' });
			setActive(i);
		};

		thumbs.forEach(function (t) {
			t.addEventListener('click', function () { goTo(parseInt(t.getAttribute('data-goto'), 10) || 0); });
		});

		/* Lightbox dùng <dialog> (có sẵn Esc, khóa cuộn nền, focus trap). */
		var openLightbox = function (i) {
			if (typeof HTMLDialogElement === 'undefined') { window.open(zooms[i].getAttribute('data-full'), '_blank', 'noopener'); return; }
			if (!lightbox) {
				lightbox = document.createElement('dialog');
				lightbox.className = 'xs-lightbox';
				lightbox.setAttribute('aria-label', 'Ảnh xe');
				lightbox.innerHTML =
					'<button type="button" class="xs-lightbox__close" aria-label="' + (i18n.close || 'Đóng') + '">&times;</button>' +
					'<button type="button" class="xs-lightbox__prev" aria-label="' + (i18n.prev || 'Ảnh trước') + '">&#8249;</button>' +
					'<img class="xs-lightbox__img" alt="" />' +
					'<button type="button" class="xs-lightbox__next" aria-label="' + (i18n.next || 'Ảnh sau') + '">&#8250;</button>';
				document.body.appendChild(lightbox);
				lightbox.addEventListener('click', function (e) {
					if (e.target.classList.contains('xs-lightbox__close') || e.target === lightbox) { lightbox.close(); }
					if (e.target.classList.contains('xs-lightbox__prev')) { showImage(current - 1); }
					if (e.target.classList.contains('xs-lightbox__next')) { showImage(current + 1); }
				});
				lightbox.addEventListener('keydown', function (e) {
					if (e.key === 'ArrowLeft') { showImage(current - 1); }
					if (e.key === 'ArrowRight') { showImage(current + 1); }
				});
			}
			showImage(i);
			lightbox.showModal();
		};

		var showImage = function (i) {
			i = (i + zooms.length) % zooms.length;
			current = i;
			var img = lightbox.querySelector('.xs-lightbox__img');
			img.src = zooms[i].getAttribute('data-full');
			img.alt = zooms[i].querySelector('img') ? zooms[i].querySelector('img').alt : '';
		};

		zooms.forEach(function (z, idx) {
			z.addEventListener('click', function () { openLightbox(idx); });
		});
	}

	/* ---------- Tab (không JS: các panel hiển thị nối tiếp) ---------- */
	var tabs = document.querySelector('[data-xs-tabs]');
	if (tabs) {
		var buttons = Array.prototype.slice.call(tabs.querySelectorAll('[role=tab]'));
		var panels = Array.prototype.slice.call(tabs.querySelectorAll('[role=tabpanel]'));

		var activate = function (btn, focus) {
			buttons.forEach(function (b) {
				var on = b === btn;
				b.setAttribute('aria-selected', on ? 'true' : 'false');
				b.tabIndex = on ? 0 : -1;
			});
			panels.forEach(function (p) { p.hidden = p.id !== btn.getAttribute('aria-controls'); });
			if (focus) { btn.focus(); }
		};

		buttons.forEach(function (b, i) {
			b.addEventListener('click', function () { activate(b, false); });
			b.addEventListener('keydown', function (e) {
				var next = null;
				if (e.key === 'ArrowRight') { next = buttons[(i + 1) % buttons.length]; }
				if (e.key === 'ArrowLeft') { next = buttons[(i - 1 + buttons.length) % buttons.length]; }
				if (next) { e.preventDefault(); activate(next, true); }
			});
		});
		activate(buttons[0], false);

		// In phiếu kiểm tra: mở tab rồi in.
		document.querySelectorAll('[data-xs-print]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var tab = document.getElementById('xs-tab-inspection');
				if (tab) { activate(tab, false); }
				window.print();
			});
		});
	}

	/* ---------- Chia sẻ ---------- */
	var shareBtn = document.querySelector('[data-xs-share]');
	var menu = document.querySelector('[data-xs-share-menu]');
	if (shareBtn && menu) {
		shareBtn.addEventListener('click', function () {
			var url = shareBtn.getAttribute('data-url');
			var title = shareBtn.getAttribute('data-title');
			if (navigator.share) {
				navigator.share({ title: title, url: url }).catch(function () { /* người dùng hủy */ });
				return;
			}
			var open = menu.hidden;
			menu.hidden = !open;
			shareBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		var copy = menu.querySelector('[data-xs-copy]');
		if (copy) {
			copy.addEventListener('click', function () {
				var url = shareBtn.getAttribute('data-url');
				var done = function () { toast(i18n.copied || 'Đã sao chép liên kết'); };
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(url).then(done, function () { window.prompt('Sao chép liên kết:', url); });
				} else {
					window.prompt('Sao chép liên kết:', url);
				}
			});
		}
	}

	/* ---------- Nút chức năng của giai đoạn sau ---------- */
	document.querySelectorAll('[data-xs-soon]').forEach(function (btn) {
		btn.addEventListener('click', function () { toast(i18n.soon || 'Tính năng này đang được hoàn thiện.'); });
	});
})();
