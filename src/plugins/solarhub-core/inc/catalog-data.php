<?php
/**
 * Reference catalog: 29 researched listings from data/catalog/products.json, with Persian content.
 *
 * Rules applied on import (see WEBSITE_UPDATE_PROMPT.md):
 * - Availability is unverified for every record -> supply state "confirm".
 * - TOMAN prices are third-party reference prices excluding VAT (type "reference").
 * - Amounts with unverified currency are kept only in internal meta and never shown as money.
 * - Null prices stay null (quote required). No estimates are invented.
 * - Images are attached only when publishable; INV-006 (brand mismatch) and missing images use a
 *   neutral placeholder.
 */

defined( 'ABSPATH' ) || exit;

function sh_catalog_dir() {
	return SH_CORE_DIR . 'data/catalog/';
}

/** Category tree. Inverter types are subcategories so on-grid/off-grid/hybrid stay distinct. */
function sh_catalog_categories() {
	return array(
		'solar-panels'      => array( 'name' => 'پنل خورشیدی', 'parent' => '', 'desc' => 'ماژول‌های فتوولتائیک از برندهای مختلف؛ توان و نوع ساختار طبق آگهی مرجع. مشخصات کامل هر مدل باید با دیتاشیت سازنده تأیید شود.' ),
		'inverters'         => array( 'name' => 'اینورتر', 'parent' => '', 'desc' => 'اینورترهای متصل به شبکه، مستقل از شبکه و هیبرید. نوع اینورتر تعیین می‌کند سیستم در قطعی برق کار می‌کند یا نه.' ),
		'ongrid-inverters'  => array( 'name' => 'اینورتر متصل به شبکه', 'parent' => 'inverters', 'desc' => 'برای تزریق تولید پنل به مصرف داخلی یا شبکه. بدون باتری؛ در قطعی شبکه برای ایمنی خاموش می‌شود.', 'inv_type' => 'ongrid' ),
		'offgrid-inverters' => array( 'name' => 'اینورتر مستقل از شبکه (آف‌گرید)', 'parent' => 'inverters', 'desc' => 'برای سیستم‌های باتری‌دار بدون اتکا به شبکه؛ اندازه باتری و بار باید جداگانه بررسی شود.', 'inv_type' => 'offgrid' ),
		'hybrid-inverters'  => array( 'name' => 'اینورتر هیبرید', 'parent' => 'inverters', 'desc' => 'ترکیب پنل، باتری و شبکه؛ مناسب تأمین بارهای ضروری در قطعی، به شرط باتری و طراحی مناسب.', 'inv_type' => 'hybrid' ),
		'batteries'         => array( 'name' => 'باتری', 'parent' => '', 'desc' => 'باتری‌های لیتیوم آهن فسفات. ظرفیت اعلام‌شده اسمی است؛ ظرفیت قابل استفاده به عمق دشارژ و تنظیمات سیستم بستگی دارد.' ),
		'backup-packages'   => array( 'name' => 'بسته‌های برق اضطراری', 'parent' => '', 'desc' => 'بسته‌های شامل اینورتر، باتری و تابلو برق برای تأمین بارهای ضروری در قطعی. پنل خورشیدی در این بسته‌ها نیست و نیروگاه خورشیدی کامل محسوب نمی‌شوند.' ),
		'portable-power'    => array( 'name' => 'منبع برق قابل حمل', 'parent' => '', 'desc' => 'منبع برق باتری‌دار قابل جابه‌جایی برای مصارف موقت یا پشتیبان.' ),
		'accessories'       => array( 'name' => 'کابل و متعلقات', 'parent' => '', 'desc' => 'کابل خورشیدی و ابزار نصب.' ),
		'solar-lighting'    => array( 'name' => 'روشنایی خورشیدی', 'parent' => '', 'desc' => 'چراغ‌های مستقل خورشیدی برای فضای باز.' ),
	);
}

