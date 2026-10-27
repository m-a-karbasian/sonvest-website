<?php
/** Optional standalone simulator entry; no automatic redirect or localhost assumption. */
defined('ABSPATH') || exit;
$sim = sh_simulator_url();
get_header();
?>
<main id="main" class="container container-narrow section">
  <div class="card card-pad" style="text-align:center">
    <h1 class="h3">پیش‌نمایش محتوای شبکه‌های اجتماعی</h1>
    <?php if ($sim): ?>
      <p><a class="btn btn-primary" href="<?php echo esc_url($sim); ?>">باز کردن شبیه‌ساز</a></p>
    <?php else: ?>
      <p role="status">شبیه‌ساز در این نصب پیکربندی نشده است.</p>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>
