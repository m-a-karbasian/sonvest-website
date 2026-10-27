<?php
/**
 * Template Name: برآورد اولیه
 *
 * Three separate preliminary tools: generation, backup power, economic scenarios.
 * Simplified, labeled model; results are ranges with assumptions and limits.
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( 'برآورد اولیه', null ) ) ); // phpcs:ignore ?>
	<header class="page-head" style="padding-top:0">
		<h1>ابزارهای برآورد اولیه</h1>
		<p class="lead">سه ابزار جدا برای سه سؤال متفاوت. نتیجه‌ها بازه‌ای و تقریبی‌اند، فرض‌ها قابل ویرایش‌اند و پیش از هر تصمیم مهندسی یا مالی باید توسط کارشناس تأیید شوند.</p>
	</header>
	<div class="alert alert-warning"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div><strong>مدل ساده‌شده آموزشی (نسخه <bdi dir="ltr">est-1.0</bdi>).</strong> این ابزارها دوره بازگشت، تعرفه، تسهیلات یا مجوزی را تضمین نمی‌کنند.</div></div>

	<div class="tabs-nav no-print" role="tablist" aria-label="ابزارها">
		<button type="button" role="tab" id="tab-gen" aria-controls="panel-gen" aria-selected="true">برآورد تولید خورشیدی</button>
		<button type="button" role="tab" id="tab-backup" aria-controls="panel-backup" aria-selected="false" tabindex="-1">برآورد برق پشتیبان</button>
		<button type="button" role="tab" id="tab-econ" aria-controls="panel-econ" aria-selected="false" tabindex="-1">مقایسه سناریوی اقتصادی</button>
	</div>

	<!-- Generation -->
	<section class="card card-pad" role="tabpanel" id="panel-gen" aria-labelledby="tab-gen" data-tool="generation">
		<h2 class="h3">برآورد تولید خورشیدی</h2>
		<p class="muted">چه ظرفیتی از پنل برای مصرف روزانه شما معقول است و چقدر برق تولید می‌کند؟</p>
		<div class="form-grid">
			<div class="field"><label for="g-city-sel">شهر</label><select id="g-city-sel" name="city" data-psh-select></select></div>
			<div class="field"><label for="g-psh">ساعات آفتابی معادل (ساعت در روز)</label><input id="g-psh" name="psh" type="text" inputmode="decimal"><span class="help">با انتخاب شهر پر می‌شود؛ قابل ویرایش.</span></div>
			<div class="field"><label for="g-cons">مصرف ماهانه (کیلووات‌ساعت)</label><input id="g-cons" name="monthly_kwh" type="text" inputmode="decimal"><span class="field-error" data-error-for="monthly_kwh"></span></div>
			<div class="field"><label for="g-hours2">ساعات فعالیت</label><select id="g-hours2" name="hours"><option value="day">فقط روز</option><option value="day_evening">روز و عصر</option><option value="24h">شبانه‌روزی</option></select></div>
			<div class="field"><label for="g-area2">مساحت قابل استفاده (متر مربع) <span class="optional">(اختیاری)</span></label><input id="g-area2" name="area" type="text" inputmode="decimal"><span class="field-error" data-error-for="area"></span></div>
			<div class="field"><label for="g-pr">ضریب عملکرد سیستم (PR)</label><input id="g-pr" name="pr" type="text" inputmode="decimal" value="۰٫۷۸"><span class="help">تلفات دما، کابل، اینورتر و آلودگی؛ معمولاً ۰٫۷۵ تا ۰٫۸۲.</span></div>
		</div>
		<div class="btn-row" style="margin-top:16px"><button type="button" class="btn btn-primary" data-calc>محاسبه</button></div>
		<div data-out aria-live="polite"></div>
	</section>

	<!-- Backup -->
	<section class="card card-pad" role="tabpanel" id="panel-backup" aria-labelledby="tab-backup" data-tool="backup" hidden>
		<h2 class="h3">برآورد برق پشتیبان</h2>
		<p class="muted">برای روشن نگه داشتن تجهیزات ضروری در قطعی، چه توان اینورتر (kW) و چه ظرفیت قابل استفاده باتری (kWh) لازم است؟</p>
		<div data-rows></div>
		<button type="button" class="btn btn-ghost btn-sm" data-add-row><?php echo sh_icon( 'plus' ); // phpcs:ignore ?>افزودن تجهیز</button>
		<div class="form-grid" style="margin-top:12px">
			<div class="field"><label for="b-dur">مدت پوشش (ساعت)</label><input id="b-dur" name="duration" type="text" inputmode="decimal"><span class="field-error" data-error-for="duration"></span></div>
			<div class="field"><label for="b-dod">عمق دشارژ مجاز باتری (٪)</label><input id="b-dod" name="dod" type="text" inputmode="decimal" value="90"><span class="help">لیتیومی حدود ۹۰، سرب‌اسید حدود ۵۰.</span></div>
			<div class="field"><label for="b-eff">راندمان اینورتر (٪)</label><input id="b-eff" name="eff" type="text" inputmode="decimal" value="92"></div>
		</div>
		<div class="btn-row" style="margin-top:16px"><button type="button" class="btn btn-primary" data-calc>محاسبه</button></div>
		<div data-out aria-live="polite"></div>
	</section>

	<!-- Economics -->
	<section class="card card-pad" role="tabpanel" id="panel-econ" aria-labelledby="tab-econ" data-tool="economic" hidden>
		<h2 class="h3">مقایسه سناریوی اقتصادی</h2>
		<p class="muted">همه هزینه‌ها و ارزش برق را خودتان وارد کنید و منبع و تاریخ آن را بنویسید. صرفه‌جویی مصرف داخلی و درآمد فروش برق جدا نمایش داده می‌شوند.</p>
		<div class="form-grid">
			<div class="field"><label for="e-cost">هزینه کل سیستم (تومان)</label><input id="e-cost" name="cost" type="text" inputmode="numeric"><span class="field-error" data-error-for="cost"></span></div>
			<div class="field"><label for="e-gen">تولید سالانه (کیلووات‌ساعت)</label><input id="e-gen" name="annual_kwh" type="text" inputmode="numeric"><span class="help">از ابزار تولید پر می‌شود؛ قابل ویرایش.</span><span class="field-error" data-error-for="annual_kwh"></span></div>
			<div class="field"><label for="e-self">سهم مصرف داخلی (٪)</label><input id="e-self" name="self_share" type="text" inputmode="decimal" value="100"></div>
			<div class="field"><label for="e-val">ارزش هر کیلووات‌ساعت مصرف داخلی (تومان)</label><input id="e-val" name="value_self" type="text" inputmode="numeric"><span class="field-error" data-error-for="value_self"></span></div>
			<div class="field"><label for="e-sell">قیمت فروش هر کیلووات‌ساعت مازاد (تومان) <span class="optional">(اختیاری)</span></label><input id="e-sell" name="value_sell" type="text" inputmode="numeric"></div>
			<div class="field"><label for="e-src">منبع و تاریخ ارزش برق</label><input id="e-src" name="source" type="text" placeholder="مثلاً قبض مهر ۱۴۰۵"><span class="field-error" data-error-for="source"></span></div>
			<div class="field"><label for="e-om">هزینه سالانه نگهداری (تومان)</label><input id="e-om" name="om" type="text" inputmode="numeric" value="0"></div>
			<div class="field"><label for="e-deg">افت سالانه تولید (٪)</label><input id="e-deg" name="degradation" type="text" inputmode="decimal" value="0.5"></div>
			<div class="field"><label for="e-esc">رشد سالانه ارزش برق (٪) <span class="optional">(فرض شما)</span></label><input id="e-esc" name="escalation" type="text" inputmode="decimal" value="0"></div>
			<div class="field"><label for="e-years">افق تحلیل (سال)</label><input id="e-years" name="years" type="text" inputmode="numeric" value="10"></div>
		</div>
		<div class="btn-row" style="margin-top:16px"><button type="button" class="btn btn-primary" data-calc>محاسبه</button></div>
		<div data-out aria-live="polite"></div>
	</section>

	<!-- Report and expert review -->
	<section class="card card-pad" style="margin-top:20px" data-report-box hidden>
		<h2 class="h3">گزارش و بررسی کارشناس</h2>
		<div class="form-grid no-print">
			<div class="field"><label for="r-name">نام پروژه برای گزارش <span class="optional">(اختیاری)</span></label><input id="r-name" type="text" data-project-name></div>
		</div>
		<div class="btn-row no-print">
			<button type="button" class="btn btn-secondary" data-print-report><?php echo sh_icon( 'print' ); // phpcs:ignore ?>چاپ گزارش</button>
			<button type="button" class="btn btn-primary" data-sh-open="review-dialog">ارسال برای بررسی کارشناس</button>
		</div>
		<p class="help">گزارش چاپی شامل ورودی‌ها، فرض‌ها، محدودیت‌ها و گام‌های بعدی است و اطلاعات تماس یا فایل خصوصی ندارد.</p>
	</section>

	<dialog class="modal" id="review-dialog" aria-labelledby="review-title">
		<form class="card-pad" data-sh-request="estimate" novalidate>
			<div class="row-between"><h2 id="review-title" class="h3" style="margin:0">ارسال برآورد برای کارشناس</h2><button type="button" class="icon-btn" data-sh-close aria-label="بستن"><?php echo sh_icon( 'x' ); // phpcs:ignore ?></button></div>
			<p class="muted">ورودی‌ها و نتیجه‌ای که دیدید همراه درخواست ارسال می‌شود؛ لازم نیست دوباره وارد کنید.</p>
			<?php sh_form_error_summary(); ?>
			<?php sh_contact_fields( array( 'city' => true, 'city_required' => false, 'city_label' => 'شهر', 'company' => true, 'email' => false ), 'er' ); ?>
			<?php sh_form_footer_fields( 'er' ); ?>
			<button type="submit" class="btn btn-primary">ارسال برای بررسی کارشناس</button>
		</form>
	</dialog>

	<div class="print-only" data-print-area style="display:none"></div>
</main>
<template id="backup-row-template">
	<div class="load-row">
		<div class="field"><label>تجهیز</label><input type="text" data-k="name"></div>
		<div class="field"><label>توان (وات)</label><input type="text" inputmode="decimal" data-k="power"></div>
		<div class="field"><label>تعداد</label><input type="text" inputmode="numeric" data-k="qty" value="1"></div>
		<button type="button" class="icon-btn" data-remove-row aria-label="حذف"><?php echo sh_icon( 'trash' ); // phpcs:ignore ?></button>
		<div class="checks">
			<label class="check"><input type="checkbox" data-k="simultaneous" checked> هم‌زمان روشن است</label>
			<label class="check"><input type="checkbox" data-k="motor"> موتوری است</label>
		</div>
	</div>
</template>
<?php
get_footer();
