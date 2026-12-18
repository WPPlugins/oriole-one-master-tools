( function () {
	'use strict';

	const config = window.OOMTData || {};

	function safeStorageGet( key ) {
		try {
			return window.localStorage
				? window.localStorage.getItem( key )
				: '';
		} catch ( error ) {
			return '';
		}
	}

	function safeStorageSet( key, value ) {
		try {
			if ( window.localStorage ) {
				window.localStorage.setItem( key, value );
			}
		} catch ( error ) {
			// Ignore storage failures in private or restricted browsing contexts.
		}
	}

	function prefersReducedMotion() {
		return Boolean(
			window.matchMedia &&
				window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
		);
	}

	function escapeHtml( value ) {
		const div = document.createElement( 'div' );
		div.textContent =
			null === value || typeof value === 'undefined'
				? ''
				: String( value );
		return div.innerHTML;
	}

	function getFormNonce( form ) {
		const nonceField = form
			? form.querySelector( '[name="oomt_front_nonce"]' )
			: null;
		return nonceField && nonceField.value
			? nonceField.value
			: config.nonce || '';
	}

	function pulseTargets( form ) {
		if ( prefersReducedMotion() ) {
			return;
		}

		form.querySelectorAll(
			'.oomt-result-output, .oomt-result-html, [data-output]'
		).forEach( function ( node ) {
			node.classList.remove( 'oomt-flash' );
			void node.offsetWidth;
			node.classList.add( 'oomt-flash' );
		} );
	}

	function setMessage( form, message, isError ) {
		if ( ! form ) {
			return;
		}

		const box = form.querySelector( '.oomt-message' );
		if ( ! box ) {
			return;
		}

		box.textContent = message || '';
		box.classList.toggle( 'is-error', !! isError );
		box.classList.toggle( 'is-success', ! isError && !! message );
		box.setAttribute( 'role', isError ? 'alert' : 'status' );
		box.setAttribute( 'aria-live', isError ? 'assertive' : 'polite' );
		box.setAttribute( 'aria-atomic', 'true' );
	}

	function setLoading( form, isLoading ) {
		const spinner = form.querySelector( '.oomt-spinner' );
		const button = form.querySelector( '.oomt-btn' );

		form.classList.toggle( 'is-loading', !! isLoading );

		if ( spinner ) {
			spinner.hidden = ! isLoading;
		}

		if ( button ) {
			if ( ! button.dataset.originalText ) {
				button.dataset.originalText = button.textContent;
			}

			button.disabled = !! isLoading;
			button.classList.toggle( 'is-loading', !! isLoading );
			button.textContent = isLoading
				? config.workingText || 'Working…'
				: button.dataset.originalText;
		}

		form.setAttribute( 'aria-busy', isLoading ? 'true' : 'false' );
	}

	function updateMappedOutputs( form, data ) {
		if ( ! data || typeof data !== 'object' ) {
			return;
		}

		form.querySelectorAll( '[data-output]' ).forEach( function ( node ) {
			const key = node.getAttribute( 'data-output' );
			if (
				! key ||
				! Object.prototype.hasOwnProperty.call( data, key )
			) {
				return;
			}

			if ( 'value' in node ) {
				node.value = data[ key ];
			} else {
				node.textContent = data[ key ];
			}
		} );

		if ( Object.prototype.hasOwnProperty.call( data, 'strength_score' ) ) {
			const badge = form.querySelector( '.oomt-password-strength-badge' );
			if ( badge ) {
				badge.setAttribute(
					'data-score',
					String( data.strength_score )
				);
			}
		}
	}

	// Dynamic result panels stay hidden until real content is available.
	function toggleResultHtml( form, hasContent ) {
		const htmlBox = form.querySelector( '.oomt-result-html' );

		if ( ! htmlBox ) {
			return;
		}

		htmlBox.hidden = ! hasContent;
	}

	function resetSubnetResults( form ) {
		const htmlBox = form.querySelector( '.oomt-result-html' );

		form.querySelectorAll( '.oomt-result-output' ).forEach(
			function ( field ) {
				field.value = '';
			}
		);

		form.querySelectorAll( '[data-output]' ).forEach( function ( field ) {
			if ( 'value' in field ) {
				field.value = '';
			} else {
				field.textContent = '';
			}
		} );

		if ( htmlBox ) {
			htmlBox.innerHTML = '';
		}

		toggleResultHtml( form, false );
		setMessage( form, '', false );
	}

	function resetToolForm( form ) {
		const htmlBox = form.querySelector( '.oomt-result-html' );

		form.reset();

		form.querySelectorAll( '.oomt-result-output' ).forEach(
			function ( field ) {
				field.value = '';
			}
		);

		form.querySelectorAll( '[data-output]' ).forEach( function ( field ) {
			if ( 'value' in field ) {
				field.value = '';
			} else {
				field.textContent = '';
			}
		} );

		if ( htmlBox ) {
			htmlBox.innerHTML = '';
			toggleResultHtml( form, false );
		}

		setMessage( form, '', false );
		refreshPasswordUI( form );
	}

	function estimatePasswordStrength( form ) {
		const badge = form.querySelector( '.oomt-password-strength-badge' );

		if ( ! badge ) {
			return;
		}

		const lengthField = form.querySelector( '[name="length"]' );
		const rawLength = Number( lengthField ? lengthField.value : 0 );

		const excludeSimilarInput = form.querySelector(
			'[name="exclude_similar"]'
		);
		const excludeSimilar = Boolean(
			excludeSimilarInput && excludeSimilarInput.checked
		);

		// Match server character pool sizes in OOMT_Password_Generator_Module.
		const charsetSizes = {
			include_uppercase: excludeSimilar ? 24 : 26,
			include_lowercase: excludeSimilar ? 24 : 26,
			include_numbers: excludeSimilar ? 8 : 10,
			include_symbols: excludeSimilar ? 25 : 26,
		};

		let poolSize = 0;
		Object.keys( charsetSizes ).forEach( function ( name ) {
			const input = form.querySelector( '[name="' + name + '"]' );
			if ( input && input.checked ) {
				poolSize += charsetSizes[ name ];
			}
		} );

		const effectiveLength = Number.isFinite( rawLength )
			? Math.max( 0, Math.min( 128, Math.floor( rawLength ) ) )
			: 0;

		let score = 1;
		let label = config.strengthWeak || 'Weak';

		if ( poolSize > 1 && effectiveLength >= 8 ) {
			const entropy =
				effectiveLength * ( Math.log( poolSize ) / Math.LN2 );
			if ( entropy >= 80 ) {
				score = 4;
				label = config.strengthVeryStrong || 'Very Strong';
			} else if ( entropy >= 60 ) {
				score = 3;
				label = config.strengthStrong || 'Strong';
			} else if ( entropy >= 40 ) {
				score = 2;
				label = config.strengthFair || 'Fair';
			}
		}

		badge.textContent = label;
		badge.setAttribute( 'data-score', String( score ) );
	}

	function syncPasswordLength( form, shouldClamp ) {
		const number = form.querySelector( '[data-password-length-number]' );

		if ( ! number ) {
			return;
		}

		if ( shouldClamp ) {
			let parsed = Number( number.value );

			if ( ! Number.isFinite( parsed ) || number.value.trim() === '' ) {
				parsed = 16;
			}

			parsed = Math.max( 8, Math.min( 128, Math.floor( parsed ) ) );
			number.value = String( parsed );
		}

		estimatePasswordStrength( form );
	}

	function refreshPasswordUI( form ) {
		if ( ! form || ! form.classList.contains( 'oomt-password-form' ) ) {
			return;
		}

		syncPasswordLength( form, true );
	}

	function applyTheme( wrapper, darkMode ) {
		if ( ! wrapper ) {
			return;
		}

		wrapper.classList.toggle( 'oomt-theme-dark', !! darkMode );

		const toggle = wrapper.querySelector( '.oomt-theme-toggle' );
		if ( toggle ) {
			toggle.setAttribute( 'aria-pressed', darkMode ? 'true' : 'false' );
			toggle.textContent = darkMode
				? config.lightModeText || 'Light mode'
				: config.darkModeText || 'Dark mode';
		}
	}

	function findPanelForTab( wrapper, target ) {
		const panels = wrapper.querySelectorAll( '.oomt-tab-panel' );
		for ( let i = 0; i < panels.length; i += 1 ) {
			if ( panels[ i ].getAttribute( 'data-panel' ) === target ) {
				return panels[ i ];
			}
		}
		return null;
	}

	function filterTools( input ) {
		const wrapper = input.closest( '.oomt-tabs-wrapper' );
		if ( ! wrapper ) {
			return;
		}

		const query = ( input.value || '' ).trim().toLowerCase();
		let firstVisibleButton = null;
		const activeButton = wrapper.querySelector( '.oomt-tab-btn.is-active' );
		const emptyState = wrapper.querySelector( '.oomt-tab-empty' );
		const doc = wrapper.ownerDocument || document;
		const focusedTab =
			doc.activeElement && doc.activeElement.closest
				? doc.activeElement.closest( '.oomt-tab-btn' )
				: null;

		wrapper
			.querySelectorAll( '.oomt-tab-btn' )
			.forEach( function ( button ) {
				const target = button.getAttribute( 'data-tab' );
				const panel = findPanelForTab( wrapper, target );
				const header = panel
					? panel.querySelector( '.oomt-tool-header' )
					: null;
				const headerText = header ? header.textContent : '';
				const searchText = (
					( button.getAttribute( 'data-search' ) || '' ) +
					' ' +
					headerText
				).toLowerCase();
				const isMatch = ! query || searchText.indexOf( query ) !== -1;

				button.hidden = ! isMatch;
				if ( isMatch && ! firstVisibleButton ) {
					firstVisibleButton = button;
				}

				if ( panel && ! isMatch ) {
					panel.hidden = true;
					panel.classList.remove( 'is-active' );
				}
			} );

		if ( emptyState ) {
			emptyState.hidden = !! firstVisibleButton;
		}

		if ( firstVisibleButton ) {
			const nextButton =
				activeButton && ! activeButton.hidden
					? activeButton
					: firstVisibleButton;
			const shouldMoveFocus = focusedTab && focusedTab.hidden;
			switchTab( nextButton, shouldMoveFocus );
		} else {
			wrapper
				.querySelectorAll( '.oomt-tab-btn' )
				.forEach( function ( button ) {
					button.classList.remove( 'is-active' );
					button.setAttribute( 'aria-selected', 'false' );
					button.setAttribute( 'tabindex', '-1' );
				} );
		}
	}

	async function submitTool( form, silent ) {
		if ( form.classList.contains( 'oomt-password-form' ) ) {
			syncPasswordLength( form, true );
		}

		const data = new FormData( form );
		const action = form.getAttribute( 'data-action' ) || 'oomt_action';
		const requestSequence = ( form._oomtRequestSequence || 0 ) + 1;

		form._oomtRequestSequence = requestSequence;

		data.append( 'action', action );
		if ( action === 'oomt_action' ) {
			data.append( 'tool', form.getAttribute( 'data-tool' ) || '' );
		}
		data.append( 'nonce', getFormNonce( form ) );

		setLoading( form, true );
		if ( ! silent ) {
			setMessage( form, '', false );
		}

		try {
			let response;
			try {
				response = await fetch(
					config.ajaxUrl || config.ajax_url || '',
					{
						method: 'POST',
						body: data,
						credentials: 'same-origin',
					}
				);
			} catch ( fetchError ) {
				throw new Error(
					config.networkErrorText ||
						config.errorText ||
						'Unable to reach the server. Please try again.'
				);
			}

			const rawBody = await response.text();
			let json = null;

			try {
				json = rawBody ? JSON.parse( rawBody ) : null;
			} catch ( parseError ) {
				json = null;
			}

			if ( form._oomtRequestSequence !== requestSequence ) {
				return;
			}

			if (
				response.status === 403 &&
				( rawBody.trim() === '-1' || ! json || ! json.data )
			) {
				throw new Error(
					config.sessionExpiredText ||
						config.errorText ||
						'Your session has expired. Please reload the page and try again.'
				);
			}

			if (
				! response.ok ||
				! json ||
				typeof json !== 'object' ||
				! json.success
			) {
				const fallbackError =
					config.errorText ||
					'Something went wrong. Please try again.';
				throw new Error(
					json && json.data && json.data.message
						? json.data.message
						: fallbackError
				);
			}

			const output = form.querySelector( '.oomt-result-output' );
			const htmlBox = form.querySelector( '.oomt-result-html' );

			if ( output && typeof json.data.result !== 'undefined' ) {
				output.value = json.data.result;
			}

			updateMappedOutputs( form, json.data.data || null );

			if ( htmlBox ) {
				let html = json.data.html || '';
				if ( json.data.explanation ) {
					html =
						'<div class="oomt-explanation"><p>' +
						escapeHtml( json.data.explanation ) +
						'</p></div>' +
						html;
				}
				htmlBox.innerHTML = html;
				toggleResultHtml( form, !! html.trim() );

				if (
					action === 'oomt_subnet_divide' &&
					html.trim() &&
					typeof htmlBox.scrollIntoView === 'function'
				) {
					htmlBox.scrollIntoView( {
						behavior: prefersReducedMotion() ? 'auto' : 'smooth',
						block: 'nearest',
					} );
				}
			}

			pulseTargets( form );
			setMessage(
				form,
				silent ? '' : config.resultsUpdated || 'Results updated.',
				false
			);
		} catch ( error ) {
			if ( form._oomtRequestSequence !== requestSequence ) {
				return;
			}

			if (
				form.getAttribute( 'data-tool' ) === 'subnet' ||
				form.getAttribute( 'data-action' ) === 'oomt_subnet_divide'
			) {
				resetSubnetResults( form );
			}

			if ( ! silent ) {
				setMessage(
					form,
					error.message || config.errorText || 'Request failed.',
					true
				);
			}
		} finally {
			if ( form._oomtRequestSequence === requestSequence ) {
				setLoading( form, false );
			}
		}
	}

	async function copyResult( button ) {
		const card =
			button.closest( '.oomt-tool-card, .oomt-tabs-wrapper' ) || document;
		const targetSelector = button.getAttribute( 'data-target' );
		const target = targetSelector
			? card.querySelector( targetSelector )
			: null;

		if ( ! target ) {
			return;
		}

		const form = button.closest( '.oomt-form' );
		const text =
			'value' in target ? target.value : target.textContent || '';

		if ( ! String( text ).trim() ) {
			setMessage(
				form,
				config.nothingToCopyText || 'Nothing to copy yet.',
				false
			);
			return;
		}

		if ( ! button.dataset.originalText ) {
			button.dataset.originalText = button.textContent;
		}

		try {
			if ( window.navigator.clipboard && window.isSecureContext ) {
				await window.navigator.clipboard.writeText( text );
			} else if ( 'select' in target ) {
				target.select();
				const copied = document.execCommand( 'copy' );
				if ( ! copied ) {
					throw new Error( 'copy-failed' );
				}
			} else {
				throw new Error( 'copy-unsupported' );
			}

			button.classList.add( 'is-success' );
			button.textContent = config.copyLabel || 'Copied!';
			setMessage(
				form,
				config.copiedMessage || 'Copied to clipboard.',
				false
			);
			window.setTimeout( function () {
				button.classList.remove( 'is-success' );
				button.textContent =
					button.dataset.originalText || config.copyText || 'Copy';
			}, 1200 );
		} catch ( error ) {
			button.classList.remove( 'is-success' );
			button.textContent = config.copyFailedText || 'Copy failed.';
			setMessage( form, config.copyFailedText || 'Copy failed.', true );
			window.setTimeout( function () {
				button.textContent =
					button.dataset.originalText || config.copyText || 'Copy';
			}, 1500 );
		}
	}

	function switchTab( button, moveFocus ) {
		if (
			! button ||
			button.hidden ||
			button.disabled ||
			button.getAttribute( 'aria-disabled' ) === 'true'
		) {
			return;
		}

		const wrapper = button.closest( '.oomt-tabs-wrapper' );
		if ( ! wrapper ) {
			return;
		}

		const target = button.getAttribute( 'data-tab' );
		const buttons = wrapper.querySelectorAll( '.oomt-tab-btn' );
		const panels = wrapper.querySelectorAll( '.oomt-tab-panel' );

		buttons.forEach( function ( item ) {
			const isActive = item === button;
			item.classList.toggle( 'is-active', isActive );
			item.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
			item.setAttribute( 'tabindex', isActive ? '0' : '-1' );
		} );

		panels.forEach( function ( panel ) {
			const isActive = panel.getAttribute( 'data-panel' ) === target;
			panel.classList.toggle( 'is-active', isActive );
			panel.hidden = ! isActive;
		} );

		if ( moveFocus ) {
			button.focus();
		}
	}

	function availableTabs( wrapper ) {
		return Array.prototype.filter.call(
			wrapper.querySelectorAll( '.oomt-tab-btn' ),
			function ( button ) {
				return (
					! button.hidden &&
					! button.disabled &&
					button.getAttribute( 'aria-disabled' ) !== 'true'
				);
			}
		);
	}

	function initializeWrappers() {
		document
			.querySelectorAll( '.oomt-tabs-wrapper' )
			.forEach( function ( wrapper, index ) {
				const toggle = wrapper.querySelector( '.oomt-theme-toggle' );
				const search = wrapper.querySelector( '.oomt-tool-search' );
				const storedTheme = safeStorageGet( 'oomt-theme' );
				const shouldUseDark = storedTheme
					? storedTheme === 'dark'
					: wrapper.classList.contains( 'oomt-theme-dark' );

				wrapper.setAttribute(
					'data-oomt-wrapper',
					String( index + 1 )
				);
				applyTheme( wrapper, shouldUseDark );

				if ( toggle ) {
					toggle.addEventListener( 'click', function () {
						const darkMode =
							! wrapper.classList.contains( 'oomt-theme-dark' );
						applyTheme( wrapper, darkMode );
						safeStorageSet(
							'oomt-theme',
							darkMode ? 'dark' : 'light'
						);
					} );
				}

				if ( search && search.value ) {
					filterTools( search );
				}
			} );

		document
			.querySelectorAll( '.oomt-copy-btn' )
			.forEach( function ( button ) {
				if ( ! button.hasAttribute( 'data-tooltip' ) ) {
					button.setAttribute(
						'data-tooltip',
						config.copyTooltip || 'Copy result'
					);
				}
			} );

		document
			.querySelectorAll( '.oomt-password-form' )
			.forEach( function ( form ) {
				refreshPasswordUI( form );
			} );
	}

	document.addEventListener( 'submit', function ( event ) {
		const form = event.target.closest( '.oomt-form' );
		if ( ! form ) {
			return;
		}

		event.preventDefault();
		submitTool( form, false );
	} );

	document.addEventListener( 'input', function ( event ) {
		if ( event.target.classList.contains( 'oomt-tool-search' ) ) {
			filterTools( event.target );
			return;
		}

		const passwordForm = event.target.closest( '.oomt-password-form' );
		if ( ! passwordForm ) {
			return;
		}

		if ( event.target.matches( '[data-password-length-number]' ) ) {
			syncPasswordLength( passwordForm, false );
			return;
		}

		if (
			event.target.matches(
				'[name="include_uppercase"], [name="include_lowercase"], [name="include_numbers"], [name="include_symbols"], [name="exclude_similar"]'
			)
		) {
			estimatePasswordStrength( passwordForm );
		}
	} );

	document.addEventListener( 'change', function ( event ) {
		const passwordForm = event.target.closest( '.oomt-password-form' );
		if ( ! passwordForm ) {
			return;
		}

		if ( event.target.matches( '[data-password-length-number]' ) ) {
			syncPasswordLength( passwordForm, true );
			return;
		}

		if (
			event.target.matches(
				'[name="include_uppercase"], [name="include_lowercase"], [name="include_numbers"], [name="include_symbols"], [name="exclude_similar"]'
			)
		) {
			estimatePasswordStrength( passwordForm );
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		const tabButton = event.target.closest( '.oomt-tab-btn' );
		if ( tabButton ) {
			switchTab( tabButton );
			return;
		}

		const copyButton = event.target.closest( '.oomt-copy-btn' );
		if ( copyButton ) {
			copyResult( copyButton );
			return;
		}

		const resetButton = event.target.closest( '[data-oomt-reset]' );
		if ( resetButton ) {
			const form = resetButton.closest( '.oomt-form' );
			if ( form ) {
				resetToolForm( form );
			}
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		const tabButton = event.target.closest( '.oomt-tab-btn' );
		if ( ! tabButton ) {
			return;
		}

		const wrapper = tabButton.closest( '.oomt-tabs-wrapper' );
		const tabs = wrapper ? availableTabs( wrapper ) : [];
		const currentIndex = tabs.indexOf( tabButton );
		let target = null;

		if ( currentIndex === -1 ) {
			return;
		}

		if ( event.key === 'ArrowRight' || event.key === 'ArrowDown' ) {
			target = tabs[ ( currentIndex + 1 ) % tabs.length ];
		} else if ( event.key === 'ArrowLeft' || event.key === 'ArrowUp' ) {
			target = tabs[ ( currentIndex - 1 + tabs.length ) % tabs.length ];
		} else if ( event.key === 'Home' ) {
			target = tabs[ 0 ];
		} else if ( event.key === 'End' ) {
			target = tabs[ tabs.length - 1 ];
		} else if ( event.key === 'Enter' || event.key === ' ' ) {
			target = tabButton;
		}

		if ( target ) {
			event.preventDefault();
			switchTab( target, true );
		}
	} );

	initializeWrappers();
} )();
