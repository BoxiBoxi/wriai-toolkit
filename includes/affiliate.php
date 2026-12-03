<?php
/**
 * Tiếp thị liên kết (affiliate):
 * - Link rút gọn /go/<slug> có đếm click (CPT wriai_link).
 * - Tự gắn rel="sponsored nofollow" cho link affiliate (Shopee, Lazada, Tiki, TikTok Shop, Amazon, AccessTrade…).
 * - Thông báo tiếp thị liên kết tự chèn đầu bài có link affiliate.
 * - Hộp "Đánh giá" (điểm /10, tên sản phẩm, kết luận) và schema Review.
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

/** Đường dẫn gốc của link rút gọn. */
function wriai_toolkit_go_base() {
	return (string) apply_filters( 'wriai_toolkit_go_base', 'go' );
}

/**
 * Tên miền affiliate được gắn rel="sponsored nofollow". Thêm bằng filter wriai_toolkit_affiliate_domains.
 */
function wriai_toolkit_affiliate_domains() {
	return (array) apply_filters(
		'wriai_toolkit_affiliate_domains',
		array( 'shopee.vn', 'shope.ee', 'lazada.vn', 'lzd.co', 'tiki.vn', 'ti.ki', 'tiktok.com', 'amazon.com', 'amzn.to', 'isclix.com', 'accesstrade.vn', 'etsy.com', 'click.adpia.vn' )
	);
}

/**
 * Link có phải link affiliate không (link /go/ của site hoặc tên miền trong danh sách).
 *
 * @param string $href URL.
 */
function wriai_toolkit_is_affiliate_url( $href ) {
	$href = (string) $href;
	if ( '' === $href ) {
		return false;
	}
	$go = trailingslashit( home_url( '/' . wriai_toolkit_go_base() ) );
	if ( 0 === strpos( $href, $go ) || 0 === strpos( $href, '/' . wriai_toolkit_go_base() . '/' ) ) {
		return true;
	}
	$host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
	if ( '' === $host ) {
		return false;
	}
	foreach ( wriai_toolkit_affiliate_domains() as $domain ) {
		if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
			return true;
		}
	}
	return false;
}

/* ---------------------------------------------------------------------------
 * Link rút gọn /go/<slug>
 * ------------------------------------------------------------------------ */

/**
 * CPT link + rewrite /go/<slug>.
 */
