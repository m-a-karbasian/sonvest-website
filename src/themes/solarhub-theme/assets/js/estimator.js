/* Preliminary estimation tools (simplified model est-1.0). Ranges, assumptions and limits are always shown. */
(function () {
	'use strict';
	var SH = window.SH, U = SH.utils;
	var $ = U.$, $$ = U.$$, esc = U.esc, icon = U.icon, fmt = U.fmt, num = U.num, toFa = U.toFa;
	var MODEL = 'est-1.0';
	var state = { last: null };
	if (!$('[data-tool]')) { return; }

	// Approximate peak-sun-hour defaults. Editable; replace with validated data (e.g. PVGIS, Global Solar Atlas).
	var CITIES = [
		['تهران', 5.2], ['اصفهان', 5.6], ['شیراز', 5.7], ['یزد', 5.9], ['کرمان', 5.8], ['مشهد', 5.0], ['تبریز', 4.8],
		['اهواز', 5.3], ['بندرعباس', 5.6], ['زاهدان', 6.0], ['کرمانشاه', 5.1], ['رشت', 3.9], ['سایر شهرها (مقدار عمومی)', 5.0]
	];
	var PSH_SOURCE = 'مقادیر پیش‌فرض تقریبی ابزار (نسخه ' + MODEL + ')؛ باید با داده تابش معتبر برای محل دقیق جایگزین شود.';

	/* -------------------------------------------------------------- tabs */
	var tabs = $$('[role=tab]');
	function selectTab(tab) {
		tabs.forEach(function (t) {
			var on = t === tab;
			t.setAttribute('aria-selected', on ? 'true' : 'false');
			t.tabIndex = on ? 0 : -1;
			document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
		});
	}
	tabs.forEach(function (t, i) {
		t.addEventListener('click', function () { selectTab(t); });
		t.addEventListener('keydown', function (e) {
			var dir = e.key === 'ArrowLeft' ? 1 : e.key === 'ArrowRight' ? -1 : 0; // RTL: left moves forward
			if (!dir) { return; }
			e.preventDefault();
			var next = tabs[(i + dir + tabs.length) % tabs.length];
			next.focus(); selectTab(next);
		});
	});

	/* ------------------------------------------------------------ helpers */
	function field(panel, name) { return panel.querySelector('[name="' + name + '"]'); }
	function errors(panel, map) {
		$$('[data-error-for]', panel).forEach(function (el) { el.textContent = ''; });
		Object.keys(map).forEach(function (k) { var el = panel.querySelector('[data-error-for="' + k + '"]'); if (el) { el.innerHTML = icon('alert') + esc(map[k]); } });
		return Object.keys(map).length === 0;
	}
	function table(rows) {
		return '<div class="table-scroll" role="region" tabindex="0" aria-label="نتیجه"><table class="data-table"><tbody>' + rows.map(function (r) { return '<tr><th scope="row">' + esc(r.label) + '</th><td>' + esc(r.value) + '</td></tr>'; }).join('') + '</tbody></table></div>';
	}
	function list(title, items, tone) {
		if (!items.length) { return ''; }
		return '<div class="alert alert-' + tone + '" style="margin-top:12px">' + icon(tone === 'warning' ? 'alert' : 'info') + '<div><strong>' + esc(title) + '</strong><ul>' + items.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></div></div>';
	}
	function render(panel, result) {
		var out = $('[data-out]', panel);
		out.innerHTML = '<h3 class="h4" style="margin-top:20px">نتیجه (بازه تقریبی)</h3>' + table(result.outputs) +
			'<details style="margin-top:10px" open><summary class="label">فرض‌ها</summary>' + table(result.assumptions) + '</details>' +
			list('محدودیت‌ها', result.limits, 'warning') + list('اطلاعات لازم برای دقیق‌تر شدن', result.missing, 'info');
		state.last = result;
		$('[data-report-box]').hidden = false;
		U.announce('محاسبه انجام شد');
	}
	function insufficient(panel, missing) {
		$('[data-out]', panel).innerHTML = list('برای محاسبه این اطلاعات لازم است', missing, 'warning');
		U.announce('اطلاعات کافی نیست');
	}

	/* ---------------------------------------------------------- generation */
	var gen = $('[data-tool=generation]');
	var citySel = $('[data-psh-select]', gen);
	CITIES.forEach(function (c, i) { var o = document.createElement('option'); o.value = i; o.textContent = c[0]; citySel.appendChild(o); });
	citySel.value = '0';
	var pshInput = field(gen, 'psh');
	var setPsh = function () { pshInput.value = toFa(String(CITIES[Number(citySel.value)][1]).replace('.', '٫')); };
	citySel.addEventListener('change', setPsh); setPsh();

	$('[data-calc]', gen).addEventListener('click', function () {
		var kwh = num(field(gen, 'monthly_kwh').value), area = num(field(gen, 'area').value);
		var psh = num(pshInput.value), pr = num(field(gen, 'pr').value), hours = field(gen, 'hours').value;
		var e = {};
		if (field(gen, 'monthly_kwh').value.trim() === '') { return insufficient(gen, ['مصرف ماهانه برق (از قبض برق، به کیلووات‌ساعت)']); }
		if (kwh == null || kwh <= 0 || kwh > 50000000) { e.monthly_kwh = 'عدد مثبت به کیلووات‌ساعت وارد کنید.'; }
		if (field(gen, 'area').value.trim() && (area == null || area <= 0 || area > 1000000)) { e.area = 'مساحت باید عدد مثبت باشد یا خالی بماند.'; }
		if (psh == null || psh < 1 || psh > 8) { e.monthly_kwh = (e.monthly_kwh ? e.monthly_kwh + ' ' : '') + 'ساعات آفتابی باید بین ۱ تا ۸ باشد.'; }
		if (pr == null || pr < 0.5 || pr > 0.95) { e.monthly_kwh = (e.monthly_kwh ? e.monthly_kwh + ' ' : '') + 'ضریب عملکرد باید بین ۰٫۵ و ۰٫۹۵ باشد.'; }
		if (!errors(gen, e)) { return; }
		var share = { day: [0.7, 0.9], day_evening: [0.5, 0.7], '24h': [0.35, 0.5] }[hours];
		var daily = kwh / 30;
		var kwp = [daily * share[0] / (psh * pr), daily * share[1] / (psh * pr)];
		var limits = ['تولید واقعی به سایه، جهت و زاویه نصب، دما، گردوغبار و کیفیت نصب بستگی دارد.', 'این برآورد طراحی مهندسی نیست و برای انتخاب نهایی تجهیزات کافی نیست.'];
		var missing = ['نقشه یا عکس بام و موانع سایه‌انداز', 'نوع انشعاب و ظرفیت قراردادی برق'];
		var capped = null;
		if (area) {
			var cap = [area / 7, area / 5.5];
			if (kwp[0] > cap[1]) { capped = cap; limits.push('مساحت اعلام‌شده برای پوشش سهم روزانه مصرف کافی نیست؛ ظرفیت قابل نصب محدودتر است.'); }
		} else {
			missing.unshift('مساحت قابل استفاده');
		}
		var useKwp = capped || kwp;
		var annual = [useKwp[0] * psh * pr * 365 * 0.92, useKwp[1] * psh * pr * 365 * 1.05];
		var outputs = [
			{ label: 'ظرفیت پنل برای پوشش مصرف روزانه', value: fmt(kwp[0], 1) + ' تا ' + fmt(kwp[1], 1) + ' کیلووات پیک (kWp)' },
		];
		if (area) { outputs.push({ label: 'حداکثر ظرفیت قابل نصب روی مساحت', value: fmt(area / 7, 1) + ' تا ' + fmt(area / 5.5, 1) + ' کیلووات پیک (kWp)' }); }
		outputs.push({ label: 'تولید سالانه' + (capped ? ' (با محدودیت مساحت)' : ''), value: fmt(annual[0]) + ' تا ' + fmt(annual[1]) + ' کیلووات‌ساعت (kWh)' });
		outputs.push({ label: 'تعداد تقریبی پنل ۵۵۰ واتی (مرجع محاسبه، نه پیشنهاد مدل)', value: fmt(Math.ceil(useKwp[0] * 1000 / 550)) + ' تا ' + fmt(Math.ceil(useKwp[1] * 1000 / 550)) + ' عدد' });
		render(gen, {
			tool: 'generation', tool_label: 'برآورد تولید خورشیدی',
			inputs: [{ label: 'شهر', value: CITIES[Number(citySel.value)][0] }, { label: 'مصرف ماهانه', value: fmt(kwh) + ' kWh' }, { label: 'ساعات فعالیت', value: field(gen, 'hours').selectedOptions[0].text }, { label: 'مساحت', value: area ? fmt(area) + ' m²' : 'نامشخص' }],
			outputs: outputs,
			assumptions: [{ label: 'ساعات آفتابی معادل', value: fmt(psh, 1) + ' ساعت در روز — ' + PSH_SOURCE }, { label: 'ضریب عملکرد (PR)', value: fmt(pr, 2) }, { label: 'سهم مصرف در ساعات تابش', value: fmt(share[0] * 100) + '٪ تا ' + fmt(share[1] * 100) + '٪' }, { label: 'مساحت لازم برای هر کیلووات پیک', value: '۵٫۵ تا ۷ متر مربع' }],
			limits: limits, missing: missing
		});
		var econGen = $('[data-tool=economic] [name=annual_kwh]');
		if (econGen && !econGen.value) { econGen.value = toFa(Math.round((annual[0] + annual[1]) / 2)); }
	});

	/* -------------------------------------------------------------- backup */
	var bk = $('[data-tool=backup]');
	var rows = $('[data-rows]', bk), idx = 0;
	function addRow() {
		var node = document.getElementById('backup-row-template').content.firstElementChild.cloneNode(true);
		idx++;
		$$('.field', node).forEach(function (f) { var input = f.querySelector('input'); input.id = 'bk-' + idx + '-' + input.getAttribute('data-k'); f.querySelector('label').setAttribute('for', input.id); });
		rows.appendChild(node);
		return node;
	}
	addRow();
	$('[data-add-row]', bk).addEventListener('click', function () { addRow().querySelector('input').focus(); });
	rows.addEventListener('click', function (e) { var b = e.target.closest('[data-remove-row]'); if (b) { b.closest('.load-row').remove(); if (!rows.children.length) { addRow(); } } });

	$('[data-calc]', bk).addEventListener('click', function () {
		var items = $$('.load-row', rows).map(function (r) {
			var g = function (k) { return r.querySelector('[data-k=' + k + ']'); };
			return { name: g('name').value.trim(), power: num(g('power').value), qty: Math.max(1, Math.round(num(g('qty').value) || 1)), sim: g('simultaneous').checked, motor: g('motor').checked };
		}).filter(function (x) { return x.name || x.power; });
		var dur = num(field(bk, 'duration').value), dod = num(field(bk, 'dod').value), eff = num(field(bk, 'eff').value);
		var known = items.filter(function (x) { return x.power && x.power > 0; });
		var missing = [];
		if (!known.length) { missing.push('توان (وات) حداقل یک تجهیز — از پلاک دستگاه یا دفترچه'); }
		if (!field(bk, 'duration').value.trim()) { missing.push('مدت پوشش مورد نیاز (ساعت)'); }
		if (missing.length) { return insufficient(bk, missing); }
		var e = {};
		if (dur == null || dur <= 0 || dur > 72) { e.duration = 'مدت پوشش باید بین ۰ تا ۷۲ ساعت باشد.'; }
		if (dod == null || dod < 20 || dod > 100 || eff == null || eff < 70 || eff > 99) { e.duration = (e.duration ? e.duration + ' ' : '') + 'عمق دشارژ (۲۰ تا ۱۰۰) و راندمان (۷۰ تا ۹۹) را بررسی کنید.'; }
		if (!errors(bk, e)) { return; }
		var simW = known.filter(function (x) { return x.sim; }).reduce(function (s, x) { return s + x.power * x.qty; }, 0);
		var otherW = known.filter(function (x) { return !x.sim; }).reduce(function (m, x) { return Math.max(m, x.power * x.qty); }, 0);
		var peak = (simW + otherW) / 1000;
		var energy = known.reduce(function (s, x) { return s + x.power * x.qty; }, 0) * dur / 1000;
		var usable = [energy / (eff / 100), energy * 1.2 / (eff / 100)];
		var nominal = [usable[0] / (dod / 100), usable[1] / (dod / 100)];
		var limits = ['فرض شده همه تجهیزات در کل مدت پوشش با توان نامی کار می‌کنند؛ مصرف واقعی معمولاً کمتر و متغیر است.', 'کیلووات (kW) توان لحظه‌ای اینورتر و کیلووات‌ساعت (kWh) انرژی ذخیره‌شده در باتری است؛ این دو جایگزین هم نیستند.'];
		var motors = known.filter(function (x) { return x.motor; });
		if (motors.length) { limits.unshift('تجهیزات موتوری (' + motors.map(function (m) { return m.name || 'بدون نام'; }).join('، ') + ') هنگام راه‌اندازی چند برابر توان نامی جریان می‌کشند؛ توان لحظه‌ای اینورتر باید توسط کارشناس بررسی شود.'); }
		var unknown = items.length - known.length;
		var miss = ['سازگاری ولتاژ و ارتباط باتری با اینورتر', 'محل نصب باتری و شرایط دمایی'];
		if (unknown) { miss.unshift('توان ' + toFa(unknown) + ' تجهیز که خالی مانده و در محاسبه نیامده است'); }
		render(bk, {
			tool: 'backup', tool_label: 'برآورد برق پشتیبان',
			inputs: items.map(function (x) { return { label: x.name || 'تجهیز', value: (x.power ? fmt(x.power) + ' W' : 'توان نامشخص') + ' × ' + toFa(x.qty) + (x.sim ? '' : ' (غیرهم‌زمان)') + (x.motor ? ' (موتوری)' : '') }; }).concat([{ label: 'مدت پوشش', value: fmt(dur, 1) + ' ساعت' }]),
			outputs: [
				{ label: 'توان هم‌زمان تجهیزات', value: fmt(peak, 2) + ' کیلووات (kW)' },
				{ label: 'توان پیوسته اینورتر', value: fmt(peak * 1.25, 1) + ' تا ' + fmt(peak * 1.5, 1) + ' کیلووات (kW)' + (motors.length ? ' — به‌علاوه بررسی توان لحظه‌ای' : '') },
				{ label: 'انرژی مورد نیاز در مدت پوشش', value: fmt(energy, 1) + ' کیلووات‌ساعت (kWh)' },
				{ label: 'ظرفیت قابل استفاده باتری', value: fmt(usable[0], 1) + ' تا ' + fmt(usable[1], 1) + ' کیلووات‌ساعت (kWh)' },
				{ label: 'ظرفیت اسمی باتری با عمق دشارژ ' + fmt(dod) + '٪', value: fmt(nominal[0], 1) + ' تا ' + fmt(nominal[1], 1) + ' کیلووات‌ساعت (kWh)' }
			],
			assumptions: [{ label: 'راندمان اینورتر', value: fmt(eff) + '٪' }, { label: 'عمق دشارژ مجاز', value: fmt(dod) + '٪' }, { label: 'حاشیه اطمینان ظرفیت', value: '۰ تا ۲۰٪' }, { label: 'حاشیه توان اینورتر', value: '۲۵ تا ۵۰٪ بیش از توان هم‌زمان' }],
			limits: limits, missing: miss
		});
	});

	/* ------------------------------------------------------------ economics */
	var ec = $('[data-tool=economic]');
	$('[data-calc]', ec).addEventListener('click', function () {
		var g = function (n) { return num(field(ec, n).value); };
		var cost = g('cost'), annual = g('annual_kwh'), self = g('self_share'), vs = g('value_self'), vsell = g('value_sell');
		var om = g('om') || 0, deg = g('degradation') || 0, esc2 = g('escalation') || 0, years = Math.round(g('years') || 10), source = field(ec, 'source').value.trim();
		var missing = [];
		if (!cost) { missing.push('هزینه کل سیستم (از پیش‌فاکتور)'); }
		if (!annual) { missing.push('تولید سالانه (از ابزار تولید یا طراحی)'); }
		if (!vs) { missing.push('ارزش هر کیلووات‌ساعت مصرف داخلی'); }
		if (!source) { missing.push('منبع و تاریخ ارزش برق'); }
		if (missing.length) { return insufficient(ec, missing); }
		var e = {};
		if (cost <= 0) { e.cost = 'عدد مثبت وارد کنید.'; }
		if (annual <= 0 || annual > 1e9) { e.annual_kwh = 'تولید سالانه نامعتبر است.'; }
		if (self == null || self < 0 || self > 100) { e.annual_kwh = 'سهم مصرف داخلی باید بین ۰ تا ۱۰۰ باشد.'; }
		if (years < 1 || years > 30 || deg < 0 || deg > 5 || esc2 < -20 || esc2 > 100) { e.cost = 'افق (۱ تا ۳۰ سال)، افت تولید (۰ تا ۵٪) و رشد ارزش برق را بررسی کنید.'; }
		if (!errors(ec, e)) { return; }

		function run(genFactor) {
			var cum = -cost, payback = null, rowsOut = [];
			for (var y = 1; y <= years; y++) {
				var gy = annual * genFactor * Math.pow(1 - deg / 100, y - 1);
				var selfK = gy * self / 100, exportK = gy - selfK;
				var growth = Math.pow(1 + esc2 / 100, y - 1);
				var vSelf = selfK * vs * growth;
				var vSell = vsell ? exportK * vsell * growth : 0;
				var net = vSelf + vSell - om;
				var prev = cum; cum += net;
				if (payback === null && prev < 0 && cum >= 0) { payback = y - 1 + (-prev / net); }
				rowsOut.push({ y: y, vSelf: vSelf, vSell: vSell, om: om, cum: cum });
			}
			return { rows: rowsOut, payback: payback };
		}
		var low = run(0.85), base = run(1), high = run(1.15);
		var pb = function (r) { return r.payback ? 'حدود ' + fmt(r.payback, 1) + ' سال' : 'در افق ' + toFa(years) + ' ساله بازگشت نمی‌یابد'; };
		var y1 = base.rows[0];
		var outputs = [
			{ label: 'ارزش صرفه‌جویی مصرف داخلی (سال اول)', value: fmt(y1.vSelf) + ' تومان' },
			{ label: 'درآمد فروش برق مازاد (سال اول)', value: vsell ? fmt(y1.vSell) + ' تومان' : 'محاسبه نشده (قیمت فروش وارد نشده است)' },
			{ label: 'هزینه نگهداری سالانه', value: fmt(om) + ' تومان' },
			{ label: 'بازگشت ساده — سناریوی تولید کمتر (۸۵٪)', value: pb(low) },
			{ label: 'بازگشت ساده — سناریوی پایه', value: pb(base) },
			{ label: 'بازگشت ساده — سناریوی تولید بیشتر (۱۱۵٪)', value: pb(high) },
			{ label: 'خالص تجمعی پایان افق (سناریوی پایه)', value: fmt(base.rows[base.rows.length - 1].cum) + ' تومان' }
		];
		render(ec, {
			tool: 'economic', tool_label: 'مقایسه سناریوی اقتصادی',
			inputs: [{ label: 'هزینه کل سیستم', value: fmt(cost) + ' تومان' }, { label: 'تولید سالانه', value: fmt(annual) + ' kWh' }, { label: 'سهم مصرف داخلی', value: fmt(self) + '٪' }, { label: 'ارزش هر kWh مصرف داخلی', value: fmt(vs) + ' تومان' }, { label: 'قیمت فروش هر kWh مازاد', value: vsell ? fmt(vsell) + ' تومان' : 'وارد نشده' }],
			outputs: outputs,
			assumptions: [{ label: 'منبع و تاریخ ارزش برق (اعلام کاربر)', value: source }, { label: 'افت سالانه تولید', value: fmt(deg, 1) + '٪' }, { label: 'رشد سالانه ارزش برق (فرض کاربر)', value: fmt(esc2, 1) + '٪' }, { label: 'افق تحلیل', value: toFa(years) + ' سال' }, { label: 'تنزیل و تورم هزینه‌ها', value: 'در این مدل ساده لحاظ نشده است' }],
			limits: ['دوره بازگشت ساده است و ارزش زمانی پول، تأمین مالی، مالیات و جایگزینی تجهیزات را در نظر نمی‌گیرد.', 'هیچ تعرفه، قرارداد خرید برق یا تسهیلاتی تضمین نشده است؛ این اعداد فقط به فرض‌های شما وابسته‌اند.', 'صرفه‌جویی مصرف داخلی و درآمد فروش برق جدا محاسبه شده‌اند و مزیت برق پشتیبان در این ابزار ارزش‌گذاری نشده است.'],
			missing: ['پیش‌فاکتور معتبر برای هزینه سیستم', 'قبوض برق ۱۲ ماه برای سهم مصرف داخلی', 'شرایط رسمی و به‌روز فروش برق در صورت وجود']
		});
		var out = $('[data-out]', ec);
		out.insertAdjacentHTML('beforeend', '<details style="margin-top:12px"><summary class="label">جدول سالانه (سناریوی پایه)</summary><div class="table-scroll" role="region" tabindex="0" aria-label="جدول سالانه"><table class="data-table"><thead><tr><th>سال</th><th class="num">ارزش مصرف داخلی</th><th class="num">فروش برق</th><th class="num">نگهداری</th><th class="num">خالص تجمعی</th></tr></thead><tbody>' +
			base.rows.map(function (r) { return '<tr><td>' + toFa(r.y) + '</td><td class="num">' + fmt(r.vSelf) + '</td><td class="num">' + fmt(r.vSell) + '</td><td class="num">' + fmt(r.om) + '</td><td class="num">' + fmt(r.cum) + '</td></tr>'; }).join('') + '</tbody></table></div></details>');
	});

	/* ------------------------------------------------------- report & review */
	function snapshot() {
		var r = state.last;
		return r ? { tool: r.tool, tool_label: r.tool_label, model_version: MODEL, project_name: ($('[data-project-name]') || {}).value || '', inputs: r.inputs, outputs: r.outputs, assumptions: r.assumptions.concat(r.limits.map(function (l) { return { label: 'محدودیت', value: l }; })) } : null;
	}
	$('[data-print-report]').addEventListener('click', function () {
		var r = state.last; if (!r) { return; }
		var area = $('[data-print-area]');
		var name = ($('[data-project-name]') || {}).value || 'بدون نام';
		var tbl = function (title, rows) { return '<h2>' + esc(title) + '</h2><table class="data-table"><tbody>' + rows.map(function (x) { return '<tr><th>' + esc(x.label) + '</th><td>' + esc(x.value) + '</td></tr>'; }).join('') + '</tbody></table>'; };
		area.innerHTML = '<div class="print-header"><strong>' + esc(document.title.split('–')[0]) + '</strong><span>گزارش برآورد اولیه — ' + esc(new Intl.DateTimeFormat('fa-IR-u-ca-persian', { dateStyle: 'long' }).format(new Date())) + '</span></div>' +
			'<h1>' + esc(r.tool_label) + '</h1><p>پروژه: ' + esc(name) + ' · نسخه مدل: <bdi dir="ltr">' + MODEL + '</bdi></p>' +
			'<p><strong>این گزارش برآورد اولیه با مدل ساده‌شده است و تأیید مهندسی، پیشنهاد قیمت یا تضمین عملکرد نیست.</strong></p>' +
			tbl('ورودی‌ها', r.inputs) + tbl('نتیجه (بازه)', r.outputs) + tbl('فرض‌ها', r.assumptions) +
			'<h2>محدودیت‌ها</h2><ul>' + r.limits.map(function (l) { return '<li>' + esc(l) + '</li>'; }).join('') + '</ul>' +
			'<h2>گام‌های بعدی</h2><ul>' + r.missing.map(function (l) { return '<li>' + esc(l) + '</li>'; }).join('') + '<li>ارسال برای بررسی کارشناس و در صورت نیاز بازدید محل</li></ul>';
		document.body.classList.add('printing-report');
		window.print();
		setTimeout(function () { document.body.classList.remove('printing-report'); }, 500);
	});
	var reviewForm = $('form[data-sh-request="estimate"]');
	if (reviewForm) {
		reviewForm.shBeforeSubmit = function () {
			if (!state.last) { SH.showErrors(reviewForm, 'ابتدا یکی از ابزارها را محاسبه کنید.', {}); return false; }
			return true;
		};
		reviewForm.shCollect = function () { return { estimate: snapshot() }; };
	}
})();
