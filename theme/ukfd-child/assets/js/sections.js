/* 1.5.86 PAGE-SECTIONS: accessible image slider for core Gallery blocks with class "ec-slider". No library.
   Swipe = native scroll-snap. Adds Previous/Next buttons, dots, arrow keys and a polite "Slide x of y" status. No autoplay. */
(function () {
	'use strict';
	document.querySelectorAll('.wp-block-gallery.ec-slider').forEach(function (g, gi) {
		var slides = Array.prototype.filter.call(g.children, function (c) { return c.matches('figure.wp-block-image'); });
		if (slides.length < 2) return;
		var wrap = document.createElement('section');
		wrap.className = 'ec-sl';
		wrap.setAttribute('aria-roledescription', 'carousel');
		var cap = g.querySelector(':scope > figcaption');
		wrap.setAttribute('aria-label', cap && cap.textContent.trim() ? cap.textContent.trim() : 'Photos');
		g.parentNode.insertBefore(wrap, g);
		wrap.appendChild(g);
		g.id = g.id || 'ec-slider-' + gi;
		g.setAttribute('tabindex', '0');
		g.setAttribute('aria-live', 'off');
		slides.forEach(function (s, i) {
			s.setAttribute('role', 'group');
			s.setAttribute('aria-roledescription', 'slide');
			s.setAttribute('aria-label', (i + 1) + ' of ' + slides.length);
		});
		function btn(cls, label, txt) {
			var b = document.createElement('button');
			b.type = 'button'; b.className = 'ec-sl-btn ' + cls; b.setAttribute('aria-label', label);
			b.setAttribute('aria-controls', g.id); b.innerHTML = '<span aria-hidden="true">' + txt + '</span>';
			wrap.appendChild(b); return b;
		}
		var prev = btn('ec-sl-prev', 'Previous photo', '&#8249;'), next = btn('ec-sl-next', 'Next photo', '&#8250;');
		var dots = document.createElement('div'); dots.className = 'ec-sl-dots';
		var status = document.createElement('p'); status.className = 'ec-sr'; status.setAttribute('aria-live', 'polite');
		var dbs = slides.map(function (s, i) {
			var d = document.createElement('button');
			d.type = 'button'; d.className = 'ec-sl-dot'; d.setAttribute('aria-label', 'Show photo ' + (i + 1));
			d.setAttribute('aria-controls', g.id);
			d.addEventListener('click', function () { go(i); });
			dots.appendChild(d); return d;
		});
		wrap.appendChild(dots); wrap.appendChild(status);
		var cur = -1;
		function idx() { return Math.round(g.scrollLeft / Math.max(1, g.clientWidth)); }
		function go(i) { i = Math.max(0, Math.min(slides.length - 1, i)); g.scrollTo({ left: i * g.clientWidth, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); }
		function upd() {
			var i = idx(); if (i === cur) return; cur = i;
			prev.disabled = i === 0; next.disabled = i === slides.length - 1;
			dbs.forEach(function (d, k) { d.setAttribute('aria-current', k === i ? 'true' : 'false'); });
			slides.forEach(function (s, k) { s.setAttribute('aria-hidden', k === i ? 'false' : 'true'); s.querySelectorAll('a,button').forEach(function (a) { a.tabIndex = k === i ? 0 : -1; }); });
			status.textContent = 'Photo ' + (i + 1) + ' of ' + slides.length;
		}
		prev.addEventListener('click', function () { go(idx() - 1); });
		next.addEventListener('click', function () { go(idx() + 1); });
		g.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') { e.preventDefault(); go(idx() - 1); }
			else if (e.key === 'ArrowRight') { e.preventDefault(); go(idx() + 1); }
		});
		var t; g.addEventListener('scroll', function () { clearTimeout(t); t = setTimeout(upd, 60); }, { passive: true });
		window.addEventListener('resize', function () { cur = -1; upd(); });
		upd(); status.textContent = '';
	});
})();
