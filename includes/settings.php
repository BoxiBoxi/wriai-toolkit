<?php
/**
 * Trang cài đặt: thông tin doanh nghiệp, kênh liên hệ, email nhận lead.
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Giá trị mặc định.
 */
function wriai_toolkit_defaults() {
	return array(
		'business_name'  => get_bloginfo( 'name' ),
		'business_type'  => 'LocalBusiness',
		'phone'          => '',
		'zalo'           => '',
		'messenger'      => '',
		'email'          => get_option( 'admin_email' ),
		'address'        => '',
		'city'           => '',
		'hours'          => '',
		'lead_email'     => get_option( 'admin_email' ),
		'floating'       => 1,
		'mobile_bar'     => 1,
		'schema'         => 1,
		'aff_rel'        => 1,
		'aff_disclosure' => 'auto',
		'aff_disclosure_text' => __( 'Bài viết có chứa liên kết tiếp thị. Chúng tôi có thể nhận hoa hồng khi bạn mua qua liên kết, không làm thay đổi giá bạn trả.', 'wriai-toolkit' ),
	);
}

/**
 * Lấy một tuỳ chọn (hoặc tất cả).
 *
 * @param string|null $key Khoá.
 * @return mixed
 */
function wriai_toolkit_opt( $key = null ) {
	$opts = wp_parse_args( (array) get_option( 'wriai_toolkit', array() ), wriai_toolkit_defaults() );
	if ( null === $key ) {
		return $opts;
	}
	return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
}

/**
 * Số điện thoại chỉ còn chữ số (và dấu + đầu).
 *
 * @param string $phone Số điện thoại hiển thị.
 */
function wriai_toolkit_tel( $phone ) {
	$phone = preg_replace( '/[^0-9+]/', '', (string) $phone );
	return $phone;
}

/**
 * Các loại hình doanh nghiệp cho schema.
 */
function wriai_toolkit_business_types() {
	return array(
		'LocalBusiness'              => __( 'Doanh nghiệp địa phương (chung)', 'wriai-toolkit' ),
		'Organization'               => __( 'Website / blog (review, tin tức)', 'wriai-toolkit' ),
		'HomeAndConstructionBusiness' => __( 'Thi công / sửa chữa nhà', 'wriai-toolkit' ),
		'Electrician'                => __( 'Điện', 'wriai-toolkit' ),
		'Plumber'                    => __( 'Điện nước', 'wriai-toolkit' ),
		'GeneralContractor'          => __( 'Nhà thầu xây dựng', 'wriai-toolkit' ),
		'ProfessionalService'        => __( 'Dịch vụ chuyên môn (kế toán, in ấn…)', 'wriai-toolkit' ),
		'Store'                      => __( 'Cửa hàng', 'wriai-toolkit' ),
		'MedicalClinic'              => __( 'Phòng khám', 'wriai-toolkit' ),
		'DaySpa'                     => __( 'Spa', 'wriai-toolkit' ),
		'NailSalon'                  => __( 'Tiệm nail', 'wriai-toolkit' ),
		'DrivingSchool'              => __( 'Trường lái xe', 'wriai-toolkit' ),
		'EducationalOrganization'    => __( 'Trung tâm đào tạo', 'wriai-toolkit' ),
	);
}

/**
 * Menu + đăng ký setting.
 */
function wriai_toolkit_admin_menu() {
	add_menu_page(
		__( 'Wriai Toolkit', 'wriai-toolkit' ),
		__( 'Wriai', 'wriai-toolkit' ),
		'manage_options',
		'wriai-toolkit',
		'wriai_toolkit_settings_page',
		'dashicons-store',
		58
	);
}
add_action( 'admin_menu', 'wriai_toolkit_admin_menu' );

/**
 * Đăng ký setting với hàm làm sạch.
 */
