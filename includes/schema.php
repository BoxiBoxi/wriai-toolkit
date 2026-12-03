<?php
/**
 * Schema LocalBusiness (JSON-LD) ở trang chủ, Service ở trang dịch vụ.
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Có plugin SEO lớn đang xuất schema không.
 */
function wriai_toolkit_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Dữ liệu LocalBusiness từ cài đặt.
 */
function wriai_toolkit_business_schema() {
	$o    = wriai_toolkit_opt();
	$data = array(
		'@context' => 'https://schema.org',
		'@type'    => $o['business_type'],
		'@id'      => home_url( '/#business' ),
		'name'     => $o['business_name'] ? $o['business_name'] : html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
		'url'      => home_url( '/' ),
	);
	if ( $o['phone'] ) {
		$data['telephone'] = $o['phone'];
	}
	if ( $o['email'] ) {
		$data['email'] = $o['email'];
	}
	$logo = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : get_site_icon_url( 512 );
	if ( $logo ) {
		$data['image'] = $logo;
		$data['logo']  = $logo;
	}
	if ( $o['address'] || $o['city'] ) {
		$data['address'] = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $o['address'],
				'addressLocality' => $o['city'],
				'addressCountry'  => 'VN',
			)
		);
	}
	if ( taxonomy_exists( 'wriai_area' ) ) {
		$areas = get_terms( array( 'taxonomy' => 'wriai_area', 'hide_empty' => false, 'number' => 30, 'fields' => 'names' ) );
		if ( ! is_wp_error( $areas ) && $areas ) {
			$data['areaServed'] = array_values( $areas );
		}
	}
	return apply_filters( 'wriai_toolkit_business_schema', $data );
}

/**
 * In JSON-LD.
 */
function wriai_toolkit_output_schema() {
	if ( ! wriai_toolkit_opt( 'schema' ) || wriai_toolkit_seo_plugin_active() ) {
		return;
	}

	$graph = array();
	if ( is_front_page() ) {
		$graph[] = wriai_toolkit_business_schema();
	} elseif ( is_singular( 'wriai_service' ) ) {
		$graph[] = array_filter(
			array(
				'@context'    => 'https://schema.org',
				'@type'       => 'Service',
				'name'        => html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ),
				'description' => wp_strip_all_tags( get_the_excerpt() ),
				'url'         => get_permalink(),
				'image'       => get_the_post_thumbnail_url( null, 'large' ),
				'provider'    => array( '@id' => home_url( '/#business' ) ),
				'areaServed'  => wp_get_post_terms( get_the_ID(), 'wriai_area', array( 'fields' => 'names' ) ),
			)
		);
		$graph[] = wriai_toolkit_business_schema();
	}

	foreach ( $graph as $item ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	}
}
add_action( 'wp_head', 'wriai_toolkit_output_schema', 20 );