function wriai_toolkit_register_links() {
	register_post_type(
		'wriai_link',
		array(
			'labels'       => array(
				'name'          => __( 'Link affiliate', 'wriai-toolkit' ),
				'singular_name' => __( 'Link affiliate', 'wriai-toolkit' ),
				'add_new_item'  => __( 'Thêm link affiliate', 'wriai-toolkit' ),
				'edit_item'     => __( 'Sửa link affiliate', 'wriai-toolkit' ),
				'menu_name'     => __( 'Link /go/', 'wriai-toolkit' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => 'wriai-toolkit',
			'supports'     => array( 'title' ),
			'map_meta_cap' => true,
		)
	);
	add_rewrite_tag( '%wriai_go%', '([^/]+)' );
	add_rewrite_rule( '^' . preg_quote( wriai_toolkit_go_base(), '/' ) . '/([^/]+)/?$', 'index.php?wriai_go=$matches[1]', 'top' );
}
add_action( 'init', 'wriai_toolkit_register_links' );

/**
 * Plugin cập nhật mà không kích hoạt lại: flush rewrite một lần cho /go/.
 */
function wriai_toolkit_maybe_flush() {
	if ( get_option( 'wriai_toolkit_rewrite' ) !== WRIAI_TOOLKIT_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'wriai_toolkit_rewrite', WRIAI_TOOLKIT_VERSION );
	}
}
add_action( 'init', 'wriai_toolkit_maybe_flush', 99 );

/**
 * Chuyển hướng /go/<slug> tới link đích, đếm click.
 */
function wriai_toolkit_go_redirect() {
	$slug = get_query_var( 'wriai_go' );
	if ( '' === $slug ) {
		return;
	}
	$link = get_page_by_path( sanitize_title( $slug ), OBJECT, 'wriai_link' );
	$url  = $link && 'publish' === $link->post_status ? (string) get_post_meta( $link->ID, 'wriai_link_url', true ) : '';
	if ( '' === $url ) {
		status_header( 404 );
		nocache_headers();
		return;
	}
	update_post_meta( $link->ID, 'wriai_link_clicks', (int) get_post_meta( $link->ID, 'wriai_link_clicks', true ) + 1 );
	header( 'X-Robots-Tag: noindex, nofollow', true );
	nocache_headers();
	wp_redirect( $url, 302, 'Wriai Toolkit' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- link đích là trang bán hàng bên ngoài.
	exit;
}
add_action( 'template_redirect', 'wriai_toolkit_go_redirect', 1 );

/**
 * Ô nhập link đích.
 */
function wriai_toolkit_link_metabox() {
	add_meta_box( 'wriai-link', __( 'Link đích', 'wriai-toolkit' ), 'wriai_toolkit_link_metabox_html', 'wriai_link', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'wriai_toolkit_link_metabox' );

/**
 * HTML ô nhập link đích.
 *
 * @param WP_Post $post Link.
 */
function wriai_toolkit_link_metabox_html( $post ) {
	wp_nonce_field( 'wriai_link', 'wriai_link_nonce' );
	$short = $post->post_name ? home_url( '/' . wriai_toolkit_go_base() . '/' . $post->post_name . '/' ) : '';
	?>
	<p><label for="wriai-link-url"><strong><?php esc_html_e( 'Link affiliate (Shopee, Lazada, Tiki, Amazon…)', 'wriai-toolkit' ); ?></strong></label></p>
	<input type="url" id="wriai-link-url" name="wriai_link_url" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, 'wriai_link_url', true ) ); ?>" class="large-text" placeholder="https://s.shopee.vn/...">
	<?php if ( $short ) : ?>
		<p><?php esc_html_e( 'Link rút gọn để chèn vào bài:', 'wriai-toolkit' ); ?> <code><?php echo esc_html( $short ); ?></code></p>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'Lưu để có link rút gọn. Tiêu đề dùng làm đường dẫn, ví dụ "robot-aero-x9" thành /go/robot-aero-x9/.', 'wriai-toolkit' ); ?></p>
	<?php endif; ?>
	<p class="description"><?php printf( /* translators: %d: clicks. */ esc_html__( 'Lượt click: %d', 'wriai-toolkit' ), (int) get_post_meta( $post->ID, 'wriai_link_clicks', true ) ); ?></p>
	<?php
}

/**
 * Lưu link đích.
 *
 * @param int $post_id Link.
 */
function wriai_toolkit_save_link( $post_id ) {
	if ( ! isset( $_POST['wriai_link_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wriai_link_nonce'] ), 'wriai_link' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, 'wriai_link_url', isset( $_POST['wriai_link_url'] ) ? esc_url_raw( wp_unslash( $_POST['wriai_link_url'] ) ) : '' );
}
add_action( 'save_post_wriai_link', 'wriai_toolkit_save_link' );

/**
 * Cột Link rút gọn / Đích / Click trong danh sách.
 *
 * @param array $cols Cột.
 */
function wriai_toolkit_link_columns( $cols ) {
	return array(
		'cb'           => $cols['cb'],
		'title'        => __( 'Tên', 'wriai-toolkit' ),
		'wriai_short'  => __( 'Link rút gọn', 'wriai-toolkit' ),
		'wriai_target' => __( 'Link đích', 'wriai-toolkit' ),
		'wriai_clicks' => __( 'Click', 'wriai-toolkit' ),
	);
}
add_filter( 'manage_wriai_link_posts_columns', 'wriai_toolkit_link_columns' );

/**
 * Nội dung các cột.
 *
 * @param string $col     Cột.
 * @param int    $post_id Link.
 */
function wriai_toolkit_link_column( $col, $post_id ) {
	if ( 'wriai_short' === $col ) {
		echo '<code>/' . esc_html( wriai_toolkit_go_base() . '/' . get_post_field( 'post_name', $post_id ) ) . '/</code>';
	} elseif ( 'wriai_target' === $col ) {
		$url = (string) get_post_meta( $post_id, 'wriai_link_url', true );
		echo '<span title="' . esc_attr( $url ) . '">' . esc_html( (string) wp_parse_url( $url, PHP_URL_HOST ) ) . '</span>';
	} elseif ( 'wriai_clicks' === $col ) {
		echo (int) get_post_meta( $post_id, 'wriai_link_clicks', true );
	}
}
add_action( 'manage_wriai_link_posts_custom_column', 'wriai_toolkit_link_column', 10, 2 );

