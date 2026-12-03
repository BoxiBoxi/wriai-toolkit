<?php
/**
 * Render block Form báo giá.
 *
 * @package wriai-toolkit
 *
 * @var array $attributes Thuộc tính block.
 */

defined( 'ABSPATH' ) || exit;

$wt_variant  = ( isset( $attributes['variant'] ) && 'inline' === $attributes['variant'] ) ? 'inline' : 'full';
$wt_button   = ! empty( $attributes['buttonText'] ) ? $attributes['buttonText'] : __( 'Gửi yêu cầu', 'wriai-toolkit' );
$wt_show_svc = ! isset( $attributes['showService'] ) || $attributes['showService'];
$wt_show_ar  = ( ! isset( $attributes['showArea'] ) || $attributes['showArea'] ) && 'full' === $wt_variant;
$wt_show_msg = ( ! isset( $attributes['showMessage'] ) || $attributes['showMessage'] ) && 'full' === $wt_variant;
$wt_uid      = wp_unique_id( 'wqf-' );

$wt_services = array();
if ( $wt_show_svc && post_type_exists( 'wriai_service' ) ) {
	$wt_services = get_posts(
		array(
			'post_type'      => 'wriai_service',
			'posts_per_page' => 30,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
}
$wt_areas = array();
if ( $wt_show_ar && taxonomy_exists( 'wriai_area' ) ) {
	$wt_areas = get_terms( array( 'taxonomy' => 'wriai_area', 'hide_empty' => false, 'number' => 60 ) );
	if ( is_wp_error( $wt_areas ) ) {
		$wt_areas = array();
	}
}

// Kết quả khi gửi form không có JavaScript.
$wt_status = isset( $_GET['wriai_lead'] ) ? sanitize_key( $_GET['wriai_lead'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$wt_msg    = '';
if ( 'ok' === $wt_status ) {
	$wt_msg = __( 'Cảm ơn bạn! Chúng tôi sẽ gọi lại sớm.', 'wriai-toolkit' );
} elseif ( 'error' === $wt_status ) {
	$wt_msg = __( 'Chưa gửi được. Vui lòng kiểm tra số điện thoại hoặc gọi hotline.', 'wriai-toolkit' );
}

$wt_wrapper = get_block_wrapper_attributes( array( 'class' => 'wriai-qf is-' . $wt_variant ) );
?>
<div <?php echo $wt_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<form class="wriai-qf__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-endpoint="<?php echo esc_url( rest_url( 'wriai/v1/lead' ) ); ?>" novalidate>
		<input type="hidden" name="action" value="wriai_lead">
		<input type="hidden" name="wriai_ts" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="page_url" value="">
		<div class="wriai-qf__hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

		<div class="wriai-qf__grid">
			<p class="wriai-qf__field">
				<label for="<?php echo esc_attr( $wt_uid ); ?>-name"><?php esc_html_e( 'Họ tên', 'wriai-toolkit' ); ?></label>
				<input id="<?php echo esc_attr( $wt_uid ); ?>-name" type="text" name="name" autocomplete="name" placeholder="<?php esc_attr_e( 'Họ tên', 'wriai-toolkit' ); ?>">
			</p>
			<p class="wriai-qf__field">
				<label for="<?php echo esc_attr( $wt_uid ); ?>-phone"><?php esc_html_e( 'Số điện thoại *', 'wriai-toolkit' ); ?></label>
				<input id="<?php echo esc_attr( $wt_uid ); ?>-phone" type="tel" name="phone" required autocomplete="tel" inputmode="tel" placeholder="<?php esc_attr_e( 'Số điện thoại', 'wriai-toolkit' ); ?>">
			</p>
			<?php if ( $wt_show_svc ) : ?>
				<p class="wriai-qf__field">
					<label for="<?php echo esc_attr( $wt_uid ); ?>-service"><?php esc_html_e( 'Dịch vụ quan tâm', 'wriai-toolkit' ); ?></label>
					<?php if ( $wt_services ) : ?>
						<select id="<?php echo esc_attr( $wt_uid ); ?>-service" name="service">
							<option value=""><?php esc_html_e( 'Chọn dịch vụ', 'wriai-toolkit' ); ?></option>
							<?php foreach ( $wt_services as $wt_sid ) : ?>
								<option <?php selected( is_singular( 'wriai_service' ) && get_queried_object_id() === $wt_sid ); ?>><?php echo esc_html( get_the_title( $wt_sid ) ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input id="<?php echo esc_attr( $wt_uid ); ?>-service" type="text" name="service" placeholder="<?php esc_attr_e( 'Dịch vụ quan tâm', 'wriai-toolkit' ); ?>">
					<?php endif; ?>
				</p>
			<?php endif; ?>
			<?php if ( $wt_show_ar && $wt_areas ) : ?>
				<p class="wriai-qf__field">
					<label for="<?php echo esc_attr( $wt_uid ); ?>-area"><?php esc_html_e( 'Khu vực', 'wriai-toolkit' ); ?></label>
					<select id="<?php echo esc_attr( $wt_uid ); ?>-area" name="area">
						<option value=""><?php esc_html_e( 'Chọn khu vực', 'wriai-toolkit' ); ?></option>
						<?php foreach ( $wt_areas as $wt_term ) : ?>
							<option <?php selected( is_tax( 'wriai_area', $wt_term->term_id ) ); ?>><?php echo esc_html( $wt_term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php endif; ?>
			<?php if ( $wt_show_msg ) : ?>
				<p class="wriai-qf__field is-wide">
					<label for="<?php echo esc_attr( $wt_uid ); ?>-message"><?php esc_html_e( 'Mô tả nhu cầu', 'wriai-toolkit' ); ?></label>
					<textarea id="<?php echo esc_attr( $wt_uid ); ?>-message" name="message" rows="3" placeholder="<?php esc_attr_e( 'Diện tích, thời gian mong muốn, ngân sách…', 'wriai-toolkit' ); ?>"></textarea>
				</p>
			<?php endif; ?>
			<p class="wriai-qf__submit">
				<button type="submit" class="wp-element-button"><?php echo esc_html( $wt_button ); ?></button>
			</p>
		</div>
		<p class="wriai-qf__msg<?php echo 'ok' === $wt_status ? ' is-ok' : ( $wt_msg ? ' is-error' : '' ); ?>" role="status" aria-live="polite"><?php echo esc_html( $wt_msg ); ?></p>
		<?php if ( 'full' === $wt_variant ) : ?>
			<p class="wriai-qf__note"><?php esc_html_e( 'Thông tin được bảo mật, chỉ dùng để liên hệ tư vấn.', 'wriai-toolkit' ); ?></p>
		<?php endif; ?>
	</form>
</div>
