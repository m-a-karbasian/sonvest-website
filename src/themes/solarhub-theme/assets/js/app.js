/* SolarHub front-end: quotation basket, comparison, request forms, drawers, analytics events.
 * Vanilla JS, no build step. All network calls go to the SolarHub REST API (window.SH.rest). */
(function () {
	'use strict';

	var SH = window.SH || {};
	window.SH = SH;

	/* ------------------------------------------------------------------ utils */
	var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
	var FA = '۰۱۲۳۴۵۶۷۸۹', AR = '٠١٢٣٤٥٦٧٨٩';

	function toLatin(s) {
		return String(s == null ? '' : s).replace(/[۰-۹]/g, function (d) { return FA.indexOf(d); })
			.replace(/[٠-٩]/g, function (d) { return AR.indexOf(d); }).replace(/[٬,]/g, '').replace('٫', '.');
	}
	function toFa(s) { return String(s).replace(/\d/g, function (d) { return FA[d]; }); }
	function num(s) { var v = parseFloat(toLatin(s).trim()); return isFinite(v) ? v : null; }
	function fmt(n, digits) {
		if (n == null || !isFinite(n)) { return '—'; }
		return toFa(Number(n).toLocaleString('en-US', { maximumFractionDigits: digits == null ? 0 : digits }).replace(/,/g, '٬').replace('.', '٫'));
	}
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
	}
	function uuid() {
		if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
		return 'x' + Date.now().toString(16) + Math.random().toString(16).slice(2) + Math.random().toString(16).slice(2);
	}
	function store(kind) {
		var s = kind === 'session' ? 'sessionStorage' : 'localStorage';
		return {
			get: function (k, d) { try { var v = window[s].getItem(k); return v ? JSON.parse(v) : d; } catch (e) { return d; } },
			set: function (k, v) { try { window[s].setItem(k, JSON.stringify(v)); } catch (e) { /* storage unavailable */ } },
			del: function (k) { try { window[s].removeItem(k); } catch (e) { /* ignore */ } }
		};
	}
	var local = store('local'), session = store('session');
	function icon(name) { return '<svg class="icon icon-' + name + '" aria-hidden="true" focusable="false"><use href="#i-' + name + '"></use></svg>'; }

	function announce(msg) {
		var live = document.getElementById('sh-live');
		if (live) { live.textContent = ''; setTimeout(function () { live.textContent = msg; }, 50); }
	}
	var toastTimer;
	function toast(html, msg) {
		var t = document.getElementById('sh-toast');
		if (!t) { return; }
		t.innerHTML = html;
		t.hidden = false;
		announce(msg || t.textContent);
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { t.hidden = true; }, 5000);
	}

	/* -------------------------------------------------------------- analytics
	 * Only non-personal event data is pushed. Never phone numbers, files or free text. */
	function track(event, params) {
		if (!SH.datalayer) { return; }
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push(Object.assign({ event: 'sh_' + event }, params || {}));
	}
	SH.track = track;

	/* ------------------------------------------------------------ attribution */
	(function captureAttribution() {
		var params = new URLSearchParams(location.search);
		var current = session.get('sh_attr', null);
		var hasUtm = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'].some(function (k) { return params.get(k); });
		if (current && !hasUtm) { return; }
		var a = { landing: location.pathname };
		['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'].forEach(function (k) { if (params.get(k)) { a[k] = params.get(k).slice(0, 100); } });
		try {
			if (document.referrer) {
				var host = new URL(document.referrer).hostname;
				if (host && host !== location.hostname) { a.referrer = host; }
			}
		} catch (e) { /* ignore */ }
		session.set('sh_attr', a);
	})();

	/* ----------------------------------------------------------------- basket */
	var BASKET_KEY = 'sh_basket_v1';
	var Basket = {
		items: function () { return local.get(BASKET_KEY, []); },
		save: function (items) { local.set(BASKET_KEY, items); Basket.render(); },
		add: function (id, qty, extra) {
			var items = Basket.items();
			var line = items.filter(function (l) { return !l.custom && String(l.id) === String(id); })[0];
			if (line) { line.qty = Math.max(1, (line.qty || 0) + qty); }
			else { items.push(Object.assign({ id: Number(id), qty: qty, note: '', subs: '' }, extra || {})); }
			Basket.save(items);
		},
		count: function () { return Basket.items().length; },
		render: function () {
			var n = Basket.count();
			$$('[data-sh-basket-count]').forEach(function (el) { el.textContent = toFa(n); el.setAttribute('data-count', n); });
		},
		clear: function () { local.del(BASKET_KEY); Basket.render(); }
	};
	SH.Basket = Basket;

	function readQty(btn) {
		var min = parseInt(btn.getAttribute('data-qty'), 10) || 1;
		var from = btn.getAttribute('data-qty-from');
		if (from) {
			var input = $(from);
			if (input) {
				min = parseInt(input.getAttribute('data-min'), 10) || 1;
				var v = Math.round(num(input.value) || 0);
				if (v < min) {
					input.value = toFa(min);
					toast(esc('حداقل سفارش ' + toFa(min) + ' عدد است؛ تعداد اصلاح شد.'));
					return min;
				}
				return v;
			}
		}
		return min;
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-sh-add]');
		if (!btn) { return; }
		e.preventDefault();
		var qty = readQty(btn);
		Basket.add(btn.getAttribute('data-sh-add'), qty);
		track('quote_add', { product_id: Number(btn.getAttribute('data-sh-add')), quantity: qty });
		toast(icon('check') + '<span>' + esc(btn.getAttribute('data-name') || 'محصول') + ' به سبد استعلام اضافه شد.</span> <a href="' + esc(SH.pages.quote) + '">مشاهده سبد</a>');
	});
	$$('[data-sh-add-form]').forEach(function (f) {
		f.addEventListener('submit', function (e) { e.preventDefault(); var b = $('[data-sh-add]', f); if (b) { b.click(); } });
	});
	document.addEventListener('click', function (e) {
		var step = e.target.closest('[data-qty-step]');
		if (!step) { return; }
		var input = step.parentNode.querySelector('input');
		var min = parseInt(input.getAttribute('data-min'), 10) || 1;
		var v = Math.max(min, Math.round((num(input.value) || 0) + Number(step.getAttribute('data-qty-step'))));
		input.value = toFa(v);
		input.dispatchEvent(new Event('change', { bubbles: true }));
	});
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-sh-reorder]');
		if (!btn) { return; }
		var lines = [];
		try { lines = JSON.parse(btn.getAttribute('data-sh-reorder')); } catch (err) { return; }
		lines.forEach(function (l) { Basket.add(l.id, l.qty, { note: l.note || '', subs: l.subs || '' }); });
		toast(icon('check') + '<span>' + toFa(lines.length) + ' قلم به سبد استعلام اضافه شد. قیمت و موجودی دوباره بررسی می‌شود.</span> <a href="' + esc(SH.pages.quote) + '">مشاهده سبد</a>');
	});

	/* ---------------------------------------------------------------- compare */
	var COMPARE_KEY = 'sh_compare_v1';
	var Compare = {
		get: function () { return local.get(COMPARE_KEY, { cat: '', ids: [] }); },
		set: function (v) { local.set(COMPARE_KEY, v); Compare.render(); },
		url: function () { var c = Compare.get(); return SH.pages.compare + (SH.pages.compare.indexOf('?') > -1 ? '&' : '?') + 'ids=' + c.ids.join(','); },
		render: function () {
			var c = Compare.get();
			$$('[data-sh-compare]').forEach(function (cb) { cb.checked = c.ids.indexOf(Number(cb.getAttribute('data-sh-compare'))) > -1; });
			$$('[data-sh-compare-link]').forEach(function (a) { a.hidden = c.ids.length === 0; a.href = Compare.url(); });
			$$('[data-sh-compare-count]').forEach(function (el) { el.textContent = toFa(c.ids.length); el.setAttribute('data-count', c.ids.length); });
			$$('[data-sh-compare-bar]').forEach(function (bar) {
				if (!c.ids.length) { bar.classList.remove('is-visible'); bar.innerHTML = ''; return; }
				bar.classList.add('is-visible');
				bar.innerHTML = icon('compare') + '<span>' + toFa(c.ids.length) + ' محصول برای مقایسه انتخاب شده (حداکثر ۴، از یک دسته).</span>' +
					(c.ids.length > 1 ? '<a class="btn btn-blue btn-sm" href="' + esc(Compare.url()) + '">مقایسه</a>' : '<span class="small">حداقل ۲ محصول انتخاب کنید.</span>') +
					'<button type="button" class="btn btn-ghost btn-sm" data-compare-clear>پاک کردن</button>';
			});
		}
	};
	document.addEventListener('change', function (e) {
		var cb = e.target.closest('[data-sh-compare]');
		if (!cb) { return; }
		var c = Compare.get(), id = Number(cb.getAttribute('data-sh-compare')), cat = cb.getAttribute('data-cat') || '';
		if (cb.checked) {
			if (c.ids.length && c.cat && cat !== c.cat) {
				cb.checked = false;
				toast(icon('info') + '<span>مقایسه فقط بین محصولات یک دسته ممکن است. ابتدا فهرست مقایسه فعلی را پاک کنید.</span> <button type="button" class="btn btn-ghost btn-sm" data-compare-clear style="color:#FFB627">پاک کردن</button>');
				return;
			}
			if (c.ids.length >= 4) {
				cb.checked = false;
				toast(icon('info') + '<span>حداکثر ۴ محصول را می‌توان مقایسه کرد.</span>');
				return;
			}
			c.cat = cat; c.ids.push(id);
		} else {
			c.ids = c.ids.filter(function (x) { return x !== id; });
			if (!c.ids.length) { c.cat = ''; }
		}
		Compare.set(c);
		announce(cb.checked ? 'به مقایسه اضافه شد' : 'از مقایسه حذف شد');
	});
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-compare-clear]')) { Compare.set({ cat: '', ids: [] }); announce('فهرست مقایسه پاک شد'); }
	});

	/* ---------------------------------------------------------------- drawers */
	var lastOpener = null;
	document.addEventListener('click', function (e) {
		var opener = e.target.closest('[data-sh-open]');
		if (opener) {
			var d = document.getElementById(opener.getAttribute('data-sh-open'));
			if (d && d.showModal) { lastOpener = opener; d.showModal(); }
			return;
		}
		var closer = e.target.closest('[data-sh-close]');
		if (closer) { var dlg = closer.closest('dialog'); if (dlg) { dlg.close(); } return; }
		if (e.target.tagName === 'DIALOG' && e.target.open) {
			var r = e.target.getBoundingClientRect();
			if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) { e.target.close(); }
		}
	});
	$$('dialog').forEach(function (d) {
		d.addEventListener('close', function () { if (lastOpener) { lastOpener.focus(); lastOpener = null; } });
	});

	/* ---------------------------------------------------------- catalog forms */
	$$('[data-sh-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
	$$('.filters-aside [data-sh-filters]').forEach(function (f) {
		f.addEventListener('change', function () { f.submit(); });
	});

	/* ---------------------------------------------------------------- gallery */
	$$('[data-sh-gallery]').forEach(function (g) {
		var main = $('[data-sh-gallery-main]', g);
		$$('.pd-thumbs button', g).forEach(function (b) {
			b.addEventListener('click', function () {
				if (main) { main.src = b.getAttribute('data-full'); main.removeAttribute('srcset'); }
				$$('.pd-thumbs button', g).forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
			});
		});
	});

	/* ------------------------------------------- image loading error state */
	document.addEventListener('error', function (e) {
		var img = e.target;
		if (img.tagName !== 'IMG' || img.getAttribute('data-sh-failed') || !SH.missingImg) { return; }
		img.setAttribute('data-sh-failed', '1');
		img.removeAttribute('srcset');
		img.src = SH.missingImg;
		img.alt = 'تصویر بارگذاری نشد';
	}, true);

	/* ------------------------------------------------------- misc behaviours */
	document.addEventListener('click', function (e) { if (e.target.closest('[data-sh-print]')) { window.print(); } });
	$$('[data-sh-jalali-hint]').forEach(function (input) {
		var out = input.parentNode.querySelector('[data-jalali-out]');
		var update = function () {
			if (!out) { return; }
			if (!input.value) { out.textContent = ''; return; }
			try { out.textContent = 'معادل شمسی: ' + new Intl.DateTimeFormat('fa-IR-u-ca-persian', { dateStyle: 'long' }).format(new Date(input.value + 'T12:00:00')); } catch (err) { out.textContent = ''; }
		};
		input.addEventListener('change', update); update();
	});
	// Hide the mobile action bar while typing so it never covers fields or the keyboard.
	document.addEventListener('focusin', function (e) { if (e.target.matches('input:not([type=checkbox]):not([type=radio]), textarea, select')) { document.body.classList.add('sh-typing'); } });
	document.addEventListener('focusout', function () { setTimeout(function () { var a = document.activeElement; if (!a || !a.matches('input:not([type=checkbox]):not([type=radio]), textarea, select')) { document.body.classList.remove('sh-typing'); } }, 100); });

	/* -------------------------------------------------------------- analytics */
	var pv = $('[data-sh-product-view]');
	if (pv) { track('product_view', { product_id: Number(pv.getAttribute('data-sh-product-view')), category: pv.getAttribute('data-cat') || '' }); }
	var sr = $('[data-sh-search-results]');
	if (sr) { track('search', { results: Number(sr.getAttribute('data-sh-search-results')) }); }
	document.addEventListener('click', function (e) {
		var el = e.target.closest('[data-sh-event]');
		if (!el) { return; }
		var ev = el.getAttribute('data-sh-event');
		if (ev === 'datasheet_download') { track(ev, { product_id: Number(el.getAttribute('data-product')), doc_type: el.getAttribute('data-doc') }); }
		else { track(ev, { channel: (el.getAttribute('href') || '').split(':')[0] }); } // a click, not a completed call
	});
	$$('[data-sh-submitted]').forEach(function (el) {
		var ref = el.getAttribute('data-sh-submitted'), seen = session.get('sh_tracked_refs', []);
		if (seen.indexOf(ref) === -1) {
			track('form_submit_success', { form_type: el.getAttribute('data-type') || '' });
			seen.push(ref); session.set('sh_tracked_refs', seen.slice(-50));
		}
	});

	/* ------------------------------------------------------------ REST calls */
	function api(path, body, method) {
		var headers = {};
		if (SH.nonce) { headers['X-WP-Nonce'] = SH.nonce; }
		return fetch(SH.rest + path, { method: method || 'POST', body: body, headers: headers, credentials: 'same-origin' })
			.then(function (res) {
				return res.json().catch(function () { return {}; }).then(function (data) {
					if (!res.ok) {
						var err = new Error((data && data.message) || 'خطای ارتباط با سرور. اتصال اینترنت را بررسی و دوباره تلاش کنید.');
						err.fields = (data && data.data && data.data.fields) || {};
						err.status = res.status;
						throw err;
					}
					return data;
				});
			}, function () {
				var err = new Error('ارتباط با سرور برقرار نشد. اطلاعات شما حفظ شده است؛ دوباره تلاش کنید.');
				err.fields = {};
				throw err;
			});
	}
	SH.api = api;
	function getProducts(query) {
		return fetch(SH.rest + 'products?' + query, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw new Error('load'); } return r.json(); });
	}
	SH.getProducts = getProducts;

	/* ----------------------------------------------------- form error display */
	function clearErrors(form) {
		$$('[data-error-for]', form).forEach(function (el) { el.textContent = ''; });
		$$('.field.has-error', form).forEach(function (el) { el.classList.remove('has-error'); });
		var sum = $('[data-error-summary]', form);
		if (sum) { sum.hidden = true; sum.innerHTML = ''; }
		$$('.basket-line.has-error').forEach(function (el) { el.classList.remove('has-error'); });
	}
	function showErrors(form, message, fields) {
		var list = [];
		Object.keys(fields || {}).forEach(function (k) {
			var target = $('[data-error-for="' + k + '"]', form) || $('[data-error-for="' + k + '"]');
			if (target) {
				target.innerHTML = icon('alert') + esc(fields[k]);
				var field = target.closest('.field'); if (field) { field.classList.add('has-error'); }
			}
			var line = k.indexOf('line_') === 0 ? $('[data-line-index="' + k.slice(5) + '"]') : null;
			if (line) { line.classList.add('has-error'); }
			list.push('<li>' + esc(fields[k]) + '</li>');
		});
		var sum = $('[data-error-summary]', form);
		if (sum) {
			sum.innerHTML = icon('alert') + '<div><strong>' + esc(message) + '</strong>' + (list.length ? '<ul>' + list.join('') + '</ul>' : '') + '</div>';
			sum.hidden = false;
			sum.focus();
		} else {
			toast(icon('alert') + esc(message));
		}
	}
	SH.showErrors = showErrors;
	SH.clearErrors = clearErrors;

	function validateForm(form) {
		var fields = {};
		$$('[required]', form).forEach(function (el) {
			if (el.closest('[hidden]')) { return; }
			var name = el.name;
			if (el.type === 'checkbox' && !el.checked) { fields[name] = name === 'consent' ? 'برای ادامه، این گزینه را تأیید کنید.' : 'این گزینه الزامی است.'; }
			else if (el.type === 'radio') { if (!form.querySelector('[name="' + name + '"]:checked')) { fields[name] = 'یک گزینه را انتخاب کنید.'; } }
			else if (!String(el.value).trim()) {
				var label = form.querySelector('label[for="' + el.id + '"]');
				fields[name] = (label ? label.textContent.replace('*', '').trim() : 'این فیلد') + ' را وارد کنید.';
			}
		});
		var phone = form.querySelector('[name=phone]');
		if (phone && phone.value && !phone.closest('[hidden]')) {
			var p = toLatin(phone.value).replace(/[^\d+]/g, '').replace(/^\+98/, '0').replace(/^0098/, '0');
			if (!/^0\d{9,10}$/.test(p)) { fields.phone = 'شماره تماس معتبر وارد کنید (مثلاً ۰۹۱۲۳۴۵۶۷۸۹).'; }
		}
		var email = form.querySelector('[name=email]');
		if (email && email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) { fields.email = 'نشانی ایمیل معتبر نیست.'; }
		var maxBytes = (SH.maxUploadMb || 8) * 1048576;
		$$('input[type=file]', form).forEach(function (fi) {
			if (fi.closest('[hidden]')) { return; }
			var key = fi.name.replace('[]', '');
			if (fi.files.length > 5) { fields[key] = 'حداکثر ۵ فایل مجاز است.'; }
			Array.prototype.forEach.call(fi.files, function (f) { if (f.size > maxBytes) { fields[key] = 'حجم فایل «' + f.name + '» بیش از ' + toFa(SH.maxUploadMb) + ' مگابایت است.'; } });
		});
		return fields;
	}
	SH.validateForm = validateForm;

	/* ------------------------------------------------------ draft persistence */
	function draftKey(form) { return 'sh_draft_' + (form.getAttribute('data-sh-request') || form.getAttribute('data-sh-draft') || 'form'); }
	function saveDraft(form) {
		var d = {};
		$$('input[type=text], input[type=tel], input[type=email], input[type=date], textarea, select', form).forEach(function (el) { if (el.name && el.name !== 'website') { d[el.name] = el.value; } });
		session.set(draftKey(form), d);
	}
	function restoreDraft(form) {
		var d = session.get(draftKey(form), null);
		if (!d) { return; }
		Object.keys(d).forEach(function (n) { var el = form.querySelector('[name="' + n + '"]:not([type=radio]):not([type=checkbox]):not([type=file])'); if (el && !el.value) { el.value = d[n]; } });
	}

	/* ---------------------------------------------------------- request forms */
	var endpoints = { ticket: 'ticket' };
	$$('form[data-sh-request]').forEach(function (form) {
		var type = form.getAttribute('data-sh-request');
		var started = false;
		if (type !== 'assessment') { restoreDraft(form); }
		form.addEventListener('focusin', function () { if (!started) { started = true; track('form_start', { form_type: type }); } });
		form.addEventListener('input', function () { if (type !== 'assessment') { saveDraft(form); } });

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (form.getAttribute('aria-busy') === 'true') { return; } // duplicate click while sending
			clearErrors(form);
			if (typeof form.shBeforeSubmit === 'function' && form.shBeforeSubmit() === false) { return; }
			var fields = validateForm(form);
			var data = new FormData(form);
			data.set('type', type);
			if (type === 'quote') {
				var lines = Basket.items().map(function (l) { return l.custom ? { custom: 1, model: l.model || '', qty: l.qty, note: l.note || '', subs: l.subs || '' } : { id: l.id, qty: l.qty, note: l.note || '', subs: l.subs || '' }; });
				lines.forEach(function (l, i) {
					if (!l.subs) { fields['line_' + i] = 'برای قلم ' + toFa(i + 1) + ' مشخص کنید آیا جایگزین معادل قابل قبول است یا نه.'; }
					if (l.custom && !String(l.model).trim()) { fields['line_' + i] = 'برای قلم دلخواه ' + toFa(i + 1) + ' مدل یا مشخصات را بنویسید.'; }
				});
				var hasList = form.querySelector('[name="list_file[]"]') && form.querySelector('[name="list_file[]"]').files.length;
				if (!lines.length && !hasList && !String(data.get('notes') || '').trim()) { fields.items = 'حداقل یک قلم اضافه کنید، فهرست خرید را بارگذاری کنید یا اقلام را در توضیحات بنویسید.'; }
				data.set('lines', JSON.stringify(lines));
			}
			if (typeof form.shCollect === 'function') {
				var extra = form.shCollect();
				Object.keys(extra).forEach(function (k) { data.set(k, typeof extra[k] === 'string' ? extra[k] : JSON.stringify(extra[k])); });
			}
			if (Object.keys(fields).length) { showErrors(form, 'لطفاً موارد مشخص‌شده را اصلاح کنید.', fields); return; }

			// One idempotency key per submission attempt series; reused on retry, reset after success.
			var idemKey = 'sh_idem_' + type;
			var idem = session.get(idemKey, null) || uuid();
			session.set(idemKey, idem);
			data.set('idem', idem);
			data.set('attribution', JSON.stringify(session.get('sh_attr', {})));

			var btn = form.querySelector('[type=submit]:not([hidden])');
			form.setAttribute('aria-busy', 'true');
			if (btn) { btn.classList.add('is-loading'); btn.disabled = true; }
			announce('در حال ارسال…');

			api(endpoints[type] || 'request', data).then(function (res) {
				session.del(idemKey);
				session.del(draftKey(form));
				if (type === 'quote') { Basket.clear(); }
				if (typeof form.shAfterSuccess === 'function') { form.shAfterSuccess(res); }
				announce('ارسال شد. در حال انتقال به صفحه تأیید…');
				window.location.href = res.url;
			}).catch(function (err) {
				form.removeAttribute('aria-busy');
				if (btn) { btn.classList.remove('is-loading'); btn.disabled = false; btn.textContent = btn.textContent.indexOf('دوباره') > -1 ? btn.textContent : btn.textContent + ' (ارسال دوباره)'; }
				if (err.status === 409) { session.set(idemKey, idem); }
				showErrors(form, err.message, err.fields);
			});
		});
	});

	/* ---------------------------------------------------------- restock form */
	$$('form[data-sh-restock]').forEach(function (form) {
		var dest = $('[name=dest]', form), label = $('[data-dest-label]', form);
		$$('[name=channel]', form).forEach(function (r) {
			r.addEventListener('change', function () {
				var sms = form.querySelector('[name=channel]:checked').value === 'sms';
				dest.type = sms ? 'tel' : 'email';
				dest.setAttribute('inputmode', sms ? 'tel' : 'email');
				label.textContent = sms ? 'شماره موبایل' : 'نشانی ایمیل';
				dest.value = '';
			});
		});
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			clearErrors(form);
			var fields = validateForm(form);
			if (Object.keys(fields).length) { showErrors(form, 'لطفاً موارد مشخص‌شده را اصلاح کنید.', fields); return; }
			var btn = $('[type=submit]', form); btn.classList.add('is-loading'); btn.disabled = true;
			api('restock', new FormData(form)).then(function (res) {
				$('[data-sh-result]', form).innerHTML = '<div class="alert alert-success" style="margin-top:12px">' + icon('check') + '<div>' + esc(res.message) + '</div></div>';
				btn.hidden = true;
			}).catch(function (err) { showErrors(form, err.message, err.fields); }).then(function () { btn.classList.remove('is-loading'); btn.disabled = false; });
		});
	});

	/* ---------------------------------------------------- proposal actions */
	$$('form[data-sh-proposal-action]').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			clearErrors(form);
			var data = new FormData(form);
			var submitter = e.submitter || $('[type=submit]', form);
			if (submitter && submitter.name) { data.set(submitter.name, submitter.value); }
			if (submitter) { submitter.classList.add('is-loading'); }
			api('proposal-action', data).then(function (res) {
				$('[data-sh-result]', form).innerHTML = '<div class="alert alert-success">' + icon('check') + '<div>' + esc(res.message) + '</div></div>';
				form.reset();
			}).catch(function (err) { showErrors(form, err.message, err.fields); }).then(function () { if (submitter) { submitter.classList.remove('is-loading'); } });
		});
	});

	/* ------------------------------------------------------------ save list */
	$$('form[data-sh-save-list]').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var out = form.parentNode.querySelector('[data-sh-result]');
			var lines = Basket.items().filter(function (l) { return !l.custom; }).map(function (l) { return { id: l.id, qty: l.qty }; });
			var data = new FormData(form);
			data.set('lines', JSON.stringify(lines));
			api('lists', data).then(function (res) { out.innerHTML = '<p class="badge badge-success">' + icon('check') + esc(res.message) + '</p>'; form.reset(); })
				.catch(function (err) { out.innerHTML = '<p class="field-error">' + icon('alert') + esc(err.message) + '</p>'; });
		});
	});

	/* ------------------------------------------------------- quote basket UI */
	var root = $('[data-sh-basket-root]');
	if (root) {
		var products = {};
		var renderLines = function () {
			var items = Basket.items();
			var summary = $('[data-sh-basket-summary]');
			if (summary) { summary.textContent = items.length ? '(' + toFa(items.length) + ' قلم)' : ''; }
			if (!items.length) {
				root.innerHTML = '<div class="empty-state">' + icon('clipboard') + '<h3 class="h4">سبد استعلام خالی است</h3><p class="muted">از کاتالوگ محصول اضافه کنید، فایل فهرست خرید را بارگذاری کنید یا قلم خارج از کاتالوگ بنویسید.</p>' +
					'<div class="btn-row" style="justify-content:center"><a class="btn btn-primary" href="' + esc(SH.pages.shop) + '">رفتن به کاتالوگ</a><a class="btn btn-ghost" href="' + esc(SH.pages.guide) + '">نمی‌دانم چه بخرم</a></div></div>';
				return;
			}
			root.innerHTML = items.map(function (l, i) {
				var p = products[l.id];
				var subsName = 'subs-' + i;
				var subs = '<fieldset class="subs full"><legend>اگر این مدل موجود نبود:</legend>' +
					'<label class="check"><input type="radio" name="' + subsName + '" value="yes"' + (l.subs === 'yes' ? ' checked' : '') + ' data-field="subs"> جایگزین معادل را بررسی کنید</label>' +
					'<label class="check"><input type="radio" name="' + subsName + '" value="no"' + (l.subs === 'no' ? ' checked' : '') + ' data-field="subs"> فقط همین مدل</label></fieldset>';
				var qty = '<div><label class="screen-reader-text" for="qty-' + i + '">تعداد</label><div class="qty"><button type="button" data-line-step="-1" aria-label="کاهش">−</button><input id="qty-' + i + '" type="text" inputmode="numeric" data-field="qty" value="' + toFa(l.qty) + '"><button type="button" data-line-step="1" aria-label="افزایش">+</button></div></div>';
				var note = '<div class="full"><label class="screen-reader-text" for="note-' + i + '">یادداشت این قلم</label><input id="note-' + i + '" type="text" data-field="note" value="' + esc(l.note || '') + '" placeholder="یادداشت این قلم (اختیاری)"></div>';
				var remove = '<button type="button" class="btn btn-ghost btn-sm" data-line-remove>' + icon('trash') + 'حذف</button>';
				if (l.custom) {
					return '<div class="basket-line" data-line-index="' + i + '"><div aria-hidden="true"></div><div><h3>قلم خارج از کاتالوگ</h3>' +
						'<div class="field" style="margin:6px 0"><label for="model-' + i + '">مدل یا مشخصات</label><input id="model-' + i + '" type="text" data-field="model" value="' + esc(l.model || '') + '" placeholder="مثلاً اینورتر ۳۰ کیلووات سه‌فاز"></div>' +
						'<div class="line-controls">' + qty + '<div>' + remove + '</div>' + note + subs + '</div><span class="field-error" data-error-for="line_' + i + '"></span></div></div>';
				}
				if (!p) {
					return '<div class="basket-line" data-line-index="' + i + '"><div></div><div><h3>محصول دیگر در کاتالوگ نیست</h3><p class="muted small">این قلم حذف یا بایگانی شده است. آن را حذف کنید یا به‌صورت قلم خارج از کاتالوگ ثبت کنید.</p>' + remove + '<span class="field-error" data-error-for="line_' + i + '"></span></div></div>';
				}
				var low = l.qty < p.min_qty ? '<span class="badge badge-warning">حداقل سفارش ' + toFa(p.min_qty) + '</span>' : '';
				return '<div class="basket-line" data-line-index="' + i + '"><img src="' + esc(p.image) + '" alt="" width="84" height="84" loading="lazy"><div>' +
					'<h3><a href="' + esc(p.url) + '">' + esc(p.name) + '</a></h3>' +
					'<div class="line-meta">' + (p.brand ? '<bdi dir="ltr">' + esc(p.brand) + '</bdi>' : '') + (p.ref ? '<span class="ref-chip"><bdi dir="ltr">' + esc(p.ref) + '</bdi></span>' : '') +
					'<span class="badge badge-' + esc(p.supply.tone) + '">' + esc(p.supply.label) + '</span>' + low + (p.demo ? '<span class="demo-tag">نمونه</span>' : '') + '</div>' +
					'<div class="small">' + p.price_html + '</div>' +
					'<div class="line-controls">' + qty + '<div>' + remove + '</div>' + note + subs + '</div><span class="field-error" data-error-for="line_' + i + '"></span></div></div>';
			}).join('');
		};
		var load = function () {
			var ids = Basket.items().filter(function (l) { return !l.custom; }).map(function (l) { return l.id; });
			if (!ids.length) { renderLines(); return; }
			getProducts('ids=' + ids.join(',')).then(function (res) {
				(res.products || []).forEach(function (p) { products[p.id] = p; });
				renderLines();
			}).catch(function () {
				root.innerHTML = '<div class="alert alert-error" style="margin:16px">' + icon('alert') + '<div>بارگذاری اطلاعات محصولات انجام نشد. <button type="button" class="btn btn-ghost btn-sm" data-basket-retry>تلاش دوباره</button></div></div>';
			});
		};
		var update = function (i, patch) {
			var items = Basket.items();
			if (!items[i]) { return; }
			Object.assign(items[i], patch);
			local.set(BASKET_KEY, items);
			Basket.render();
		};
		root.addEventListener('change', function (e) {
			var line = e.target.closest('[data-line-index]'); if (!line) { return; }
			var i = Number(line.getAttribute('data-line-index')), f = e.target.getAttribute('data-field');
			if (f === 'qty') { var q = Math.max(1, Math.round(num(e.target.value) || 1)); e.target.value = toFa(q); update(i, { qty: q }); renderLines(); $('#qty-' + i) && $('#qty-' + i).focus(); }
			else if (f === 'subs') { update(i, { subs: e.target.value }); line.classList.remove('has-error'); var er = $('[data-error-for="line_' + i + '"]'); if (er) { er.textContent = ''; } }
			else if (f) { var patch = {}; patch[f] = e.target.value.slice(0, 500); update(i, patch); }
		});
		root.addEventListener('input', function (e) {
			var f = e.target.getAttribute('data-field');
			if (f === 'note' || f === 'model') { var line = e.target.closest('[data-line-index]'); var patch = {}; patch[f] = e.target.value.slice(0, 500); update(Number(line.getAttribute('data-line-index')), patch); }
		});
		root.addEventListener('click', function (e) {
			var line = e.target.closest('[data-line-index]');
			if (e.target.closest('[data-basket-retry]')) { load(); return; }
			if (!line) { return; }
			var i = Number(line.getAttribute('data-line-index'));
			if (e.target.closest('[data-line-remove]')) {
				var items = Basket.items(); var removed = items.splice(i, 1)[0];
				Basket.save(items); renderLines();
				var name = removed && !removed.custom && products[removed.id] ? products[removed.id].name : 'قلم';
				announce(name + ' از سبد حذف شد');
				var focusTarget = $('[data-line-index] input') || $('a', root); if (focusTarget) { focusTarget.focus(); }
				return;
			}
			var step = e.target.closest('[data-line-step]');
			if (step) {
				var cur = Basket.items()[i];
				update(i, { qty: Math.max(1, cur.qty + Number(step.getAttribute('data-line-step'))) });
				renderLines();
				var again = $('[data-line-index="' + i + '"] [data-line-step="' + step.getAttribute('data-line-step') + '"]'); if (again) { again.focus(); }
			}
		});
		$$('[data-sh-add-custom]').forEach(function (b) {
			b.addEventListener('click', function () {
				var items = Basket.items();
				items.push({ id: 'c-' + Date.now(), custom: 1, model: '', qty: 1, note: '', subs: '' });
				Basket.save(items); renderLines();
				var input = $('#model-' + (items.length - 1)); if (input) { input.focus(); }
			});
		});
		load();

		/* CSV import with preview and invalid-row feedback */
		var csvInput = $('[data-sh-csv-input]'), preview = $('[data-sh-csv-preview]');
		if (csvInput) {
			csvInput.addEventListener('change', function () {
				var file = csvInput.files[0];
				if (!file) { return; }
				if (file.size > 1048576) { preview.innerHTML = '<p class="field-error">' + icon('alert') + 'فایل CSV باید کمتر از ۱ مگابایت باشد.</p>'; return; }
				var reader = new FileReader();
				reader.onload = function () {
					var rows = String(reader.result).replace(/^﻿/, '').split(/\r?\n/).map(function (r) { return r.trim(); }).filter(Boolean).slice(0, 200);
					var parsed = rows.map(function (r, idx) {
						var cols = r.split(/[,;\t]/).map(function (c) { return c.replace(/^"|"$/g, '').trim(); });
						var qty = Math.round(num(cols[1]) || 0);
						return { row: idx + 1, model: cols[0] || '', qty: qty };
					});
					if (parsed.length && !parsed[0].qty) { parsed.shift(); } // header row
					var skus = parsed.map(function (p) { return p.model; }).filter(Boolean);
					if (!skus.length) { preview.innerHTML = '<p class="field-error">' + icon('alert') + 'سطر معتبری پیدا نشد.</p>'; return; }
					preview.innerHTML = '<p class="muted">در حال بررسی کدها…</p>';
					getProducts('skus=' + encodeURIComponent(skus.join(','))).then(function (res) {
						var by = res.bySku || {}, ok = [];
						var html = '<div class="table-scroll" role="region" aria-label="پیش‌نمایش فایل" tabindex="0"><table class="data-table"><thead><tr><th>سطر</th><th>کد مدل</th><th class="num">تعداد</th><th>نتیجه</th></tr></thead><tbody>';
						parsed.forEach(function (p) {
							var prod = by[p.model], msg, good = false;
							if (!p.model) { msg = 'کد مدل خالی است'; }
							else if (!prod) { msg = 'در کاتالوگ پیدا نشد'; }
							else if (p.qty < 1) { msg = 'تعداد نامعتبر'; }
							else { good = true; msg = esc(prod.name); ok.push({ id: prod.id, qty: p.qty }); }
							html += '<tr><td>' + toFa(p.row) + '</td><td><bdi dir="ltr">' + esc(p.model) + '</bdi></td><td class="num">' + (p.qty ? toFa(p.qty) : '—') + '</td><td>' + (good ? '<span class="badge badge-success">' + icon('check') + 'معتبر</span> ' + msg : '<span class="badge badge-error">' + icon('x') + esc(msg) + '</span>') + '</td></tr>';
						});
						html += '</tbody></table></div>';
						html += ok.length ? '<p style="margin-top:12px"><button type="button" class="btn btn-blue btn-sm" data-csv-apply>افزودن ' + toFa(ok.length) + ' قلم معتبر به سبد</button> <span class="small muted">سطرهای نامعتبر اضافه نمی‌شوند؛ می‌توانید آن‌ها را به‌صورت قلم خارج از کاتالوگ وارد کنید.</span></p>' : '<p class="field-error">' + icon('alert') + 'هیچ سطر معتبری وجود ندارد.</p>';
						preview.innerHTML = html;
						var apply = $('[data-csv-apply]', preview);
						if (apply) {
							apply.addEventListener('click', function () {
								ok.forEach(function (l) { Basket.add(l.id, l.qty); });
								preview.innerHTML = '<p class="badge badge-success">' + icon('check') + toFa(ok.length) + ' قلم اضافه شد.</p>';
								csvInput.value = '';
								load();
							});
						}
					}).catch(function () { preview.innerHTML = '<p class="field-error">' + icon('alert') + 'بررسی کدها انجام نشد؛ دوباره تلاش کنید.</p>'; });
				};
				reader.readAsText(file);
			});
		}
	}

	/* ------------------------------------------------------------ compare page */
	var cmp = $('[data-sh-compare-page]');
	if (cmp) {
		var ids = (cmp.getAttribute('data-ids') || '').split(',').map(Number).filter(Boolean);
		if (ids.length) { Compare.set({ cat: cmp.getAttribute('data-cat') || '', ids: ids }); }
		var toggle = $('[data-sh-diff-toggle]');
		if (toggle) { toggle.addEventListener('change', function () { cmp.classList.toggle('compare-diff-only', toggle.checked); announce(toggle.checked ? 'فقط ردیف‌های متفاوت نمایش داده می‌شود' : 'همه ردیف‌ها نمایش داده می‌شود'); }); }
		var share = $('[data-sh-share]');
		if (share) {
			share.addEventListener('click', function () {
				var url = location.href;
				if (navigator.share) { navigator.share({ title: document.title, url: url }).catch(function () {}); return; }
				if (navigator.clipboard) { navigator.clipboard.writeText(url).then(function () { toast(icon('check') + 'پیوند مقایسه کپی شد.'); }); }
				else { window.prompt('پیوند مقایسه:', url); }
			});
		}
	}

	/* ------------------------------------------------------------ article page */
	$$('[data-sh-copy-link]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var url = btn.getAttribute('data-sh-copy-link') || location.href;
			var done = function () { toast(icon('check') + 'پیوند مقاله کپی شد.'); track('article_copy_link'); };
			var fallback = function () {
				var field = document.createElement('textarea');
				field.value = url;
				field.setAttribute('readonly', '');
				field.style.position = 'fixed';
				field.style.opacity = '0';
				document.body.appendChild(field);
				field.select();
				var ok = false;
				try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
				document.body.removeChild(field);
				if (ok) { done(); } else { toast(icon('alert') + 'کپی خودکار ممکن نشد. نشانی را از نوار مرورگر کپی کنید.'); }
				btn.focus();
			};
			if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(url).then(done, fallback); } else { fallback(); }
		});
	});
	// Wide tables scroll horizontally inside the article; make them reachable by keyboard.
	$$('.entry-content .wp-block-table').forEach(function (fig) {
		if (fig.scrollWidth > fig.clientWidth + 1) {
			fig.setAttribute('tabindex', '0');
			fig.setAttribute('role', 'region');
			fig.setAttribute('aria-label', 'جدول؛ برای دیدن همه ستون‌ها به چپ و راست پیمایش کنید');
		}
	});

	Basket.render();
	Compare.render();
	window.addEventListener('storage', function () { Basket.render(); Compare.render(); });
	SH.utils = { $: $, $$: $$, toLatin: toLatin, toFa: toFa, num: num, fmt: fmt, esc: esc, icon: icon, announce: announce, toast: toast, session: session, local: local, uuid: uuid };
})();
