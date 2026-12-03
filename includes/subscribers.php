<?php
/**
 * Đăng ký nhận tin / nhận deal: lưu vào trang quản trị (không cần dịch vụ email), xuất CSV.
 *
 * Theme chỉ cần in form theo quy ước:
 *   <form data-wriai-subscribe method="post">
 *     <input type="hidden" name="wriai_subscribe" value="1">
 *     <input type="hidden" name="source" value="Tên form, ví dụ: Bản tin sáng">
 *     <input name="contact" type="email|tel" required>
 *     <input name="website" class="wriai-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
 *     <button type="submit">Đăng ký</button>
 *     <p data-wriai-subscribe-msg role="status"></p>
 *   </form>
 * Có JS: gửi qua REST POST /wp-json/wriai/v1/subscribe, hiện thông báo tại chỗ.
 * Không JS: form gửi về chính trang đó, xử lý ở hook init rồi chuyển về kèm ?wriai_sub=ok|error.
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * CPT riêng tư cho người đăng ký.
 */
function wriai_toolkit_register_subscriber_type() {
	register_post_type(
		'wriai_subscriber',
		array(
			'labels'          => array(
				'name'          => __( 'Người đăng ký', 'wriai-toolkit' ),
				'singular_name' => __( 'Người đăng ký', 'wriai-toolkit' ),
				'edit_item'     => __( 'Chi tiết người đăng ký', 'wriai-toolkit' ),
				'menu_name'     => __( 'Người đăng ký', 'wriai-toolkit' ),
				'search_items'  => __( 'Tìm người đăng ký', 'wriai-toolkit' ),
				'not_found'     => __( 'Chưa có ai đăng ký.', 'wriai-toolkit' ),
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
add_action( 'init', 'wriai_toolkit_register_subscriber_type' );

/**
 * Xử lý một lượt đăng ký. Dùng chung cho REST và form không JS.
 *
 * @param array $data Dữ liệu thô từ form.
 * @return array{ok:bool,message:string}
 */
function wriai_toolkit_handle_subscribe( array $data ) {
	$ok   = array( 'ok' => true, 'message' => __( 'Đăng ký thành công. Cảm ơn bạn!', 'wriai-toolkit' ) );
	$fail = function ( $msg ) {
		return array( 'ok' => false, 'message' => $msg );
	};

	// Bot điền ô ẩn: trả lời như thành công nhưng không lưu.
	if ( ! empty( $data['website'] ) ) {
		return $ok;
	}

	$contact = isset( $data['contact'] ) ? trim( sanitize_text_field( wp_unslash( $data['contact'] ) ) ) : '';
	$source  = isset( $data['source'] ) ? sanitize_text_field( wp_unslash( $data['source'] ) ) : '';
	$page    = isset( $data['page_url'] ) ? esc_url_raw( wp_unslash( $data['page_url'] ) ) : '';
	$source  = mb_substr( $source ? $source : __( 'Form đăng ký', 'wriai-toolkit' ), 0, 80 );

	if ( is_email( $contact ) ) {
		$type    = 'email';
		$contact = strtolower( $contact );
	} else {
		$digits = preg_replace( '/\D/', '', $contact );
		if ( strlen( $digits ) < 9 || strlen( $digits ) > 12 ) {
			return $fail( __( 'Email hoặc số điện thoại chưa đúng, vui lòng kiểm tra lại.', 'wriai-toolkit' ) );
		}
		$type    = 'phone';
		$contact = ( 0 === strpos( $contact, '+' ) ? '+' : '' ) . $digits;
	}

	// Đã có thì thôi, không báo lỗi để khỏi lộ danh sách.
	$exists = get_posts(
		array(
			'post_type'      => 'wriai_subscriber',
			'post_status'    => 'private',
			'title'          => $contact,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $exists ) {
		return $ok;
	}

	// Giới hạn 5 lượt / 10 phút / IP.
	$ip_key = 'wriai_sub_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x' );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 5 ) {
		return $fail( __( 'Bạn thao tác hơi nhiều, vui lòng thử lại sau ít phút.', 'wriai-toolkit' ) );
	}
	set_transient( $ip_key, $count + 1, 10 * MINUTE_IN_SECONDS );

	$id = wp_insert_post(
		array(
			'post_type'   => 'wriai_subscriber',
			'post_status' => 'private',
			'post_title'  => $contact,
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $fail( __( 'Có lỗi khi lưu, vui lòng thử lại.', 'wriai-toolkit' ) );
	}
	update_post_meta( $id, '_wriai_type', $type );
	update_post_meta( $id, '_wriai_source', $source );
	update_post_meta( $id, '_wriai_page', $page );

	/**
	 * Sau khi có người đăng ký mới (để nối Zalo OA, Mailchimp, Google Sheet…).
	 *
	 * @param int   $id   ID bản ghi.
	 * @param array $data contact, type, source, page.
	 */
	do_action( 'wriai_toolkit_new_subscriber', $id, compact( 'contact', 'type', 'source', 'page' ) );

	return $ok;
}

/**
 * REST: POST /wp-json/wriai/v1/subscribe
 */
function wriai_toolkit_subscribe_rest() {
	register_rest_route(
		'wriai/v1',
		'/subscribe',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $req ) {
				$params = $req->get_json_params();
				if ( ! is_array( $params ) ) {
					$params = $req->get_body_params();
				}
				$res = wriai_toolkit_handle_subscribe( (array) $params );
				return new WP_REST_Response( $res, $res['ok'] ? 200 : 400 );
			},
		)
	);
}
add_action( 'rest_api_init', 'wriai_toolkit_subscribe_rest' );

/**
 * Form không JS: gửi về chính trang, xử lý tại đây rồi chuyển hướng (tránh gửi lại khi F5).
 */
function wriai_toolkit_subscribe_nojs() {
	if ( is_admin() || empty( $_POST['wriai_subscribe'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- form công khai trên trang có cache, dùng honeypot + giới hạn tần suất.
		return;
	}
	$data = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( empty( $data['page_url'] ) ) {
		$data['page_url'] = wp_get_referer();
	}
	$res  = wriai_toolkit_handle_subscribe( $data );
	$back = wp_get_referer();
	$back = $back ? $back : home_url( '/' );
	wp_safe_redirect( add_query_arg( 'wriai_sub', $res['ok'] ? 'ok' : 'error', remove_query_arg( 'wriai_sub', $back ) ) );
	exit;
}
add_action( 'init', 'wriai_toolkit_subscribe_nojs', 20 );

/**
 * JS nhỏ (không jQuery) cho mọi form [data-wriai-subscribe]. Nạp trễ, chỉ chạy khi trang có form.
 */
function wriai_toolkit_subscribe_assets() {
	wp_enqueue_script( 'wriai-subscribe', WRIAI_TOOLKIT_URL . 'assets/subscribe.js', array(), WRIAI_TOOLKIT_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'wriai-subscribe',
		'wriaiSubscribe',
		array(
			'rest'  => esc_url_raw( rest_url( 'wriai/v1/subscribe' ) ),
			'ok'    => __( 'Đăng ký thành công. Cảm ơn bạn!', 'wriai-toolkit' ),
			'error' => __( 'Chưa gửi được, vui lòng thử lại.', 'wriai-toolkit' ),
			'flag'  => isset( $_GET['wriai_sub'] ) ? sanitize_key( $_GET['wriai_sub'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		)
	);
	wp_add_inline_style( 'wp-block-library', '.wriai-hp{position:absolute!important;left:-9999px!important;width:1px;height:1px;overflow:hidden}' );
}
add_action( 'wp_enqueue_scripts', 'wriai_toolkit_subscribe_assets' );

/**
 * Cột danh sách.
 *
 * @param array $cols Cột.
 */
function wriai_toolkit_subscriber_columns( $cols ) {
	return array(
		'cb'           => $cols['cb'],
		'title'        => __( 'Email / Điện thoại', 'wriai-toolkit' ),
		'wriai_type'   => __( 'Loại', 'wriai-toolkit' ),
		'wriai_source' => __( 'Form', 'wriai-toolkit' ),
		'wriai_page'   => __( 'Trang đăng ký', 'wriai-toolkit' ),
		'date'         => __( 'Thời gian', 'wriai-toolkit' ),
	);
}
add_filter( 'manage_wriai_subscriber_posts_columns', 'wriai_toolkit_subscriber_columns' );

/**
 * Giá trị cột.
 *
 * @param string $col Cột.
 * @param int    $id  ID.
 */
function wriai_toolkit_subscriber_column_value( $col, $id ) {
	if ( 'wriai_type' === $col ) {
		echo 'phone' === get_post_meta( $id, '_wriai_type', true ) ? esc_html__( 'Điện thoại', 'wriai-toolkit' ) : esc_html__( 'Email', 'wriai-toolkit' );
	} elseif ( 'wriai_source' === $col ) {
		echo esc_html( get_post_meta( $id, '_wriai_source', true ) );
	} elseif ( 'wriai_page' === $col ) {
		$url = get_post_meta( $id, '_wriai_page', true );
		if ( $url ) {
			printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $url ), esc_html( wp_parse_url( $url, PHP_URL_PATH ) ? wp_parse_url( $url, PHP_URL_PATH ) : '/' ) );
		}
	}
}
add_action( 'manage_wriai_subscriber_posts_custom_column', 'wriai_toolkit_subscriber_column_value', 10, 2 );

/**
 * Bản ghi riêng tư hiện như bình thường trong danh sách (không gắn nhãn "Riêng tư"), bỏ "Sửa nhanh".
 *
 * @param array   $actions Hành động.
 * @param WP_Post $post    Bài.
 */
function wriai_toolkit_subscriber_row_actions( $actions, $post ) {
	if ( 'wriai_subscriber' === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'], $actions['view'] );
	}
	return $actions;
}
add_filter( 'post_row_actions', 'wriai_toolkit_subscriber_row_actions', 10, 2 );

/**
 * Bỏ nhãn "— Riêng tư" sau tiêu đề.
 *
 * @param array   $states Nhãn.
 * @param WP_Post $post   Bài.
 */
function wriai_toolkit_subscriber_states( $states, $post ) {
	if ( 'wriai_subscriber' === $post->post_type ) {
		unset( $states['private'] );
	}
	return $states;
}
add_filter( 'display_post_states', 'wriai_toolkit_subscriber_states', 10, 2 );

/**
 * Nút "Xuất CSV" trên đầu danh sách.
 *
 * @param string $which top|bottom.
 */
function wriai_toolkit_subscriber_export_button( $which ) {
	if ( 'top' !== $which || 'wriai_subscriber' !== get_current_screen()->post_type || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=wriai_subscribers_csv' ), 'wriai_subscribers_csv' );
	printf( '<div class="alignleft actions"><a class="button" href="%s">%s</a></div>', esc_url( $url ), esc_html__( 'Xuất CSV', 'wriai-toolkit' ) );
}
add_action( 'manage_posts_extra_tablenav', 'wriai_toolkit_subscriber_export_button' );

/**
 * Tải CSV toàn bộ người đăng ký (UTF-8 có BOM để Excel đọc đúng tiếng Việt).
 */
function wriai_toolkit_subscribers_csv() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Bạn không có quyền.', 'wriai-toolkit' ) );
	}
	check_admin_referer( 'wriai_subscribers_csv' );
	$ids = get_posts(
		array(
			'post_type'      => 'wriai_subscriber',
			'post_status'    => 'private',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=nguoi-dang-ky-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fputcsv( $out, array( 'contact', 'type', 'source', 'page', 'date' ) );
	foreach ( $ids as $id ) {
		fputcsv(
			$out,
			array(
				get_the_title( $id ),
				get_post_meta( $id, '_wriai_type', true ),
				get_post_meta( $id, '_wriai_source', true ),
				get_post_meta( $id, '_wriai_page', true ),
				get_the_date( 'Y-m-d H:i', $id ),
			)
		);
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
add_action( 'admin_post_wriai_subscribers_csv', 'wriai_toolkit_subscribers_csv' );
