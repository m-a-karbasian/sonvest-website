/* Needs assessment / beginner selection guide.
 * Simplified preliminary model (v1.0). Results are ranges with stated assumptions; never final engineering. */
(function () {
	'use strict';
	var SH = window.SH, U = SH.utils;
	var form = document.querySelector('[data-sh-guide]');
	if (!form) { return; }
	var $ = U.$, $$ = U.$$, esc = U.esc, icon = U.icon, fmt = U.fmt, num = U.num, toFa = U.toFa;
	var MODEL_VERSION = 'guide-1.0';
	var steps = $$('.form-step', form);
	var stepper = $$('[data-guide-stepper] li');
	var current = 1;
	var KEY = 'sh_guide_v1';
	var productCache = {};

	/* ------------------------------------------------------------ helpers */
	function val(name) { var el = form.querySelector('[name="' + name + '"]:checked') || form.querySelector('[name="' + name + '"]:not([type=radio])'); return el ? el.value : ''; }
	function labelOf(name) { var el = form.querySelector('[name="' + name + '"]:checked'); if (el) { return el.getAttribute('data-label') || el.value; } var s = form.querySelector('select[name="' + name + '"]'); return s && s.value ? s.options[s.selectedIndex].text : ''; }
	function unknown(name) { var cb = form.querySelector('[data-unknown-for="' + name + '"]'); return cb && cb.checked; }
	function numberOrNull(name) { return unknown(name) ? null : num(val(name)); }

	function loads() {
		return $$('.load-row', form).map(function (row) {
			var get = function (k) { return row.querySelector('[data-load="' + k + '"]'); };
			return { name: get('name').value.trim(), power: num(get('power').value), qty: Math.max(1, Math.round(num(get('qty').value) || 1)), simultaneous: get('simultaneous').checked, motor: get('motor').checked };
		}).filter(function (l) { return l.name || l.power; });
	}

	/* ------------------------------------------------------- persistence */
	function save() {
		var data = { step: current, fields: {}, loads: loads() };
		$$('input, select, textarea', form).forEach(function (el) {
			if (!el.name || el.type === 'file' || el.name === 'website' || el.name === 'consent') { return; }
			if (el.type === 'radio') { if (el.checked) { data.fields[el.name] = el.value; } }
			else if (el.type === 'checkbox') { data.fields[el.name] = el.checked ? '1' : ''; }
			else { data.fields[el.name] = el.value; }
		});
		U.session.set(KEY, data);
	}
	function restore() {
		var data = U.session.get(KEY, null);
		if (!data) { addLoad(); return; }
		Object.keys(data.fields || {}).forEach(function (n) {
			$$('[name="' + n + '"]', form).forEach(function (el) {
				if (el.type === 'radio') { el.checked = el.value === data.fields[n]; }
				else if (el.type === 'checkbox') { el.checked = data.fields[n] === '1'; }
				else if (!el.value) { el.value = data.fields[n]; }
			});
		});
		(data.loads && data.loads.length ? data.loads : [null]).forEach(function (l) { addLoad(l); });
		syncUnknown();
	}

	/* -------------------------------------------------------- load rows */
	var loadIndex = 0;
	function addLoad(l) {
		var tpl = document.getElementById('load-row-template');
		var wrap = $('[data-loads]', form);
		if (!tpl || !wrap) { return; }
		var node = tpl.content.firstElementChild.cloneNode(true);
		loadIndex++;
		$$('.field', node).forEach(function (f) {
			var input = f.querySelector('input'), label = f.querySelector('label');
			input.id = 'load-' + loadIndex + '-' + input.getAttribute('data-load');
			label.setAttribute('for', input.id);
		});
		if (l) {
			node.querySelector('[data-load=name]').value = l.name || '';
			node.querySelector('[data-load=power]').value = l.power != null ? l.power : '';
			node.querySelector('[data-load=qty]').value = l.qty || 1;
			node.querySelector('[data-load=simultaneous]').checked = l.simultaneous !== false;
			node.querySelector('[data-load=motor]').checked = !!l.motor;
		}
		wrap.appendChild(node);
		return node;
	}
	form.addEventListener('click', function (e) {
		if (e.target.closest('[data-add-load]')) { var n = addLoad(); if (n) { n.querySelector('input').focus(); } save(); }
		var rm = e.target.closest('[data-remove-load]');
		if (rm) { rm.closest('.load-row').remove(); if (!$$('.load-row', form).length) { addLoad(); } save(); U.announce('تجهیز حذف شد'); }
		var edit = e.target.closest('[data-goto-step]');
		if (edit) { go(Number(edit.getAttribute('data-goto-step'))); }
	});

	/* ------------------------------------------------- conditional fields */
	function syncUnknown() {
		$$('[data-unknown-for]', form).forEach(function (cb) {
			var input = form.querySelector('[name="' + cb.getAttribute('data-unknown-for') + '"]');
			input.disabled = cb.checked;
			if (cb.checked) { input.value = ''; }
		});
	}
	function syncVisibility() {
		var obj = val('objective');
		$$('[data-show-for]', form).forEach(function (el) { el.hidden = el.getAttribute('data-show-for').split(' ').indexOf(obj) === -1; });
		var hint = $('[data-equipment-hint]', form);
		if (hint) { hint.hidden = val('business_type') !== 'contractor'; }
	}
	form.addEventListener('change', function (e) {
		if (e.target.matches('[data-unknown-for]')) { syncUnknown(); }
		syncVisibility(); save();
	});
	form.addEventListener('input', function () { save(); });

	/* ------------------------------------------------------------- steps */
	function validateStep(n) {
		var f = {};
		if (n === 1) {
			if (!val('business_type')) { f.business_type = 'نوع کسب‌وکار را انتخاب کنید.'; }
			if (!val('objective')) { f.objective = 'هدف اصلی را انتخاب کنید؛ اگر مطمئن نیستید گزینه «نمی‌دانم» را بزنید.'; }
		}
		if (n === 2) {
			if (!val('city').trim()) { f.city = 'شهر را وارد کنید.'; }
			var area = numberOrNull('area'), kwh = numberOrNull('monthly_kwh');
			if (val('area') && !unknown('area') && (area == null || area <= 0 || area > 1000000)) { f.area = 'مساحت را به متر مربع و به‌صورت عدد مثبت وارد کنید.'; }
			if (val('monthly_kwh') && !unknown('monthly_kwh') && (kwh == null || kwh <= 0 || kwh > 50000000)) { f.monthly_kwh = 'مصرف ماهانه را به کیلووات‌ساعت و به‌صورت عدد مثبت وارد کنید.'; }
		}
		if (n === 3) {
			$$('.load-row', form).forEach(function (row, i) {
				var p = row.querySelector('[data-load=power]').value;
				if (p && (num(p) == null || num(p) <= 0 || num(p) > 1000000)) { f['load_' + i] = 'توان تجهیز ' + toFa(i + 1) + ' باید عدد مثبت (وات) باشد یا خالی بماند.'; }
			});
		}
		return f;
	}
	function go(n, initial) {
		current = n;
		steps.forEach(function (s) { s.hidden = Number(s.getAttribute('data-step')) !== n; });
		stepper.forEach(function (li, i) {
			li.classList.toggle('done', i + 1 < n);
			if (i + 1 === n) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
		});
		$('[data-step-count]', form).textContent = 'مرحله ' + toFa(n) + ' از ' + toFa(steps.length);
		$('[data-step-prev]', form).hidden = n === 1;
		$('[data-step-next]', form).hidden = n === steps.length;
		$('[data-step-submit]', form).hidden = n !== steps.length;
		if (n === 4) { renderResult(); }
		syncVisibility();
		if (!initial) {
			var h = steps[n - 1].querySelector('h2');
			if (h) { h.focus({ preventScroll: true }); }
			form.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}
		save();
	}
	$('[data-step-next]', form).addEventListener('click', function () {
		SH.clearErrors(form);
		var f = validateStep(current);
		if (Object.keys(f).length) { SH.showErrors(form, 'برای ادامه این موارد را بررسی کنید.', f); return; }
		go(current + 1);
	});
	$('[data-step-prev]', form).addEventListener('click', function () { SH.clearErrors(form); go(current - 1); });

	/* ------------------------------------------------------ the model */
	var HOURS_SHARE = { day: [0.7, 0.9], day_evening: [0.5, 0.7], '24h': [0.35, 0.5] };
	var PSH = [4.5, 5.5];  // Peak sun hours, generic range for Iran; refined per city by an expert.
	var PR = [0.75, 0.8];  // Performance ratio.
	var M2_PER_KWP = [5.5, 7];

	function compute() {
		var obj = val('objective'), supply = val('supply'), site = val('site');
		var kwh = numberOrNull('monthly_kwh'), area = numberOrNull('area');
		var ls = loads(), duration = num(val('duration'));
		var r = { obj: obj, route: '', routeWhy: [], cats: [], ranges: [], missing: [], notes: [], insufficient: false, needs: {} };

		var effective = obj;
		if (obj === 'help') { effective = ls.length ? 'backup' : (kwh ? 'onsite' : 'help'); }
		if (supply === 'offgrid') { effective = 'offgrid'; }

		if (effective === 'onsite') {
			r.route = 'سیستم متصل به شبکه برای مصرف داخلی';
			r.routeWhy.push('هدف شما کاهش خرید برق است و در ساعات آفتابی، تولید خورشیدی مستقیماً مصرف می‌شود.');
			r.cats = ['solar-panels', 'inverters', 'accessories'];
			r.notes.push('این سیستم در قطعی شبکه برق تأمین نمی‌کند. اگر بارهای ضروری دارید، مسیر هیبرید با باتری را هم بررسی کنید.');
		} else if (effective === 'backup') {
			r.route = 'سیستم هیبرید با باتری برای بارهای ضروری';
			r.routeWhy.push('هدف شما روشن ماندن تجهیزات انتخاب‌شده در قطعی است؛ این کار با باتری و اینورتر هیبرید ممکن است.');
			r.cats = ['backup-packages', 'batteries', 'inverters', 'solar-panels'];
			r.notes.push('پنل‌ها در روز باتری را شارژ می‌کنند و بخشی از مصرف را می‌پوشانند؛ اما مدت پوشش در قطعی را ظرفیت باتری تعیین می‌کند.');
		} else if (effective === 'plant') {
			r.route = 'نیروگاه متصل به شبکه برای فروش برق';
			r.routeWhy.push('هدف شما فروش برق است؛ اندازه نیروگاه به زمین، مجوز و ظرفیت اتصال بستگی دارد.');
			r.cats = ['solar-panels', 'inverters', 'accessories'];
			r.notes.push('مجوزها، قرارداد فروش برق و تعرفه باید از منبع رسمی و به‌روز بررسی شود؛ این ابزار درآمد یا تعرفه‌ای را تضمین نمی‌کند.');
		} else if (effective === 'expand') {
			r.route = 'توسعه سیستم موجود';
			r.routeWhy.push('برای توسعه، سازگاری با اینورتر و سیستم فعلی مهم‌ترین موضوع است.');
			r.cats = ['solar-panels', 'inverters', 'batteries'];
			r.missing.push('مشخصات سیستم فعلی (مدل اینورتر، تعداد و مدل پنل‌ها، عکس پلاک‌ها)');
		} else if (effective === 'offgrid') {
			r.route = 'سیستم مستقل از شبکه (آف‌گرید)';
			r.routeWhy.push('برق شبکه ندارید؛ همه مصرف باید از پنل و باتری تأمین شود.');
			r.cats = ['solar-panels', 'inverters', 'batteries'];
		} else {
			r.route = 'نیازمند گفتگوی اولیه با کارشناس';
			r.routeWhy.push('هنوز اطلاعات کافی برای پیشنهاد مسیر مشخص وجود ندارد؛ این کاملاً طبیعی است.');
			r.cats = ['solar-panels', 'inverters', 'batteries'];
			r.insufficient = true;
		}
		if (site === 'none') {
			r.notes.push('محل نصب پنل ندارید؛ فقط ذخیره‌سازی (شارژ باتری از شبکه) برای برق پشتیبان قابل بررسی است.');
			r.cats = r.cats.filter(function (c) { return c !== 'solar-panels' && c !== 'accessories'; });
			if (r.cats.indexOf('batteries') === -1) { r.cats.push('batteries'); }
		}

		// Generation-side estimate.
		if (['onsite', 'plant', 'offgrid', 'expand'].indexOf(effective) > -1 || (effective === 'backup' && kwh)) {
			var share = HOURS_SHARE[val('hours')] || [0.4, 0.8];
			if (kwh) {
				var daily = kwh / 30;
				var need = effective === 'plant' ? null : [daily * share[0] / (PSH[1] * PR[1]), daily * share[1] / (PSH[0] * PR[0])];
				if (need) {
					r.needs.kwp = need;
					r.ranges.push({ label: 'ظرفیت پنل برای پوشش مصرف روزانه', value: fmt(need[0], 1) + ' تا ' + fmt(need[1], 1) + ' کیلووات پیک (kWp)' });
					r.ranges.push({ label: 'تولید سالانه چنین سیستمی', value: fmt(need[0] * PSH[0] * PR[0] * 365) + ' تا ' + fmt(need[1] * PSH[1] * PR[1] * 365) + ' کیلووات‌ساعت (kWh)' });
				}
			} else if (effective !== 'plant') {
				r.missing.push('مصرف ماهانه برق (از قبض) — بدون آن ظرفیت پیشنهادی محاسبه نمی‌شود');
			}
			if (area) {
				var cap = [area / M2_PER_KWP[1], area / M2_PER_KWP[0]];
				r.needs.areaCap = cap;
				r.ranges.push({ label: 'حداکثر ظرفیت قابل نصب روی مساحت اعلام‌شده', value: fmt(cap[0], 1) + ' تا ' + fmt(cap[1], 1) + ' کیلووات پیک (kWp)' });
				if (r.needs.kwp && r.needs.kwp[0] > cap[1]) { r.notes.push('مساحت اعلام‌شده برای پوشش کامل مصرف روزانه کافی به نظر نمی‌رسد؛ سیستم کوچک‌تر، بخشی از مصرف را پوشش می‌دهد.'); }
			} else if (site !== 'none') {
				r.missing.push('مساحت قابل استفاده و عکس محل نصب');
			}
			if (!kwh && !area && effective !== 'plant') { r.insufficient = true; }
		}

		// Backup-side estimate.
		if (['backup', 'offgrid', 'expand'].indexOf(effective) > -1 || (obj === 'help' && ls.length)) {
			var known = ls.filter(function (l) { return l.power; });
			var unknownCount = ls.length - known.length;
			if (!ls.length) {
				r.missing.push('فهرست تجهیزاتی که باید در قطعی روشن بمانند');
				r.insufficient = true;
			} else {
				var simul = known.filter(function (l) { return l.simultaneous; }).reduce(function (s, l) { return s + l.power * l.qty; }, 0);
				var other = known.filter(function (l) { return !l.simultaneous; }).reduce(function (m, l) { return Math.max(m, l.power * l.qty); }, 0);
				var peakKw = (simul + other) / 1000;
				r.needs.peakKw = peakKw;
				if (peakKw > 0) { r.ranges.push({ label: 'توان هم‌زمان تجهیزات ضروری', value: fmt(peakKw, 2) + ' کیلووات (kW)' + (unknownCount ? ' — بدون احتساب ' + toFa(unknownCount) + ' تجهیز با توان نامشخص' : '') }); }
				if (peakKw > 0) { r.ranges.push({ label: 'توان پیوسته اینورتر', value: fmt(peakKw * 1.25, 1) + ' تا ' + fmt(peakKw * 1.5, 1) + ' کیلووات (kW)' }); }
				if (duration && peakKw > 0) {
					var energy = known.reduce(function (s, l) { return s + l.power * l.qty; }, 0) * duration / 1000;
					var usable = [energy / 0.9, energy * 1.25 / 0.9];
					r.needs.storage = usable;
					r.ranges.push({ label: 'ظرفیت قابل استفاده باتری برای ' + toFa(duration) + ' ساعت', value: fmt(usable[0], 1) + ' تا ' + fmt(usable[1], 1) + ' کیلووات‌ساعت (kWh)' });
				} else {
					r.missing.push('مدت پوشش مورد نیاز در قطعی');
				}
				if (unknownCount) { r.missing.push('توان ' + toFa(unknownCount) + ' تجهیز (از پلاک دستگاه یا دفترچه)'); }
				if (ls.some(function (l) { return l.motor; })) { r.notes.push('تجهیزات موتوری اعلام کرده‌اید؛ جریان راه‌اندازی آن‌ها ممکن است چند برابر توان نامی باشد و انتخاب اینورتر باید توسط کارشناس بررسی شود.'); }
				if (!known.length) { r.insufficient = true; }
			}
		}

		if (!val('supply') || val('supply') === 'unknown') { r.missing.push('نوع انشعاب برق (تک‌فاز، سه‌فاز یا دیماندی)'); }
		r.missing.push('بررسی سازه، سایه و دسترسی محل پیش از طراحی نهایی');
		return r;
	}

	/* ------------------------------------------------ recommendations */
	var SUPPLY_SCORE = { in_stock: 2, to_source: 1, confirm: 0 };
	function spec(p, k) { return p.specs && p.specs[k] ? p.specs[k] : { raw: null, text: '' }; }

	function scoreProduct(cat, p, r) {
		if (p.supply.key === 'unavailable') { return null; }
		var reasons = [], checks = [], score = SUPPLY_SCORE[p.supply.key] || 0;
		var supply = val('supply'), site = val('site'), area = numberOrNull('area');
		if (cat === 'solar-panels') {
			var eff = spec(p, 'efficiency').raw;
			if (area && area < 150 && eff) { score += eff / 10; reasons.push('مساحت اعلام‌شده محدود است (حدود ' + fmt(area) + ' متر مربع)؛ راندمان ' + spec(p, 'efficiency').text + ' توان بیشتری در همان سطح فراهم می‌کند.'); }
			if (site === 'land' && spec(p, 'facial').raw === 'bi') { score += 1; reasons.push('محل نصب زمینی است؛ ساختار دوطرفه می‌تواند از نور بازتابی زمین استفاده کند (میزان آن به ارتفاع نصب و جنس زمین بستگی دارد).'); }
			if (spec(p, 'power_w').text) { reasons.push('توان نامی ' + spec(p, 'power_w').text + ' طبق مشخصات ثبت‌شده همین مدل.'); }
			checks.push('مشخصات الکتریکی و ابعاد از دیتاشیت سازنده (در آگهی مرجع منتشر نشده است)');
			checks.push('سازگاری با اینورتر و طراحی رشته‌ها');
			checks.push('بارگذاری سازه بام یا فونداسیون');
		} else if (cat === 'inverters') {
			var type = spec(p, 'inv_type').raw, phase = spec(p, 'phase').raw, kw = spec(p, 'rated_kw').raw;
			var wantType = (r.obj === 'backup' || (r.obj === 'help' && r.needs.peakKw)) ? ['hybrid'] : (val('supply') === 'offgrid' ? ['offgrid', 'hybrid'] : (r.obj === 'expand' ? ['ongrid', 'hybrid'] : ['ongrid']));
			if (type && wantType.indexOf(type) === -1) { return null; }
			if (type) { score += 2; reasons.push('نوع «' + spec(p, 'inv_type').text + '» با هدف انتخاب‌شده شما سازگار است.'); }
			if ((supply === 'three' || supply === 'mv') && phase === '3') { score += 2; reasons.push('انشعاب شما سه‌فاز/دیماندی است و این اینورتر سه‌فاز است.'); }
			else if (supply === 'single' && phase === '1') { score += 2; reasons.push('انشعاب شما تک‌فاز است و این اینورتر تک‌فاز است.'); }
			else if ((supply === 'three' && phase === '1') || (supply === 'single' && phase === '3')) { score -= 3; }
			var target = r.needs.peakKw ? r.needs.peakKw * 1.25 : (r.needs.kwp ? (r.needs.kwp[0] + r.needs.kwp[1]) / 2 : null);
			if (target && kw) {
				var ratio = kw / target;
				if (ratio >= 0.8 && ratio <= 1.6) { score += 2; reasons.push('توان نامی ' + spec(p, 'rated_kw').text + ' نزدیک به نیاز تخمینی (حدود ' + fmt(target, 1) + ' کیلووات) است.'); }
				else if (ratio < 0.5 || ratio > 4) { score -= 2; }
			}
			checks.push('مشخصات شبکه و ظرفیت انشعاب');
			checks.push('هماهنگی با پنل‌ها' + (type === 'hybrid' ? ' و سازگاری ارتباطی با باتری' : ''));
			if (r.needs.peakKw) { checks.push('جریان راه‌اندازی تجهیزات موتوری'); }
		} else if (cat === 'batteries') {
			// Only nominal capacity is published; usable capacity depends on depth of discharge and is not assumed.
			var nominal = spec(p, 'nominal_kwh').raw;
			if (r.needs.storage && nominal) {
				var n = Math.ceil(r.needs.storage[0] / (nominal * 0.9));
				score += n <= 4 ? 2 : 0;
				reasons.push('ظرفیت اسمی ' + spec(p, 'nominal_kwh').text + '؛ برای نیاز تخمینی ' + fmt(r.needs.storage[0], 1) + ' کیلووات‌ساعت قابل استفاده، با فرض عمق دشارژ ۹۰٪ حدود ' + toFa(n) + ' عدد لازم است.');
			} else if (nominal) {
				reasons.push('ظرفیت اسمی ' + spec(p, 'nominal_kwh').text + ' طبق آگهی مرجع.');
			}
			if (spec(p, 'chemistry').raw === 'lfp') { score += 1; reasons.push('شیمی ' + spec(p, 'chemistry').text + ' طبق آگهی مرجع.'); }
			checks.push('ظرفیت قابل استفاده و عمق دشارژ مجاز');
			checks.push('سازگاری ولتاژ و ارتباط (BMS) با اینورتر');
		} else if (cat === 'backup-packages') {
			var invKw = spec(p, 'inverter_kw').raw, batKwh = spec(p, 'battery_kwh').raw;
			if (r.obj !== 'backup' && r.obj !== 'help') { return null; }
			if (r.needs.peakKw && invKw) {
				if (invKw >= r.needs.peakKw * 1.25) { score += 2; reasons.push('توان اینورتر بسته (' + spec(p, 'inverter_kw').text + ') از توان هم‌زمان تخمینی بارهای شما با حاشیه ۲۵٪ بیشتر است.'); }
				else { score -= 2; reasons.push('توان اینورتر بسته (' + spec(p, 'inverter_kw').text + ') برای توان هم‌زمان اعلام‌شده کم به نظر می‌رسد.'); }
			}
			if (r.needs.storage && batKwh) {
				var cover = batKwh * 0.9 >= r.needs.storage[0];
				score += cover ? 2 : 0;
				reasons.push('ظرفیت اسمی باتری بسته ' + spec(p, 'battery_kwh').text + (cover ? ' با فرض عمق دشارژ ۹۰٪ برای نیاز تخمینی شما کافی به نظر می‌رسد.' : ' برای مدت پوشش اعلام‌شده احتمالاً کافی نیست.'));
			}
			reasons.push('شامل اینورتر، باتری و تابلو برق است؛ پنل خورشیدی ندارد.');
			checks.push('ظرفیت قابل استفاده واقعی باتری و جریان راه‌اندازی بارها');
			checks.push('محل نصب و اتصال به تابلو بارهای ضروری');
		} else if (cat === 'mounting') {
			var mt = spec(p, 'mount_type').raw;
			var want = { flat: 'flat', pitched: 'pitched', land: 'ground', carport: 'carport' }[site];
			if (want && mt !== want) { return null; }
			if (want) { score += 2; reasons.push('برای محل نصب «' + labelOf('site') + '» طراحی شده است.'); }
			checks.push('محاسبات سازه و بار باد برای ساختمان یا زمین شما');
		} else {
			return null;
		}
		if (p.supply.key === 'in_stock') { reasons.push('در آخرین بررسی موجود در انبار بوده است.'); }
		checks.push('موجودی، قیمت روز و زمان تحویل در پیش‌فاکتور');
		return { p: p, score: score, reasons: reasons.slice(0, 3), checks: checks };
	}

	function fetchCat(cat) {
		if (productCache[cat]) { return Promise.resolve(productCache[cat]); }
		return SH.getProducts('cat=' + encodeURIComponent(cat) + '&limit=12').then(function (res) { productCache[cat] = res.products || []; return productCache[cat]; });
	}

	var CAT_LABELS = { 'solar-panels': 'پنل خورشیدی', inverters: 'اینورتر', batteries: 'باتری', 'backup-packages': 'بسته برق اضطراری (بدون پنل)', 'portable-power': 'منبع برق قابل حمل', accessories: 'کابل و متعلقات', 'solar-lighting': 'روشنایی خورشیدی', mounting: 'سازه نصب' };

	function renderResult() {
		var box = $('[data-guide-result]', form);
		var r = compute();
		form._result = r;
		var html = '';
		html += '<div class="result-block"><p class="small muted">نتیجه اولیه بر اساس پاسخ‌های شما — مدل ساده‌شده ' + esc(MODEL_VERSION) + '؛ تأیید مهندسی نیست.</p>';
		html += '<h3 class="h4">مسیر پیشنهادی: ' + esc(r.route) + '</h3><ul>' + r.routeWhy.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></div>';
		html += '<h3 class="h4">خلاصه نیاز شما</h3><dl class="kv">' + summaryRows().map(function (row) { return '<dt>' + esc(row.label) + '</dt><dd>' + esc(row.value) + '</dd>'; }).join('') + '</dl>';
		html += '<div class="btn-row" style="margin:10px 0 18px"><button type="button" class="btn btn-ghost btn-sm" data-goto-step="1">ویرایش هدف</button><button type="button" class="btn btn-ghost btn-sm" data-goto-step="2">ویرایش محل و مصرف</button><button type="button" class="btn btn-ghost btn-sm" data-goto-step="3">ویرایش تجهیزات ضروری</button></div>';
		if (r.ranges.length) {
			html += '<h3 class="h4">برآورد بسیار اولیه (بازه)</h3><div class="table-scroll" role="region" aria-label="برآورد اولیه" tabindex="0"><table class="data-table"><tbody>' +
				r.ranges.map(function (x) { return '<tr><th scope="row">' + esc(x.label) + '</th><td>' + esc(x.value) + '</td></tr>'; }).join('') + '</tbody></table></div>';
			html += '<p class="help">فرض‌ها: ساعات آفتابی معادل ' + fmt(PSH[0], 1) + ' تا ' + fmt(PSH[1], 1) + ' ساعت در روز (میانگین عمومی؛ برای شهر شما دقیق‌تر بررسی می‌شود)، ضریب عملکرد ' + fmt(PR[0], 2) + ' تا ' + fmt(PR[1], 2) + '، ' + fmt(M2_PER_KWP[0], 1) + ' تا ' + fmt(M2_PER_KWP[1]) + ' متر مربع برای هر کیلووات پیک، عمق دشارژ و راندمان ۹۰٪ برای باتری. کیلووات (kW) توان لحظه‌ای و کیلووات‌ساعت (kWh) انرژی است.</p>';
		}
		if (r.notes.length) { html += '<div class="alert alert-warning">' + icon('alert') + '<div><ul style="margin:0">' + r.notes.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></div></div>'; }
		html += '<h3 class="h4">اطلاعاتی که هنوز لازم است</h3><ul>' + r.missing.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>';
		html += '<h3 class="h4">دسته‌های تجهیزات مرتبط</h3><div class="chips">' + r.cats.filter(function (c) { return SH.cats && SH.cats[c]; }).map(function (c) { return '<a class="chip" href="' + esc(SH.cats[c]) + '">' + esc(CAT_LABELS[c] || c) + '</a>'; }).join('') + '</div>';
		html += '<h3 class="h4" style="margin-top:20px">' + (r.insufficient ? 'گزینه‌هایی برای بررسی' : 'پیشنهاد اولیه محصول بر اساس پاسخ‌های شما') + '</h3>';
		html += r.insufficient ? '<p class="help">اطلاعات برای پیشنهاد شخصی‌سازی‌شده کافی نیست؛ این موارد فقط نقطه شروع بررسی‌اند.</p>' : '';
		html += '<div data-reco class="grid" style="gap:12px"><p class="muted">در حال یافتن گزینه‌ها…</p></div>';
		html += '<p class="help">هیچ محصولی به‌دلیل تبلیغات یا حمایت مالی در این فهرست قرار نگرفته است؛ ترتیب فقط بر اساس پاسخ‌ها و مشخصات ثبت‌شده است.</p>';
		html += '<div class="alert alert-info" style="margin-top:16px">' + icon('info') + '<div>در مرحله بعد، همه این پاسخ‌ها و نتیجه برای کارشناس ارسال می‌شود تا مسیر و تجهیزات را بررسی کند.</div></div>';
		box.innerHTML = html;
		renderReco(r, $('[data-reco]', box));
	}

	function renderReco(r, target) {
		var cats = r.cats.filter(function (c) { return c !== 'accessories'; });
		Promise.all(cats.map(function (c) { return fetchCat(c).then(function (list) { return { cat: c, list: list }; }); })).then(function (groups) {
			var cards = [];
			groups.forEach(function (g) {
				var scored = g.list.map(function (p) { return scoreProduct(g.cat, p, r); }).filter(Boolean).sort(function (a, b) { return b.score - a.score; }).slice(0, 2);
				scored.forEach(function (s) { cards.push({ cat: g.cat, s: s }); });
			});
			form._reco = cards.map(function (c) { return (c.s.p.model || c.s.p.name) + ' (' + (CAT_LABELS[c.cat] || c.cat) + ')'; });
			if (!cards.length) { target.innerHTML = '<p class="muted">گزینه مناسبی در کاتالوگ فعلی پیدا نشد؛ کارشناس پس از بررسی، تأمین را پیشنهاد می‌دهد.</p>'; return; }
			target.innerHTML = cards.map(function (c) {
				var p = c.s.p;
				return '<div class="card reco-card"><img src="' + esc(p.image) + '" alt="" width="96" height="96" loading="lazy"><div>' +
					'<p class="small muted" style="margin:0">' + esc(CAT_LABELS[c.cat] || '') + (r.insufficient ? ' · گزینه برای بررسی' : '') + (p.demo ? ' <span class="demo-tag">نمونه</span>' : '') + '</p>' +
					'<h4><a href="' + esc(p.url) + '">' + esc(p.name) + '</a></h4>' +
					'<div class="line-meta small">' + (p.model ? '<bdi dir="ltr">' + esc(p.model) + '</bdi> · ' : '') + '<span class="badge badge-' + esc(p.supply.tone) + '">' + esc(p.supply.label) + '</span></div>' +
					'<div class="small">' + p.price_html + '</div>' +
					'<details' + (c.s.reasons.length ? ' open' : '') + '><summary>چرا این محصول پیشنهاد شده است؟</summary><ul>' + (c.s.reasons.length ? c.s.reasons.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') : '<li>با اطلاعات فعلی دلیل اختصاصی وجود ندارد؛ فقط در دسته مرتبط قرار دارد.</li>') + '</ul></details>' +
					'<details><summary>چه چیزهایی هنوز باید بررسی شوند؟</summary><ul>' + c.s.checks.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></details>' +
					'<div class="btn-row" style="margin-top:8px"><a class="btn btn-secondary btn-sm" href="' + esc(p.url) + '">مشاهده مشخصات</a>' +
					(p.supply.key !== 'unavailable' ? '<button type="button" class="btn btn-ghost btn-sm" data-sh-add="' + p.id + '" data-qty="' + p.min_qty + '" data-name="' + esc(p.name) + '">افزودن به استعلام</button>' : '') +
					'<label class="check small"><input type="checkbox" data-sh-compare="' + p.id + '" data-cat="' + esc(p.category) + '"> مقایسه</label></div>' +
					'</div></div>';
			}).join('');
		}).catch(function () {
			target.innerHTML = '<p class="muted">بارگذاری گزینه‌ها انجام نشد. می‌توانید بدون آن ادامه دهید؛ کارشناس گزینه‌ها را بررسی می‌کند.</p>';
		});
	}

	/* ------------------------------------------------ summary and submit */
	function summaryRows() {
		var rows = [];
		var push = function (key, label, value) { rows.push({ key: key, label: label, value: value || 'نمی‌دانم' }); };
		push('business_type', 'نوع کسب‌وکار', labelOf('business_type'));
		push('objective', 'هدف', labelOf('objective'));
		push('city', 'شهر', val('city'));
		push('site', 'محل نصب', labelOf('site'));
		push('area', 'مساحت قابل استفاده', numberOrNull('area') ? fmt(numberOrNull('area')) + ' متر مربع' : '');
		push('supply', 'نوع انشعاب', labelOf('supply'));
		push('consumption', 'مصرف ماهانه', numberOrNull('monthly_kwh') ? fmt(numberOrNull('monthly_kwh')) + ' کیلووات‌ساعت' : '');
		push('hours', 'ساعات فعالیت', labelOf('hours'));
		if (val('timing')) { push('timing', 'زمان تقریبی خرید', labelOf('timing')); }
		var ls = loads();
		if (ls.length && val('objective') !== 'onsite' && val('objective') !== 'plant') {
			push('loads', 'تجهیزات ضروری', ls.map(function (l) { return l.name + ' × ' + toFa(l.qty) + (l.power ? ' (' + fmt(l.power) + ' وات)' : ' (توان نامشخص)') + (l.motor ? ' [موتوری]' : '') + (l.simultaneous ? '' : ' [غیرهم‌زمان]'); }).join('، '));
			push('duration', 'مدت پوشش', labelOf('duration'));
		}
		if (val('existing')) { push('existing', 'سیستم فعلی', val('existing')); }
		return rows;
	}

	form.shBeforeSubmit = function () {
		if (current !== steps.length) { go(steps.length); return false; }
		return true;
	};
	form.shCollect = function () {
		var r = form._result || compute();
		var answers = summaryRows();
		answers.push({ key: 'result_route', label: 'مسیر پیشنهادی نمایش‌داده‌شده', value: r.route });
		r.ranges.forEach(function (x, i) { answers.push({ key: 'result_range_' + i, label: 'برآورد: ' + x.label, value: x.value }); });
		answers.push({ key: 'result_missing', label: 'اطلاعات باقی‌مانده', value: r.missing.join('؛ ') });
		if (form._reco && form._reco.length) { answers.push({ key: 'result_reco', label: 'گزینه‌های نمایش‌داده‌شده', value: form._reco.join('؛ ') }); }
		answers.push({ key: 'model_version', label: 'نسخه مدل', value: MODEL_VERSION });
		return { answers: answers, city: val('city') };
	};
	form.shAfterSuccess = function () { U.session.del(KEY); };

	restore();
	var startObjective = new URLSearchParams(location.search).get('objective');
	if (startObjective) { var o = form.querySelector('[name=objective][value="' + startObjective + '"]'); if (o) { o.checked = true; } }
	syncVisibility();
	var saved = U.session.get(KEY, null);
	go(saved && saved.step && saved.step <= 3 ? saved.step : 1, true);
})();
