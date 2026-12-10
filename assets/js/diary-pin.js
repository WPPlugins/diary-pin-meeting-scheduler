/*! Diary Pin front end. No dependencies. */
(function () {
	'use strict';
	var C = window.DIPN;
	if (!C) { return; }
	var T = C.text || {};
	var tz = '';
	try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
	var loc = undefined;
	var hour12 = C.timeFormat === '12' ? true : (C.timeFormat === '24' ? false : undefined);

	var root, dialog, left, right, lastFocus, opened = false, openedAt = 0;
	var curTarget = C.target || 'main';
	var S = { step: 1, month: null, all: {}, loaded: {}, day: null, ts: null, first: null, busy: false, booking: null };

	/* ---------- helpers ---------- */
	function el(tag, attrs, kids) {
		var n = document.createElement(tag), k;
		if (attrs) { for (k in attrs) { if (attrs[k] === null || attrs[k] === undefined) { continue; } if (k === 'text') { n.textContent = attrs[k]; } else if (k === 'class') { n.className = attrs[k]; } else { n.setAttribute(k, attrs[k]); } } }
		(kids || []).forEach(function (c) { if (c) { n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); } });
		return n;
	}
	function icon(path, vb) {
		var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
		s.setAttribute('viewBox', vb || '0 0 24 24'); s.setAttribute('fill', 'none'); s.setAttribute('stroke', 'currentColor'); s.setAttribute('stroke-width', '1.8'); s.setAttribute('stroke-linecap', 'round'); s.setAttribute('stroke-linejoin', 'round'); s.setAttribute('aria-hidden', 'true');
		path.split('|').forEach(function (d) { var p = document.createElementNS('http://www.w3.org/2000/svg', 'path'); p.setAttribute('d', d); s.appendChild(p); });
		return s;
	}
	var ICON = {
		close: 'M5 5l14 14|M19 5L5 19', left: 'M15 5l-7 7 7 7', right: 'M9 5l7 7-7 7',
		clock: 'M12 21a9 9 0 100-18 9 9 0 000 18z|M12 7v5l3 2', video: 'M3 7h11a2 2 0 012 2v6a2 2 0 01-2 2H3z|M16 11l5-3v8l-5-3'
	};
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
	function keyOf(ts) { return ymd(new Date(ts * 1000)); }
	function fmtTime(ts) { return new Intl.DateTimeFormat(loc, { hour: hour12 === false ? '2-digit' : 'numeric', minute: '2-digit', hour12: hour12 }).format(new Date(ts * 1000)); }
	function fmtDate(ts) { return new Intl.DateTimeFormat(loc, { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(ts * 1000)); }
	function fill(str, map) { return String(str || '').replace(/\{(\w+)\}/g, function (m, k) { return map[k] !== undefined ? map[k] : m; }); }
	function paras(str) { return String(str || '').split(/\n\s*\n/).map(function (p) { return p.trim(); }).filter(Boolean); }
	function monthStart(d) { return new Date(d.getFullYear(), d.getMonth(), 1); }

	/* ---------- which calendar or team this window books ---------- */
	function resetState() { S.all = {}; S.loaded = {}; S.month = null; S.ts = null; S.day = null; S.first = null; S.notice = ''; S.booking = null; S.step = 1; }
	function applyCfg(cfg) {
		C.host = cfg.host; C.duration = cfg.duration; C.meetingType = cfg.meetingType; C.target = cfg.target;
		T.s1_heading = cfg.text.s1_heading; T.s1_body = cfg.text.s1_body;
	}
	// Load the chosen calendar's details the first time it is used. cb(false) if it does not exist.
	function ensureTarget(t, cb) {
		if (t === curTarget) { cb(true); return; }
		fetch(C.rest + 'config?target=' + encodeURIComponent(t), { credentials: 'omit' })
			.then(function (r) { if (!r.ok) { throw new Error('x'); } return r.json(); })
			.then(function (j) { applyCfg(j.config); curTarget = t; resetState(); cb(true); })
			.catch(function () { cb(false); });
	}
	// #schedule -> main, #schedule-marketing -> "marketing", anything else -> null
	function parseHash(h) {
		h = String(h || '').replace(/^#/, '');
		for (var i = 0; i < C.hashes.length; i++) {
			if (h === C.hashes[i]) { return 'main'; }
			if (h.indexOf(C.hashes[i] + '-') === 0) { return h.slice(C.hashes[i].length + 1); }
		}
		return null;
	}

	/* ---------- data ---------- */
	function fetchMonth(date, first) {
		var key = date.getFullYear() + '-' + date.getMonth();
		if (S.loaded[key] && !first) { return Promise.resolve(); }
		var a = new Date(date.getFullYear(), date.getMonth(), -1), b = new Date(date.getFullYear(), date.getMonth() + 1, 2);
		var url = C.rest + 'slots?from=' + ymd(a) + '&to=' + ymd(b) + '&target=' + encodeURIComponent(curTarget) + (first ? '&first=1' : '');
		return fetch(url, { credentials: 'omit' }).then(function (r) { return r.json(); }).then(function (j) {
			(j.slots || []).forEach(function (t) { S.all[t] = 1; });
			S.loaded[key] = true;
			if (first) { S.first = j.first; }
		});
	}
	function dayMap() {
		var m = {}, now = Date.now() / 1000;
		Object.keys(S.all).forEach(function (t) { t = +t; if (t > now) { (m[keyOf(t)] = m[keyOf(t)] || []).push(t); } });
		Object.keys(m).forEach(function (k) { m[k].sort(function (x, y) { return x - y; }); });
		return m;
	}

	/* ---------- shell ---------- */
	function build() {
		if (root) { return; }
		root = el('div', { 'class': 'dipn-root' + (C.light ? ' dipn-light' : ''), 'aria-hidden': 'true' });
		var overlay = el('div', { 'class': 'dipn-overlay' });
		overlay.addEventListener('click', close);
		dialog = el('div', { 'class': 'dipn-dialog', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'dipn-title', tabindex: '-1' });
		var x = el('button', { type: 'button', 'class': 'dipn-close', 'aria-label': T.close_label || 'Close' }, [icon(ICON.close)]);
		x.addEventListener('click', close);
		var grid = el('div', { 'class': 'dipn-grid' });
		left = el('div', { 'class': 'dipn-left' });
		right = el('div', { 'class': 'dipn-right' });
		grid.appendChild(left); grid.appendChild(right);
		if (C.preview) { dialog.appendChild(el('div', { 'class': 'dipn-previewbar', role: 'note', text: T.preview_note || 'Preview only: nothing is booked or emailed.' })); }
		dialog.appendChild(x); dialog.appendChild(grid);
		root.appendChild(overlay); root.appendChild(dialog);
		document.body.appendChild(root);
		root.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { e.stopPropagation(); close(); return; }
			if (e.key !== 'Tab') { return; }
			var f = [].slice.call(dialog.querySelectorAll('button:not(:disabled),input,textarea,a[href],[tabindex]:not([tabindex="-1"])')).filter(function (n) { return n.offsetParent !== null; });
			if (!f.length) { return; }
			var first = f[0], last = f[f.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		});
	}

	function renderLeft(h, body) {
		left.textContent = '';
		var av = C.host.avatar ? el('img', { 'class': 'dipn-avatar', src: C.host.avatar, alt: C.host.name || '', width: 76, height: 76 }) : el('div', { 'class': 'dipn-avatar', 'aria-hidden': 'true', text: C.host.initial || '' });
		left.appendChild(av);
		var meta = el('div', { 'class': 'dipn-meta' });
		if (C.duration) { meta.appendChild(el('span', null, [icon(ICON.clock), C.duration])); }
		if (C.meetingType) { meta.appendChild(el('span', null, [icon(ICON.video), C.meetingType])); }
		left.appendChild(meta);
		left.appendChild(el('h2', { 'class': 'dipn-h', id: 'dipn-title', text: h }));
		var copy = el('div', { 'class': 'dipn-copy' });
		paras(body).forEach(function (p) { copy.appendChild(el('p', { text: p })); });
		left.appendChild(copy);
	}

	/* ---------- smooth transitions ---------- */
	function reduced() { return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches); }
	// Fade and slide the old step out, swap the content, then ease the window to its new height while the new step slides in.
	function goStep(fn, dir) {
		var grid = dialog && dialog.querySelector('.dipn-grid');
		if (!grid || !opened || reduced()) { fn(); return; }
		grid.style.setProperty('--dipn-dir', dir);
		var h0 = grid.offsetHeight;
		grid.classList.add('is-out');
		setTimeout(function () {
			grid.style.height = h0 + 'px'; grid.style.overflow = 'hidden';
			fn();
			// The focused button was just replaced: put focus back inside the window so keyboard users are not lost.
			if (!dialog.contains(document.activeElement)) { dialog.focus({ preventScroll: true }); }
			grid.style.height = 'auto';
			var h1 = grid.offsetHeight;
			grid.style.height = h0 + 'px';
			grid.classList.remove('is-out'); grid.classList.add('is-in');
			void grid.offsetHeight;
			grid.style.transition = 'height .32s cubic-bezier(.2,.8,.2,1), opacity .26s ease, transform .32s cubic-bezier(.2,.8,.2,1)';
			grid.classList.remove('is-in');
			grid.style.height = h1 + 'px';
			setTimeout(function () { grid.style.height = ''; grid.style.overflow = ''; grid.style.transition = ''; }, 360);
		}, 150);
	}

	/* ---------- step 1: pick ---------- */
	function step1() {
		S.step = 1;
		renderLeft(T.s1_heading, T.s1_body);
		right.textContent = '';
		if (S.notice) { right.appendChild(el('div', { 'class': 'dipn-banner', role: 'alert', text: S.notice })); S.notice = ''; }
		if (!C.enabled) { right.appendChild(el('div', { 'class': 'dipn-state', role: 'status', text: T.m_closed })); return; }
		var wrap = el('div');
		var pick = el('div', { 'class': 'dipn-pick' });
		var calCol = el('div', { 'class': 'dipn-calendar' }), timeCol = el('div', { 'class': 'dipn-times-wrap' });
		pick.appendChild(calCol); pick.appendChild(timeCol);
		wrap.appendChild(pick);
		var next = el('button', { type: 'button', 'class': 'dipn-btn', disabled: 'disabled', text: T.s1_next });
		next.addEventListener('click', function () { if (S.ts) { goStep(step2, 1); } });
		wrap.appendChild(next);
		if (tz) { wrap.appendChild(el('p', { 'class': 'dipn-tz', text: fill(T.s1_tz_note, { timezone: tz.replace(/_/g, ' ') }) })); }
		right.appendChild(wrap);
		S.ui = { calCol: calCol, timeCol: timeCol, next: next };
		calCol.appendChild(el('div', { 'class': 'dipn-state' }, [el('div', { 'class': 'dipn-spin', role: 'status', 'aria-label': T.s1_loading })]));
		var go = function () { drawCal(); drawTimes(); };
		if (!S.month) {
			fetchMonth(monthStart(new Date()), true).then(function () {
				var start = S.first ? new Date(S.first * 1000) : new Date();
				S.month = monthStart(start);
				return fetchMonth(S.month);
			}).then(function () {
				var m = dayMap(), keys = Object.keys(m).filter(function (k) { return k.slice(0, 7) === S.month.getFullYear() + '-' + pad(S.month.getMonth() + 1); }).sort();
				if (!S.day && keys.length) { S.day = keys[0]; }
				go();
			}).catch(function () { calCol.textContent = ''; calCol.appendChild(el('div', { 'class': 'dipn-state', role: 'alert', text: T.m_generic })); });
		} else { go(); }
	}

	function drawCal() {
		var ui = S.ui; if (!ui) { return; }
		var col = ui.calCol; col.textContent = '';
		var m = dayMap(), now = new Date(), limit = new Date(now.getTime() + C.maxDays * 864e5);
		var head = el('div', { 'class': 'dipn-cal-head' });
		var prev = el('button', { type: 'button', 'class': 'dipn-nav', 'aria-label': T.prev_month || 'Previous month' }, [icon(ICON.left)]);
		var nxt = el('button', { type: 'button', 'class': 'dipn-nav', 'aria-label': T.next_month || 'Next month' }, [icon(ICON.right)]);
		var fadeCal = S.fadeCal; S.fadeCal = false;
		prev.disabled = S.month <= monthStart(now);
		nxt.disabled = new Date(S.month.getFullYear(), S.month.getMonth() + 1, 1) > limit;
		prev.addEventListener('click', function () { shift(-1); });
		nxt.addEventListener('click', function () { shift(1); });
		head.appendChild(prev);
		head.appendChild(el('div', { 'class': 'dipn-cal-title', 'aria-live': 'polite', text: new Intl.DateTimeFormat(loc, { month: 'long', year: 'numeric' }).format(S.month) }));
		head.appendChild(nxt);
		col.appendChild(head);
		var dow = el('div', { 'class': 'dipn-dow', 'aria-hidden': 'true' }), ws = C.weekStart, i;
		for (i = 0; i < 7; i++) { var d0 = new Date(2026, 0, 4 + ((ws + i) % 7)); dow.appendChild(el('div', { text: new Intl.DateTimeFormat(loc, { weekday: 'short' }).format(d0).slice(0, 2) })); }
		col.appendChild(dow);
		var days = el('div', { 'class': 'dipn-days' });
		var first = new Date(S.month.getFullYear(), S.month.getMonth(), 1), lead = (first.getDay() - ws + 7) % 7, total = new Date(S.month.getFullYear(), S.month.getMonth() + 1, 0).getDate(), any = false;
		for (i = 0; i < lead; i++) { days.appendChild(el('div', { 'class': 'dipn-day is-blank' })); }
		for (i = 1; i <= total; i++) {
			(function (n) {
				var d = new Date(S.month.getFullYear(), S.month.getMonth(), n), k = ymd(d), has = !!m[k];
				var cls = 'dipn-day' + (has ? ' is-avail' : '') + (k === S.day ? ' is-sel' : '') + (k === ymd(now) ? ' is-today' : '');
				var b = el('button', { type: 'button', 'class': cls, text: String(n), 'aria-label': new Intl.DateTimeFormat(loc, { weekday: 'long', day: 'numeric', month: 'long' }).format(d) + (has ? '' : ' (' + (T.day_unavailable || 'unavailable') + ')'), 'aria-pressed': k === S.day ? 'true' : 'false' });
				if (has) { any = true; b.addEventListener('click', function () { S.day = k; S.ts = null; drawCal(); drawTimes(); }); b.tabIndex = (k === S.day) ? 0 : -1; } else { b.disabled = true; }
				days.appendChild(b);
			})(i);
		}
		// Make sure one available day is reachable with Tab even if none is selected yet.
		if (!days.querySelector('.is-avail[tabindex="0"]')) { var firstAvail = days.querySelector('.is-avail'); if (firstAvail) { firstAvail.tabIndex = 0; } }
		days.addEventListener('keydown', function (e) {
			var step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
			if (!step) { return; }
			var all = [].slice.call(days.querySelectorAll('.dipn-day:not(.is-blank)')), i = all.indexOf(document.activeElement);
			if (i < 0) { return; }
			e.preventDefault();
			for (var j = i + step; j >= 0 && j < all.length; j += step) {
				if (all[j].classList.contains('is-avail')) { all.forEach(function (n) { n.tabIndex = -1; }); all[j].tabIndex = 0; all[j].focus(); return; }
			}
		});
		if (fadeCal) { days.classList.add('dipn-fade'); }
		col.appendChild(days);
		if (!any) { col.appendChild(el('p', { 'class': 'dipn-note', role: 'status', text: T.s1_empty_month })); }
	}

	function shift(dir) {
		S.fadeCal = true;
		S.month = new Date(S.month.getFullYear(), S.month.getMonth() + dir, 1);
		S.ui.calCol.textContent = '';
		S.ui.calCol.appendChild(el('div', { 'class': 'dipn-state' }, [el('div', { 'class': 'dipn-spin' })]));
		fetchMonth(S.month).then(function () {
			var m = dayMap(), pre = S.month.getFullYear() + '-' + pad(S.month.getMonth() + 1);
			if (!S.day || S.day.slice(0, 7) !== pre) { var ks = Object.keys(m).filter(function (k) { return k.slice(0, 7) === pre; }).sort(); S.day = ks[0] || null; S.ts = null; }
			drawCal(); drawTimes();
		}).catch(function () { drawCal(); });
	}

	function drawTimes() {
		var ui = S.ui; if (!ui) { return; }
		var col = ui.timeCol; col.textContent = '';
		col.appendChild(el('div', { 'class': 'dipn-times-h', text: T.s1_select_time }));
		var list = el('div', { 'class': 'dipn-times', role: 'group', 'aria-label': T.times_label || T.s1_select_time });
		var slots = (S.day && dayMap()[S.day]) || [];
		if (!slots.length) { col.appendChild(el('p', { 'class': 'dipn-note', text: S.day ? T.s1_empty_day : '' })); }
		slots.forEach(function (t) {
			var b = el('button', { type: 'button', 'class': 'dipn-time' + (t === S.ts ? ' is-sel' : ''), 'aria-pressed': t === S.ts ? 'true' : 'false', text: fmtTime(t) });
			b.addEventListener('click', function () { S.ts = t; [].forEach.call(list.children, function (c) { c.classList.remove('is-sel'); c.setAttribute('aria-pressed', 'false'); }); b.classList.add('is-sel'); b.setAttribute('aria-pressed', 'true'); ui.next.disabled = false; });
			list.appendChild(b);
		});
		if (slots.length) { list.classList.add('dipn-fade'); col.appendChild(list); }
		ui.next.disabled = !S.ts;
	}

	/* ---------- step 2: details ---------- */
	function step2() {
		S.step = 2; S.shownAt = Date.now();
		renderLeft(T.s2_heading, T.s2_body);
		right.textContent = '';
		var sum = el('div', { 'class': 'dipn-summary' });
		var txt = el('div'); txt.appendChild(el('strong', { text: T.s2_summary_title })); txt.appendChild(el('span', { text: fmtDate(S.ts) + ' · ' + fmtTime(S.ts) }));
		var chg = el('button', { type: 'button', 'class': 'dipn-link', text: T.s2_change });
		chg.addEventListener('click', function () { goStep(step1, -1); });
		sum.appendChild(txt); sum.appendChild(chg);
		right.appendChild(sum);

		var form = el('form', { 'class': 'dipn-form', novalidate: 'novalidate' });
		var banner = el('div', { 'class': 'dipn-banner', role: 'alert', hidden: 'hidden' });
		form.appendChild(banner);
		var inputs = {};
		C.fields.forEach(function (f) {
			var wrap = el('div', { 'class': 'dipn-field', 'data-f': f.key }), id = 'dipn-f-' + f.key, err = el('span', { 'class': 'dipn-err', id: id + '-e', hidden: 'hidden' });
			var input;
			if (f.type === 'checkbox') {
				input = el('input', { type: 'checkbox', id: id, name: f.key });
				var lab = el('label', { 'class': 'dipn-check', 'for': id });
				lab.appendChild(input);
				var span = el('span'), parts = String(f.label).split('{link}');
				span.appendChild(document.createTextNode(parts[0]));
				if (parts.length > 1) { if (C.consentUrl) { span.appendChild(el('a', { href: C.consentUrl, target: '_blank', rel: 'noopener', text: C.consentLink })); } else { span.appendChild(document.createTextNode(C.consentLink)); } span.appendChild(document.createTextNode(parts.slice(1).join('{link}'))); }
				lab.appendChild(span); wrap.appendChild(lab);
			} else {
				wrap.appendChild(el('label', { 'class': 'dipn-lab dipn-sr', 'for': id, text: f.label + (f.required ? ' *' : '') }));
				var ph = (f.placeholder || f.label) + (f.required ? ' *' : '');
				input = f.type === 'textarea' ? el('textarea', { 'class': 'dipn-textarea', id: id, name: f.key, rows: 3, placeholder: ph }) : el('input', { 'class': 'dipn-input', id: id, name: f.key, type: f.type, placeholder: ph, autocomplete: f.key === 'name' ? 'name' : (f.key === 'email' ? 'email' : (f.key === 'phone' ? 'tel' : (f.key === 'company' ? 'organization' : 'off'))) });
				wrap.appendChild(input);
			}
			if (f.required) { input.setAttribute('aria-required', 'true'); }
			input.setAttribute('aria-describedby', id + '-e');
			wrap.appendChild(err);
			form.appendChild(wrap);
			inputs[f.key] = { input: input, wrap: wrap, err: err, f: f };
			input.addEventListener('input', function () { clear(inputs[f.key]); });
		});

		var cols = [], colBox = el('div', { 'class': 'dipn-colbox' });
		if (C.colleagues.on) {
			var add = el('button', { type: 'button', 'class': 'dipn-link', text: T.col_label, style: 'align-self:flex-start' });
			add.addEventListener('click', function () {
				if (cols.length >= C.colleagues.max) { return; }
				var row = el('div', { 'class': 'dipn-colrow' }), inp = el('input', { 'class': 'dipn-input', type: 'email', placeholder: T.col_placeholder, 'aria-label': T.col_placeholder, autocomplete: 'off' });
				var rm = el('button', { type: 'button', 'class': 'dipn-link', text: T.col_remove });
				var item = { row: row, input: inp };
				rm.addEventListener('click', function () { colBox.removeChild(row); cols.splice(cols.indexOf(item), 1); add.hidden = false; });
				row.appendChild(inp); row.appendChild(rm); colBox.appendChild(row); cols.push(item); inp.focus();
				if (cols.length >= C.colleagues.max) { add.hidden = true; }
			});
			form.appendChild(colBox); form.appendChild(add);
		}
		form.appendChild(el('div', { 'class': 'dipn-hp', 'aria-hidden': 'true' }, [el('input', { type: 'text', name: 'dipn_hp', tabindex: '-1', autocomplete: 'off', 'data-lpignore': 'true', 'data-1p-ignore': 'true' })]));
		var submit = el('button', { type: 'submit', 'class': 'dipn-btn', text: T.s2_submit });
		form.appendChild(submit);
		right.appendChild(form);

		function clear(o) { o.wrap.classList.remove('is-bad'); o.err.hidden = true; o.input.removeAttribute('aria-invalid'); }
		function bad(o, msg) { o.wrap.classList.add('is-bad'); o.err.textContent = msg; o.err.hidden = false; o.input.setAttribute('aria-invalid', 'true'); }

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (S.busy) { return; }
			banner.hidden = true;
			var ok = true, firstBad = null, data = { start: S.ts, target: curTarget, tz: tz, elapsed: (Date.now() - openedAt) / 1000, hp: form.elements.dipn_hp.value, colleagues: [] };
			Object.keys(inputs).forEach(function (k) {
				var o = inputs[k], v = o.f.type === 'checkbox' ? o.input.checked : o.input.value.trim();
				clear(o);
				if (o.f.required && !v) { bad(o, o.f.type === 'checkbox' ? T.m_consent : T.m_required); ok = false; firstBad = firstBad || o.input; }
				else if (o.f.type === 'email' && v && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v)) { bad(o, T.m_email); ok = false; firstBad = firstBad || o.input; }
				data[k] = v;
			});
			cols.forEach(function (c) { var v = c.input.value.trim(); c.input.removeAttribute('aria-invalid'); if (v) { if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v)) { c.input.setAttribute('aria-invalid', 'true'); ok = false; firstBad = firstBad || c.input; banner.textContent = T.m_email; banner.hidden = false; } else { data.colleagues.push(v); } } });
			if (!ok) { if (firstBad) { firstBad.focus(); } return; }
			S.busy = true; submit.disabled = true; submit.textContent = T.s2_submitting;
			if (C.preview) { setTimeout(function () { S.busy = false; S.booking = { ok: true, start: S.ts, end: S.ts + 1800, link: '', google: '#', ics: '#' }; S.vals = data; goStep(step3, 1); }, 500); return; }
			fetch(C.rest + 'book', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'omit' })
				.then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
				.then(function (res) {
					S.busy = false; submit.disabled = false; submit.textContent = T.s2_submit;
					var j = res.j || {};
					if (j.ok) { S.booking = j; S.vals = data; goStep(step3, 1); return; }
					if (j.code === 'taken') { S.all = {}; S.loaded = {}; S.month = null; S.ts = null; S.day = null; S.notice = j.message; goStep(step1, -1); return; }
					if (j.field && inputs[j.field]) { bad(inputs[j.field], j.message); inputs[j.field].input.focus(); return; }
					banner.textContent = j.message || T.m_generic; banner.hidden = false;
				})
				.catch(function () { S.busy = false; submit.disabled = false; submit.textContent = T.s2_submit; banner.textContent = T.m_generic; banner.hidden = false; });
		});
		var f1 = form.querySelector('input:not([name=dipn_hp]),textarea'); if (f1) { f1.focus({ preventScroll: true }); }
	}

	/* ---------- step 3: done ---------- */
	function step3() {
		S.step = 3;
		var v = S.vals || {}, b = S.booking, map = { name: v.name || '', email: v.email || '', date: fmtDate(b.start), time: fmtTime(b.start) };
		renderLeft(fill(T.s3_heading, map), fill(T.s3_body, map));
		left.querySelector('.dipn-copy').classList.add('dipn-keep');
		right.textContent = '';
		var box = el('div', { 'class': 'dipn-done', role: 'status' });
		var when = el('div', { 'class': 'dipn-kv' }, [el('b', { text: T.s3_when_label }), el('span', { text: fmtDate(b.start) + ' · ' + fmtTime(b.start) })]);
		box.appendChild(when);
		if (b.details) { box.appendChild(el('div', { 'class': 'dipn-kv dipn-kv--text' }, [el('b', { text: T.s3_link_label }), el('span', { text: b.details })])); }
		else if (b.link) { box.appendChild(el('div', { 'class': 'dipn-kv' }, [el('b', { text: T.s3_link_label }), el('a', { href: b.link, target: '_blank', rel: 'noopener noreferrer', text: b.link })])); }
		box.appendChild(el('div', { 'class': 'dipn-label', text: T.s3_add_calendar }));
		var row = el('div', { 'class': 'dipn-btns' });
		row.appendChild(el('a', { 'class': 'dipn-btn dipn-btn--ghost', href: b.google, target: '_blank', rel: 'noopener noreferrer', text: T.s3_google }));
		row.appendChild(el('a', { 'class': 'dipn-btn dipn-btn--ghost', href: b.ics, text: T.s3_ics }));
		box.appendChild(row);
		var done = el('button', { type: 'button', 'class': 'dipn-btn', text: T.s3_close });
		done.addEventListener('click', close);
		box.appendChild(done);
		right.appendChild(box);
		S.all = {}; S.loaded = {}; S.month = null; S.ts = null; S.day = null;
		done.focus({ preventScroll: true });
	}

	/* ---------- open / close ---------- */
	var inerted = [], closeTimer = 0;
	function inertPage(on) {
		if (on) {
			[].forEach.call(document.body.children, function (n) {
				if (n === root || /^(SCRIPT|STYLE|LINK|NOSCRIPT)$/.test(n.tagName) || n.hasAttribute('inert')) { return; }
				n.setAttribute('inert', ''); inerted.push(n);
			});
		} else {
			inerted.forEach(function (n) { n.removeAttribute('inert'); });
			inerted = [];
		}
	}
	function open(t) {
		if (opened) { return; }
		t = (typeof t === 'string' && t) ? t : 'main';
		build();
		clearTimeout(closeTimer); root.classList.remove('is-closing');
		opened = true; openedAt = Date.now();
		lastFocus = document.activeElement;
		root.classList.add('is-open'); root.setAttribute('aria-hidden', 'false');
		document.documentElement.classList.add('dipn-lock');
		inertPage(true);
		dialog.focus({ preventScroll: true });
		if (t === curTarget) { if (S.step === 3) { S.step = 1; } step1(); return; }
		// A different calendar or team: show a spinner while its details load.
		left.textContent = ''; right.textContent = '';
		right.appendChild(el('div', { 'class': 'dipn-state' }, [el('div', { 'class': 'dipn-spin', role: 'status', 'aria-label': T.s1_loading })]));
		ensureTarget(t, function (ok) {
			if (!opened) { return; }
			if (!ok) { right.textContent = ''; right.appendChild(el('div', { 'class': 'dipn-state', role: 'alert', text: T.m_generic })); return; }
			step1();
		});
	}
	function close() {
		if (!opened) { return; }
		opened = false;
		root.classList.add('is-closing');
		inertPage(false);
		clearTimeout(closeTimer);
		closeTimer = setTimeout(function () {
			root.classList.remove('is-open', 'is-closing'); root.setAttribute('aria-hidden', 'true');
			document.documentElement.classList.remove('dipn-lock');
		}, reduced() ? 0 : 190);
		if (parseHash(location.hash) !== null && history.replaceState) { history.replaceState(null, '', location.pathname + location.search); }
		if (lastFocus && lastFocus.focus) { try { lastFocus.focus({ preventScroll: true }); } catch (e) {} }
	}
	function fromHash() { var t = parseHash(location.hash); if (t !== null) { open(t); } }

	document.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('[data-dipn-open],.dipn-open,a[href*="#"]') : null;
		if (!a) { return; }
		if (a.hasAttribute('data-dipn-open') || a.classList.contains('dipn-open')) { e.preventDefault(); open(a.getAttribute('data-dipn-open') || 'main'); return; }
		var href = a.getAttribute('href') || '', i = href.indexOf('#'), tg = i > -1 ? parseHash(href.slice(i + 1)) : null;
		if (tg !== null) {
			var path = href.slice(0, i);
			if (!path || path === location.pathname || path === location.href.split('#')[0]) { e.preventDefault(); open(tg); }
		}
	});
	// Escape always closes, even if focus was lost while the content changed.
	document.addEventListener('keydown', function (e) { if (opened && e.key === 'Escape') { close(); } });
	window.addEventListener('hashchange', fromHash);
	window.DiaryPin = { open: open, close: close };
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fromHash); } else { fromHash(); }
})();
