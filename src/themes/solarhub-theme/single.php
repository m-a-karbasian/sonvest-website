<?php
/**
 * Article: breadcrumbs, title, author, Jalali publication/modification dates, reading time, featured
 * image, table of contents (longer articles), sources and review, catalog links, a restrained
 * consultation CTA, copy-link sharing and related articles.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$id       = get_the_ID();
	$dates    = sh_article_dates( $id );
	$minutes  = sh_article_reading_minutes( $id );
	$rev      = get_post_meta( $id, '_sh_reviewed', true );
	$reviewer = get_post_meta( $id, '_sh_reviewer', true );
	$sources  = sh_article_sources( $id );
	$products = sh_resolve_products( get_post_meta( $id, '_sh_related_products', true ) );
	$cat_link = sh_article_related_cats( $id );
	$cat      = sh_article_primary_category( $id );
	$tags     = get_the_tags();
	$related  = sh_article_related( $id, 3 );
	list( $content, $headings ) = sh_article_prepare_content( apply_filters( 'the_content', get_the_content() ) );
	$toc      = sh_article_wants_toc( $headings, $minutes );
	$link     = $dates['is_published'] ? get_permalink() : '';
	?>
	<main id="main" class="container section-sm article-page">
		<?php echo sh_breadcrumbs( sh_article_breadcrumb_items() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ( ! $dates['is_published'] ) : ?>
			<div class="alert alert-warning article-draft-note" role="note"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?> پیش‌نمایش پیش‌نویس — این مقاله هنوز منتشر نشده و فقط برای ویرایشگران قابل مشاهده است.</div>
		<?php endif; ?>
		<article class="article">
			<header class="article-head">
				<?php if ( $cat ) : ?><a class="ac-cat" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p class="lead article-summary"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<ul class="article-meta">
					<li><?php echo sh_icon( 'user' ); // phpcs:ignore ?><span class="screen-reader-text">نویسنده: </span><?php the_author(); ?></li>
					<li><?php echo sh_icon( 'clock' ); // phpcs:ignore ?><?php echo $dates['is_published'] ? 'انتشار' : 'تاریخ پیش‌نویس'; ?>: <time datetime="<?php echo esc_attr( wp_date( DATE_W3C, $dates['published'] ) ); ?>"><?php echo esc_html( sh_jdate( $dates['published'] ) ); ?></time></li>
					<?php if ( $dates['show_mod'] ) : ?>
						<li><?php echo sh_icon( 'refresh' ); // phpcs:ignore ?>به‌روزرسانی: <time datetime="<?php echo esc_attr( wp_date( DATE_W3C, $dates['modified'] ) ); ?>"><?php echo esc_html( sh_jdate( $dates['modified'] ) ); ?></time></li>
					<?php endif; ?>
					<li><?php echo sh_icon( 'book' ); // phpcs:ignore ?><?php echo esc_html( sh_fa_digits( $minutes ) ); ?> دقیقه مطالعه</li>
					<?php if ( $rev ) : ?><li><?php echo sh_icon( 'check' ); // phpcs:ignore ?>بازبینی فنی: <?php echo esc_html( sh_jdate_ymd( $rev ) ); ?><?php echo $reviewer ? ' · ' . esc_html( $reviewer ) : ''; ?></li><?php endif; ?>
					<?php if ( sh_is_demo_record( $id ) ) : ?><li><span class="demo-tag">محتوای نمونه</span></li><?php endif; ?>
				</ul>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="article-hero">
					<?php echo sh_article_image_html( $id, 'large', 'high', '(max-width: 900px) 100vw, 900px' ); // phpcs:ignore ?>
					<?php $caption = get_the_post_thumbnail_caption(); ?>
					<?php if ( $caption ) : ?><figcaption><?php echo esc_html( $caption ); ?></figcaption><?php endif; ?>
				</figure>
			<?php endif; ?>

			<div class="article-layout<?php echo $toc ? ' has-toc' : ''; ?>">
				<?php if ( $toc ) : ?>
					<aside class="article-aside">
						<nav class="article-toc card" aria-labelledby="toc-title">
							<h2 id="toc-title" class="h4">فهرست مطالب</h2>
							<ol>
								<?php foreach ( $headings as $h ) : ?>
									<li class="toc-l<?php echo (int) $h['level']; ?>"><a href="#<?php echo esc_attr( $h['id'] ); ?>"><?php echo esc_html( $h['text'] ); ?></a></li>
								<?php endforeach; ?>
							</ol>
						</nav>
					</aside>
				<?php endif; ?>
				<div class="article-main">
					<div class="entry-content"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>

					<?php if ( $sources ) : ?>
						<section class="article-sources" aria-labelledby="sources-title">
							<h2 id="sources-title" class="h4">منابع</h2>
							<ol>
								<?php foreach ( $sources as $s ) : ?>
									<li><?php if ( $s['url'] ) : ?><a href="<?php echo esc_url( str_replace( ' ', '%20', $s['url'] ) ); ?>" rel="noopener" target="_blank"><bdi><?php echo esc_html( $s['title'] ); ?></bdi><span class="screen-reader-text"> (در زبانه جدید)</span></a><?php else : ?><bdi><?php echo esc_html( $s['title'] ); ?></bdi><?php endif; ?></li>
								<?php endforeach; ?>
							</ol>
						</section>
					<?php endif; ?>

					<?php if ( $cat_link ) : ?>
						<section class="article-catalog" aria-labelledby="catalog-title">
							<h2 id="catalog-title" class="h4">در کاتالوگ ببینید</h2>
							<ul class="chips">
								<?php foreach ( $cat_link as $c ) : ?><li><a class="chip" href="<?php echo esc_url( $c['url'] ); ?>"><?php echo esc_html( $c['term']->name ); ?></a></li><?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>

					<div class="article-foot">
						<?php if ( $tags ) : ?>
							<ul class="chips article-tags" aria-label="برچسب‌ها">
								<?php foreach ( $tags as $t ) : ?><li><a class="chip" href="<?php echo esc_url( get_tag_link( $t ) ); ?>">#<?php echo esc_html( $t->name ); ?></a></li><?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<button type="button" class="btn btn-secondary btn-sm" data-sh-copy-link="<?php echo esc_attr( $link ? $link : get_permalink() ); ?>"><?php echo sh_icon( 'share' ); // phpcs:ignore ?>کپی پیوند مقاله</button>
					</div>

					<aside class="article-cta card card-pad card-soft" aria-labelledby="cta-title">
						<h2 id="cta-title" class="h4">برای انتخاب تجهیزات پروژه‌تان مشورت می‌خواهید؟</h2>
						<p>نیاز کسب‌وکارتان را ثبت کنید تا کارشناس بررسی کند، یا اگر فهرست اقلام را می‌دانید، درخواست پیش‌فاکتور بفرستید. ثبت درخواست تعهد خرید ایجاد نمی‌کند.</p>
						<div class="btn-row">
							<a class="btn btn-primary" href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">بررسی نیاز کسب‌وکار</a>
							<a class="btn btn-secondary" href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>">درخواست پیش‌فاکتور</a>
						</div>
					</aside>
				</div>
			</div>
		</article>

		<?php if ( $products ) : ?>
			<section class="section-sm" aria-labelledby="rel-products">
				<h2 id="rel-products" class="h3">محصولات مرتبط</h2>
				<div class="product-grid"><?php foreach ( $products as $p ) { sh_product_card( $p ); } ?></div>
			</section>
		<?php endif; ?>

		<?php if ( $related ) : ?>
			<section class="section-sm related-articles" aria-labelledby="rel-articles">
				<div class="row-between"><h2 id="rel-articles" class="h3">مقالات مرتبط</h2><a href="<?php echo esc_url( sh_articles_url() ); ?>">همه مقالات</a></div>
				<div class="articles-grid"><?php foreach ( $related as $rid ) { sh_article_card( $rid, 'h3' ); } ?></div>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
