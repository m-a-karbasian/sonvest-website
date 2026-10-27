<?php
/**
 * Product detail: identity, image with provenance, supply, price status and quotation action above the
 * fold; then known specifications (unknowns listed once), purchase terms, documents and alternatives.
 * Sections without data are not rendered.
 *
 * @version 1.6.4
 */
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$product    = wc_get_product( get_the_ID() );
	$id         = $product->get_id();
	$schema_key = sh_product_schema_key( $id );
	$schema     = sh_product_schema( $id );
	$brand      = sh_product_brand( $id );
	$imported   = (bool) get_post_meta( $id, '_sh_source_system', true );
	$ref        = $imported ? '' : sh_product_ref( $id ); // Supplier SKUs stay internal.
	$src_specs  = $imported ? sh_product_source_specs( $id ) : array();
	$disputed   = $imported ? sh_product_disputed( $id ) : array();
	$doc_list   = $imported ? sh_product_document_list( $id ) : array();
	$collected  = $imported ? get_post_meta( $id, '_sh_source_collected', true ) : '';
	$model_code = sh_product_model( $id );
	$name_en    = (string) get_post_meta( $id, '_sh_name_en', true );
	$supply     = sh_product_supply( $id );
	$state      = sh_supply_states()[ $supply ];
	$min        = max( 1, (int) get_post_meta( $id, '_sh_min_order', true ) );
	$docs       = array_filter( sh_product_documents( $id ), fn( $d ) => '' !== $d['url'] );
	if ( ! empty( $doc_list ) ) {
		$docs = array(); // The full imported list below replaces the typed slots.
	}
	$rel        = sh_related_products( $product );
	$m          = function ( $k ) use ( $id ) {
		return get_post_meta( $id, $k, true );
	};
	$terms      = get_the_terms( $id, 'product_cat' );
	$term       = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
	$crumbs     = array( array( 'محصولات', sh_shop_url() ) );
	if ( $term && $term->parent ) {
		$parent   = get_term( $term->parent, 'product_cat' );
		$crumbs[] = array( $parent->name, get_term_link( $parent ) );
	}
	if ( $term ) {
		$crumbs[] = array( $term->name, get_term_link( $term ) );
	}
	$crumbs[] = array( $product->get_name(), null );

	// Specifications split into known values and still-unconfirmed fields.
	$known   = array();
	$unknown = array();
	if ( $schema ) {
		foreach ( $schema['specs'] as $k => $f ) {
			if ( '' !== sh_spec_text( $id, $k, $f ) ) {
				$known[ $f['group'] ?? 'construction' ][ $k ] = $f;
			} elseif ( ! empty( $f['card'] ) || in_array( $k, array( 'efficiency', 'voc', 'isc', 'length_mm', 'weight_kg', 'mppt', 'max_dc_v', 'usable_kwh', 'cycles', 'capacity_wh' ), true ) ) {
				$unknown[] = $f['label'];
			}
		}
	}
	$commercial = array_filter( array(
		'حداقل سفارش'       => $m( '_sh_min_order' ) ? sh_fa_digits( $min ) . ' عدد' : '',
		'تعداد در هر بسته'  => $m( '_sh_units_package' ) ? sh_fa_digits( $m( '_sh_units_package' ) ) : '',
		'تعداد در هر پالت'  => $m( '_sh_units_pallet' ) ? sh_fa_digits( $m( '_sh_units_pallet' ) ) : '',
		'محل بارگیری'       => $m( '_sh_dispatch' ),
		'زمان تأمین تقریبی' => $m( '_sh_lead_time' ),
		'شرایط ارسال'       => $m( '_sh_shipping_terms' ),
		'مالیات'            => $m( '_sh_tax' ),
	) );
	$has_warranty = false;
	foreach ( array_keys( sh_product_warranty_fields() ) as $wk ) {
		foreach ( array_keys( sh_warranty_parts() ) as $pk ) {
			$has_warranty = $has_warranty || '' !== (string) $m( '_sh_w_' . $wk . '_' . $pk );
		}
	}
	$images  = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
	$caption = sh_product_image_caption( $id );
	$has_alt = $rel['alternatives'] || $rel['related'] || $rel['same'];
	?>
	<main id="main" class="container section-sm" data-sh-product-view="<?php echo esc_attr( $id ); ?>" data-cat="<?php echo esc_attr( $schema_key ); ?>">
		<?php echo sh_breadcrumbs( $crumbs ); // phpcs:ignore ?>

		<div class="pd-top">
			<div class="pd-summary">
				<div class="pd-meta">
					<?php if ( $brand ) : ?><a href="<?php echo esc_url( get_term_link( $brand ) ); ?>"><?php echo sh_ltr( $brand->name ); // phpcs:ignore ?></a><?php endif; ?>
					<?php if ( $term ) : ?><span><?php echo esc_html( $term->name ); ?></span><?php endif; ?>
					<?php if ( $ref ) : ?><span class="ref-chip">کد کاتالوگ <?php echo sh_ltr( $ref ); // phpcs:ignore ?></span><?php endif; ?>
				</div>
				<h1><?php the_title(); ?></h1>
				<dl class="id-list">
					<?php if ( $imported ) : ?>
						<div><dt>مدل اعلام‌شده</dt><dd><?php echo sh_ltr( $name_en ); // phpcs:ignore ?><?php echo in_array( '@model', $disputed, true ) ? ' <span class="badge badge-warning">نیازمند تأیید</span>' : ''; ?></dd></div>
					<?php else : ?>
						<?php if ( $name_en ) : ?><div><dt>نام در آگهی مرجع</dt><dd><?php echo sh_ltr( $name_en ); // phpcs:ignore ?></dd></div><?php endif; ?>
						<div><dt>کد مدل سازنده</dt><dd><?php echo $model_code ? sh_ltr( $model_code ) : '<span class="unknown">نیازمند تأیید</span>'; // phpcs:ignore ?></dd></div>
					<?php endif; ?>
				</dl>

				<?php if ( $disputed ) :
					$what = array_map( fn( $d ) => '@model' === $d ? 'نام مدل' : ( '@category' === $d ? 'نوع اینورتر (آف‌گرید یا هیبرید)' : $d ), $disputed );
					?>
					<div class="alert alert-warning" role="note"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div><strong>اطلاعات این مدل در حال بازبینی است.</strong> در اطلاعات منبع برای این موارد مقادیر ناسازگار ثبت شده است: <?php echo esc_html( implode( '، ', $what ) ); ?>. این مقادیر را تأییدشده ندانید؛ پیش از صدور پیش‌فاکتور با دیتاشیت سازنده تطبیق داده می‌شوند.</div></div>
				<?php endif; ?>

				<?php if ( 'backup-packages' === $schema_key ) : ?>
					<div class="alert alert-warning"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div><strong>این بسته پنل خورشیدی ندارد.</strong> شامل اینورتر، باتری و تابلو برق است و برای تأمین بارهای ضروری در قطعی طراحی شده؛ نیروگاه خورشیدی کامل نیست. مدت پشتیبانی به توان هم‌زمان بارها و ظرفیت قابل استفاده باتری بستگی دارد. <a href="<?php echo esc_url( sh_page_url( 'estimator' ) ); ?>">برآورد برق پشتیبان</a></div></div>
				<?php elseif ( $term && 'inverters' === $schema_key && $term->description ) : ?>
					<p class="type-note"><?php echo sh_icon( 'info' ); // phpcs:ignore ?> <?php echo esc_html( $term->description ); ?></p>
				<?php endif; ?>

				<?php $card_specs = array_filter( sh_card_specs( $id ), fn( $s ) => '' !== $s['text'] ); ?>
				<?php if ( $card_specs ) : ?>
					<div class="key-specs">
						<?php foreach ( $card_specs as $s ) : ?><div class="key-spec"><span><?php echo esc_html( $s['label'] ); ?></span><strong><?php echo $s['html']; // phpcs:ignore ?></strong></div><?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="buy-box">
					<div class="supply">
						<div><?php echo sh_supply_badge( $supply ); // phpcs:ignore ?></div>
						<p><?php echo esc_html( $state['desc'] ); ?><?php echo $m( '_sh_supply_verified' ) && 'unavailable' !== $supply ? ' آخرین بررسی موجودی: ' . esc_html( sh_jdate( $m( '_sh_supply_verified' ) ) ) . '.' : ''; ?></p>
					</div>
					<?php echo sh_price_html( $id, 'full' ); // phpcs:ignore ?>

					<?php if ( 'unavailable' !== $supply ) : ?>
						<form class="buy-row" data-sh-add-form>
							<div>
								<label class="screen-reader-text" for="pd-qty">تعداد</label>
								<div class="qty">
									<button type="button" data-qty-step="-1" aria-label="کاهش تعداد">−</button>
									<input id="pd-qty" type="text" inputmode="numeric" name="qty" value="<?php echo esc_attr( sh_fa_digits( $min ) ); ?>" data-min="<?php echo esc_attr( $min ); ?>" aria-describedby="pd-min">
									<button type="button" data-qty-step="1" aria-label="افزایش تعداد">+</button>
								</div>
							</div>
							<button type="submit" class="btn btn-primary btn-lg" data-sh-add="<?php echo esc_attr( $id ); ?>" data-name="<?php echo esc_attr( $product->get_name() ); ?>" data-qty-from="#pd-qty"><?php echo sh_icon( 'clipboard' ); // phpcs:ignore ?>افزودن به استعلام</button>
						</form>
						<p class="help" id="pd-min">افزودن به استعلام خرید یا رزرو نیست؛ قیمت نهایی، موجودی، ارسال و نصب پس از بررسی اعلام می‌شود.</p>
					<?php else : ?>
						<div class="btn-row">
							<a class="btn btn-primary" href="#restock"><?php echo sh_icon( 'bell' ); // phpcs:ignore ?>موجود شد، خبرم کن</a>
							<?php if ( $has_alt ) : ?><a class="btn btn-secondary" href="#alternatives">مشاهده جایگزین‌ها</a><?php endif; ?>
						</div>
					<?php endif; ?>
					<label class="check"><input type="checkbox" data-sh-compare="<?php echo esc_attr( $id ); ?>" data-cat="<?php echo esc_attr( $schema_key ); ?>"> افزودن به مقایسه</label>
				</div>
			</div>

			<div class="pd-gallery" data-sh-gallery>
				<?php if ( $images ) : ?>
					<figure class="main"><?php echo wp_get_attachment_image( $images[0], 'woocommerce_single', false, array_filter( array( 'data-sh-gallery-main' => '1', 'data-sh-img' => '1', 'fetchpriority' => 'high', 'sizes' => '(max-width: 900px) 92vw, 560px', 'alt' => (string) get_post_meta( $id, '_sh_image_alt', true ) ) ) ); ?></figure>
					<?php if ( count( $images ) > 1 ) : ?>
						<div class="pd-thumbs">
							<?php foreach ( $images as $i => $img ) : ?>
								<button type="button" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>" data-full="<?php echo esc_url( wp_get_attachment_image_url( $img, 'woocommerce_single' ) ); ?>" aria-label="تصویر <?php echo esc_attr( sh_fa_digits( $i + 1 ) ); ?>"><?php echo wp_get_attachment_image( $img, 'thumbnail', false, array( 'alt' => '' ) ); ?></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( $caption ) : ?><p class="img-caption"><?php echo sh_icon( 'info' ); // phpcs:ignore ?> <?php echo esc_html( $caption ); ?></p><?php endif; ?>
				<?php else : ?>
					<figure class="main"><img src="<?php echo esc_url( sh_missing_image_url() ); ?>" width="480" height="480" alt="تصویر تأییدشده‌ای برای <?php echo esc_attr( $product->get_name() ); ?> در دسترس نیست"></figure>
					<p class="img-caption">تصویر تأییدشده و قابل انتشاری برای این مدل در دسترس نیست. تصویر برند یا مدل دیگری جایگزین نشده است.</p>
				<?php endif; ?>
			</div>
		</div>

		<nav class="pd-tabs" aria-label="بخش‌های صفحه محصول">
			<ul>
				<li><a href="#overview">معرفی</a></li>
				<li><a href="#specs">مشخصات فنی</a></li>
				<li><a href="#terms">شرایط و مستندات</a></li>
				<?php if ( $has_alt ) : ?><li><a href="#alternatives">جایگزین‌ها و مرتبط</a></li><?php endif; ?>
			</ul>
		</nav>

		<section class="pd-section" id="overview" aria-labelledby="h-overview">
			<h2 id="h-overview">معرفی</h2>
			<div class="entry-content"><?php the_content(); ?></div>
		</section>

		<section class="pd-section" id="specs" aria-labelledby="h-specs">
			<h2 id="h-specs">مشخصات فنی</h2>
			<?php if ( $imported ) : ?>
				<?php if ( $src_specs ) : ?>
					<div class="grid grid-2">
						<?php foreach ( $src_specs as $group => $rows ) : ?>
							<div class="table-scroll" role="region" aria-label="<?php echo esc_attr( $group ); ?>" tabindex="0">
								<table class="spec-table">
									<thead><tr><th colspan="2" scope="colgroup" class="spec-group"><?php echo esc_html( $group ); ?></th></tr></thead>
									<tbody>
										<?php foreach ( $rows as $row ) : $bad = in_array( $row['name'], $disputed, true ); ?>
											<tr<?php echo $bad ? ' class="is-disputed"' : ''; ?>><th scope="row"><?php echo esc_html( $row['name'] ); ?></th><td><?php echo sh_src_value_html( $row['value'] ); // phpcs:ignore ?><?php echo $bad ? ' <span class="badge badge-warning">ناسازگار در منبع؛ تأیید نشده</span>' : ''; ?></td></tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="muted">جدول مشخصات فنی برای این مدل در منبع منتشر نشده است.<?php echo $doc_list ? ' مستندات سازنده را در بخش بعد ببینید.' : ''; ?></p>
				<?php endif; ?>
				<?php $missing = (array) get_post_meta( $id, '_sh_spec_missing', true ); if ( array_filter( $missing ) ) : ?>
					<p class="spec-meta"><strong>در منبع ذکر نشده:</strong> <?php echo esc_html( implode( '، ', array_unique( array_filter( $missing ) ) ) ); ?>. این موارد را از دیتاشیت سازنده تکمیل یا در استعلام اعلام می‌کنیم.</p>
				<?php endif; ?>
				<p class="spec-meta">مقادیر و واحدها همان‌گونه آمده‌اند که در منبع ثبت شده‌اند (در برخی مقادیر «/» جداکننده اعشار یا فهرست است). <?php echo esc_html( $m( '_sh_spec_source' ) ); ?></p>
			<?php elseif ( $known ) : ?>
				<div class="grid grid-2">
					<?php foreach ( sh_spec_groups() as $gk => $gl ) : if ( empty( $known[ $gk ] ) ) { continue; } ?>
						<div class="table-scroll" role="region" aria-label="<?php echo esc_attr( $gl ); ?>" tabindex="0">
							<table class="spec-table">
								<thead><tr><th colspan="2" scope="colgroup" style="width:auto;background:#fff;color:var(--sh-text)"><?php echo esc_html( $gl ); ?></th></tr></thead>
								<tbody>
									<?php foreach ( $known[ $gk ] as $k => $f ) : ?>
										<tr><th scope="row"><?php echo esc_html( $f['label'] ); ?></th><td><?php echo sh_spec_html( $id, $k, $f ); // phpcs:ignore ?></td></tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="muted">مشخصات فنی ساخت‌یافته‌ای برای این مدل در منبع مرجع ثبت نشده است.</p>
			<?php endif; ?>
			<?php if ( $unknown && ! $imported ) : ?>
				<p class="spec-meta"><strong>هنوز تأیید نشده:</strong> <?php echo esc_html( implode( '، ', $unknown ) ); ?>. این موارد را در استعلام می‌پرسیم یا از دیتاشیت رسمی سازنده تکمیل می‌کنیم.</p>
			<?php endif; ?>
			<?php if ( ! $imported ) : ?>
				<p class="spec-meta">منبع مشخصات: <?php echo esc_html( $m( '_sh_spec_source' ) ? $m( '_sh_spec_source' ) : 'ثبت نشده' ); ?><?php echo $m( '_sh_spec_reviewed' ) ? ' · بازبینی: ' . esc_html( sh_jdate_ymd( $m( '_sh_spec_reviewed' ) ) ) : ''; ?></p>
			<?php endif; ?>
		</section>

		<section class="pd-section" id="terms" aria-labelledby="h-terms">
			<h2 id="h-terms">شرایط خرید و مستندات</h2>
			<?php if ( $commercial ) : ?>
				<div class="table-scroll" role="region" aria-label="شرایط تجاری" tabindex="0" style="margin-bottom:16px">
					<table class="spec-table"><tbody>
						<?php foreach ( $commercial as $k => $v ) : ?><tr><th scope="row"><?php echo esc_html( $k ); ?></th><td><?php echo esc_html( $v ); ?></td></tr><?php endforeach; ?>
					</tbody></table>
				</div>
			<?php endif; ?>
			<ul class="terms-list">
				<?php if ( ! $commercial ) : ?><li>حداقل سفارش، زمان تأمین و محل تحویل در پیش‌فاکتور اعلام می‌شود.</li><?php endif; ?>
				<li>هزینه ارسال و نصب مشخص نشده است و پس از بررسی محل و حجم سفارش اعلام می‌شود.</li>
				<?php if ( ! $has_warranty ) : ?><li>اطلاعات گارانتی این مدل تأیید نشده است؛ ارائه‌دهنده، مدت و شرایط گارانتی در پیش‌فاکتور مشخص می‌شود.</li><?php endif; ?>
				<?php if ( ! $docs && ! $doc_list ) : ?><li>دیتاشیت و راهنمای رسمی سازنده هنوز بارگذاری نشده است؛ پس از دریافت نسخه معتبر در <a href="<?php echo esc_url( sh_page_url( 'downloads' ) ); ?>">مرکز دانلود</a> قرار می‌گیرد.</li><?php endif; ?>
			</ul>
			<?php if ( $has_warranty ) : ?>
				<div class="warranty-grid" style="margin-top:16px">
					<?php foreach ( sh_product_warranty_fields() as $wk => $wl ) : ?>
						<div class="card card-pad">
							<h3 class="h4"><?php echo esc_html( $wl ); ?></h3>
							<dl>
								<?php foreach ( sh_warranty_parts() as $pk => $pl ) : if ( '' === (string) $m( '_sh_w_' . $wk . '_' . $pk ) ) { continue; } ?>
									<div><dt><?php echo esc_html( $pl ); ?></dt><dd><?php echo nl2br( esc_html( $m( '_sh_w_' . $wk . '_' . $pk ) ) ); ?></dd></div>
								<?php endforeach; ?>
							</dl>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $docs ) : ?>
				<ul class="doc-list" style="margin-top:16px">
					<?php foreach ( $docs as $type => $d ) : ?>
						<li><span class="doc-name"><?php echo sh_icon( 'file' ); // phpcs:ignore ?><?php echo esc_html( $d['label'] ); ?></span>
							<a class="btn btn-secondary btn-sm" href="<?php echo esc_url( $d['url'] ); ?>" download data-sh-event="datasheet_download" data-doc="<?php echo esc_attr( $type ); ?>" data-product="<?php echo esc_attr( $id ); ?>"><?php echo sh_icon( 'download' ); // phpcs:ignore ?>دانلود</a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $doc_list ) : ?>
				<h3 class="h4" style="margin-top:20px">مستندات فنی سازنده</h3>
				<ul class="doc-list">
					<?php foreach ( $doc_list as $d ) : ?>
						<li><span class="doc-name"><?php echo sh_icon( 'file' ); // phpcs:ignore ?><?php echo esc_html( $d['label'] ); ?> <span class="muted small"><?php echo sh_ltr( $d['type'] . ' · ' . $d['size'] ); // phpcs:ignore ?></span></span>
							<a class="btn btn-secondary btn-sm" href="<?php echo esc_url( $d['url'] ); ?>" download="<?php echo esc_attr( $d['download'] ); ?>" data-sh-event="datasheet_download" data-doc="<?php echo esc_attr( $d['kind'] ); ?>" data-product="<?php echo esc_attr( $id ); ?>"><?php echo sh_icon( 'download' ); // phpcs:ignore ?>دانلود<span class="screen-reader-text"> <?php echo esc_html( $d['label'] . ' ' . $product->get_name() ); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
				<p class="help">مستندات همان فایل‌هایی است که همراه اطلاعات محصول منتشر شده‌اند و ممکن است مربوط به کل خانواده مدل باشند؛ نسخه مرتبط با کالای تحویلی در پیش‌فاکتور تأیید می‌شود.</p>
			<?php endif; ?>
			<?php if ( $collected ) : ?>
				<p class="spec-meta">اطلاعات این صفحه در <?php echo esc_html( sh_jdate_ymd( $collected ) ); ?> گردآوری شده است؛ قیمت و موجودی به‌صورت زنده به‌روز نمی‌شود.</p>
			<?php endif; ?>
		</section>

		<?php if ( 'unavailable' === $supply ) : ?>
			<section class="pd-section" id="restock" aria-labelledby="h-restock">
				<div class="card card-pad" style="max-width:720px">
					<h2 id="h-restock" class="h3">موجود شد، خبرم کن</h2>
					<p class="muted">محصول: <strong><?php echo esc_html( $product->get_name() ); ?></strong></p>
					<p class="small">این ثبت به معنی رزرو، سفارش یا تضمین قیمت نیست. فقط پس از تأیید موجودی قابل فروش، یک بار اطلاع‌رسانی می‌شود و اطلاعات تماس شما برای تبلیغات استفاده نمی‌شود.</p>
					<form data-sh-restock novalidate>
						<?php sh_form_error_summary(); ?>
						<input type="hidden" name="product_id" value="<?php echo esc_attr( $id ); ?>">
						<fieldset>
							<legend class="label">روش اطلاع‌رسانی</legend>
							<div class="btn-row">
								<label class="check"><input type="radio" name="channel" value="email" checked> ایمیل</label>
								<label class="check"><input type="radio" name="channel" value="sms"> پیامک</label>
							</div>
						</fieldset>
						<div class="form-grid">
							<div class="field">
								<label for="rs-dest" data-dest-label>نشانی ایمیل</label>
								<input id="rs-dest" name="dest" type="email" dir="ltr" required>
								<span class="field-error" data-error-for="dest"></span>
							</div>
							<div class="field">
								<label for="rs-qty">تعداد مورد نیاز <span class="optional">(اختیاری)</span></label>
								<input id="rs-qty" name="qty" type="text" inputmode="numeric">
							</div>
						</div>
						<label class="check" style="margin-top:12px"><input type="checkbox" name="alternatives" value="1"> درباره جایگزین‌های مشابه هم به من اطلاع داده شود</label>
						<div class="field" style="margin-top:8px">
							<label class="check"><input type="checkbox" name="consent" value="1" required> فقط برای همین اطلاع‌رسانی با من تماس گرفته شود.</label>
							<span class="field-error" data-error-for="consent"></span>
						</div>
						<button type="submit" class="btn btn-primary"><?php echo sh_icon( 'bell' ); // phpcs:ignore ?>موجود شد، خبرم کن</button>
						<div data-sh-result role="status" aria-live="polite"></div>
					</form>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $has_alt ) : ?>
			<section class="pd-section" id="alternatives" aria-labelledby="h-alt">
				<h2 id="h-alt">جایگزین‌ها و موارد مرتبط</h2>
				<p class="help">این پیوندها بر اساس خانواده و دسته محصول‌اند و به معنی تأیید سازگاری فنی نیستند؛ سازگاری با طراحی سیستم شما باید توسط کارشناس بررسی شود.</p>
				<?php if ( $rel['alternatives'] ) : ?>
					<h3 class="h4">مدل‌های دیگر همین خانواده</h3>
					<div class="product-grid"><?php foreach ( $rel['alternatives'] as $p ) { sh_product_card( $p ); } ?></div>
				<?php elseif ( $rel['same'] ) : ?>
					<h3 class="h4">سایر مدل‌های همین دسته</h3>
					<div class="product-grid"><?php foreach ( $rel['same'] as $p ) { sh_product_card( $p ); } ?></div>
				<?php endif; ?>
				<?php if ( $rel['related'] ) : ?>
					<h3 class="h4" style="margin-top:24px">اقلام مرتبط</h3>
					<div class="product-grid"><?php foreach ( $rel['related'] as $p ) { sh_product_card( $p ); } ?></div>
				<?php endif; ?>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
