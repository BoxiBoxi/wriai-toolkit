<?php
/**
 * Nút Zalo / Messenger / Hotline nổi (máy tính) và thanh liên hệ đáy màn hình (điện thoại).
 *
 * @package wriai-toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Link Zalo từ số điện thoại hoặc link.
 *
 * @param string $v Giá trị cài đặt.
 */
function wriai_toolkit_zalo_url( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return '';
	}
	if ( preg_match( '#^https?://#', $v ) ) {
		return $v;
	}
	if ( 0 === strpos( $v, 'zalo.me' ) ) {
		return 'https://' . $v;
	}
	return 'https://zalo.me/' . preg_replace( '/\D/', '', $v );
}

/**
 * Link Messenger từ tên trang hoặc link.
 *
 * @param string $v Giá trị cài đặt.
 */
function wriai_toolkit_messenger_url( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return '';
	}
	if ( preg_match( '#^https?://#', $v ) ) {
		return $v;
	}
	if ( 0 === strpos( $v, 'm.me' ) ) {
		return 'https://' . $v;
	}
	return 'https://m.me/' . rawurlencode( ltrim( $v, '@/' ) );
}

/**
 * CSS.
 */
function wriai_toolkit_floating_assets() {
	$o = wriai_toolkit_opt();
	if ( ( ! $o['floating'] && ! $o['mobile_bar'] ) || ( ! $o['phone'] && ! $o['zalo'] && ! $o['messenger'] ) ) {
		return;
	}
	wp_enqueue_style( 'wriai-floating', WRIAI_TOOLKIT_URL . 'assets/floating.css', array(), WRIAI_TOOLKIT_VERSION );
}
add_action( 'wp_enqueue_scripts', 'wriai_toolkit_floating_assets' );

/**
 * In HTML.
 */
function wriai_toolkit_floating_output() {
	$o = wriai_toolkit_opt();
	if ( ! $o['phone'] && ! $o['zalo'] && ! $o['messenger'] ) {
		return;
	}
	$tel  = $o['phone'] ? 'tel:' . wriai_toolkit_tel( $o['phone'] ) : '';
	$zalo = wriai_toolkit_zalo_url( $o['zalo'] ? $o['zalo'] : $o['phone'] );
	$mess = wriai_toolkit_messenger_url( $o['messenger'] );

	$ic_phone = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>';
	$ic_mess  = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.5 2 2 6.1 2 11.2c0 2.9 1.4 5.5 3.7 7.2V22l3.4-1.9c.9.3 1.9.4 2.9.4 5.5 0 10-4.1 10-9.2S17.5 2 12 2zm1 12.4l-2.6-2.7-5 2.7 5.5-5.8 2.6 2.7 5-2.7-5.5 5.8z"/></svg>';
	$ic_chat  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.1-4.6A8 8 0 1 1 21 12z"/></svg>';
	$ic_form  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>';

	if ( $o['floating'] ) {
		echo '<div class="wriai-fab" aria-label="' . esc_attr__( 'Liên hệ nhanh', 'wriai-toolkit' ) . '">';
		if ( $zalo ) {
			printf( '<a class="wriai-fab__zalo" href="%1$s" target="_blank" rel="noopener" data-wriai-click="zalo">Zalo<span>%2$s</span></a>', esc_url( $zalo ), esc_html__( 'Chat Zalo', 'wriai-toolkit' ) );
		}
		if ( $mess ) {
			printf( '<a class="wriai-fab__mess" href="%1$s" target="_blank" rel="noopener" data-wriai-click="messenger">%2$s<span>Messenger</span></a>', esc_url( $mess ), $ic_mess ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $tel ) {
			printf( '<a class="wriai-fab__call" href="%1$s" data-wriai-click="call">%2$s<span>%3$s</span></a>', esc_attr( $tel ), $ic_phone, esc_html( $o['phone'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
	}

	if ( $o['mobile_bar'] ) {
		echo '<nav class="wriai-mbar" aria-label="' . esc_attr__( 'Liên hệ nhanh', 'wriai-toolkit' ) . '">';
		if ( $tel ) {
			printf( '<a class="is-call" href="%1$s" data-wriai-click="call">%2$s%3$s</a>', esc_attr( $tel ), $ic_phone, esc_html__( 'Gọi ngay', 'wriai-toolkit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $zalo ) {
			printf( '<a href="%1$s" target="_blank" rel="noopener" data-wriai-click="zalo">%2$sZalo</a>', esc_url( $zalo ), $ic_chat ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		printf( '<a href="#bao-gia" data-wriai-click="quote">%1$s%2$s</a>', $ic_form, esc_html__( 'Báo giá', 'wriai-toolkit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</nav>';
	}
	?>
	<script>
	document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('[data-wriai-click]');if(!a)return;var ev={event:'wriai_contact',channel:a.getAttribute('data-wriai-click')};if(window.dataLayer)window.dataLayer.push(ev);if(window.gtag)window.gtag('event','wriai_contact',{channel:ev.channel});});
	/* Link #bao-gia trên trang không có khối đó: cuộn tới form đầu tiên, không có form thì sang trang liên hệ. */
	document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href="#bao-gia"]');if(!a||document.getElementById('bao-gia'))return;e.preventDefault();var f=document.querySelector('.wriai-qf__form');if(f){f.scrollIntoView({behavior:'smooth',block:'center'});var i=f.querySelector('input:not([type=hidden]):not([tabindex="-1"])');if(i)i.focus({preventScroll:true});}else{location.href=<?php echo wp_json_encode( esc_url( apply_filters( 'wriai_toolkit_quote_url', home_url( '/lien-he/' ) ) ) ); ?>;}});
	</script>
	<?php
}
add_action( 'wp_footer', 'wriai_toolkit_floating_output', 50 );
