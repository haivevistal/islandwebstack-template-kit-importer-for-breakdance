/**
 * Admin screens for IslandWebStack Template Kit Importer for Breakdance.
 *
 * Plain JavaScript, no libraries. Talks only to this site's admin-ajax.php.
 */
(function () {
	'use strict';

	var cfg = window.IWSTKI || { i18n: {} };
	var t = cfg.i18n;

	/** Fills %s / %1$s / %2$s placeholders in a translated string. */
	function fmt(str) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return String(str).replace(/%(\d+\$)?s/g, function (m, pos) {
			var v = pos ? args[parseInt(pos, 10) - 1] : args[i++];
			return v === undefined ? '' : String(v);
		});
	}

	function post(action, data) {
		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
		return fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) {
				return r.text().then(function (txt) {
					try {
						return JSON.parse(txt);
					} catch (e) {
						return { success: false, data: { message: fmt(t.serverError, r.status) } };
					}
				});
			});
	}

	/* ------------------------------------------- Breakdance notice dismissal */
	document.addEventListener('click', function (e) {
		if (!e.target.closest('.iwstki-bd-notice .notice-dismiss')) return;
		post('iwstki_dismiss_notice', {});
	});

	/* ----------------------------------------------- Confirm before submit */
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-iwstki-confirm]');
		if (b && !window.confirm(b.getAttribute('data-iwstki-confirm'))) e.preventDefault();
	});

	/* ------------------------------------------ Paid kit without a license */
	(function () {
		var lock = document.getElementById('iwstki-lock');
		if (!lock) return;
		var title = document.getElementById('iwstki-lock-title');
		var buy = lock.querySelector('.iwstki-lock-buy');
		function close() { lock.hidden = true; }
		document.addEventListener('click', function (e) {
			var b = e.target.closest('.iwstki-locked');
			if (!b) return;
			title.textContent = fmt(t.importKit, b.getAttribute('data-name'));
			var href = b.getAttribute('data-buy');
			buy.hidden = !href;
			buy.href = href || '#';
			buy.textContent = fmt(t.buyFor, b.getAttribute('data-price'));
			lock.hidden = false;
		});
		lock.querySelector('.iwstki-lock-close').addEventListener('click', close);
		lock.addEventListener('click', function (e) { if (e.target === lock) close(); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !lock.hidden) close(); });
	})();

	/* --------------------------------------------- Kit search and filters */
	(function () {
		var cards = document.querySelectorAll('.iwstki-card');
		if (!cards.length) return;
		var state = { industry: '', style: '', price: '', q: '' };
		function apply() {
			var shown = 0;
			cards.forEach(function (c) {
				var ok = (!state.industry || c.dataset.industry === state.industry) &&
					(!state.style || c.dataset.style === state.style) &&
					(!state.price || c.dataset.price === state.price) &&
					(!state.q || (c.dataset.search || '').indexOf(state.q) !== -1);
				c.hidden = !ok;
				if (ok) shown++;
			});
			var empty = document.querySelector('.iwstki-empty');
			if (empty) empty.hidden = shown > 0;
		}
		document.querySelectorAll('.iwstki-fselect').forEach(function (s) {
			s.addEventListener('change', function () { state[s.dataset.filter] = s.value; apply(); });
		});
		document.querySelectorAll('.iwstki-fpill').forEach(function (b) {
			b.addEventListener('click', function () {
				state[b.dataset.filter] = b.dataset.value;
				document.querySelectorAll('.iwstki-fpill[data-filter="' + b.dataset.filter + '"]').forEach(function (x) {
					x.classList.toggle('is-on', x === b);
				});
				apply();
			});
		});
		var search = document.querySelector('.iwstki-search');
		if (search) {
			search.addEventListener('input', function () { state.q = search.value.trim().toLowerCase(); apply(); });
		}
	})();

	/* ------------------------------------------------------ Import dialog */
	(function () {
		var modal = document.getElementById('iwstki-modal');
		if (!modal) return;
		var form = document.getElementById('iwstki-form');
		var title = document.getElementById('iwstki-modal-title');
		var log = modal.querySelector('.iwstki-log');
		var bar = modal.querySelector('.iwstki-progress');
		var fill = modal.querySelector('.iwstki-progress__bar');
		var go = modal.querySelector('.iwstki-go');
		var cancel = modal.querySelector('.iwstki-cancel');
		var slug = '';
		var running = false;

		function line(text, cls, link) {
			var li = document.createElement('li');
			if (cls) li.className = cls;
			li.textContent = text;
			if (link && link.href) {
				li.appendChild(document.createTextNode(' '));
				var a = document.createElement('a');
				a.href = link.href;
				a.textContent = link.text;
				a.target = '_blank';
				a.rel = 'noopener noreferrer';
				li.appendChild(a);
			}
			log.appendChild(li);
			log.scrollTop = log.scrollHeight;
		}

		function open(s, name) {
			slug = s;
			title.textContent = fmt(t.importKit, name);
			while (log.firstChild) log.removeChild(log.firstChild);
			bar.hidden = true;
			fill.style.width = '0';
			go.disabled = false;
			form.querySelectorAll('input').forEach(function (i) { i.disabled = false; });
			modal.hidden = false;
			go.focus();
		}

		function close() {
			if (running) return;
			modal.hidden = true;
		}

		document.addEventListener('click', function (e) {
			var b = e.target.closest('.iwstki-import');
			if (b && !b.disabled) { e.preventDefault(); open(b.dataset.slug, b.dataset.name); }
		});
		cancel.addEventListener('click', close);
		modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
		window.addEventListener('beforeunload', function (e) {
			if (running) { e.preventDefault(); e.returnValue = t.confirm; }
		});

		function fail(msg, buy) {
			running = false;
			go.disabled = false;
			cancel.disabled = false;
			line(t.failed + ' ' + msg, 'is-error', buy ? { href: buy, text: t.buyKit } : null);
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (running) return;
			var opts = { slug: slug };
			form.querySelectorAll('input[type=checkbox]').forEach(function (i) { opts[i.name] = i.checked ? '1' : ''; });
			running = true;
			go.disabled = true;
			cancel.disabled = true;
			form.querySelectorAll('input').forEach(function (i) { i.disabled = true; });
			while (log.firstChild) log.removeChild(log.firstChild);
			bar.hidden = false;
			line(t.starting);

			post('iwstki_start', opts).then(function (r) {
				if (!r.success) {
					return fail(r.data && r.data.message ? r.data.message : t.unknown, r.data && r.data.buy);
				}
				var steps = r.data.steps;
				var i = 0;
				line(fmt(t.got, r.data.kit, steps.length), 'is-ok');
				(function next() {
					if (i >= steps.length) return;
					post('iwstki_step', { step: steps[i] }).then(function (s) {
						if (!s.success) return fail(s.data && s.data.message ? s.data.message : t.unknown);
						i++;
						fill.style.width = Math.round((i / steps.length) * 100) + '%';
						line(s.data.message, 'is-ok', s.data.link ? { href: s.data.link, text: t.open } : null);
						if (s.data.done) {
							running = false;
							cancel.disabled = false;
							line(t.done, 'is-done', s.data.view ? { href: s.data.view, text: t.view } : null);
							document.querySelectorAll('.iwstki-import[data-slug="' + slug + '"]').forEach(function (b) {
								b.textContent = t.reimport;
							});
							return;
						}
						next();
					}).catch(function (err) { fail(String(err)); });
				})();
			}).catch(function (err) { fail(String(err)); });
		});
	})();

	/* ------------------------------------- Customer details: logo pickers */
	(function () {
		if (!window.wp || !window.wp.media) return;
		document.querySelectorAll('.iwstki-media').forEach(function (box) {
			var input = box.querySelector('input[type=hidden]');
			var prev = box.querySelector('.iwstki-media__preview');
			var img = prev.querySelector('img');
			var pick = box.querySelector('.iwstki-media__pick');
			var clear = box.querySelector('.iwstki-media__clear');
			var frame;
			pick.addEventListener('click', function () {
				if (!frame) {
					frame = window.wp.media({ title: t.pickLogo, button: { text: t.useLogo }, library: { type: 'image' }, multiple: false });
					frame.on('select', function () {
						var a = frame.state().get('selection').first().toJSON();
						input.value = a.id;
						img.src = (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url);
						prev.hidden = false;
						clear.hidden = false;
						pick.textContent = t.change;
					});
				}
				frame.open();
			});
			clear.addEventListener('click', function () {
				input.value = '';
				img.removeAttribute('src');
				prev.hidden = true;
				clear.hidden = true;
				pick.textContent = t.chooseImage;
			});
		});
	})();

	/* ----------------------------------------- Import a build by its code */
	(function () {
		var input = document.getElementById('iwstki-build-code');
		var go = document.getElementById('iwstki-build-go');
		var msg = document.getElementById('iwstki-build-msg');
		if (!input || !go) return;
		function start() {
			if (go.disabled) return;
			var code = input.value.trim().toLowerCase().replace(/^.*\/builder\//, 'build-');
			if (!/^build-[a-z0-9]{10}$/.test(code)) { msg.hidden = false; input.focus(); return; }
			msg.hidden = true;
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'iwstki-import';
			b.hidden = true;
			b.dataset.slug = code;
			b.dataset.name = code;
			document.body.appendChild(b);
			b.click();
			b.parentNode.removeChild(b);
		}
		go.addEventListener('click', start);
		input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); start(); } });
	})();
})();
