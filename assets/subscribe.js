/* Wriai Toolkit: gửi form [data-wriai-subscribe] qua REST, hiện thông báo tại chỗ. */
(function () {
	var cfg = window.wriaiSubscribe || {};
	var forms = document.querySelectorAll('form[data-wriai-subscribe]');
	if (!forms.length || !cfg.rest) return;

	function say(form, text, ok) {
		var el = form.querySelector('[data-wriai-subscribe-msg]');
		if (!el) {
			el = document.createElement('p');
			el.setAttribute('data-wriai-subscribe-msg', '');
			el.setAttribute('role', 'status');
			form.appendChild(el);
		}
		el.textContent = text;
		el.className = (el.className.replace(/\bis-(ok|error)\b/g, '') + (ok ? ' is-ok' : ' is-error')).trim();
	}

	forms.forEach(function (form) {
		// Thông báo sau khi gửi không JS (trang được chuyển về kèm ?wriai_sub=).
		if (cfg.flag === 'ok' || cfg.flag === 'error') say(form, cfg.flag === 'ok' ? cfg.ok : cfg.error, cfg.flag === 'ok');

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var btn = form.querySelector('[type=submit]');
			var data = {};
			new FormData(form).forEach(function (v, k) { data[k] = v; });
			data.page_url = location.href.split('#')[0];
			if (btn) btn.disabled = true;
			fetch(cfg.rest, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) })
				.then(function (r) { return r.json().catch(function () { return {}; }); })
				.then(function (res) {
					say(form, res.message || (res.ok ? cfg.ok : cfg.error), !!res.ok);
					if (res.ok) form.reset();
				})
				.catch(function () { say(form, cfg.error, false); })
				.then(function () { if (btn) btn.disabled = false; });
		});
	});
})();