function sh_catalog_brands() {
	return array(
		'jinko'     => array( 'Jinko Solar', 'جینکو سولار جینکو' ),
		'longi'     => array( 'LONGi', 'لانگی' ),
		'ja-solar'  => array( 'JA Solar', 'جی‌ای سولار جی ای سولار' ),
		'mana'      => array( 'Mana Energy', 'مانا انرژی' ),
		'trina'     => array( 'Trina Solar', 'ترینا سولار ترینا' ),
		'enervia'   => array( 'Enervia', 'انرویا' ),
		'voltronic' => array( 'Voltronic Power', 'ولترونیک' ),
		'kaco'      => array( 'KACO', 'کاکو' ),
		'kstar'     => array( 'KSTAR', 'کی‌استار کی استار' ),
		'huawei'    => array( 'Huawei', 'هواوی' ),
		'growatt'   => array( 'Growatt', 'گرووات' ),
		'sma'       => array( 'SMA', 'اس‌ام‌ای اس ام ای' ),
		'cfe'       => array( 'CFE', 'سی‌اف‌ای' ),
		'sepehr'    => array( 'Sepehr Alborz', 'سپهر البرز' ),
		'brightsun' => array( 'BrightSun', 'برایت‌سان برایت سان' ),
	);
}

/**
 * Persian presentation per catalog ID. Specs here are only facts present in products.json or explicitly
 * stated in the listing title; title-derived values are marked via 'spec_note'.
 */
