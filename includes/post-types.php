<?php
/**
 * Loại nội dung: Dịch vụ, Dự án; phân loại: Khu vực, Loại dự án.
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Đăng ký CPT, taxonomy và meta.
 */
function wriai_toolkit_register_content_types() {
	register_post_type(
		'wriai_service',
		array(
			'labels'        => array(
				'name'          => __( 'Dịch vụ', 'wriai-toolkit' ),
				'singular_name' => __( 'Dịch vụ', 'wriai-toolkit' ),
				'add_new_item'  => __( 'Thêm dịch vụ', 'wriai-toolkit' ),
				'edit_item'     => __( 'Sửa dịch vụ', 'wriai-toolkit' ),
				'all_items'     => __( 'Tất cả dịch vụ', 'wriai-toolkit' ),
				'menu_name'     => __( 'Dịch vụ', 'wriai-toolkit' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'dich-vu',
			'rewrite'       => array( 'slug' => 'dich-vu', 'with_front' => false ),
			'menu_icon'     => 'dashicons-hammer',
			'menu_position' => 21,
			'hierarchical'  => false,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
		)
	);

	register_post_type(
		'wriai_project',
		array(
			'labels'        => array(
				'name'          => __( 'Dự án', 'wriai-toolkit' ),
				'singular_name' => __( 'Dự án', 'wriai-toolkit' ),
				'add_new_item'  => __( 'Thêm dự án', 'wriai-toolkit' ),
				'edit_item'     => __( 'Sửa dự án', 'wriai-toolkit' ),
				'all_items'     => __( 'Tất cả dự án', 'wriai-toolkit' ),
				'menu_name'     => __( 'Dự án', 'wriai-toolkit' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'du-an',
			'rewrite'       => array( 'slug' => 'du-an', 'with_front' => false ),
			'menu_icon'     => 'dashicons-portfolio',
			'menu_position' => 22,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
		)
	);

	register_taxonomy(
		'wriai_area',
		array( 'wriai_service', 'wriai_project' ),
		array(
			'labels'            => array(
				'name'          => __( 'Khu vực', 'wriai-toolkit' ),
				'singular_name' => __( 'Khu vực', 'wriai-toolkit' ),
				'add_new_item'  => __( 'Thêm khu vực', 'wriai-toolkit' ),
				'search_items'  => __( 'Tìm khu vực', 'wriai-toolkit' ),
			),
			'description'       => __( 'Quận/huyện/tỉnh phục vụ. Mỗi khu vực có một trang riêng tại /khu-vuc/ten-khu-vuc/.', 'wriai-toolkit' ),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'khu-vuc', 'with_front' => false ),
		)
	);

	register_taxonomy(
		'wriai_project_cat',
		array( 'wriai_project' ),
		array(
			'labels'            => array(
				'name'          => __( 'Loại dự án', 'wriai-toolkit' ),
				'singular_name' => __( 'Loại dự án', 'wriai-toolkit' ),
				'add_new_item'  => __( 'Thêm loại dự án', 'wriai-toolkit' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'loai-du-an', 'with_front' => false ),
		)
	);

	$meta = array(
		'wriai_service' => array( 'wriai_price_from' ),
		'wriai_project' => array( 'wriai_location', 'wriai_client', 'wriai_year', 'wriai_price', 'wriai_status', 'wriai_scale' ),
	);
	foreach ( $meta as $type => $keys ) {
		foreach ( $keys as $key ) {
			register_post_meta(
				$type,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}
}
add_action( 'init', 'wriai_toolkit_register_content_types', 5 );

/**
 * Nhãn các trường meta (dùng cho meta box).
 */
function wriai_toolkit_meta_fields() {
	return array(
		'wriai_service' => array(
			'wriai_price_from' => array( __( 'Giá từ', 'wriai-toolkit' ), __( 'Ví dụ: Từ 1.150.000đ/m² hoặc Liên hệ', 'wriai-toolkit' ) ),
		),
		'wriai_project' => array(
			'wriai_location' => array( __( 'Địa điểm', 'wriai-toolkit' ), __( 'Ví dụ: Long Biên, Hà Nội', 'wriai-toolkit' ) ),
			'wriai_client'   => array( __( 'Khách hàng', 'wriai-toolkit' ), __( 'Có thể để trống', 'wriai-toolkit' ) ),
			'wriai_year'     => array( __( 'Năm hoàn thành', 'wriai-toolkit' ), '' ),
			'wriai_price'    => array( __( 'Giá', 'wriai-toolkit' ), __( 'Ví dụ: Từ 4,2 tỷ hoặc 65–82 tr/m²', 'wriai-toolkit' ) ),
			'wriai_status'   => array( __( 'Trạng thái', 'wriai-toolkit' ), __( 'Ví dụ: Đang mở bán, Sắp mở bán, Đã bàn giao', 'wriai-toolkit' ) ),
			'wriai_scale'    => array( __( 'Quy mô', 'wriai-toolkit' ), __( 'Ví dụ: 1.200 căn, 32 ha', 'wriai-toolkit' ) ),
		),
	);
}

/**
 * Meta box đơn giản (hoạt động cả trong block editor).
 */
function wriai_toolkit_add_meta_boxes() {
	foreach ( wriai_toolkit_meta_fields() as $type => $fields ) {
		add_meta_box(
			'wriai-details',
			'wriai_service' === $type ? __( 'Thông tin dịch vụ', 'wriai-toolkit' ) : __( 'Thông tin dự án', 'wriai-toolkit' ),
			'wriai_toolkit_render_meta_box',
			$type,
			'side',
			'high',
			array( 'fields' => $fields )
		);
	}
}
add_action( 'add_meta_boxes', 'wriai_toolkit_add_meta_boxes' );

/**
 * In meta box.
 *
 * @param WP_Post $post Bài viết.
 * @param array   $box  Tham số box.
 */
function wriai_toolkit_render_meta_box( $post, $box ) {
	wp_nonce_field( 'wriai_meta_save', 'wriai_meta_nonce' );
	foreach ( $box['args']['fields'] as $key => $field ) {
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><br><input type="text" class="widefat" id="%1$s" name="%1$s" value="%3$s"><span class="description">%4$s</span></p>',
			esc_attr( $key ),
			esc_html( $field[0] ),
			esc_attr( get_post_meta( $post->ID, $key, true ) ),
			esc_html( $field[1] )
		);
	}
}

/**
 * Lưu meta box.
 *
 * @param int $post_id ID.
 */
function wriai_toolkit_save_meta( $post_id ) {
	if ( ! isset( $_POST['wriai_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wriai_meta_nonce'] ), 'wriai_meta_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$type   = get_post_type( $post_id );
	$fields = wriai_toolkit_meta_fields();
	if ( empty( $fields[ $type ] ) ) {
		return;
	}
	foreach ( array_keys( $fields[ $type ] ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
}
add_action( 'save_post', 'wriai_toolkit_save_meta' );
