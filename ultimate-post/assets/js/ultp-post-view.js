/**
 * PostX post view counter.
 *
 * Counts one view of the current post per browser every 24 hours. It runs in the browser after the
 * page loads, so the page itself sets no cookie and page caches can store it. The "counted until"
 * time is kept in localStorage; where localStorage is blocked, a first-party cookie with the same
 * name is used instead. A browser that still has the `ultp_view_<post ID>` cookie from older PostX
 * versions is not counted again. The view is sent to the site's own admin-ajax.php.
 *
 * The post ID, the admin-ajax.php URL and the cookie path come from the hidden
 * `#ultp-post-view` element PostX prints in the footer.
 *
 * @since 5.2.8
 */
( function () {
	'use strict';

	const DAY = 86400000;

	function start() {
		const data = document.getElementById( 'ultp-post-view' );
		if ( ! data ) {
			return;
		}
		const postId = parseInt( data.getAttribute( 'data-post' ), 10 );
		const url = data.getAttribute( 'data-url' );
		const path = data.getAttribute( 'data-path' ) || '/';
		if ( ! postId || ! url ) {
			return;
		}
		const key = 'ultp_view_' + postId;

		// Already counted today: a cookie from older PostX versions, or the fallback below.
		if ( ( '; ' + document.cookie ).indexOf( '; ' + key + '=' ) > -1 ) {
			return;
		}

		const now = Date.now();

		let store = null;
		try {
			store = window.localStorage;
			// Drop expired entries so the list does not grow.
			for ( let i = store.length - 1; i >= 0; i-- ) {
				const name = store.key( i );
				if ( name && name.indexOf( 'ultp_view_' ) === 0 && +store.getItem( name ) < now ) {
					store.removeItem( name );
				}
			}
			if ( +store.getItem( key ) > now ) {
				return;
			}
			store.setItem( key, String( now + DAY ) );
		} catch {
			// localStorage is blocked: use the cookie below.
			store = null;
		}
		if ( ! store ) {
			document.cookie = key + '=1; max-age=86400; path=' + path + '; SameSite=Lax';
		}

		const body = new FormData();
		body.append( 'action', 'ultp_post_view' );
		body.append( 'post_id', String( postId ) );
		try {
			if ( navigator.sendBeacon && navigator.sendBeacon( url, body ) ) {
				return;
			}
		} catch {
			// sendBeacon refused the request: send it with fetch below.
		}
		if ( window.fetch ) {
			window
				.fetch( url, { method: 'POST', body, credentials: 'same-origin', keepalive: true } )
				.catch( function () {} );
		} else {
			const xhr = new XMLHttpRequest();
			xhr.open( 'POST', url );
			xhr.send( body );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