function sh_catalog_content() {
	$panel_note = 'مشخصات الکتریکی و ابعادی این مدل در منبع مرجع منتشر نشده و باید با دیتاشیت سازنده تأیید شود.';
	return array(
		'PV-001'  => array( 'fa' => 'پنل خورشیدی جینکو Tiger Neo N-Type ۴۷۵ وات', 'brand' => 'jinko', 'cat' => 'solar-panels', 'specs' => array( 'cell_tech' => 'n_type' ),
			'desc' => 'پنل خورشیدی خانواده Tiger Neo جینکو با توان ۴۷۵ وات و سلول نوع N طبق عنوان آگهی مرجع. کد مدل دقیق سازنده در منبع ذکر نشده است.', 'note' => $panel_note ),
		'PV-002'  => array( 'fa' => 'پنل خورشیدی دوطرفه لانگی ۵۴۵ وات', 'brand' => 'longi', 'cat' => 'solar-panels', 'specs' => array( 'facial' => 'bi' ),
			'desc' => 'پنل دوطرفه (Bifacial) لانگی با توان ۵۴۵ وات طبق آگهی مرجع. بهره نور بازتابی پشت پنل به ارتفاع نصب و سطح زیرین بستگی دارد.', 'note' => $panel_note ),
		'PV-003'  => array( 'fa' => 'پنل خورشیدی دوطرفه جی‌ای سولار N-Type ۶۰۵ وات', 'brand' => 'ja-solar', 'cat' => 'solar-panels', 'specs' => array( 'cell_tech' => 'n_type', 'facial' => 'bi' ),
			'desc' => 'پنل دوطرفه جی‌ای سولار با سلول نوع N و توان ۶۰۵ وات طبق عنوان آگهی مرجع؛ مناسب بررسی برای پروژه‌های بزرگ‌تر.', 'note' => $panel_note ),
		'PV-004'  => array( 'fa' => 'پنل خورشیدی جینکو Tiger Neo N-Type ۶۲۵ وات', 'brand' => 'jinko', 'cat' => 'solar-panels', 'specs' => array( 'cell_tech' => 'n_type' ),
			'desc' => 'پنل خانواده Tiger Neo جینکو با توان ۶۲۵ وات و سلول نوع N طبق عنوان آگهی مرجع. ابعاد و وزن برای طراحی سازه باید از دیتاشیت گرفته شود.', 'note' => $panel_note ),
		'PV-005'  => array( 'fa' => 'پنل خورشیدی دوطرفه مانا انرژی N-Type ۷۲۰ وات', 'brand' => 'mana', 'cat' => 'solar-panels', 'specs' => array( 'cell_tech' => 'n_type', 'facial' => 'bi' ),
			'desc' => 'پنل دوطرفه مانا انرژی با سلول نوع N و توان ۷۲۰ وات طبق عنوان آگهی مرجع. پنل‌های این رده توان معمولاً ابعاد بزرگی دارند؛ ابعاد دقیق تأیید نشده است.', 'note' => $panel_note ),
		'PV-006'  => array( 'fa' => 'پنل خورشیدی دوطرفه ترینا ۷۲۰ وات', 'brand' => 'trina', 'cat' => 'solar-panels', 'specs' => array( 'facial' => 'bi' ),
			'desc' => 'پنل دوطرفه ترینا با توان ۷۲۰ وات طبق آگهی مرجع. هم‌توان بودن با مدل مانا انرژی به معنی یکسان بودن مشخصات نیست.', 'note' => $panel_note ),
		'PV-007'  => array( 'fa' => 'پنل خورشیدی جی‌ای سولار ۵۴۰ وات', 'brand' => 'ja-solar', 'cat' => 'solar-panels', 'specs' => array(),
			'desc' => 'پنل جی‌ای سولار با توان ۵۴۰ وات طبق آگهی مرجع. قیمت عمومی منتشر نشده است.', 'note' => $panel_note ),
		'PV-008'  => array( 'fa' => 'پنل خورشیدی جی‌ای سولار ۵۴۵ وات', 'brand' => 'ja-solar', 'cat' => 'solar-panels', 'specs' => array(),
			'desc' => 'پنل جی‌ای سولار با توان ۵۴۵ وات طبق آگهی مرجع. منبع برای مدل‌های ۵۴۰ و ۵۴۵ وات از یک تصویر مشترک استفاده کرده است.', 'note' => $panel_note ),

		'INV-001' => array( 'fa' => 'اینورتر هیبرید تک‌فاز انرویا EP-PLUS ۶ کیلووات', 'brand' => 'enervia', 'cat' => 'hybrid-inverters', 'specs' => array( 'phase' => '1' ),
			'desc' => 'اینورتر هیبرید تک‌فاز ۶ کیلوواتی با ولتاژ باتری ۴۸ ولت طبق منبع مرجع؛ برای ترکیب پنل، باتری و شبکه در کاربردهای کوچک و متوسط.' ),
		'INV-002' => array( 'fa' => 'اینورتر هیبرید تک‌فاز انرویا EP-PLUS ۱۲ کیلووات', 'brand' => 'enervia', 'cat' => 'hybrid-inverters', 'specs' => array( 'phase' => '1' ),
			'desc' => 'اینورتر هیبرید تک‌فاز ۱۲ کیلوواتی با ولتاژ باتری ۴۸ ولت طبق منبع مرجع. انتخاب نهایی به نوع انشعاب و بار هم‌زمان بستگی دارد.' ),
		'INV-003' => array( 'fa' => 'اینورتر آف‌گرید ولترونیک Axpert Ultra 11K', 'brand' => 'voltronic', 'cat' => 'offgrid-inverters', 'specs' => array(),
			'desc' => 'اینورتر مستقل از شبکه از سری Axpert Ultra ولترونیک. مشخصات فنی در منبع مرجع ثبت نشده و باید با دیتاشیت نسخه دقیق تأیید شود.' ),
		'INV-004' => array( 'fa' => 'اینورتر متصل به شبکه کاکو NX3 ۱۰ کیلووات', 'brand' => 'kaco', 'cat' => 'ongrid-inverters', 'specs' => array( 'rated_kw' => 10 ), 'spec_note' => 'توان از عنوان آگهی مرجع؛ نیازمند تأیید با دیتاشیت سازنده.',
			'desc' => 'اینورتر متصل به شبکه کاکو از سری NX3 با توان ۱۰ کیلووات طبق عنوان آگهی. فاز و مشخصات ورودی DC باید تأیید شود.' ),
		'INV-005' => array( 'fa' => 'اینورتر متصل به شبکه کاکو NX3 ۱۵ کیلووات', 'brand' => 'kaco', 'cat' => 'ongrid-inverters', 'specs' => array( 'rated_kw' => 15 ), 'spec_note' => 'توان از عنوان آگهی مرجع؛ نیازمند تأیید با دیتاشیت سازنده.',
			'desc' => 'اینورتر متصل به شبکه کاکو از سری NX3 با توان ۱۵ کیلووات طبق عنوان آگهی. فاز و مشخصات ورودی DC باید تأیید شود.' ),
		'INV-006' => array( 'fa' => 'اینورتر متصل به شبکه کی‌استار ۱۰۰ کیلووات (مدل دقیق نامشخص)', 'brand' => 'kstar', 'cat' => 'ongrid-inverters', 'specs' => array( 'rated_kw' => 100 ), 'spec_note' => 'توان از عنوان آگهی مرجع؛ مدل دقیق سازنده مشخص نیست.',
			'desc' => 'اینورتر متصل به شبکه ۱۰۰ کیلوواتی با نام تجاری کی‌استار طبق آگهی مرجع. مدل دقیق سازنده مشخص نیست و پیش از هر پیشنهاد باید تأیید شود.' ),
		'INV-007' => array( 'fa' => 'اینورتر متصل به شبکه هواوی SUN2000-330KTL', 'brand' => 'huawei', 'cat' => 'ongrid-inverters', 'specs' => array(),
			'desc' => 'اینورتر رشته‌ای متصل به شبکه هواوی از سری SUN2000 برای نیروگاه‌های بزرگ. توان و نسخه دقیق باید با دیتاشیت سازنده تأیید شود.' ),
		'INV-008' => array( 'fa' => 'اینورتر متصل به شبکه گرووات MAX 350K-X', 'brand' => 'growatt', 'cat' => 'ongrid-inverters', 'specs' => array(),
			'desc' => 'اینورتر متصل به شبکه گرووات از سری MAX برای نیروگاه‌های بزرگ. مشخصات در منبع مرجع ثبت نشده است.' ),
		'INV-009' => array( 'fa' => 'اینورتر سه‌فاز متصل به شبکه SMA Sunny Tripower CORE1 STP50-40', 'brand' => 'sma', 'cat' => 'ongrid-inverters', 'specs' => array( 'phase' => '3' ),
			'desc' => 'اینورتر سه‌فاز متصل به شبکه SMA از خانواده Sunny Tripower CORE1 برای پروژه‌های تجاری. نسل و نسخه دقیق نیازمند تأیید است.' ),
		'INV-010' => array( 'fa' => 'اینورتر سه‌فاز متصل به شبکه SMA Sunny Tripower 20000TL', 'brand' => 'sma', 'cat' => 'ongrid-inverters', 'specs' => array( 'phase' => '3' ),
			'desc' => 'اینورتر سه‌فاز متصل به شبکه SMA از خانواده Sunny Tripower. تصویر منبع نمای عمومی خانواده است و نسخه دقیق باید تأیید شود.' ),

		'BAT-001' => array( 'fa' => 'باتری لیتیوم آهن فسفات انرویا EP-BAT ۵ کیلووات‌ساعت', 'brand' => 'enervia', 'cat' => 'batteries', 'specs' => array( 'chemistry' => 'lfp' ),
			'desc' => 'باتری دیواری LiFePO4 با ظرفیت اسمی ۵٫۱۲ کیلووات‌ساعت و ولتاژ ۵۱٫۲ ولت طبق منبع مرجع. ظرفیت قابل استفاده و سازگاری ارتباطی با اینورتر باید تأیید شود.' ),
		'BAT-002' => array( 'fa' => 'باتری لیتیوم آهن فسفات انرویا EP-BAT ۱۰ کیلووات‌ساعت', 'brand' => 'enervia', 'cat' => 'batteries', 'specs' => array( 'chemistry' => 'lfp' ),
			'desc' => 'باتری دیواری LiFePO4 با ظرفیت اسمی ۱۰٫۲۴ کیلووات‌ساعت و ولتاژ ۵۱٫۲ ولت طبق منبع مرجع. ظرفیت قابل استفاده به عمق دشارژ مجاز بستگی دارد.' ),
		'BAT-003' => array( 'fa' => 'باتری لیتیوم آهن فسفات CFE-2560S Pro ۱۲٫۸ ولت ۲۰۰ آمپرساعت', 'brand' => 'cfe', 'cat' => 'batteries', 'specs' => array( 'chemistry' => 'lfp' ), 'model' => 'CFE-2560S Pro',
			'desc' => 'باتری LiFePO4 با ولتاژ ۱۲٫۸ ولت و ظرفیت بار ۲۰۰ آمپرساعت طبق منبع مرجع. آمپرساعت (Ah) ظرفیت بار است، نه انرژی؛ ظرفیت انرژی در منبع به‌صورت جداگانه تأیید نشده است.' ),

		'ACC-001' => array( 'fa' => 'کابل خورشیدی سپهر البرز ۶ میلی‌متر مربع', 'brand' => 'sepehr', 'cat' => 'accessories', 'specs' => array( 'item_type' => 'cable' ),
			'desc' => 'کابل DC خورشیدی با سطح مقطع ۶ میلی‌متر مربع طبق آگهی مرجع. ولتاژ نامی، استاندارد و واحد فروش (متر یا حلقه) باید در استعلام تأیید شود.' ),
		'ACC-002' => array( 'fa' => 'آچار کانکتور MC4', 'brand' => '', 'cat' => 'accessories', 'specs' => array( 'item_type' => 'tool' ),
			'desc' => 'ابزار باز و بسته کردن کانکتورهای MC4 هنگام نصب و نگهداری. برند و مشخصات دقیق در منبع ذکر نشده است.' ),
		'LGT-001' => array( 'fa' => 'چراغ خورشیدی BrightSun Chrome', 'brand' => 'brightsun', 'cat' => 'solar-lighting', 'specs' => array(),
			'desc' => 'چراغ خورشیدی مستقل با شار نوری اعلام‌شده ۱۰۰۰ لومن طبق منبع مرجع. ظرفیت باتری و مدت روشنایی در منبع تأیید نشده است.' ),
		'PPS-001' => array( 'fa' => 'منبع برق قابل حمل انرویا EP-P3000', 'brand' => 'enervia', 'cat' => 'portable-power', 'specs' => array(), 'model' => 'EP-P3000',
			'desc' => 'منبع برق باتری‌دار قابل حمل با توان خروجی ۳۰۰۰ وات و ظرفیت انرژی ۳۱۳۶ وات‌ساعت طبق منبع مرجع. مدت کارکرد به مصرف دستگاه‌های متصل بستگی دارد.' ),
		'PPS-002' => array( 'fa' => 'منبع برق قابل حمل انرویا EP-P5000', 'brand' => 'enervia', 'cat' => 'portable-power', 'specs' => array(), 'model' => 'EP-P5000',
			'desc' => 'منبع برق باتری‌دار قابل حمل با توان خروجی ۵۰۰۰ وات طبق منبع مرجع. ظرفیت انرژی این مدل در منبع ذکر نشده است.' ),

		'KIT-001' => array( 'fa' => 'بسته برق اضطراری ۶ کیلووات / ۵٫۱۲ کیلووات‌ساعت', 'brand' => 'enervia', 'cat' => 'backup-packages', 'specs' => array( 'includes' => 'اینورتر، باتری، تابلو برق', 'panels_incl' => 'no' ),
			'desc' => 'بسته شامل اینورتر ۶ کیلووات، باتری با ظرفیت اسمی ۵٫۱۲ کیلووات‌ساعت و تابلو برق طبق منبع مرجع. پنل خورشیدی در این بسته نیست. مدت پشتیبانی به بار هم‌زمان و ظرفیت قابل استفاده بستگی دارد و عدد ثابتی برای آن تضمین نمی‌شود.' ),
		'KIT-002' => array( 'fa' => 'بسته برق اضطراری ۶ کیلووات / ۱۰٫۲۴ کیلووات‌ساعت', 'brand' => 'enervia', 'cat' => 'backup-packages', 'specs' => array( 'includes' => 'اینورتر، باتری، تابلو برق', 'panels_incl' => 'no' ),
			'desc' => 'بسته شامل اینورتر ۶ کیلووات، باتری با ظرفیت اسمی ۱۰٫۲۴ کیلووات‌ساعت و تابلو برق طبق منبع مرجع. پنل خورشیدی در این بسته نیست. توان هم‌زمان مجاز همچنان ۶ کیلووات است؛ ظرفیت بیشتر فقط مدت پشتیبانی را برای همان بار افزایش می‌دهد.' ),
		'KIT-003' => array( 'fa' => 'بسته برق اضطراری ۱۲ کیلووات / ۲۰٫۴۸ کیلووات‌ساعت', 'brand' => 'enervia', 'cat' => 'backup-packages', 'specs' => array( 'includes' => 'اینورتر، باتری، تابلو برق', 'panels_incl' => 'no' ),
			'desc' => 'بسته شامل اینورتر ۱۲ کیلووات، باتری با ظرفیت اسمی ۲۰٫۴۸ کیلووات‌ساعت و تابلو برق طبق منبع مرجع. پنل خورشیدی در این بسته نیست و نیروگاه خورشیدی کامل محسوب نمی‌شود.' ),
	);
}

