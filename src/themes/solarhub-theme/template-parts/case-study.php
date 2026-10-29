<?php
/**
 * Hypothetical case study (single sh_project with _sh_case_kind = hypothetical): badge and disclosure, hero image
 * with its AI caption, estimated results computed from the stored scenario inputs (kept apart from measured
 * results, which these scenarios do not have), the imported content sections, an editable calculator and the CTA.
 */
defined( 'ABSPATH' ) || exit;

$id     = get_the_ID();
$calc   = (array) get_post_meta( $id, '_sh_scenario', true );
$type   = $calc['type'] ?? '';
$in     = (array) ( $calc['inputs'] ?? array() );
$r      = sh_scenario_results( $calc );
$n      = 'sh_scenario_num';
$inds   = get_the_terms( $id, 'sh_industry' );
$sector = get_post_meta( $id, '_sh_sector', true ) ?: ( $inds && ! is_wp_error( $inds ) ? $inds[0]->name : '' );
$region = (string) get_post_meta( $id, '_sh_city', true );
$cta    = sh_case_inquiry_url( $id );

// Estimated results: [label, value, unit, note].
$stats = array();
// Editable calculator: inputs [name, label, unit, step] and outputs [name, label, unit, decimals].
$calc_in  = array();
$calc_out = array();
switch ( $type ) {
	case 'self_consumption':
		$stats = array(
			array( 'تولید سالانه', $n( $r['gen'], 0 ), 'kWh در سال', $n( $r['kwp'], 2 ) . ' kWp × ' . $n( $in['specific_yield'], 0 ) . ' kWh/kWp' ),
			array( 'مصرف داخلی', $n( $r['self'], 0 ), 'kWh در سال', $n( $in['self_ratio_pct'], 0 ) . '٪ تولید' ),
			array( 'مازاد', $n( $r['surplus'], 0 ), 'kWh در سال', 'بدون فرض درآمد' ),
			array( 'سهم از مصرف سالانه', $n( $r['share_pct'], 1 ), 'درصد', 'جمع سالانه، نه پوشش ساعتی' ),
		);
		$calc_in = array(
			array( 'annual_demand_kwh', 'مصرف سالانه', 'kWh', '1000' ),
			array( 'panels', 'تعداد پنل', 'عدد', '1' ),
			array( 'panel_w', 'توان هر پنل', 'W', '5' ),
			array( 'specific_yield', 'تولید ویژه سالانه (فرض)', 'kWh/kWp', '10' ),
			array( 'self_ratio_pct', 'نسبت مصرف داخلی (فرض)', '٪', '1' ),
		);
		$calc_out = array(
			array( 'kwp', 'ظرفیت آرایه', 'kWp', 2 ),
			array( 'gen', 'تولید سالانه', 'kWh', 0 ),
			array( 'self', 'مصرف داخلی', 'kWh', 0 ),
			array( 'surplus', 'مازاد (بدون درآمد)', 'kWh', 0 ),
			array( 'share_pct', 'سهم از مصرف سالانه', '٪', 1 ),
		);
		break;
	case 'backup_runtime':
		$stats = array(
			array( 'انرژی قابل استفاده باتری', $n( $r['usable'], 2 ), 'kWh', $n( $in['battery_kwh'] ) . ' kWh × ' . $n( $in['dod_pct'] ) . '٪' ),
			array( 'انرژی قابل تحویل به بار', $n( $r['delivered'], 2 ), 'kWh', 'بازده ' . $n( $in['efficiency_pct'] ) . '٪' ),
			array( 'مدت پشتیبانی', $n( $r['hours'], 2 ), 'ساعت', 'بار ثابت ' . $n( $in['load_kw'], 2 ) . ' kW، باتری پر، بدون خورشید' ),
		);
		$calc_in = array(
			array( 'battery_kwh', 'انرژی اسمی باتری', 'kWh', '0.1' ),
			array( 'dod_pct', 'عمق تخلیه قابل استفاده (فرض)', '٪', '1' ),
			array( 'efficiency_pct', 'بازده باتری تا بار (فرض)', '٪', '1' ),
			array( 'load_kw', 'بار متوسط ضروری (فرض)', 'kW', '0.1' ),
		);
		$calc_out = array(
			array( 'usable', 'انرژی قابل استفاده', 'kWh', 2 ),
			array( 'delivered', 'انرژی قابل تحویل', 'kWh', 2 ),
			array( 'hours', 'مدت پشتیبانی', 'ساعت', 2 ),
		);
		break;
	case 'pumping':
		$stats = array(
			array( 'انرژی الکتریکی روزانه', $n( $r['kwh'], 2 ), 'kWh در روز', 'بازده کل ' . $n( $in['efficiency_pct'] ) . '٪' ),
			array( 'دبی متوسط لازم', $n( $r['flow'], 2 ), 'm³/h', $n( $in['volume_m3'] ) . ' m³ در ' . $n( $in['hours'] ) . ' ساعت معادل' ),
			array( 'توان متوسط در پنجره پمپاژ', $n( $r['avg_kw'], 2 ), 'kW', 'موتور نامزد ' . $n( $in['pump_kw'] ) . ' kW' ),
		);
		$calc_in = array(
			array( 'volume_m3', 'آب روزانه', 'm³', '1' ),
			array( 'head_m', 'ارتفاع دینامیکی کل', 'm', '1' ),
			array( 'efficiency_pct', 'بازده کل برق به آب (فرض)', '٪', '1' ),
			array( 'hours', 'پنجره هدف پمپاژ', 'ساعت', '0.5' ),
		);
		$calc_out = array(
			array( 'kwh', 'انرژی الکتریکی روزانه', 'kWh', 2 ),
			array( 'flow', 'دبی متوسط لازم', 'm³/h', 2 ),
			array( 'avg_kw', 'توان متوسط در پنجره', 'kW', 2 ),
		);
		break;
}
$archive_label = 'سناریوهای پیشنهادی';
?>
<main id="main" class="container section-sm case-study">
	<?php echo sh_breadcrumbs( array( array( $archive_label, get_post_type_archive_link( 'sh_project' ) ), array( get_the_title(), null ) ) ); // phpcs:ignore ?>

	<header class="case-head">
		<p class="pc-tags"><span class="case-badge"><?php echo esc_html( SH_CASE_BADGE ); ?></span><?php if ( $sector ) : ?><span class="ac-cat"><?php echo esc_html( $sector ); ?></span><?php endif; ?></p>
		<h1><?php the_title(); ?></h1>
		<?php if ( has_excerpt() ) : ?><p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
	</header>

	<div class="alert alert-warning case-intro" role="note"><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div><strong><?php echo esc_html( SH_CASE_BADGE ); ?>:</strong> <?php echo esc_html( SH_CASE_INTRO ); ?></div></div>

	<div class="case-hero">
		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="case-figure">
				<?php echo sh_article_image_html( $id, 'large', 'high', '(min-width: 1240px) 760px, (min-width: 960px) 62vw, 92vw' ); // phpcs:ignore ?>
				<figcaption><?php echo esc_html( SH_CASE_CAPTION ); ?></figcaption>
			</figure>
		<?php endif; ?>
		<aside class="card card-pad case-facts" aria-label="مشخصات سناریو">
			<dl class="kv">
				<dt>نوع محتوا</dt><dd>سناریوی پیشنهادی فرضی؛ اجرا نشده</dd>
				<?php if ( $sector ) : ?><dt>بخش</dt><dd><?php echo esc_html( $sector ); ?></dd><?php endif; ?>
				<?php if ( $region ) : ?><dt>منطقه</dt><dd><?php echo esc_html( $region ); ?></dd><?php endif; ?>
				<dt>هدف اصلی</dt><dd><?php echo esc_html( get_post_meta( $id, '_sh_objective', true ) ); ?></dd>
				<dt>ظرفیت پیشنهادی</dt><dd><?php echo esc_html( get_post_meta( $id, '_sh_capacity_label', true ) ); ?></dd>
				<dt>نتایج اندازه‌گیری‌شده</dt><dd>ندارد؛ این سناریو اجرا نشده است</dd>
			</dl>
			<a class="btn btn-primary" href="<?php echo esc_url( $cta ); ?>"><?php echo esc_html( SH_CASE_CTA ); ?></a>
		</aside>
	</div>

	<?php if ( $stats ) : ?>
	<section class="card card-pad estimated case-estimates" aria-labelledby="est-title">
		<h2 id="est-title" class="h4">نتایج برآوردی <span class="est-tag">محاسباتی، اندازه‌گیری نشده</span></h2>
		<ul class="case-stats">
			<?php foreach ( $stats as $s ) : ?>
				<li><span class="cs-label"><?php echo esc_html( $s[0] ); ?></span><strong><?php echo esc_html( $s[1] ); ?> <small><?php echo esc_html( $s[2] ); ?></small></strong><span class="cs-note">برآورد · <?php echo esc_html( $s[3] ); ?></span></li>
			<?php endforeach; ?>
		</ul>

		<?php if ( 'self_consumption' === $type && $r['demand'] > 0 ) :
			$w = fn( $v ) => round( $v / $r['demand'] * 100, 2 ) . '%';
			?>
			<figure class="case-chart">
				<figcaption>مقایسه انرژی سالانه بر پایه فرض‌ها (بلندی میله‌ها نسبت به مصرف سالانه)</figcaption>
				<div class="cc-row">
					<span class="cc-label">مصرف سالانه کارگاه</span>
					<div class="cc-bar" role="img" aria-label="<?php echo esc_attr( 'مصرف سالانه ' . $n( $r['demand'], 0 ) . ' کیلووات‌ساعت: ' . $n( $r['self'], 0 ) . ' از خورشید (' . $n( $r['share_pct'], 1 ) . ' درصد) و ' . $n( $r['grid'], 0 ) . ' از شبکه' ); ?>">
						<span class="seg seg-self" style="width:<?php echo esc_attr( $w( $r['self'] ) ); ?>"></span><span class="seg seg-grid" style="width:<?php echo esc_attr( $w( $r['grid'] ) ); ?>"></span>
					</div>
				</div>
				<div class="cc-row">
					<span class="cc-label">تولید سالانه برآوردی</span>
					<div class="cc-bar" role="img" aria-label="<?php echo esc_attr( 'تولید سالانه ' . $n( $r['gen'], 0 ) . ' کیلووات‌ساعت: ' . $n( $r['self'], 0 ) . ' مصرف داخلی و ' . $n( $r['surplus'], 0 ) . ' مازاد' ); ?>">
						<span class="seg seg-self" style="width:<?php echo esc_attr( $w( $r['self'] ) ); ?>"></span><span class="seg seg-surplus" style="width:<?php echo esc_attr( $w( $r['surplus'] ) ); ?>"></span>
					</div>
				</div>
				<ul class="cc-legend">
					<li><span class="sw seg-self"></span>مصرف داخلی تولید خورشیدی: <?php echo esc_html( $n( $r['self'], 0 ) ); ?> kWh</li>
					<li><span class="sw seg-grid"></span>خرید باقی‌مانده از شبکه: <?php echo esc_html( $n( $r['grid'], 0 ) ); ?> kWh</li>
					<li><span class="sw seg-surplus"></span>مازاد بدون فرض درآمد: <?php echo esc_html( $n( $r['surplus'], 0 ) ); ?> kWh</li>
				</ul>
				<p class="small muted">جمع سالانه است و نشان نمی‌دهد در هر ساعت چه سهمی تأمین می‌شود. داده اندازه‌گیری یا پایش زنده نیست.</p>
			</figure>
		<?php elseif ( 'backup_runtime' === $type ) : ?>
			<figure class="case-chart">
				<figcaption>از انرژی اسمی باتری تا مدت پشتیبانی</figcaption>
				<ol class="case-chain">
					<li><strong><?php echo esc_html( $n( $in['battery_kwh'] ) ); ?> kWh</strong><span>انرژی اسمی</span></li>
					<li><strong><?php echo esc_html( $n( $r['usable'], 2 ) ); ?> kWh</strong><span>× <?php echo esc_html( $n( $in['dod_pct'] / 100, 2 ) ); ?> عمق تخلیه</span></li>
					<li><strong><?php echo esc_html( $n( $r['delivered'], 2 ) ); ?> kWh</strong><span>× <?php echo esc_html( $n( $in['efficiency_pct'] / 100, 2 ) ); ?> بازده</span></li>
					<li><strong><?php echo esc_html( $n( $r['hours'], 2 ) ); ?> ساعت</strong><span>÷ <?php echo esc_html( $n( $in['load_kw'], 2 ) ); ?> kW بار متوسط</span></li>
				</ol>
				<p class="small"><strong>kW در برابر kWh:</strong> اینورتر <?php echo esc_html( $n( $in['inverter_kw'] ) ); ?> kW سقف بار هم‌زمان را تعیین می‌کند؛ باتری مدت را. اگر همین <?php echo esc_html( $n( $r['delivered'], 2 ) ); ?> kWh با بار پیوسته <?php echo esc_html( $n( $in['inverter_kw'] ) ); ?> kW مصرف شود، حدود <?php echo esc_html( $n( $r['hours_at_max'], 2 ) ); ?> ساعت دوام می‌آورد.</p>
			</figure>
		<?php elseif ( 'pumping' === $type ) : ?>
			<figure class="case-chart">
				<figcaption>مسیر انرژی و آب در سناریو (نمودار شماتیک، بدون مقیاس)</figcaption>
				<ol class="case-flow">
					<li><strong>آرایه خورشیدی</strong><span><?php echo esc_html( $n( $r['kwp'], 2 ) ); ?> kWp · <?php echo esc_html( $n( $in['panels'] ) ); ?> پنل</span></li>
					<li><strong>کنترلر پمپ</strong><span>سازگاری با موتور: بررسی نشده</span></li>
					<li><strong>پمپ</strong><span><?php echo esc_html( $n( $in['pump_kw'] ) ); ?> kW · <?php echo esc_html( $n( $r['flow'], 2 ) ); ?> m³/h در <?php echo esc_html( $n( $in['head_m'] ) ); ?> m</span></li>
					<li><strong>مخزن آب</strong><span><?php echo esc_html( $n( $in['tank_m3'] ) ); ?> m³ · ذخیره یک روز</span></li>
					<li><strong>آبیاری</strong><span>طبق برنامه باغ، مستقل از ساعت تابش</span></li>
				</ol>
				<p class="small muted">بدون باتری الکتریکی؛ ذخیره به‌صورت آب انجام می‌شود. ظرفیت آرایه، رسیدن به حجم روزانه را تضمین نمی‌کند.</p>
			</figure>
		<?php endif; ?>
	</section>
	<?php endif; ?>

	<div class="entry-content case-body"><?php the_content(); ?></div>

	<?php if ( $calc_in ) : ?>
	<section class="card card-pad case-calc" aria-labelledby="calc-title">
		<h2 id="calc-title" class="h3">محاسبه‌گر سناریو</h2>
		<p class="small muted">ورودی‌ها با فرض‌های همین سناریو پر شده‌اند و می‌توانید آن‌ها را تغییر دهید. نتیجه، برآورد محاسباتی با همان رابطه‌های بالاست؛ نه پیش‌بینی تضمین‌شده و نه اندازه‌گیری.</p>
		<form data-case-calc="<?php echo esc_attr( $type ); ?>" data-fixed="<?php echo esc_attr( wp_json_encode( $in ) ); ?>" novalidate>
			<div class="form-grid">
				<?php foreach ( $calc_in as $f ) : ?>
					<div class="field"><label for="cc-<?php echo esc_attr( $f[0] ); ?>"><?php echo esc_html( $f[1] ); ?> <span class="muted">(<?php echo esc_html( $f[2] ); ?>)</span></label><input id="cc-<?php echo esc_attr( $f[0] ); ?>" name="<?php echo esc_attr( $f[0] ); ?>" type="number" inputmode="decimal" min="0" step="<?php echo esc_attr( $f[3] ); ?>" value="<?php echo esc_attr( $in[ $f[0] ] ); ?>" dir="ltr"></div>
				<?php endforeach; ?>
			</div>
			<dl class="case-calc-out" aria-live="polite">
				<?php foreach ( $calc_out as $o ) : ?>
					<div><dt><?php echo esc_html( $o[1] ); ?></dt><dd><output name="out-<?php echo esc_attr( $o[0] ); ?>" data-dec="<?php echo (int) $o[3]; ?>"><?php echo esc_html( $n( $r[ $o[0] ], $o[3] ) ); ?></output> <?php echo esc_html( $o[2] ); ?> <span class="est-tag">برآورد</span></dd></div>
				<?php endforeach; ?>
			</dl>
			<button type="reset" class="btn btn-ghost">بازگرداندن فرض‌های سناریو</button>
		</form>
	</section>
	<?php endif; ?>

	<div class="card card-pad card-soft case-cta">
		<div class="row-between">
			<p style="margin:0"><strong>نیاز مشابهی دارید؟</strong> فرم بررسی نیاز با ارجاع به همین سناریو باز می‌شود و کارشناس با داده‌های واقعی کسب‌وکار شما بررسی را انجام می‌دهد.</p>
			<a class="btn btn-primary" href="<?php echo esc_url( $cta ); ?>"><?php echo esc_html( SH_CASE_CTA ); ?></a>
		</div>
	</div>
</main>