function wriai_toolkit_register_setting() {
	register_setting(
		'wriai_toolkit',
		'wriai_toolkit',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'wriai_toolkit_sanitize',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'wriai_toolkit_register_setting' );

/**
 * Làm sạch dữ liệu cài đặt.
 *
 * @param array $in Dữ liệu gửi lên.
 */
function wriai_toolkit_sanitize( $in ) {
	$in  = (array) $in;
	$out = array();
	foreach ( array( 'business_name', 'phone', 'zalo', 'messenger', 'address', 'city', 'hours' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
	}
	$out['email']      = isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
	$out['lead_email'] = isset( $in['lead_email'] ) ? sanitize_email( $in['lead_email'] ) : '';
	$types             = wriai_toolkit_business_types();
	$out['business_type'] = ( isset( $in['business_type'] ) && isset( $types[ $in['business_type'] ] ) ) ? $in['business_type'] : 'LocalBusiness';
	foreach ( array( 'floating', 'mobile_bar', 'schema', 'aff_rel' ) as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}
	$out['aff_disclosure']      = ( isset( $in['aff_disclosure'] ) && 'auto' === $in['aff_disclosure'] ) ? 'auto' : 'off';
	$out['aff_disclosure_text'] = isset( $in['aff_disclosure_text'] ) ? sanitize_textarea_field( $in['aff_disclosure_text'] ) : '';
	return $out;
}

/**
 * Trang cài đặt.
 */
function wriai_toolkit_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o     = wriai_toolkit_opt();
	$field = function ( $key, $label, $type = 'text', $help = '' ) use ( $o ) {
		printf(
			'<tr><th scope="row"><label for="wt-%1$s">%2$s</label></th><td><input type="%3$s" id="wt-%1$s" name="wriai_toolkit[%1$s]" value="%4$s" class="regular-text">%5$s</td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $o[ $key ] ),
			$help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
		);
	};
	$check = function ( $key, $label ) use ( $o ) {
		printf(
			'<label style="display:block;margin-bottom:6px"><input type="checkbox" name="wriai_toolkit[%1$s]" value="1" %2$s> %3$s</label>',
			esc_attr( $key ),
			checked( 1, (int) $o[ $key ], false ),
			esc_html( $label )
		);
	};
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Wriai Toolkit', 'wriai-toolkit' ); ?></h1>
		<p><?php esc_html_e( 'Thông tin này dùng cho nút liên hệ nổi, form báo giá và schema LocalBusiness (giúp Google hiểu doanh nghiệp của bạn).', 'wriai-toolkit' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'wriai_toolkit' ); ?>
			<h2 class="title"><?php esc_html_e( 'Doanh nghiệp', 'wriai-toolkit' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$field( 'business_name', __( 'Tên doanh nghiệp', 'wriai-toolkit' ) );
				?>
				<tr><th scope="row"><label for="wt-business_type"><?php esc_html_e( 'Loại hình', 'wriai-toolkit' ); ?></label></th><td>
					<select id="wt-business_type" name="wriai_toolkit[business_type]">
						<?php foreach ( wriai_toolkit_business_types() as $val => $label ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $o['business_type'], $val ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td></tr>
				<?php
				$field( 'address', __( 'Địa chỉ', 'wriai-toolkit' ) );
				$field( 'city', __( 'Tỉnh / Thành phố', 'wriai-toolkit' ) );
				$field( 'hours', __( 'Giờ mở cửa', 'wriai-toolkit' ), 'text', __( 'Ví dụ: 7:00 – 21:00, cả Chủ nhật', 'wriai-toolkit' ) );
				$field( 'email', __( 'Email liên hệ', 'wriai-toolkit' ), 'email' );
				?>
			</table>

			<h2 class="title"><?php esc_html_e( 'Kênh liên hệ', 'wriai-toolkit' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$field( 'phone', __( 'Hotline', 'wriai-toolkit' ), 'text', __( 'Ví dụ: 0987 654 321', 'wriai-toolkit' ) );
				$field( 'zalo', __( 'Zalo', 'wriai-toolkit' ), 'text', __( 'Số điện thoại Zalo hoặc link zalo.me/…', 'wriai-toolkit' ) );
				$field( 'messenger', __( 'Messenger', 'wriai-toolkit' ), 'text', __( 'Tên trang Facebook (phần sau facebook.com/) hoặc link m.me/…', 'wriai-toolkit' ) );
				?>
				<tr><th scope="row"><?php esc_html_e( 'Hiển thị', 'wriai-toolkit' ); ?></th><td>
					<?php
					$check( 'floating', __( 'Nút Zalo / Messenger / Hotline nổi góc phải (máy tính)', 'wriai-toolkit' ) );
					$check( 'mobile_bar', __( 'Thanh Gọi ngay / Zalo / Báo giá ở đáy màn hình (điện thoại)', 'wriai-toolkit' ) );
					?>
				</td></tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'Form báo giá & SEO', 'wriai-toolkit' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php $field( 'lead_email', __( 'Email nhận yêu cầu báo giá', 'wriai-toolkit' ), 'email' ); ?>
				<tr><th scope="row"><?php esc_html_e( 'Schema', 'wriai-toolkit' ); ?></th><td>
					<?php $check( 'schema', __( 'Xuất schema LocalBusiness (tự tắt khi đã có Yoast SEO hoặc Rank Math)', 'wriai-toolkit' ) ); ?>
				</td></tr>
			</table>
			<h2 class="title"><?php esc_html_e( 'Tiếp thị liên kết (affiliate)', 'wriai-toolkit' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><?php esc_html_e( 'Link affiliate', 'wriai-toolkit' ); ?></th><td>
					<?php $check( 'aff_rel', __( 'Tự gắn rel="sponsored nofollow" và mở tab mới cho link Shopee, Lazada, Tiki, TikTok Shop, Amazon, AccessTrade và link /go/', 'wriai-toolkit' ) ); ?>
					<p class="description"><?php printf( /* translators: %s: admin link. */ esc_html__( 'Tạo link rút gọn có đếm click ở %s.', 'wriai-toolkit' ), '<a href="' . esc_url( admin_url( 'edit.php?post_type=wriai_link' ) ) . '">' . esc_html__( 'Wriai → Link /go/', 'wriai-toolkit' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				</td></tr>
				<tr><th scope="row"><label for="wt-aff_disclosure_text"><?php esc_html_e( 'Thông báo tiếp thị liên kết', 'wriai-toolkit' ); ?></label></th><td>
					<label style="display:block;margin-bottom:6px"><input type="checkbox" name="wriai_toolkit[aff_disclosure]" value="auto" <?php checked( 'auto', $o['aff_disclosure'] ); ?>> <?php esc_html_e( 'Tự chèn đầu bài có link affiliate (bài viết bằng Wriai đã có sẵn thì không chèn trùng)', 'wriai-toolkit' ); ?></label>
					<textarea id="wt-aff_disclosure_text" name="wriai_toolkit[aff_disclosure_text]" rows="3" class="large-text"><?php echo esc_textarea( $o['aff_disclosure_text'] ); ?></textarea>
				</td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