/** Images: Persian alt text per record (only used when the image is publishable). */
function sh_catalog_image_alt( $id, $fa ) {
	$alts = array(
		'PV-007'  => 'تصویر مشترک خانواده پنل خورشیدی جی‌ای سولار',
		'PV-008'  => 'تصویر مشترک خانواده پنل خورشیدی جی‌ای سولار',
		'BAT-001' => 'تصویر تبلیغاتی خانواده باتری دیواری انرویا EP-BAT',
		'BAT-002' => 'تصویر تبلیغاتی خانواده باتری دیواری انرویا EP-BAT',
		'ACC-001' => 'تصویر عمومی دو حلقه کابل خورشیدی قرمز و مشکی',
		'KIT-001' => 'تصویر تبلیغاتی بسته شامل اینورتر و باتری انرویا',
		'KIT-002' => 'تصویر تبلیغاتی بسته شامل اینورتر و باتری انرویا',
		'KIT-003' => 'تصویر تبلیغاتی بسته شامل اینورتر و باتری انرویا',
		'PPS-001' => 'تصویر تبلیغاتی منبع برق قابل حمل انرویا EP-P3000',
		'PPS-002' => 'تصویر تبلیغاتی منبع برق قابل حمل انرویا EP-P5000',
		'LGT-001' => 'دو چراغ ایستاده خورشیدی با پایه دیواری و پایه میخی',
	);
	return $alts[ $id ] ?? 'تصویر منبع مرجع ' . $fa;
}

