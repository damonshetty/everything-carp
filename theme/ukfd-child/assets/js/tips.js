/* 1.6.69.3 TIPS FROM THE BANK: type filter, character counter, weight field only for catch reports. No tracking. */
(function () {
	var root = document.getElementById('uf-tips');
	if (!root) { return; }
	var btns = root.querySelectorAll('.uf-tipfilter button');
	Array.prototype.forEach.call(btns, function (b) {
		b.addEventListener('click', function () {
			var k = b.getAttribute('data-tf');
			Array.prototype.forEach.call(btns, function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
			Array.prototype.forEach.call(root.querySelectorAll('.uf-tip'), function (li) {
				li.hidden = !!k && li.getAttribute('data-type') !== k;
			});
		});
	});
	Array.prototype.forEach.call(root.querySelectorAll('textarea[data-uf-count]'), function (ta) {
		var out = ta.parentNode.querySelector('.uf-tip-count');
		var max = parseInt(ta.getAttribute('maxlength'), 10) || 500;
		var upd = function () {
			if (!out) { return; }
			out.textContent = ta.value.length + ' / ' + max;
			out.className = 'uf-tip-count' + (ta.value.length > max - 50 ? ' is-near' : '');
		};
		ta.addEventListener('input', upd);
		upd();
	});
	var w = root.querySelector('[data-uf-weight]');
	if (w) {
		var radios = root.querySelectorAll('input[name=uf_t_tip_type]');
		var sync = function () {
			var c = root.querySelector('input[name=uf_t_tip_type]:checked');
			w.hidden = !(c && c.value === 'catch');
		};
		Array.prototype.forEach.call(radios, function (r) { r.addEventListener('change', sync); });
		sync();
	}
})();
