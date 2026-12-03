/* Gửi form báo giá bằng fetch; không có JS thì form vẫn gửi bình thường qua admin-post.php. */
( function () {
	function init( form ) {
		var page = form.querySelector( 'input[name="page_url"]' );
		if ( page ) {
			page.value = window.location.href;
		}
		var msg = form.querySelector( '.wriai-qf__msg' );
		var btn = form.querySelector( 'button[type="submit"]' );

		form.addEventListener( 'submit', function ( e ) {
			var endpoint = form.getAttribute( 'data-endpoint' );
			if ( ! endpoint || ! window.fetch ) {
				return;
			}
			e.preventDefault();

			var phone = form.querySelector( 'input[name="phone"]' );
			if ( phone && phone.value.replace( /\D/g, '' ).length < 9 ) {
				show( 'Vui lòng nhập số điện thoại đúng.', false );
				phone.focus();
				return;
			}

			var data = {};
			new FormData( form ).forEach( function ( v, k ) {
				data[ k ] = v;
			} );

			btn.disabled = true;
			btn.classList.add( 'is-busy' );

			fetch( endpoint, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( data ),
			} )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( res ) {
					show( res.message || 'Đã gửi.', !! res.ok );
					if ( res.ok ) {
						form.reset();
						form.classList.add( 'is-sent' );
						if ( window.dataLayer ) {
							window.dataLayer.push( { event: 'wriai_lead' } );
						}
					}
				} )
				.catch( function () {
					show( 'Chưa gửi được. Vui lòng gọi hotline.', false );
				} )
				.finally( function () {
					btn.disabled = false;
					btn.classList.remove( 'is-busy' );
				} );
		} );

		function show( text, ok ) {
			if ( ! msg ) {
				return;
			}
			msg.textContent = text;
			msg.className = 'wriai-qf__msg ' + ( ok ? 'is-ok' : 'is-error' );
		}
	}

	function boot() {
		document.querySelectorAll( '.wriai-qf__form' ).forEach( init );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