/** Image caption overrides beyond the generic status caption. */
function sh_catalog_image_caption( $id ) {
	if ( 0 === strpos( $id, 'KIT-' ) ) {
		return 'تصویر تبلیغاتی منبع؛ اقلام تحویلی بسته ممکن است با تصویر متفاوت باشد و تابلو برق در تصویر دیده نمی‌شود.';
	}
	if ( in_array( $id, array( 'BAT-001', 'BAT-002' ), true ) ) {
		return 'تصویر تبلیغاتی مشترک برای هر دو ظرفیت؛ برچسب روی تصویر مرجع مشخصات این مدل نیست.';
	}
	if ( 'ACC-001' === $id ) {
		return 'تصویر عمومی کابل خورشیدی؛ سطح مقطع ۶ میلی‌متر مربع از روی تصویر قابل تأیید نیست.';
	}
	return '';
}

/** Internal notes kept for staff only (never rendered on the public site). */
function sh_catalog_internal_note( $id ) {
	$notes = array(
		'INV-006' => 'تصویر منبع برند Growatt را نشان می‌دهد در حالی که آگهی KSTAR است؛ تصویر منتشر نشده است.',
		'BAT-001' => 'برچسب روی تصویر منبع 48V100Ah/4.8kWh است که با ظرفیت اسمی اعلام‌شده (5.12 kWh) تفاوت دارد؛ عدد تصویر منتشر نشده است.',
		'BAT-002' => 'تصویر مشترک با BAT-001 و برچسب 48V100Ah/4.8kWh؛ نیازمند تصویر اختصاصی.',
		'KIT-001' => 'تصویر تبلیغاتی برچسب 5 kWh و باتری با برچسب 4.8kWh را نشان می‌دهد؛ ظرفیت اسمی منبع 5.12 kWh است.',
		'ACC-001' => 'نام فایل تصویر منبع به کابل 4mm اشاره دارد اما آگهی 6mm² است.',
	);
	return $notes[ $id ] ?? '';
}

