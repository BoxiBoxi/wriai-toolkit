<?php
/**
 * Khách liên hệ (lead): lưu, gửi email, xem trong trang quản trị.
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * CPT riêng tư cho lead.
 */
function wriai_toolkit_register_lead_type() {
	register_post_type(
		'wriai_lead',
		array(
			'labels'          => array(
				'name'          => __( 'Khách liên hệ', 'wriai-toolkit' ),
				'singular_name' => __( 'Khách liên hệ', 'wriai-toolkit' ),
				'edit_item'     => __( 'Chi tiết khách liên hệ', 'wriai-toolkit' ),
				'menu_name'     => __( 'Khách liên hệ', 'wriai-toolkit' ),
				'not_found'     => __( 'Chưa có yêu cầu nào.', 'wriai-toolkit' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'wriai-toolkit',
			'show_in_rest'    => false,
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
			'supports'        => array( 'title' ),
		)
	);
}
add_action( 'init', 'wriai_toolkit_register_lead_type' );

/**
 * Xử lý một yêu cầu báo giá. Dùng chung cho REST và form không JS.
 *
 * @param array $data Dữ liệu thô từ form.
 * @return array{ok:bool,message:string}
 */
function wriai_toolkit_handle_lead( array $data ) {
	$fail = function ( $msg ) {
		return array( 'ok' => false, 'message' => $msg );
	};

	// Chặn bot: ô ẩn phải trống, và form phải mở ít nhất 3 giây.
	if ( ! empty( $data['website'] ) ) {
		return array( 'ok' => true, 'message' => __( 'Cảm ơn bạn! Chúng tôi sẽ gọi lại sớm.', 'wriai-toolkit' ) );
	}
	$ts = isset( $data['wriai_ts'] ) ? (int) $data['wriai_ts'] : 0;
	if ( ! $ts || ( time() - $ts ) < 3 ) { // Form luôn in sẵn wriai_ts; thiếu = bot gửi thẳng.
		return $fail( __( 'Bạn gửi hơi nhanh, vui lòng thử lại.', 'wriai-toolkit' ) );
	}

	$name    = isset( $data['name'] ) ? sanitize_text_field( wp_unslash( $data['name'] ) ) : '';
	$phone   = isset( $data['phone'] ) ? sanitize_text_field( wp_unslash( $data['phone'] ) ) : '';
	$service = isset( $data['service'] ) ? sanitize_text_field( wp_unslash( $data['service'] ) ) : '';
	$area    = isset( $data['area'] ) ? sanitize_text_field( wp_unslash( $data['area'] ) ) : '';
	$message = isset( $data['message'] ) ? sanitize_textarea_field( wp_unslash( $data['message'] ) ) : '';
	$page    = isset( $data['page_url'] ) ? esc_url_raw( wp_unslash( $data['page_url'] ) ) : '';

	$digits = preg_replace( '/\D/', '', $phone );
	if ( strlen( $digits ) < 9 || strlen( $digits ) > 12 ) {
		return $fail( __( 'Số điện thoại chưa đúng, vui lòng kiểm tra lại.', 'wriai-toolkit' ) );
	}
	if ( mb_strlen( $name ) > 80 || mb_strlen( $message ) > 2000 ) {
		return $fail( __( 'Nội dung quá dài.', 'wriai-toolkit' ) );
	}

	// Giới hạn 5 yêu cầu / 10 phút / IP.
	$ip_key = 'wriai_rl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x' );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 5 ) {
		return $fail( __( 'Bạn đã gửi nhiều yêu cầu. Vui lòng gọi hotline để được hỗ trợ ngay.', 'wriai-toolkit' ) );
	}
	set_transient( $ip_key, $count + 1, 10 * MINUTE_IN_SECONDS );

	$title   = trim( ( $name ? $name : __( 'Khách', 'wriai-toolkit' ) ) . ' – ' . $phone );
	$lead_id = wp_insert_post(
		array(
			'post_type'    => 'wriai_lead',
			'post_status'  => 'private',
			'post_title'   => $title,
			'post_content' => $message,
		),
		true
	);
	if ( is_wp_error( $lead_id ) ) {
		return $fail( __( 'Có lỗi khi lưu yêu cầu. Vui lòng gọi hotline.', 'wriai-toolkit' ) );
	}
	$meta = array(
		'_wriai_name'    => $name,
		'_wriai_phone'   => $phone,
		'_wriai_service' => $service,
		'_wriai_area'    => $area,
		'_wriai_page'    => $page,
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $lead_id, $k, $v );
	}

	$to = wriai_toolkit_opt( 'lead_email' );
	if ( $to && is_email( $to ) ) {
		$lines = array(
			__( 'Họ tên', 'wriai-toolkit' ) . ': ' . $name,
			__( 'Điện thoại', 'wriai-toolkit' ) . ': ' . $phone,
			__( 'Dịch vụ', 'wriai-toolkit' ) . ': ' . $service,
			__( 'Khu vực', 'wriai-toolkit' ) . ': ' . $area,
			__( 'Nhu cầu', 'wriai-toolkit' ) . ': ' . $message,
			__( 'Trang gửi', 'wriai-toolkit' ) . ': ' . $page,
			'',
			admin_url( 'post.php?post=' . $lead_id . '&action=edit' ),
		);
		/* translators: %s: tên khách + số điện thoại */
		wp_mail( $to, sprintf( __( '[Báo giá] %s', 'wriai-toolkit' ), $title ), implode( "\n", $lines ) );
	}

	/**
	 * Sau khi có lead mới (để nối Zalo OA, Telegram, Google Sheet…).
	 *
	 * @param int   $lead_id ID lead.
	 * @param array $meta    Dữ liệu.
	 */
	do_action( 'wriai_toolkit_new_lead', $lead_id, $meta + array( 'message' => $message ) );

	return array( 'ok' => true, 'message' => __( 'Cảm ơn bạn! Chúng tôi sẽ gọi lại trong 15 phút (giờ hành chính).', 'wriai-toolkit' ) );
}

