/* Editable scenario calculator on hypothetical case-study pages (template-parts/case-study.php).
   Same formulas as sh_scenario_results() in the core plugin; inputs not shown in the form come from data-fixed.
   Results are estimates from the entered assumptions, never measurements. */
(function () {
	'use strict';
	var fa = function (n, dec) {
		if (!isFinite(n)) { return '—'; }
		return n.toLocaleString('fa-IR', { maximumFractionDigits: dec, minimumFractionDigits: 0 });
	};
	var models = {
		self_consumption: function (v) {
			var kwp = v.panels * v.panel_w / 1000, gen = kwp * v.specific_yield, self = gen * v.self_ratio_pct / 100;
			return { kwp: kwp, gen: gen, self: self, surplus: gen - self, share_pct: v.annual_demand_kwh > 0 ? self / v.annual_demand_kwh * 100 : NaN };
		},
		backup_runtime: function (v) {
			var usable = v.battery_kwh * v.dod_pct / 100, delivered = usable * v.efficiency_pct / 100;
			return { usable: usable, delivered: delivered, hours: v.load_kw > 0 ? delivered / v.load_kw : NaN };
		},
		pumping: function (v) {
			var eff = v.efficiency_pct / 100, kwh = eff > 0 ? v.density * v.gravity * v.volume_m3 * v.head_m / (eff * 3600000) : NaN;
			return { kwh: kwh, flow: v.hours > 0 ? v.volume_m3 / v.hours : NaN, avg_kw: v.hours > 0 ? kwh / v.hours : NaN };
		}
	};
	document.querySelectorAll('form[data-case-calc]').forEach(function (form) {
		var model = models[form.getAttribute('data-case-calc')];
		if (!model) { return; }
		var fixed = {};
		try { fixed = JSON.parse(form.getAttribute('data-fixed') || '{}'); } catch (e) { fixed = {}; }
		var update = function () {
			var v = {};
			Object.keys(fixed).forEach(function (k) { v[k] = parseFloat(fixed[k]); });
			form.querySelectorAll('input[type="number"]').forEach(function (inp) {
				var x = parseFloat(inp.value);
				v[inp.name] = isFinite(x) && x >= 0 ? x : NaN;
			});
			var r = model(v);
			form.querySelectorAll('output[name^="out-"]').forEach(function (out) {
				out.textContent = fa(r[out.name.slice(4)], parseInt(out.getAttribute('data-dec'), 10) || 0);
			});
		};
		form.addEventListener('input', update);
		form.addEventListener('submit', function (e) { e.preventDefault(); update(); });
		form.addEventListener('reset', function () { setTimeout(update, 0); });
	});
})();
