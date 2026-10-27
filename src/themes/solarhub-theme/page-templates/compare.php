<?php
/**
 * Template Name: مقایسه محصولات
 *
 * Compare 2–4 products of one category. Shareable via ?ids=. Public prices only.
 */
defined( 'ABSPATH' ) || exit;
get_header();

$ids      = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ?? '' ) ) ) ) ) ) ), 0, 4 );
$products = array();
$schema_key = '';
$dropped  = 0;
foreach ( $ids as $pid ) {
	$p = wc_get_product( $pid );
	if ( ! $p || 'publish' !== $p->get_status() ) {
		continue;
	}
	$k = sh_product_schema_key( $pid );
	if ( ! $schema_key ) {
		$schema_key = $k;
	}
	if ( $k !== $schema_key ) {
		$dropped++;
		continue; // Never compare unrelated categories in one table.
	}
	$products[] = $p;
}
$schema = $schema_key ? sh_category_schemas()[ $schema_key ] : null;
$remove_url = function ( $pid ) use ( $products ) {
	$left = array_diff( array_map( fn( $p ) => $p->get_id(), $products ), array( $pid ) );
	return sh_page_url( 'compare', $left ? array( 'ids' => implode( ',', $left ) ) : array() );
};

/** Row helper: values (html), plain texts for diff detection. */
$rows = array();
if ( $products && $schema ) {
	$rows[] = array( 'group' => 'وضعیت و قیمت' );
	$rows[] = array( 'label' => 'برند', 'cells' => array_map( function ( $p ) { $b = sh_product_brand( $p->get_id() ); return $b ? array( sh_ltr( $b->name ), $b->name ) : array( '<span class="unknown">نامشخص</span>', '' ); }, $products ) );
	$rows[] = array( 'label' => 'نام در آگهی مرجع', 'cells' => array_map( function ( $p ) { $v = (string) get_post_meta( $p->get_id(), '_sh_name_en', true ); return array( $v ? sh_ltr( $v ) : '<span class="unknown">نامشخص</span>', $v ); }, $products ) );
	$rows[] = array( 'label' => 'وضعیت تأمین', 'cells' => array_map( function ( $p ) { $s = sh_product_supply( $p->get_id() ); return array( sh_supply_badge( $s ), $s ); }, $products ) );
	$rows[] = array( 'label' => 'قیمت عمومی', 'cells' => array_map( function ( $p ) { $h = sh_price_html( $p->get_id(), 'card' ); return array( $h, wp_strip_all_tags( $h ) ); }, $products ) );
	$add_group = function ( $title, $group_rows ) use ( &$rows ) {
		// Drop rows that are unknown for every product, and groups left empty.
		$group_rows = array_filter( $group_rows, fn( $r ) => '' !== implode( '', array_map( fn( $c ) => (string) $c[1], $r['cells'] ) ) );
		if ( $group_rows ) {
			$rows[] = array( 'group' => $title );
			$rows   = array_merge( $rows, array_values( $group_rows ) );
		}
	};
	$groups = array();
	foreach ( $schema['specs'] as $k => $f ) {
		$groups[ $f['group'] ?? 'construction' ][ $k ] = $f;
	}
	foreach ( sh_spec_groups() as $gk => $gl ) {
		$group_rows = array();
		foreach ( $groups[ $gk ] ?? array() as $k => $f ) {
			$group_rows[] = array( 'label' => $f['label'], 'cells' => array_map( function ( $p ) use ( $k, $f ) { return array( sh_spec_html( $p->get_id(), $k, $f ), sh_spec_text( $p->get_id(), $k, $f ) ); }, $products ) );
		}
		$add_group( $gl, $group_rows );
	}
	$meta_cell = function ( $key ) {
		return function ( $p ) use ( $key ) {
			$v = get_post_meta( $p->get_id(), $key, true );
			return array( $v ? esc_html( $v ) : '<span class="unknown">نامشخص</span>', $v );
		};
	};
	$add_group( 'گارانتی و تجارت', array(
		array( 'label' => 'گارانتی محصول', 'cells' => array_map( $meta_cell( '_sh_w_product_duration' ), $products ) ),
		array( 'label' => 'گارانتی عملکرد', 'cells' => array_map( $meta_cell( '_sh_w_performance_duration' ), $products ) ),
		array( 'label' => 'حداقل سفارش', 'cells' => array_map( $meta_cell( '_sh_min_order' ), $products ) ),
		array( 'label' => 'زمان تأمین تقریبی', 'cells' => array_map( $meta_cell( '_sh_lead_time' ), $products ) ),
	) );
}
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( 'محصولات', sh_shop_url() ), array( 'مقایسه', null ) ) ); // phpcs:ignore ?>
	<div class="row-between">
		<h1 style="margin:0">مقایسه <?php echo $schema ? esc_html( $schema['label'] ) : 'محصولات'; ?></h1>
		<?php if ( count( $products ) > 1 ) : ?>
			<div class="btn-row no-print">
				<label class="check"><input type="checkbox" data-sh-diff-toggle> فقط تفاوت‌ها</label>
				<button type="button" class="btn btn-secondary btn-sm" data-sh-share><?php echo sh_icon( 'share' ); // phpcs:ignore ?>اشتراک پیوند</button>
				<button type="button" class="btn btn-secondary btn-sm" data-sh-print><?php echo sh_icon( 'print' ); // phpcs:ignore ?>چاپ</button>
			</div>
		<?php endif; ?>
	</div>
	<p class="muted">مقایسه بر اساس مشخصات اعلام‌شده هر مدل است. «نامشخص» یعنی مقدار ثبت نشده، نه ضعف محصول. این صفحه محصولی را «بهترین» معرفی نمی‌کند؛ انتخاب به نیاز پروژه شما بستگی دارد.</p>

	<?php if ( $dropped ) : ?>
		<div class="alert alert-warning"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div><?php echo esc_html( sh_fa_digits( $dropped ) ); ?> محصول از دسته دیگری بود و از جدول کنار گذاشته شد؛ فقط محصولات یک دسته قابل مقایسه‌اند.</div></div>
	<?php endif; ?>

	<?php if ( count( $products ) < 2 ) : ?>
		<div class="card empty-state">
			<?php echo sh_icon( 'compare' ); // phpcs:ignore ?>
			<h2 class="h3">حداقل دو محصول از یک دسته انتخاب کنید</h2>
			<p class="muted">در کاتالوگ، گزینه «افزودن به مقایسه» را روی کارت محصولات بزنید.</p>
			<a class="btn btn-primary" href="<?php echo esc_url( sh_shop_url() ); ?>">رفتن به کاتالوگ</a>
		</div>
	<?php else : ?>
		<div class="table-scroll" role="region" aria-label="جدول مقایسه؛ برای دیدن همه ستون‌ها افقی پیمایش کنید" tabindex="0" data-sh-compare-page data-ids="<?php echo esc_attr( implode( ',', array_map( fn( $p ) => $p->get_id(), $products ) ) ); ?>" data-cat="<?php echo esc_attr( $schema_key ); ?>">
			<table class="compare-table">
				<thead>
					<tr>
						<th scope="col"><span class="screen-reader-text">مشخصه</span></th>
						<?php foreach ( $products as $p ) :
							list( $img ) = sh_product_image_html( $p, 'thumbnail' );
							?>
							<th scope="col" class="ch-product">
								<?php echo $img; // phpcs:ignore ?>
								<a class="name" href="<?php echo esc_url( get_permalink( $p->get_id() ) ); ?>"><?php echo esc_html( $p->get_name() ); ?></a>
								<span class="ref-chip"><?php echo sh_ltr( sh_product_ref( $p->get_id() ) ); // phpcs:ignore ?></span>

								<div class="btn-row no-print" style="margin-top:8px">
									<?php if ( 'unavailable' !== sh_product_supply( $p->get_id() ) ) : ?>
										<button type="button" class="btn btn-primary btn-sm" data-sh-add="<?php echo esc_attr( $p->get_id() ); ?>" data-qty="<?php echo esc_attr( max( 1, (int) get_post_meta( $p->get_id(), '_sh_min_order', true ) ) ); ?>" data-name="<?php echo esc_attr( $p->get_name() ); ?>">افزودن به استعلام</button>
									<?php endif; ?>
									<a class="btn btn-ghost btn-sm" href="<?php echo esc_url( $remove_url( $p->get_id() ) ); ?>">حذف</a>
								</div>
							</th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<?php if ( isset( $row['group'] ) ) : ?>
							<tr class="group-row"><th scope="rowgroup" colspan="<?php echo esc_attr( count( $products ) + 1 ); ?>"><?php echo esc_html( $row['group'] ); ?></th></tr>
						<?php else :
							$texts = array_map( fn( $c ) => (string) $c[1], $row['cells'] );
							if ( '' === implode( '', $texts ) ) {
								continue; // Unknown for every product: nothing to compare.
							}
							$same  = 1 === count( array_unique( $texts ) );
							?>
							<tr class="<?php echo $same ? 'is-same' : 'is-diff'; ?>">
								<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
								<?php foreach ( $row['cells'] as $c ) : ?><td><?php echo $c[0]; // phpcs:ignore ?></td><?php endforeach; ?>
							</tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="help">در موبایل، ستون نام مشخصه ثابت می‌ماند و جدول افقی پیمایش می‌شود.</p>
	<?php endif; ?>
</main>
<?php
get_footer();
