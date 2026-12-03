<?php
/**
 * Plugin Name: Wriai Toolkit
 * Description: Tính năng cho site Việt Nam: Dịch vụ, Dự án, Khu vực phục vụ, form báo giá (lưu khách liên hệ), nút Zalo/Hotline/Messenger nổi, schema LocalBusiness; link affiliate /go/, rel sponsored, đánh giá sản phẩm và schema Review. Dùng chung cho các theme Wriai.
 * Version: 0.3.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: Wriai
 * License: GPLv2 or later
 * Text Domain: wriai-toolkit
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WRIAI_TOOLKIT_VERSION', '0.3.0' );
define( 'WRIAI_TOOLKIT_FILE', __FILE__ );
define( 'WRIAI_TOOLKIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WRIAI_TOOLKIT_URL', plugin_dir_url( __FILE__ ) );

require_once WRIAI_TOOLKIT_DIR . 'includes/settings.php';
require_once WRIAI_TOOLKIT_DIR . 'includes/post-types.php';
require_once WRIAI_TOOLKIT_DIR . 'includes/leads.php';
require_once WRIAI_TOOLKIT_DIR . 'includes/subscribers.php';
require_once WRIAI_TOOLKIT_DIR . 'includes/quote-form.php';
require_once WRIAI_TOOLKIT_DIR . 'includes/floating-contact.php';
require_once WRIAI_TOOLKIT_DIR . 'includes/schema.php';
require_once WRIAI_TOOLKIT_DIR . 'includes/affiliate.php';

/**
 * Kích hoạt: đăng ký CPT rồi flush rewrite để /dich-vu/, /du-an/, /khu-vuc/ chạy ngay.
 */
function wriai_toolkit_activate() {
	wriai_toolkit_register_content_types();
	wriai_toolkit_register_links();
	flush_rewrite_rules();
	update_option( 'wriai_toolkit_rewrite', WRIAI_TOOLKIT_VERSION );
}
register_activation_hook( __FILE__, 'wriai_toolkit_activate' );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
