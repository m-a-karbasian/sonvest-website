<?php
/**
 * Plugin Name: SolarHub Core
 * Description: داده‌ها و گردش‌کارهای وب‌سایت فروش سازمانی تجهیزات خورشیدی: سبد استعلام، نیازسنجی، مدیریت درخواست، پیش‌فاکتور، تیکت، سازمان‌ها و داده نمایشی. همراه با پوسته SolarHub استفاده شود.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * Text Domain: solarhub
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'SH_CORE_VERSION', '1.0.0' );
define( 'SH_CORE_FILE', __FILE__ );
define( 'SH_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SH_CORE_URL', plugin_dir_url( __FILE__ ) );

foreach ( array(
	'helpers',
	'settings',
	'specs',
	'install',
	'private-files',
	'catalog',
	'catalog-data',
	'catalog-supplier',
	'catalog-supplier-admin',
	'catalog-image-supplement',
	'product-admin',
	'requests',
	'proposals',
	'tickets',
	'restock',
	'content',
	'scenarios',
	'articles',
	'orgs',
	'rest',
	'account',
	'reports',
	'demo',
) as $sh_module ) {
	require_once SH_CORE_DIR . 'inc/' . $sh_module . '.php';
}

register_activation_hook( __FILE__, 'sh_activate' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

add_action( 'admin_notices', function () {
	if ( ! class_exists( 'WooCommerce' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>افزونه SolarHub Core برای کاتالوگ محصولات به ووکامرس نیاز دارد. لطفاً ووکامرس را نصب و فعال کنید.</p></div>';
	}
} );