/**
 * Cột trong danh sách lead.
 *
 * @param array $cols Cột.
 */
function wriai_toolkit_lead_columns( $cols ) {
	return array(
		'cb'            => $cols['cb'],
		'title'         => __( 'Khách', 'wriai-toolkit' ),
		'wriai_phone'   => __( 'Điện thoại', 'wriai-toolkit' ),
		'wriai_service' => __( 'Dịch vụ', 'wriai-toolkit' ),
		'wriai_area'    => __( 'Khu vực', 'wriai-toolkit' ),
		'date'          => __( 'Thời gian', 'wriai-toolkit' ),
	);
}
add_filter( 'manage_wriai_lead_posts_columns', 'wriai_toolkit_lead_columns' );

/**
 * Giá trị cột.
 *
 * @param string $col Cột.
 * @param int    $id  ID.
 */
function wriai_toolkit_lead_column_value( $col, $id ) {
	$map = array(
		'wriai_phone'   => '_wriai_phone',
		'wriai_service' => '_wriai_service',
		'wriai_area'    => '_wriai_area',
	);
	if ( ! isset( $map[ $col ] ) ) {
		return;
	}
	$val = get_post_meta( $id, $map[ $col ], true );
	if ( 'wriai_phone' === $col && $val ) {
		printf( '<a href="tel:%1$s">%2$s</a>', esc_attr( wriai_toolkit_tel( $val ) ), esc_html( $val ) );
		return;
	}
	echo esc_html( $val );
}
add_action( 'manage_wriai_lead_posts_custom_column', 'wriai_toolkit_lead_column_value', 10, 2 );

/**
 * Box xem chi tiết lead.
 */
function wriai_toolkit_lead_meta_box() {
	add_meta_box(
		'wriai-lead',
		__( 'Thông tin yêu cầu', 'wriai-toolkit' ),
		function ( $post ) {
			$rows = array(
				__( 'Họ tên', 'wriai-toolkit' )     => get_post_meta( $post->ID, '_wriai_name', true ),
				__( 'Điện thoại', 'wriai-toolkit' ) => get_post_meta( $post->ID, '_wriai_phone', true ),
				__( 'Dịch vụ', 'wriai-toolkit' )    => get_post_meta( $post->ID, '_wriai_service', true ),
				__( 'Khu vực', 'wriai-toolkit' )    => get_post_meta( $post->ID, '_wriai_area', true ),
				__( 'Nhu cầu', 'wriai-toolkit' )    => $post->post_content,
				__( 'Trang gửi', 'wriai-toolkit' )  => get_post_meta( $post->ID, '_wriai_page', true ),
			);
			echo '<table class="widefat striped"><tbody>';
			foreach ( $rows as $label => $val ) {
				printf( '<tr><th style="width:140px">%1$s</th><td>%2$s</td></tr>', esc_html( $label ), nl2br( esc_html( $val ) ) );
			}
			echo '</tbody></table>';
		},
		'wriai_lead',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_wriai_lead', 'wriai_toolkit_lead_meta_box' );
