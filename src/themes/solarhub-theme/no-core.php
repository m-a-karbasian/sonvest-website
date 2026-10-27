<?php
/**
 * Shown when WooCommerce or SolarHub Core is inactive.
 */
defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html dir="rtl" lang="fa-IR">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php bloginfo( 'name' ); ?></title>
	<?php wp_head(); ?>
</head>
<body>
	<main class="container section" id="main">
		<h1><?php bloginfo( 'name' ); ?></h1>
		<p>سایت در حال راه‌اندازی است. لطفاً کمی بعد مراجعه کنید.</p>
		<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
			<p><strong>برای مدیر سایت:</strong> افزونه‌های WooCommerce و SolarHub Core را فعال کنید.</p>
		<?php endif; ?>
	</main>
	<?php wp_footer(); ?>
</body>
</html>