/**
 * Import or update all catalog records. Idempotent: matches existing products by SKU (catalog ID).
 * Returns array( 'created' => n, 'updated' => n, 'images' => n ) or WP_Error.
 */
function sh_catalog_import( $mark_demo = true ) {
	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		return new WP_Error( 'sh_catalog', 'ووکامرس فعال نیست.' );
	}
	$json = file_get_contents( sh_catalog_dir() . 'products.json' );
	$rows = json_decode( (string) $json, true );
	if ( ! is_array( $rows ) ) {
		return new WP_Error( 'sh_catalog', 'فایل products.json خوانده نشد.' );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// Categories (parents first).
	$cat_ids = array();
	foreach ( sh_catalog_categories() as $slug => $c ) {
		$parent = $c['parent'] ? ( $cat_ids[ $c['parent'] ] ?? 0 ) : 0;
		$term   = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term ) {
			wp_update_term( $term->term_id, 'product_cat', array( 'name' => $c['name'], 'description' => $c['desc'], 'parent' => $parent ) );
			$cat_ids[ $slug ] = (int) $term->term_id;
		} else {
			$t = wp_insert_term( $c['name'], 'product_cat', array( 'slug' => $slug, 'description' => $c['desc'], 'parent' => $parent ) );
			if ( ! is_wp_error( $t ) ) {
				$cat_ids[ $slug ] = (int) $t['term_id'];
				if ( $mark_demo ) {
					update_term_meta( $t['term_id'], '_sh_demo', 1 );
				}
			}
		}
	}
	// Brands.
	$brand_ids = array();
	foreach ( sh_catalog_brands() as $slug => $b ) {
		$term = get_term_by( 'slug', $slug, 'sh_brand' );
		if ( $term ) {
			$brand_ids[ $slug ] = (int) $term->term_id;
			wp_update_term( $term->term_id, 'sh_brand', array( 'description' => $b[1] ) );
		} else {
			$t = wp_insert_term( $b[0], 'sh_brand', array( 'slug' => $slug, 'description' => $b[1] ) );
			if ( ! is_wp_error( $t ) ) {
				$brand_ids[ $slug ] = (int) $t['term_id'];
				if ( $mark_demo ) {
					update_term_meta( $t['term_id'], '_sh_demo', 1 );
				}
			}
		}
	}

	$content = sh_catalog_content();
	$cats    = sh_catalog_categories();
	$stats   = array( 'created' => 0, 'updated' => 0, 'images' => 0 );
	foreach ( $rows as $r ) {
		$id = $r['id'];
		$c  = $content[ $id ] ?? null;
		if ( ! $c ) {
			continue;
		}
		$pid     = wc_get_product_id_by_sku( $id );
		$stats[ $pid ? 'updated' : 'created' ]++;
		$product = $pid ? wc_get_product( $pid ) : new WC_Product_Simple();
		$product->set_name( $c['fa'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		if ( ! $pid ) {
			$product->set_sku( $id );
		}
		$product->set_description( $c['desc'] );
		$product->set_short_description( '' );
		$product->set_category_ids( array( $cat_ids[ $c['cat'] ] ) );
		$product->set_manage_stock( false );
		$pid = $product->save();

		$specs = $r['specifications'] ?? array();
		$meta  = array(
			'_sh_catalog_id'      => $id,
			'_sh_name_en'         => $r['name'],
			'_sh_model_code'      => $c['model'] ?? '',
			'_sh_source_page'     => $r['source_page'],
			'_sh_source_checked'  => $r['checked_on'],
			'_sh_internal_note'   => sh_catalog_internal_note( $id ),
			'_sh_supply'          => 'unverified' === $r['availability'] ? 'confirm' : 'confirm',
			'_sh_supply_verified' => '',
			'_sh_spec_source'     => 'آگهی مرجع عمومی (بررسی ' . sh_jdate_ymd( $r['checked_on'] ) . ')؛ دیتاشیت سازنده تأیید نشده است.' . ( ! empty( $c['spec_note'] ) ? ' ' . $c['spec_note'] : '' ),
			'_sh_spec_reviewed'   => '',
			'_sh_spec_note'       => $c['note'] ?? '',
			'_sh_demo'            => $mark_demo ? 1 : 0,
		);

		// Pricing by status.
		$meta['_sh_price_status']       = $r['price_status'];
		$meta['_sh_ref_amount_raw']     = null === $r['reference_price'] ? '' : $r['reference_price'];
		$meta['_sh_ref_currency_raw']   = (string) $r['currency'];
		if ( 'TOMAN' === $r['currency'] && 'reference_excluding_vat' === $r['price_status'] && $r['reference_price'] ) {
			$meta['_sh_price_amount']     = $r['reference_price'];
			$meta['_sh_price_currency']   = 'toman';
			$meta['_sh_price_unit']       = 0 === strpos( $id, 'KIT-' ) ? 'package' : 'piece';
			$meta['_sh_price_type']       = 'reference';
			$meta['_sh_price_vat']        = 'excluded';
			$meta['_sh_price_updated']    = '2026-10-08';
			$meta['_sh_price_checked']    = $r['checked_on'];
			$meta['_sh_price_valid_days'] = 30;
		} else {
			// Unverified currency or no published price: nothing customer-facing.
			foreach ( array( '_sh_price_amount', '_sh_price_currency', '_sh_price_unit', '_sh_price_type', '_sh_price_vat', '_sh_price_updated', '_sh_price_checked', '_sh_price_valid_days' ) as $k ) {
				$meta[ $k ] = '';
			}
		}

		// Specs: facts from products.json, then curated additions from the content map.
		$map = array(
			'power_w'           => 'solar-panels' === $c['cat'] ? 'power_w' : ( 'portable-power' === $c['cat'] ? 'output_w' : '' ),
			'power_kw'          => 'rated_kw',
			'battery_voltage_v' => 'battery_v',
			'capacity_kwh'      => 'nominal_kwh',
			'voltage_v'         => 'nominal_v',
			'capacity_ah'       => 'capacity_ah',
			'cross_section_mm2' => 'cross_section',
			'luminous_flux_lm'  => 'lumen',
			'capacity_wh'       => 'capacity_wh',
			'inverter_kw'       => 'inverter_kw',
			'battery_kwh'       => 'battery_kwh',
		);
		$schema = sh_term_schema_key( get_term( $cat_ids[ $c['cat'] ], 'product_cat' ) );
		foreach ( array_keys( sh_category_schemas()[ $schema ]['specs'] ) as $sk ) {
			delete_post_meta( $pid, '_sh_spec_' . $sk );
		}
		foreach ( $specs as $k => $v ) {
			if ( null === $v || '' === $v || ! isset( $map[ $k ] ) || ! $map[ $k ] ) {
				continue;
			}
			$meta[ '_sh_spec_' . $map[ $k ] ] = $v;
		}
		if ( ( $specs['phase'] ?? '' ) === 'single' ) {
			$meta['_sh_spec_phase'] = '1';
		} elseif ( ( $specs['phase'] ?? '' ) === 'three' ) {
			$meta['_sh_spec_phase'] = '3';
		}
		if ( 'LiFePO4' === ( $specs['chemistry'] ?? '' ) ) {
			$meta['_sh_spec_chemistry'] = 'lfp';
		}
		if ( ! empty( $cats[ $c['cat'] ]['inv_type'] ) ) {
			$meta['_sh_spec_inv_type'] = $cats[ $c['cat'] ]['inv_type'];
		}
		foreach ( $c['specs'] as $k => $v ) {
			$meta[ '_sh_spec_' . $k ] = $v;
		}
		foreach ( $meta as $k => $v ) {
			update_post_meta( $pid, $k, $v );
		}
		wp_set_object_terms( $pid, $c['brand'] && isset( $brand_ids[ $c['brand'] ] ) ? array( $brand_ids[ $c['brand'] ] ) : array(), 'sh_brand' );

		// Image: attach only publishable statuses; never the brand-mismatched INV-006 file.
		$status = $r['image_status'];
		update_post_meta( $pid, '_sh_image_status', $status );
		update_post_meta( $pid, '_sh_image_caption', sh_catalog_image_caption( $id ) );
		$publishable = in_array( $status, array( 'source_image', 'shared_family_image', 'generic_image_needs_confirmation' ), true );
		$current     = (int) $product->get_image_id();
		if ( $publishable && $r['image_path'] && ! $current ) {
			$src = sh_catalog_dir() . $r['image_path'];
			if ( file_exists( $src ) ) {
				$tmp = wp_tempnam( basename( $src ) );
				copy( $src, $tmp );
				$file   = array( 'name' => strtolower( $id ) . '.' . pathinfo( $src, PATHINFO_EXTENSION ), 'tmp_name' => $tmp );
				$att_id = media_handle_sideload( $file, $pid, $c['fa'] );
				if ( ! is_wp_error( $att_id ) ) {
					update_post_meta( $att_id, '_wp_attachment_image_alt', sh_catalog_image_alt( $id, $c['fa'] ) );
					update_post_meta( $att_id, '_sh_demo', $mark_demo ? 1 : 0 );
					update_post_meta( $att_id, '_sh_image_source', $r['image_url'] );
					set_post_thumbnail( $pid, $att_id );
					$stats['images']++;
				} elseif ( file_exists( $tmp ) ) {
					wp_delete_file( $tmp );
				}
			}
		} elseif ( ! $publishable && $current ) {
			delete_post_thumbnail( $pid );
		}
		sh_reindex_product( $pid );
	}
	update_option( 'sh_catalog_version', md5( (string) $json ) );
	return $stats;
}

/** Index extras: catalog ID, English listing name and Persian brand names are searchable. */
add_filter( 'sh_search_index_parts', function ( $parts, $product_id ) {
	$parts[] = get_post_meta( $product_id, '_sh_catalog_id', true );
	$parts[] = get_post_meta( $product_id, '_sh_model_code', true );
	return $parts;
}, 10, 2 );
