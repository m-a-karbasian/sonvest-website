<?php
/**
 * Hypothetical case studies (sh_project posts with _sh_case_kind = hypothetical): structured status, the
 * scenario calculations shown on the detail page, and the inquiry link that carries the scenario key.
 * Content is imported by scripts/import-demo-projects.php from data/demo-projects/.
 */

defined( 'ABSPATH' ) || exit;

const SH_CASE_BADGE   = 'مطالعه موردی فرضی';
const SH_CASE_INTRO   = 'این سناریو برای نمایش فرایند بررسی و پیشنهاد راهکار تهیه شده است. مشخصات و نتایج، فرضی یا محاسباتی‌اند و سابقه اجرای واقعی سانوست محسوب نمی‌شوند.';
const SH_CASE_CAPTION = 'تصویر مفهومی تولیدشده با هوش مصنوعی';
const SH_CASE_CTA     = 'بررسی سناریوی مشابه برای کسب‌وکار من';

/** Case kinds stored in _sh_case_kind. Empty means a real, documented project. */
function sh_case_kinds() {
	return array(
		''             => 'پروژه واقعی (مستند)',
		'hypothetical' => 'مطالعه موردی فرضی (اجرا نشده)',
	);
}

function sh_is_hypothetical_case( $post_id ) {
	return 'hypothetical' === get_post_meta( $post_id, '_sh_case_kind', true );
}

/** Stable scenario key (e.g. demo-industrial-self-consumption), or ''. */
function sh_scenario_key( $post_id ) {
	return (string) get_post_meta( $post_id, '_sh_scenario_key', true );
}

/** Number with Persian digits, at most $dec decimals and no trailing zeros. */
function sh_scenario_num( $n, $dec = 2 ) {
	$s = number_format( round( (float) $n, $dec ), $dec, '.', ',' );
	if ( false !== strpos( $s, '.' ) ) {
		$s = rtrim( rtrim( $s, '0' ), '.' );
	}
	return sh_fa_digits( strtr( $s, array( '.' => '٫', ',' => '٬' ) ) );
}

/**
 * Results of a scenario calculation. $calc = array( 'type' => ..., 'inputs' => array(...) ) as stored in
 * _sh_scenario. Returns raw numbers; formatting happens in the template. The same formulas run in
 * assets/js/case-calc.js and tests/verify_demo_projects.py.
 */
function sh_scenario_results( $calc ) {
	$in = array_map( 'floatval', (array) ( $calc['inputs'] ?? array() ) );
	switch ( $calc['type'] ?? '' ) {
		case 'self_consumption':
			$kwp     = $in['panels'] * $in['panel_w'] / 1000;
			$gen     = $kwp * $in['specific_yield'];
			$self    = $gen * $in['self_ratio_pct'] / 100;
			$demand  = $in['annual_demand_kwh'];
			return array(
				'kwp'       => $kwp,
				'dc_ac'     => $in['inverter_kw_ac'] > 0 ? $kwp / $in['inverter_kw_ac'] : 0,
				'gen'       => $gen,
				'self'      => $self,
				'surplus'   => $gen - $self,
				'share_pct' => $demand > 0 ? $self / $demand * 100 : 0,
				'grid'      => max( 0, $demand - $self ),
				'demand'    => $demand,
			);
		case 'backup_runtime':
			$usable    = $in['battery_kwh'] * $in['dod_pct'] / 100;
			$delivered = $usable * $in['efficiency_pct'] / 100;
			return array(
				'kwp'          => $in['panels'] * $in['panel_w'] / 1000,
				'usable'       => $usable,
				'delivered'    => $delivered,
				'hours'        => $in['load_kw'] > 0 ? $delivered / $in['load_kw'] : 0,
				'hours_at_max' => $in['inverter_kw'] > 0 ? $delivered / $in['inverter_kw'] : 0,
			);
		case 'pumping':
			$joules = $in['density'] * $in['gravity'] * $in['volume_m3'] * $in['head_m'];
			$eff    = $in['efficiency_pct'] / 100;
			$kwh    = $eff > 0 ? $joules / ( $eff * 3600000 ) : 0;
			return array(
				'kwp'       => $in['panels'] * $in['panel_w'] / 1000,
				'joules'    => $joules,
				'hyd_kwh'   => $joules / 3600000,
				'kwh'       => $kwh,
				'flow'      => $in['hours'] > 0 ? $in['volume_m3'] / $in['hours'] : 0,
				'avg_kw'    => $in['hours'] > 0 ? $kwh / $in['hours'] : 0,
			);
	}
	return array();
}

/** Inquiry form URL for "similar scenario": the guide, with the project reference and scenario prefill. */
function sh_case_inquiry_url( $post_id ) {
	$args = array( 'project' => $post_id );
	$sc   = (array) get_post_meta( $post_id, '_sh_scenario', true );
	foreach ( array( 'objective', 'business' ) as $k ) {
		if ( ! empty( $sc['guide'][ $k ] ) ) {
			$args[ $k ] = sanitize_key( $sc['guide'][ $k ] );
		}
	}
	return sh_page_url( 'guide', $args );
}

/** Keep the scenario key with the request, so it survives later edits or removal of the case study. */
add_action( 'sh_request_created', function ( $id, $data ) {
	$ref = (int) ( $data['project_ref'] ?? 0 );
	$key = $ref ? sh_scenario_key( $ref ) : '';
	if ( $key ) {
		update_post_meta( $id, '_sh_scenario_key', $key );
	}
}, 5, 2 );
