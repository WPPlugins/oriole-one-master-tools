( function () {
	'use strict';

	const config = window.OOMTAdminData || {};

	async function copyAdminText( button ) {
		const text = button.getAttribute( 'data-copy-text' ) || '';
		if ( ! text ) {
			return;
		}

		if ( ! button.dataset.originalText ) {
			button.dataset.originalText = button.textContent;
		}

		if ( button._oomtCopyTimer ) {
			window.clearTimeout( button._oomtCopyTimer );
		}

		try {
			if ( window.navigator.clipboard && window.isSecureContext ) {
				await window.navigator.clipboard.writeText( text );
			} else {
				const temp = document.createElement( 'textarea' );
				temp.value = text;
				temp.setAttribute( 'readonly', 'readonly' );
				temp.style.position = 'fixed';
				temp.style.top = '0';
				temp.style.left = '0';
				temp.style.opacity = '0';
				document.body.appendChild( temp );
				temp.select();
				const copied = document.execCommand( 'copy' );
				document.body.removeChild( temp );
				if ( ! copied ) {
					throw new Error( 'copy-failed' );
				}
			}

			button.textContent = config.copyLabel || 'Copied!';
		} catch ( error ) {
			button.textContent = config.copyFailedText || 'Copy failed';
		}

		button._oomtCopyTimer = window.setTimeout( function () {
			button.textContent =
				button.dataset.originalText || config.copyText || 'Copy';
			button._oomtCopyTimer = null;
		}, 1200 );
	}

	document.addEventListener( 'click', function ( event ) {
		const copyButton = event.target.closest( '.oomt-admin-copy' );
		if ( copyButton ) {
			copyAdminText( copyButton );
			return;
		}

		const button = event.target.closest( '.oomt-reset-button' );
		if ( ! button ) {
			return;
		}

		/* eslint-disable no-alert */
		if (
			! window.confirm(
				config.resetConfirm || 'Reset all plugin settings?'
			)
		) {
			event.preventDefault();
		}
		/* eslint-enable no-alert */
	} );
} )();
