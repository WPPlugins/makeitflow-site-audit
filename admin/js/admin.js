/**
 * Make It Flow Site Audit: run an audit, poll until it finishes, copy fixes.
 * Plain JavaScript, no dependencies.
 */
( function () {
	'use strict';

	var cfg = window.mifsaAdmin || {};
	var i18n = cfg.i18n || {};
	var POLL_MS = 4000;
	var MAX_POLLS = 60; // about four minutes

	function post( action, data ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		Object.keys( data || {} ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );

		return fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} ).then( function ( res ) {
			return res.json();
		} );
	}

	function init() {
		var result = document.getElementById( 'mifsa-result' );
		var progress = document.getElementById( 'mifsa-progress' );
		var buttons = document.querySelectorAll( '#mifsa-run, #mifsa-rerun' );
		var polls = 0;

		if ( ! result ) {
			return;
		}

		function setBusy( busy ) {
			buttons.forEach( function ( b ) {
				b.disabled = busy;
			} );
		}

		function say( text, isError ) {
			if ( ! progress ) {
				return;
			}
			progress.hidden = ! text;
			progress.textContent = text || '';
			progress.classList.toggle( 'mifsa-progress--error', !! isError );
		}

		function handle( reply ) {
			if ( ! reply || ! reply.success ) {
				setBusy( false );
				say( ( reply && reply.data && reply.data.message ) || i18n.error, true );
				return;
			}

			result.innerHTML = reply.data.html;

			if ( reply.data.status === 'queued' || reply.data.status === 'running' ) {
				// The returned card already shows the "Auditing" line, so do not repeat it.
				say( '' );
				schedule();
			} else {
				setBusy( false );
				say( '' );
			}
		}

		function schedule() {
			if ( polls >= MAX_POLLS ) {
				setBusy( false );
				say( i18n.timeout, true );
				return;
			}
			polls++;
			window.setTimeout( function () {
				post( 'mifsa_audit_status' ).then( handle ).catch( function () {
					setBusy( false );
					say( i18n.error, true );
				} );
			}, POLL_MS );
		}

		buttons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				polls = 0;
				setBusy( true );
				say( i18n.starting );
				post( 'mifsa_run_audit', { force: button.getAttribute( 'data-force' ) === '1' ? '1' : '' } )
					.then( handle )
					.catch( function () {
						setBusy( false );
						say( i18n.error, true );
					} );
			} );
		} );

		// An audit was still running when the page loaded (its card already says so).
		if ( result.getAttribute( 'data-poll' ) === '1' ) {
			setBusy( true );
			schedule();
		}
	}

	// Copy buttons next to each fix.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.mifsa-copy' ) : null;
		if ( ! button ) {
			return;
		}
		var code = button.parentNode.querySelector( 'code' );
		if ( ! code || ! navigator.clipboard ) {
			return;
		}
		navigator.clipboard.writeText( code.textContent ).then( function () {
			button.textContent = i18n.copied;
			window.setTimeout( function () {
				button.textContent = i18n.copy;
			}, 1500 );
		} );
	} );

	// Health-check filter: start on the checks that need fixing, passed ones one click away.
	function initFilter() {
		var bar = document.querySelector( '.mifsa-filter' );
		if ( ! bar ) {
			return;
		}
		var items = document.querySelectorAll( '.mifsa-checks .mifsa-check' );
		var note = document.getElementById( 'mifsa-passed-note' );

		function apply( filter ) {
			items.forEach( function ( li ) {
				var status = li.getAttribute( 'data-status' );
				var show = filter === 'all' ||
					( filter === 'issues' ? status !== 'good' : status === filter );
				li.hidden = ! show;
			} );
			bar.querySelectorAll( '.mifsa-filter-btn' ).forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', b.getAttribute( 'data-filter' ) === filter ? 'true' : 'false' );
			} );
			if ( note ) {
				note.hidden = filter !== 'issues';
			}
		}

		document.addEventListener( 'click', function ( event ) {
			var button = event.target.closest ? event.target.closest( '[data-filter]' ) : null;
			if ( button && ! button.disabled && ( bar.contains( button ) || ( note && note.contains( button ) ) ) ) {
				apply( button.getAttribute( 'data-filter' ) );
			}
		} );

		apply( bar.getAttribute( 'data-default' ) || 'all' );
	}

	function boot() {
		init();
		initFilter();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
