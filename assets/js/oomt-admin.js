( function () {
	'use strict';

	const config = window.OOMTAdminData || {};

	document.addEventListener( 'click', function ( event ) {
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
