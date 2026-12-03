<?php
/**
 * Block Form báo giá + endpoint REST + xử lý khi không có JS + shortcode.
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Đăng ký block.
 */
function wriai_toolkit_register_blocks() {
	register_block_type( WRIAI_TOOLKIT_DIR . 'blocks/quote-form' );
}
add_action( 'init', 'wriai_toolkit_register_blocks' );

/**
 * REST: POST /wp-json/wriai/v1/lead
 */
function wriai_toolkit_register_rest() {
	register_rest_route(
		'wriai/v1',
		'/lead',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $req ) {
				$params = $req->get_json_params();
				if ( ! is_array( $params ) ) {
					$params = $req->get_body_params();
				}
				$res = wriai_toolkit_handle_lead( (array) $params );
				return new WP_REST_Response( $res, $res['ok'] ? 200 : 400 );
			},
		)
	);
}
add_action( 'rest_api_init', 'wriai_toolkit_register_rest' );

/**
 * Form không JS: admin-post.php?action=wriai_lead
 */
function wriai_toolkit_admin_post_lead() {
	$res  = wriai_toolkit_handle_lead( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- form công khai, dùng honeypot + giới hạn tần suất.
	$back = wp_get_referer();
	if ( ! $back ) {
		$back = home_url( '/' );
	}
	wp_safe_redirect( add_query_arg( 'wriai_lead', $res['ok'] ? 'ok' : 'error', $back ) . '#bao-gia' );
	exit;
}
add_action( 'admin_post_nopriv_wriai_lead', 'wriai_toolkit_admin_post_lead' );
add_action( 'admin_post_wriai_lead', 'wriai_toolkit_admin_post_lead' );

/**
 * Shortcode [wriai_quote_form variant="inline" button="Gửi"] cho theme cổ điển / page builder.
 *
 * @param array $atts Thuộc tính.
 */
function wriai_toolkit_quote_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'variant' => 'full',
			'button'  => __( 'Gửi yêu cầu', 'wriai-toolkit' ),
		),
		$atts,
		'wriai_quote_form'
	);
	return render_block(
		array(
			'blockName'    => 'wriai/quote-form',
			'attrs'        => array(
				'variant'    => $atts['variant'],
				'buttonText' => $atts['button'],
			),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);
}
add_shortcode( 'wriai_quote_form', 'wriai_toolkit_quote_shortcode' );
