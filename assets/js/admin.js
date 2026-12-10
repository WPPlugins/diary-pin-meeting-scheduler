/* Diary Pin admin: live preview, preset picker, range outputs, colour pickers, media picker. */
(function ($) {
	'use strict';
	var A = window.DIPNAdmin || {};
	var $form = $('.dipn-form-admin');

	$('.dipn-color').wpColorPicker({ palettes: A.palette && A.palette.length ? A.palette : true, change: function () { setTimeout(preview, 0); }, clear: function () { setTimeout(preview, 0); } });

	// Click a swatch from the site's colours to use it.
	$form.on('click', '.dipn-swatch', function () {
		var $s = $(this), $in = $('#' + $s.closest('.dipn-swatches').data('for'));
		$in.wpColorPicker('color', $s.data('color'));
		setTimeout(preview, 0);
	});

	// Email preview: three tabs load the real rendered email into a sandboxed frame.
	var $frame = $('#dipn-emailframe');
	if ($frame.length) {
		var cur = 'guest';
		var load = function (kind) { cur = kind; $frame.attr('src', $frame.data('src') + '&kind=' + kind + '&t=' + Date.now()); };
		window.reloadEmailFrame = function () { load(cur); };
		$('.dipn-pvtabs .button').on('click', function () {
			$('.dipn-pvtabs .button').removeClass('button-primary'); $(this).addClass('button-primary'); load($(this).data('kind'));
		});
		$frame.on('load', function () { try { var h = this.contentWindow.document.documentElement.scrollHeight; if (h) { this.style.height = Math.min(Math.max(h, 420), 900) + 'px'; } } catch (e) {} });
		load('guest');
	}

	$form.on('input change', 'input[type=range]', function () { $(this).siblings('output').text(this.value); });

	function val(k) { var $f = $form.find('[name="dipn[' + k + ']"]').not('[type=hidden]'); return $f.length ? $f.val() : null; }
	function hex(c) { c = String(c || '#000').replace('#', ''); if (c.length === 3) { c = c[0] + c[0] + c[1] + c[1] + c[2] + c[2]; } return [parseInt(c.substr(0, 2), 16), parseInt(c.substr(2, 2), 16), parseInt(c.substr(4, 2), 16)]; }

	function glass() {
		var key = $form.find('input[name="dipn[d_preset]"]:checked').val();
		if (!key || key === 'custom') {
			return { blur: +val('d_blur'), sat: +val('d_sat'), bright: +val('d_bright'), tint: val('d_tint'), alpha: +val('d_alpha'), border: +val('d_border'), grain: +val('d_grain'), scheme: val('d_scheme') };
		}
		return A.presets[key];
	}

	function preview() {
		var pv = document.getElementById('dipn-pv');
		if (!pv) { return; }
		var g = glass(), t = hex(g.tint), ov = hex(val('overlay_color')), light = g.scheme === 'light', s = pv.style;
		s.setProperty('--dipn-accent', val('accent')); s.setProperty('--dipn-accent-text', val('accent_text'));
		s.setProperty('--dipn-text', light ? '#0f1226' : '#fff'); s.setProperty('--dipn-muted', light ? 'rgba(15,18,38,.72)' : 'rgba(255,255,255,.78)');
		s.setProperty('--dipn-glass', 'rgba(' + t.join(',') + ',' + (g.alpha / 100).toFixed(2) + ')');
		s.setProperty('--dipn-blur', g.blur + 'px'); s.setProperty('--dipn-sat', g.sat + '%'); s.setProperty('--dipn-bright', g.bright + '%');
		s.setProperty('--dipn-edge', 'rgba(255,255,255,' + (g.border / 100).toFixed(2) + ')'); s.setProperty('--dipn-grain', (g.grain / 100).toFixed(2));
		contrast(g, t);
		s.setProperty('--dipn-radius', val('d_radius') + 'px'); s.setProperty('--dipn-tile-radius', val('tile_radius') + 'px'); s.setProperty('--dipn-btn-radius', val('btn_radius') + 'px');
	}

	// WCAG contrast. The glass sits over whatever is on the page, so check the worst case.
	function lum(c) { var a = c.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * a[0] + 0.7152 * a[1] + 0.0722 * a[2]; }
	function ratio(a, b) { var x = lum(a), y = lum(b), hi = Math.max(x, y), lo = Math.min(x, y); return (hi + 0.05) / (lo + 0.05); }
	function mix(fg, bg, a) { return [0, 1, 2].map(function (i) { return Math.round(fg[i] * a + bg[i] * (1 - a)); }); }
	function contrast(g, tint) {
		var box = document.getElementById('dipn-contrast'); if (!box) { return; }
		var text = g.scheme === 'light' ? [15, 18, 38] : [255, 255, 255], a = g.alpha / 100, msgs = [];
		// Worst case: white text over a white page, or dark text over a black page.
		var worstBg = g.scheme === 'light' ? [0, 0, 0] : [255, 255, 255], eff = mix(tint, worstBg, a), r = ratio(text, eff);
		if (r < 4.5) { msgs.push(box.dataset.text.replace('%s', r.toFixed(1))); }
		var acc = hex(val('accent')), at = hex(val('accent_text')), r2 = ratio(acc, at);
		if (r2 < 4.5) { msgs.push(box.dataset.button.replace('%s', r2.toFixed(1))); }
		box.hidden = !msgs.length; box.textContent = msgs.join(' ');
	}

	// Preset cards.
	var applying = false;
	$form.on('change', 'input[name="dipn[d_preset]"]', function () {
		var key = this.value, p = A.presets[key];
		applying = true;
		$('.dipn-preset').removeClass('is-on').filter('[data-preset="' + key + '"]').addClass('is-on');
		if (p && key !== 'custom') {
			var map = { d_blur: p.blur, d_sat: p.sat, d_bright: p.bright, d_alpha: p.alpha, d_border: p.border, d_grain: p.grain, d_scheme: p.scheme };
			$.each(map, function (k, v) { var $f = $form.find('[name="dipn[' + k + ']"]').not('[type=hidden]'); $f.val(v).trigger('input'); });
			$form.find('[name="dipn[d_tint]"]').val(p.tint).wpColorPicker('color', p.tint);
		}
		applying = false;
		preview();
	});
	// Moving a slider means "custom".
	$form.on('input change', '.dipn-card--custom input[type=range], .dipn-card--custom select', function () {
		if (!applying) { $form.find('input[name="dipn[d_preset]"][value="custom"]').prop('checked', true); $('.dipn-preset').removeClass('is-on').filter('[data-preset="custom"]').addClass('is-on'); }
		preview();
	});
	$form.on('input change', 'input[type=range], select, input[type=number]', preview);
	preview();

	// Opening hours: dim a day or a block when its switch is off.
	$form.on('change', '.dipn-hours-open input[type=checkbox]', function () { $(this).closest('.dipn-hours-row').toggleClass('is-off', !this.checked); });
	$form.on('change', '.dipn-win input[type=checkbox]', function () { $(this).closest('.dipn-win').toggleClass('is-off', !this.checked); });

	// Update panel for a booking.
	var dlg = document.getElementById('dipn-editdlg');
	if (dlg) {
		$(document).on('click', '.dipn-edit', function () {
			var d = JSON.parse(this.getAttribute('data-booking')), f = dlg.querySelector('form');
			['id', 'when', 'calendar', 'link', 'name', 'email', 'phone', 'company', 'message', 'attendees', 'note'].forEach(function (k) {
				var el = f.elements[k]; if (el) { el.value = d[k] == null ? '' : d[k]; }
			});
			dlg.querySelector('[data-f=title]').textContent = d.title + ' · ' + d.email;
			var help = dlg.querySelector('[data-f=linkhelp]');
			help.textContent = d['default'] ? 'Leave empty to use the calendar details: ' + d['default'] : '';
			f.elements.allow_overlap.checked = false;
			if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
		});
		$(dlg).on('click', '.dipn-dlg-close', function () { dlg.close ? dlg.close() : dlg.removeAttribute('open'); });
		dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
	}

	// Copy a shortcode to the clipboard.
	$(document).on('click', '.dipn-copy', function () {
		var btn = this, text = btn.getAttribute('data-copy'), done = btn.getAttribute('data-done'), old = btn.textContent;
		var ok = function () { btn.textContent = done; setTimeout(function () { btn.textContent = old; }, 1400); };
		if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(ok); }
		else { var ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); ok(); } catch (e) {} document.body.removeChild(ta); }
	});

	// Email programs cannot show SVG. Draw the SVG logo here in the browser and send the server a PNG copy.
	function svgToPng(url, id) {
		var $st = $('#dipn-logostatus');
		$st.text('…');
		return fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (svg) {
			var vb = svg.match(/viewBox=["']\s*([\d.\-]+)[ ,]+([\d.\-]+)[ ,]+([\d.]+)[ ,]+([\d.]+)/i), w = parseFloat((svg.match(/<svg[^>]*\swidth=["']([\d.]+)/i) || [])[1]), h = parseFloat((svg.match(/<svg[^>]*\sheight=["']([\d.]+)/i) || [])[1]);
			var ratio = vb ? parseFloat(vb[3]) / parseFloat(vb[4]) : (w && h ? w / h : 3);
			var H = Math.max(60, Math.min(300, (A.logoH || 40) * 4)), W = Math.round(H * ratio);
			if (W > 1200) { W = 1200; H = Math.round(W / ratio); }
			return new Promise(function (resolve, reject) {
				var img = new Image();
				img.onload = function () {
					var c = document.createElement('canvas'); c.width = W; c.height = H;
					c.getContext('2d').drawImage(img, 0, 0, W, H);
					c.toBlob(function (blob) { blob ? resolve(blob) : reject(); }, 'image/png');
				};
				img.onerror = reject;
				img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
			});
		}).then(function (blob) {
			var fd = new FormData(); fd.append('action', 'dipn_logo_png'); fd.append('nonce', A.nonce); fd.append('id', id); fd.append('png', blob, 'logo.png');
			return fetch(A.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
		}).then(function (j) {
			if (!j.success) { throw new Error('x'); }
			$st.text(A.logoOk); if (typeof reloadEmailFrame === 'function') { reloadEmailFrame(); }
		}).catch(function () { $st.text(A.logoBad); });
	}
	if (A.logo) { svgToPng(A.logo.url, A.logo.id); }

	// Media picker.
	$form.on('click', '.dipn-pick-media', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.dipn-media');
		var frame = wp.media({ title: A.pick, button: { text: A.use }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON(), wide = $box.hasClass('dipn-media--logo'), u = wide ? ((a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url) : ((a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url);
			$box.find('input[type=hidden]').val(a.id);
			$box.find('.dipn-thumb').empty().append($('<img>', { src: u, alt: '' }));
			$box.find('.dipn-clear-media').prop('hidden', false);
			if ($box.hasClass('dipn-media--logo') && a.mime === 'image/svg+xml') { svgToPng(a.url, a.id); }
		});
		frame.open();
	});
	$form.on('click', '.dipn-clear-media', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.dipn-media');
		$box.find('input[type=hidden]').val(0); $box.find('.dipn-thumb').empty(); $(this).prop('hidden', true);
	});
})(jQuery);
