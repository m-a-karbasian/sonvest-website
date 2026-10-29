<?php
/**
 * Template Name: بررسی نیاز کسب‌وکار
 *
 * Journey B and the beginner-friendly selection guide: five short steps, "I don't know" everywhere,
 * a preliminary result without registration, then expert review.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$pre_objective = sanitize_key( $_GET['objective'] ?? '' );
$pre_business  = sanitize_key( $_GET['business'] ?? '' );
$project_ref   = absint( $_GET['project'] ?? 0 );
$project_ref   = ( $project_ref && 'sh_project' === get_post_type( $project_ref ) ) ? $project_ref : 0;

$business = array(
	'factory'     => array( 'کارخانه یا کارگاه تولیدی', 'factory' ),
	'retail'      => array( 'فروشگاه', 'store' ),
	'office'      => array( 'دفتر یا ساختمان تجاری', 'briefcase' ),
	'agriculture' => array( 'کشاورزی یا پمپ آب', 'leaf' ),
	'contractor'  => array( 'پیمانکار یا نصاب', 'hardhat' ),
	'investor'    => array( 'سرمایه‌گذار نیروگاه', 'chart' ),
	'other'       => array( 'سایر', 'grid' ),
);
$objectives = array(
	'onsite' => array( 'تولید برق برای مصرف خود کسب‌وکار', 'کاهش خرید برق در ساعات روز. در قطعی شبکه برق تأمین نمی‌کند مگر با باتری.' ),
	'backup' => array( 'تأمین برق تجهیزات ضروری در قطعی', 'روشن ماندن تجهیزات انتخاب‌شده هنگام قطعی؛ نیازمند باتری و اینورتر مناسب.' ),
	'plant'  => array( 'احداث نیروگاه برای فروش برق', 'تولید برق برای فروش؛ نیازمند بررسی مجوز، زمین و شرایط قرارداد فروش.' ),
	'expand' => array( 'توسعه یا بهبود سیستم موجود', 'افزودن پنل، باتری یا تعویض اینورتر سیستم فعلی.' ),
	'help'   => array( 'نمی‌دانم؛ کمکم کنید مسیر را انتخاب کنم', 'اطلاعات پایه را بدهید تا کارشناس مسیر مناسب را پیشنهاد کند.' ),
);
$steps = array( 'کسب‌وکار و هدف', 'محل و مصرف', 'تجهیزات ضروری و مدارک', 'نتیجه اولیه', 'اطلاعات تماس' );
?>
<main id="main" class="container container-narrow section-sm">
	<?php echo sh_breadcrumbs( array( array( 'بررسی نیاز کسب‌وکار', null ) ) ); // phpcs:ignore ?>
	<header class="page-head" style="padding-top:0">
		<h1>چه سیستم خورشیدی برای کسب‌وکار من مناسب است؟</h1>
		<p class="lead">چند سؤال ساده در ۵ مرحله. برای هر سؤال فنی گزینه «نمی‌دانم» هست و نتیجه اولیه را بدون ثبت‌نام می‌بینید.</p>
	</header>

	<?php if ( $project_ref ) : ?>
		<?php if ( sh_is_hypothetical_case( $project_ref ) ) : ?>
			<div class="alert alert-info"><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div>درخواست شما با ارجاع به سناریوی فرضی «<?php echo esc_html( get_the_title( $project_ref ) ); ?>» (کد <bdi dir="ltr"><?php echo esc_html( sh_scenario_key( $project_ref ) ); ?></bdi>) ثبت می‌شود. کارشناس بررسی را با داده‌های واقعی کسب‌وکار شما انجام می‌دهد.</div></div>
		<?php else : ?>
			<div class="alert alert-info"><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div>درخواست شما با ارجاع به پروژه «<?php echo esc_html( get_the_title( $project_ref ) ); ?>» ثبت می‌شود.</div></div>
		<?php endif; ?>
	<?php endif; ?>

	<ol class="stepper" data-guide-stepper aria-label="مراحل">
		<?php foreach ( $steps as $i => $label ) : ?><li<?php echo 0 === $i ? ' aria-current="step"' : ''; ?>><span><?php echo esc_html( $label ); ?></span></li><?php endforeach; ?>
	</ol>

	<form data-sh-request="assessment" data-sh-guide novalidate class="card card-pad">
		<input type="hidden" name="project_ref" value="<?php echo esc_attr( $project_ref ); ?>">
		<?php sh_form_error_summary(); ?>
		<p class="step-count" data-step-count aria-live="polite">مرحله ۱ از ۵</p>

		<!-- Step 1 -->
		<section class="form-step" data-step="1" aria-labelledby="s1-title">
			<h2 id="s1-title" class="h3" tabindex="-1">کسب‌وکار شما و هدف از سیستم خورشیدی</h2>
			<fieldset>
				<legend class="label">نوع کسب‌وکار</legend>
				<div class="choice-grid">
					<?php foreach ( $business as $k => $b ) : ?>
						<label class="choice"><input type="radio" name="business_type" value="<?php echo esc_attr( $k ); ?>" data-label="<?php echo esc_attr( $b[0] ); ?>" <?php checked( $pre_business, $k ); ?> required><span class="choice-title"><?php echo sh_icon( $b[1] ); // phpcs:ignore ?> <?php echo esc_html( $b[0] ); ?></span></label>
					<?php endforeach; ?>
				</div>
				<span class="field-error" data-error-for="business_type"></span>
			</fieldset>
			<div class="alert alert-info" data-equipment-hint hidden><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div>اگر فهرست تجهیزات مورد نیازتان را می‌دانید، مسیر سریع‌تر <a href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>">سبد استعلام</a> یا <a href="<?php echo esc_url( sh_page_url( 'wholesale' ) ); ?>">خرید عمده</a> است. ادامه این فرم هم ممکن است.</div></div>
			<fieldset>
				<legend class="label">هدف اصلی</legend>
				<div class="choice-grid" style="grid-template-columns:1fr">
					<?php foreach ( $objectives as $k => $o ) : ?>
						<label class="choice"><input type="radio" name="objective" value="<?php echo esc_attr( $k ); ?>" data-label="<?php echo esc_attr( $o[0] ); ?>" <?php checked( $pre_objective, $k ); ?> required><span><span class="choice-title"><?php echo esc_html( $o[0] ); ?></span><span class="choice-desc"><?php echo esc_html( $o[1] ); ?></span></span></label>
					<?php endforeach; ?>
				</div>
				<span class="field-error" data-error-for="objective"></span>
			</fieldset>
			<div class="explain"><strong>تولید خورشیدی با برق پشتیبان فرق دارد.</strong> سیستم متصل به شبکه در ساعات آفتابی برق تولید می‌کند اما هنگام قطعی شبکه، برای ایمنی خاموش می‌شود. خرید پنل به‌تنهایی برق زمان قطعی را تضمین نمی‌کند؛ برای آن به باتری و اینورتر هیبرید یا مستقل نیاز است.</div>
			<p class="help" style="margin-top:12px">تجهیزات را دقیق می‌دانید؟ <a href="<?php echo esc_url( sh_shop_url() ); ?>">مستقیم از کاتالوگ استعلام بگیرید.</a></p>
		</section>

		<!-- Step 2 -->
		<section class="form-step" data-step="2" aria-labelledby="s2-title" hidden>
			<h2 id="s2-title" class="h3" tabindex="-1">محل نصب، برق فعلی و مصرف</h2>
			<div class="field">
				<label for="g-city">شهر محل پروژه <span class="required-mark" aria-hidden="true">*</span></label>
				<input id="g-city" name="city" type="text" required autocomplete="address-level2">
				<span class="field-error" data-error-for="city"></span>
			</div>
			<fieldset>
				<legend class="label">محل احتمالی نصب پنل</legend>
				<div class="choice-grid">
					<?php foreach ( array( 'flat' => 'بام تخت', 'pitched' => 'بام شیب‌دار یا سوله', 'land' => 'زمین', 'carport' => 'سایبان پارکینگ', 'none' => 'جایی برای پنل نداریم', 'unknown' => 'نمی‌دانم' ) as $k => $l ) : ?>
						<label class="choice"><input type="radio" name="site" value="<?php echo esc_attr( $k ); ?>" data-label="<?php echo esc_attr( $l ); ?>"><span class="choice-title"><?php echo esc_html( $l ); ?></span></label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<div class="form-grid">
				<div class="field">
					<label for="g-area">مساحت تقریبی قابل استفاده (متر مربع) <span class="optional">(اختیاری)</span></label>
					<input id="g-area" name="area" type="text" inputmode="decimal" data-number>
					<label class="check"><input type="checkbox" name="area_unknown" value="1" data-unknown-for="area"> نمی‌دانم</label>
					<span class="field-error" data-error-for="area"></span>
				</div>
				<div class="field">
					<label for="g-kwh">مصرف ماهانه برق (کیلووات‌ساعت) <span class="optional">(اختیاری)</span></label>
					<input id="g-kwh" name="monthly_kwh" type="text" inputmode="decimal" data-number aria-describedby="g-kwh-help">
					<span class="help" id="g-kwh-help">روی قبض برق با عنوان «مصرف» یا «کیلووات‌ساعت» آمده است.</span>
					<label class="check"><input type="checkbox" name="kwh_unknown" value="1" data-unknown-for="monthly_kwh"> نمی‌دانم</label>
					<span class="field-error" data-error-for="monthly_kwh"></span>
				</div>
			</div>
			<fieldset style="margin-top:16px">
				<legend class="label">نوع انشعاب برق</legend>
				<div class="choice-grid">
					<?php foreach ( array( 'single' => 'تک‌فاز', 'three' => 'سه‌فاز', 'mv' => 'فشار متوسط (دیماندی)', 'offgrid' => 'برق شبکه نداریم', 'unknown' => 'نمی‌دانم' ) as $k => $l ) : ?>
						<label class="choice"><input type="radio" name="supply" value="<?php echo esc_attr( $k ); ?>" data-label="<?php echo esc_attr( $l ); ?>"><span class="choice-title"><?php echo esc_html( $l ); ?></span></label>
					<?php endforeach; ?>
				</div>
				<details class="term"><summary>انشعاب تک‌فاز و سه‌فاز یعنی چه؟</summary><p>اغلب خانه‌ها و مغازه‌های کوچک تک‌فاز هستند. کارگاه‌ها و ساختمان‌های بزرگ‌تر معمولاً سه‌فازند و روی کنتور یا قبض نوشته شده است. این موضوع در انتخاب اینورتر مهم است.</p></details>
			</fieldset>
			<div class="form-grid">
				<div class="field">
					<label for="g-hours">ساعات اصلی فعالیت</label>
					<select id="g-hours" name="hours">
						<option value="">انتخاب کنید</option>
						<option value="day">فقط روز</option>
						<option value="day_evening">روز و عصر</option>
						<option value="24h">شبانه‌روزی</option>
						<option value="unknown">نمی‌دانم</option>
					</select>
				</div>
				<div class="field">
					<label for="g-timing">زمان تقریبی خرید</label>
					<select id="g-timing" name="timing">
						<option value="">انتخاب کنید</option>
						<option>کمتر از یک ماه</option>
						<option>یک تا سه ماه</option>
						<option>سه تا شش ماه</option>
						<option>فعلاً در حال بررسی</option>
					</select>
				</div>
			</div>
		</section>

		<!-- Step 3 -->
		<section class="form-step" data-step="3" aria-labelledby="s3-title" hidden>
			<h2 id="s3-title" class="h3" tabindex="-1">تجهیزات ضروری و مدارک</h2>
			<div data-show-for="backup help expand">
				<p class="muted">لازم نیست ظرفیت باتری یا اینورتر را بدانید. فقط بگویید چه چیزهایی باید در قطعی روشن بماند. اگر توان دستگاهی را نمی‌دانید، خالی بگذارید.</p>
				<div data-loads></div>
				<button type="button" class="btn btn-ghost btn-sm" data-add-load><?php echo sh_icon( 'plus' ); // phpcs:ignore ?>افزودن تجهیز</button>
				<div class="form-grid" style="margin-top:12px">
					<div class="field">
						<label for="g-duration">مدت پوشش مورد نیاز در قطعی</label>
						<select id="g-duration" name="duration">
							<option value="">انتخاب کنید</option>
							<option value="1">حدود ۱ ساعت</option>
							<option value="2">حدود ۲ ساعت</option>
							<option value="4">حدود ۴ ساعت</option>
							<option value="8">حدود ۸ ساعت</option>
							<option value="unknown">نمی‌دانم</option>
						</select>
					</div>
				</div>
				<details class="term"><summary>چرا موتورها مهم‌اند؟</summary><p>کولر، پمپ، کمپرسور و یخچال هنگام روشن شدن چند برابر توان نامی جریان می‌کشند. این موضوع در انتخاب اینورتر باید توسط کارشناس بررسی شود.</p></details>
			</div>
			<div data-show-for="expand" class="field" style="margin-top:12px">
				<label for="g-existing">سیستم فعلی شما چیست؟ <span class="optional">(اختیاری)</span></label>
				<textarea id="g-existing" name="existing" rows="2" placeholder="مثلاً ۱۰ کیلووات پنل با اینورتر متصل به شبکه، بدون باتری"></textarea>
			</div>
			<div data-show-for="onsite plant" class="alert alert-neutral"><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div>برای این هدف، فهرست تجهیزات ضروری لازم نیست. در صورت تمایل مدارک زیر را اضافه کنید.</div></div>
			<h3 class="h4" style="margin-top:20px">مدارک <span class="optional">(همه اختیاری)</span></h3>
			<p class="help">فایل‌ها فقط هنگام ارسال نهایی فرستاده می‌شوند و در مرورگر ذخیره نمی‌شوند.</p>
			<?php sh_upload_field( 'bill_file', 'bill', 'تصویر یا PDF قبض برق', true, 'g' ); ?>
			<?php sh_upload_field( 'photo_file', 'photo', 'عکس محل نصب', true, 'g' ); ?>
			<?php sh_upload_field( 'loads_file', 'loads', 'فهرست تجهیزات ضروری', false, 'g' ); ?>
		</section>

		<!-- Step 4 -->
		<section class="form-step" data-step="4" aria-labelledby="s4-title" hidden>
			<h2 id="s4-title" class="h3" tabindex="-1">نتیجه اولیه</h2>
			<div data-guide-result aria-live="polite"></div>
		</section>

		<!-- Step 5 -->
		<section class="form-step" data-step="5" aria-labelledby="s5-title" hidden>
			<h2 id="s5-title" class="h3" tabindex="-1">اطلاعات تماس برای بررسی کارشناس</h2>
			<p class="muted">کارشناس همه پاسخ‌ها و نتیجه اولیه را می‌بیند؛ لازم نیست چیزی را دوباره بنویسید.</p>
			<?php sh_contact_fields( array( 'city' => false, 'company' => true, 'email' => true, 'contact_time' => true ), 'gc' ); ?>
			<div class="field" style="margin-top:16px">
				<label for="g-notes">توضیحات <span class="optional">(اختیاری)</span></label>
				<textarea id="g-notes" name="notes" rows="3"></textarea>
			</div>
			<?php sh_form_footer_fields( 'gc' ); ?>
			<p class="help">نتیجه این فرم تأیید مهندسی نهایی نیست و پس از بررسی کارشناس و در صورت نیاز بازدید، دقیق می‌شود.</p>
		</section>

		<div class="step-nav">
			<button type="button" class="btn btn-secondary" data-step-prev hidden><?php echo sh_icon( 'arrow', 'icon-back' ); // phpcs:ignore ?>مرحله قبل</button>
			<button type="button" class="btn btn-primary" data-step-next>مرحله بعد</button>
			<button type="submit" class="btn btn-primary" data-step-submit hidden>ارسال برای بررسی کارشناس</button>
		</div>
	</form>
</main>
<template id="load-row-template">
	<div class="load-row">
		<div class="field"><label>نام تجهیز</label><input type="text" data-load="name" placeholder="مثلاً یخچال، صندوق فروش، پمپ"></div>
		<div class="field"><label>توان (وات)</label><input type="text" inputmode="decimal" data-load="power" placeholder="نمی‌دانم"></div>
		<div class="field"><label>تعداد</label><input type="text" inputmode="numeric" data-load="qty" value="1"></div>
		<button type="button" class="icon-btn" data-remove-load aria-label="حذف تجهیز"><?php echo sh_icon( 'trash' ); // phpcs:ignore ?></button>
		<div class="checks">
			<label class="check"><input type="checkbox" data-load="simultaneous" checked> هم‌زمان با بقیه روشن است</label>
			<label class="check"><input type="checkbox" data-load="motor"> موتوری است (کولر، پمپ، کمپرسور)</label>
		</div>
	</div>
</template>
<?php
get_footer();