/* ---------------------------------------------------------------------------
 * rel="sponsored nofollow" + thông báo tiếp thị liên kết
 * ------------------------------------------------------------------------ */

/**
 * Gắn rel="sponsored nofollow noopener" và mở tab mới cho link affiliate trong bài.
 *
 * @param string $content Nội dung bài.
 */
function wriai_toolkit_affiliate_rel( $content ) {
	if ( ! wriai_toolkit_opt( 'aff_rel' ) || false === stripos( $content, '<a ' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $content;
	}
	$tags = new WP_HTML_Tag_Processor( $content );
	while ( $tags->next_tag( 'a' ) ) {
		if ( ! wriai_toolkit_is_affiliate_url( (string) $tags->get_attribute( 'href' ) ) ) {
			continue;
		}
		$rel = preg_split( '/\s+/', strtolower( trim( (string) $tags->get_attribute( 'rel' ) ) ) );
		$rel = array_unique( array_filter( array_merge( $rel, array( 'sponsored', 'nofollow', 'noopener' ) ) ) );
		$tags->set_attribute( 'rel', implode( ' ', $rel ) );
		$tags->set_attribute( 'target', '_blank' );
	}
	return $tags->get_updated_html();
}
add_filter( 'the_content', 'wriai_toolkit_affiliate_rel', 20 );

/**
 * Bài có link affiliate không.
 *
 * @param string $content Nội dung.
 */
function wriai_toolkit_has_affiliate_links( $content ) {
	if ( false !== strpos( $content, 'data-wriai-aff' ) ) {
		return true;
	}
	if ( ! preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', $content, $m ) ) {
		return false;
	}
	foreach ( $m[1] as $href ) {
		if ( wriai_toolkit_is_affiliate_url( html_entity_decode( $href ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Chèn thông báo tiếp thị liên kết đầu bài có link affiliate (bài Wriai đã có sẵn thông báo thì bỏ qua).
 *
 * @param string $content Nội dung bài.
 */
function wriai_toolkit_affiliate_disclosure( $content ) {
	if ( 'auto' !== wriai_toolkit_opt( 'aff_disclosure' ) || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( false !== strpos( $content, 'data-wriai-aff="disclosure"' ) || false !== strpos( $content, 'wriai-disclosure' ) || ! wriai_toolkit_has_affiliate_links( $content ) ) {
		return $content;
	}
	$text = trim( (string) wriai_toolkit_opt( 'aff_disclosure_text' ) );
	return $text ? '<p class="wriai-disclosure">' . esc_html( $text ) . '</p>' . $content : $content;
}
add_filter( 'the_content', 'wriai_toolkit_affiliate_disclosure', 9 );

/* ---------------------------------------------------------------------------
 * Đánh giá (điểm /10) + schema Review
 * ------------------------------------------------------------------------ */

/**
 * Meta đánh giá cho bài viết (có trong REST để theme/app đọc được).
 */
function wriai_toolkit_register_review_meta() {
	$args = array(
		'show_in_rest'  => true,
		'single'        => true,
		'auth_callback' => static function () {
			return current_user_can( 'edit_posts' );
		},
	);
	register_post_meta( 'post', 'wriai_rating', $args + array( 'type' => 'number' ) );
	register_post_meta( 'post', 'wriai_review_item', $args + array( 'type' => 'string' ) );
	register_post_meta( 'post', 'wriai_review_verdict', $args + array( 'type' => 'string' ) );
}
add_action( 'init', 'wriai_toolkit_register_review_meta' );

/**
 * Điểm đánh giá của bài (0–10), null nếu chưa chấm.
 *
 * @param int|null $post_id Bài.
 * @return float|null
 */
function wriai_toolkit_rating( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$raw     = get_post_meta( (int) $post_id, 'wriai_rating', true );
	if ( '' === $raw || null === $raw ) {
		return null;
	}
	return max( 0, min( 10, round( (float) $raw, 1 ) ) );
}

/**
 * Hộp "Đánh giá" ở cột phải trình soạn thảo.
 */
function wriai_toolkit_review_metabox() {
	add_meta_box( 'wriai-review', __( 'Đánh giá sản phẩm', 'wriai-toolkit' ), 'wriai_toolkit_review_metabox_html', 'post', 'side' );
}
add_action( 'add_meta_boxes', 'wriai_toolkit_review_metabox' );

/**
 * HTML hộp đánh giá.
 *
 * @param WP_Post $post Bài.
 */
function wriai_toolkit_review_metabox_html( $post ) {
	wp_nonce_field( 'wriai_review', 'wriai_review_nonce' );
	$rating = get_post_meta( $post->ID, 'wriai_rating', true );
	?>
	<p><label for="wriai-rating"><?php esc_html_e( 'Điểm (0–10)', 'wriai-toolkit' ); ?></label><br>
		<input type="number" id="wriai-rating" name="wriai_rating" value="<?php echo esc_attr( (string) $rating ); ?>" min="0" max="10" step="0.1" style="width:100%"></p>
	<p><label for="wriai-review-item"><?php esc_html_e( 'Tên sản phẩm được đánh giá', 'wriai-toolkit' ); ?></label><br>
		<input type="text" id="wriai-review-item" name="wriai_review_item" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, 'wriai_review_item', true ) ); ?>" style="width:100%"></p>
	<p><label for="wriai-review-verdict"><?php esc_html_e( 'Kết luận ngắn', 'wriai-toolkit' ); ?></label><br>
		<textarea id="wriai-review-verdict" name="wriai_review_verdict" rows="3" style="width:100%"><?php echo esc_textarea( (string) get_post_meta( $post->ID, 'wriai_review_verdict', true ) ); ?></textarea></p>
	<p class="description"><?php esc_html_e( 'Có điểm thì theme hiện huy hiệu điểm và Google có thể hiện sao đánh giá (schema Review).', 'wriai-toolkit' ); ?></p>
	<?php
}

/**
 * Lưu hộp đánh giá.
 *
 * @param int $post_id Bài.
 */
function wriai_toolkit_save_review( $post_id ) {
	if ( ! isset( $_POST['wriai_review_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wriai_review_nonce'] ), 'wriai_review' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$rating = isset( $_POST['wriai_rating'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['wriai_rating'] ) ) ) : '';
	if ( '' === $rating ) {
		delete_post_meta( $post_id, 'wriai_rating' );
	} else {
		update_post_meta( $post_id, 'wriai_rating', max( 0, min( 10, round( (float) str_replace( ',', '.', $rating ), 1 ) ) ) );
	}
	update_post_meta( $post_id, 'wriai_review_item', isset( $_POST['wriai_review_item'] ) ? sanitize_text_field( wp_unslash( $_POST['wriai_review_item'] ) ) : '' );
	update_post_meta( $post_id, 'wriai_review_verdict', isset( $_POST['wriai_review_verdict'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wriai_review_verdict'] ) ) : '' );
}
add_action( 'save_post_post', 'wriai_toolkit_save_review' );

/**
 * Schema Product + Review cho bài có điểm và tên sản phẩm.
 */
function wriai_toolkit_review_schema() {
	if ( ! is_singular( 'post' ) || ! wriai_toolkit_opt( 'schema' ) || wriai_toolkit_seo_plugin_active() ) {
		return;
	}
	$id     = get_queried_object_id();
	$rating = wriai_toolkit_rating( $id );
	$item   = trim( (string) get_post_meta( $id, 'wriai_review_item', true ) );
	if ( null === $rating || '' === $item ) {
		return;
	}
	$data = array_filter(
		array(
			'@context' => 'https://schema.org',
			'@type'    => 'Product',
			'name'     => $item,
			'image'    => get_the_post_thumbnail_url( $id, 'large' ),
			'review'   => array_filter(
				array(
					'@type'         => 'Review',
					'name'          => html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ),
					'reviewBody'    => (string) get_post_meta( $id, 'wriai_review_verdict', true ),
					'datePublished' => get_the_date( 'c', $id ),
					'author'        => array(
						'@type' => 'Person',
						'name'  => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $id ) ),
					),
					'reviewRating'  => array(
						'@type'       => 'Rating',
						'ratingValue' => $rating,
						'bestRating'  => 10,
						'worstRating' => 0,
					),
				)
			),
		)
	);
	echo '<script type="application/ld+json">' . wp_json_encode( apply_filters( 'wriai_toolkit_review_schema', $data, $id ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
}
add_action( 'wp_head', 'wriai_toolkit_review_schema', 21 );
