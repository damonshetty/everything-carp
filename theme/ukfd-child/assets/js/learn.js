/* 1.6.50 LEARN engine. Device progress in localStorage 'ukfd_learn'. Signed-in: synced to account (merge on load). */
(function () {
	'use strict';
	var C = window.UKFDLEARN || {}, KEY = 'ukfd_learn', NK = 'ukfd_learn_name';
	function load() { try { var d = JSON.parse(localStorage.getItem(KEY)); if (d && d.l) return d; } catch (e) {} return { v: 1, l: {} }; }
	function save(d) { try { localStorage.setItem(KEY, JSON.stringify({ v: 1, l: d.l })); } catch (e) {} }
	function merge(a, b) { Object.keys(b.l || {}).forEach(function (s) { if (!a.l[s] || b.l[s].s > a.l[s].s) a.l[s] = b.l[s]; }); return a; }
	var D = load();
	function sync() {
		if (!C.rest) return Promise.resolve(D);
		var body = { l: D.l }; /* progress only: the certificate name never leaves the device */
		return fetch(C.rest, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce }, body: JSON.stringify(body) })
			.then(function (r) { return r.ok ? r.json() : null; }).then(function (s) { if (s && s.l) { D = merge(D, s); save(D); } return D; }).catch(function () { return D; });
	}
	function passed(s) { return D.l[s] && D.l[s].s >= 2; }
	function built(lv) { return Object.keys(lv.lessons).filter(function (k) { return lv.lessons[k].b; }); } /* badges count interactive lessons only */
	function paint() {
		document.querySelectorAll('[data-level]').forEach(function (el) {
			var lv = C.levels && C.levels[el.getAttribute('data-level')]; if (!lv || el.classList.contains('uf-ln-lesson')) return;
			var ks = built(lv); if (!ks.length) return; var n = ks.filter(passed).length, bar = el.querySelector('.uf-ln-bar'), c = el.querySelector('[data-count]');
			if (c) c.textContent = n; if (bar) { bar.setAttribute('aria-valuenow', n); bar.querySelector('i').style.width = (100 * n / ks.length) + '%'; }
		});
		document.querySelectorAll('[data-ln]').forEach(function (li) { if (passed(li.getAttribute('data-ln'))) li.classList.add('is-done'); });
		var st = document.querySelector('[data-learn-store]'); if (st && C.rest) st.textContent = 'Signed in: your progress is saved to your account and this device.';
	}
	/* Certificate drawn on the device (canvas → PNG download). */
	function cert(key, name) {
		var lvk, title, sub;
		if (key.indexOf('level:') === 0) { lvk = key.slice(6); title = C.levels[lvk].badge + ' badge'; sub = C.levels[lvk].t + ' level complete'; }
		else { Object.keys(C.levels).forEach(function (k) { if (C.levels[k].lessons[key]) { lvk = k; title = C.levels[k].lessons[key].t; } }); sub = 'Lesson complete · ' + C.levels[lvk].t; }
		var cv = document.createElement('canvas'); cv.width = 1200; cv.height = 900; var x = cv.getContext('2d');
		x.fillStyle = '#fffaf0'; x.fillRect(0, 0, 1200, 900); x.strokeStyle = '#2f7a4a'; x.lineWidth = 18; x.strokeRect(30, 30, 1140, 840);
		x.fillStyle = '#1f3d27'; x.textAlign = 'center'; x.font = '700 40px Arial'; x.fillText(C.site || 'Everything Carp', 600, 140);
		x.font = '700 64px Arial'; x.fillText('Certificate', 600, 250); x.font = '28px Arial'; x.fillText('This is to say that', 600, 330);
		x.font = '700 54px Arial'; x.fillText(name || 'A keen carp angler', 600, 410); x.font = '28px Arial'; x.fillText('has completed', 600, 480);
		x.fillStyle = '#A84F12'; x.font = '700 48px Arial'; x.fillText(title, 600, 560); x.fillStyle = '#23301f'; x.font = '28px Arial'; x.fillText(sub, 600, 615);
		var r = D.l[key] ? new Date(D.l[key].t * 1000) : new Date(); x.fillText(r.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }), 600, 680);
		x.font = 'italic 24px Arial'; x.fillText('Lesson completion, not a qualification.', 600, 740); x.font = '56px Arial'; x.fillText('🎣', 600, 805);
		var a = document.createElement('a'); a.download = 'everything-carp-certificate-' + key.replace(':', '-') + '.png'; a.href = cv.toDataURL('image/png'); document.body.appendChild(a); a.click(); a.remove();
	}
	function nameNow() { var i = document.getElementById('ln-name'); if (i) return i.value.trim().slice(0, 40); try { return localStorage.getItem(NK) || ''; } catch (e) { return ''; } }
	document.addEventListener('click', function (e) {
		var b = e.target.closest('.uf-ln-cert'); if (!b) return;
		var n = nameNow(); try { if (n) localStorage.setItem(NK, n); } catch (er) {}
		cert(b.getAttribute('data-cert'), n);
	});

	/* Lesson engine */
	var L = document.querySelector('.uf-ln-lesson');
	if (L) {
		var steps = [].slice.call(L.querySelectorAll('.uf-ln-step')), i = 0, slug = L.getAttribute('data-lesson'), lvk = L.getAttribute('data-level');
		var back = L.querySelector('.uf-ln-back'), next = L.querySelector('.uf-ln-next'), bar = L.querySelector('.uf-ln-bar');
		L.classList.add('is-js');
		function show(k, focus) {
			i = Math.max(0, Math.min(steps.length - 1, k));
			steps.forEach(function (s, j) { s.hidden = j !== i; });
			back.disabled = i === 0; next.hidden = i === steps.length - 1;
			bar.setAttribute('aria-valuenow', i + 1); bar.querySelector('i').style.width = (100 * (i + 1) / steps.length) + '%';
			if (focus) { var h = steps[i].querySelector('h2'); if (h) h.focus(); }
		}
		back.addEventListener('click', function () { show(i - 1, true); });
		next.addEventListener('click', function () { show(i + 1, true); });
		L.addEventListener('click', function (e) {
			var r = e.target.closest('.uf-ln-revb');
			if (r) { var o = r.getAttribute('aria-expanded') === 'true'; r.setAttribute('aria-expanded', o ? 'false' : 'true'); document.getElementById(r.getAttribute('aria-controls')).hidden = o; return; }
			var op = e.target.closest('.uf-ln-opt'); if (!op) return;
			var fs = op.closest('.uf-ln-q'); if (fs.classList.contains('is-ans')) return;
			var ok = op.getAttribute('data-o') === fs.getAttribute('data-ans');
			fs.classList.add('is-ans'); fs.setAttribute('data-ok', ok ? 1 : 0);
			op.classList.add(ok ? 'is-right' : 'is-wrong'); op.setAttribute('aria-pressed', 'true');
			var right = fs.querySelector('[data-o="' + fs.getAttribute('data-ans') + '"]'); right.classList.add('is-right');
			fs.querySelector('.uf-ln-fb').textContent = ok ? '✓ Correct.' : '✗ Not quite. The answer is: ' + right.textContent;
			fs.querySelector('.uf-ln-qsrc').hidden = false;
			var qs = L.querySelectorAll('.uf-ln-q'), done = L.querySelectorAll('.uf-ln-q.is-ans');
			if (done.length === qs.length) finish(L.querySelectorAll('.uf-ln-q[data-ok="1"]').length);
		});
		function finish(sc) {
			var res = L.querySelector('.uf-ln-result'), pass = sc >= 2;
			if (pass && (!D.l[slug] || sc > D.l[slug].s)) { D.l[slug] = { s: sc, t: Math.floor(Date.now() / 1000) }; save(D); sync(); }
			var lv = C.levels[lvk], all = built(lv).every(passed), nx = null;
			Object.keys(C.levels).forEach(function (k) { built(C.levels[k]).forEach(function (s) { if (!nx && s !== slug && !passed(s)) nx = { u: C.base + k + '/' + s + '/', t: C.levels[k].lessons[s].t }; }); });
			res.innerHTML = pass
				? '<div class="uf-ln-win"><p class="uf-ln-medal" aria-hidden="true">🏅</p><h3>Lesson complete: ' + sc + ' out of 3</h3><p>You’ve earned the <b>' + lv.lessons[slug].t + '</b> lesson badge.' + (all ? ' And the <b>' + lv.badge + '</b> level badge!' : '') + '</p>'
				  + '<label for="ln-name">Name for your certificate (optional, stays on this device)</label><input id="ln-name" type="text" maxlength="40" autocomplete="off" value="' + (nameNow().replace(/[<>"&]/g, '')) + '">'
				  + '<p><button type="button" class="uf-btn green uf-ln-cert" data-cert="' + slug + '">Download certificate</button>' + (all ? ' <button type="button" class="uf-btn uf-ln-cert" data-cert="level:' + lvk + '">' + lv.badge + ' certificate</button>' : '') + '</p>' + (nx ? '<p><a class="uf-ln-nextl" href="' + nx.u + '">Next interactive lesson: ' + nx.t + ' ›</a></p>' : '') + '</div>'
				: '<div class="uf-ln-lose"><h3>' + sc + ' out of 3. So close!</h3><p>You need 2 to complete the lesson. Have another look and try again.</p><p><button type="button" class="uf-btn green uf-ln-retry">Try again</button></p></div>';
			var rt = res.querySelector('.uf-ln-retry');
			if (rt) rt.addEventListener('click', function () { L.querySelectorAll('.uf-ln-q').forEach(function (q) { q.classList.remove('is-ans'); q.removeAttribute('data-ok'); q.querySelector('.uf-ln-fb').textContent = ''; q.querySelector('.uf-ln-qsrc').hidden = true; q.querySelectorAll('.uf-ln-opt').forEach(function (o) { o.className = 'uf-ln-opt'; o.removeAttribute('aria-pressed'); }); }); res.innerHTML = ''; show(0, true); });
			var h3 = res.querySelector('h3'); if (h3) { h3.tabIndex = -1; h3.focus(); }
		}
		show(0, false);
	}
	paint();
	if (C.rest) sync().then(function () {
		paint();
		var A = document.querySelector('[data-learn-acct]');
		if (A && !sessionStorage.getItem('ukfd_ln_rl') && Object.keys(D.l).some(function (s) { return passed(s) && !A.querySelector('[data-cert="' + s + '"]'); })) { sessionStorage.setItem('ukfd_ln_rl', 1); location.reload(); }
	});
})();
