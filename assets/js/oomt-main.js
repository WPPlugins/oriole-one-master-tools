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

	function clearToolResults( form ) {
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
		if ( form.classList.contains( 'oomt-password-form' ) ) {
			estimatePasswordStrength( form );
		}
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
		let entropyBits = 0;

		if ( poolSize > 1 && effectiveLength >= 8 ) {
			const entropy =
				effectiveLength * ( Math.log( poolSize ) / Math.LN2 );
			entropyBits = Math.round( entropy );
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

		const entropyEl = form.querySelector( '.oomt-password-entropy' );
		if ( entropyEl ) {
			const bitsLabel = config.bitsSuffix || 'bits';
			entropyEl.textContent =
				entropyBits > 0 ? String( entropyBits ) + ' ' + bitsLabel : '';
		}
	}

	function syncPasswordLength( form, shouldClamp ) {
		const number = form.querySelector( '[data-password-length-number]' );

		if ( ! number ) {
			return;
		}

		const range = form.querySelector( '[data-password-length-range]' );
		let parsed = Number( number.value );

		if ( shouldClamp ) {
			if ( ! Number.isFinite( parsed ) || number.value.trim() === '' ) {
				parsed = 16;
			}

			parsed = Math.max( 8, Math.min( 128, Math.floor( parsed ) ) );
			number.value = String( parsed );
		}

		if (
			range &&
			Number.isFinite( parsed ) &&
			parsed >= 8 &&
			parsed <= 128
		) {
			range.value = String( Math.floor( parsed ) );
		}

		estimatePasswordStrength( form );
	}

	function refreshPasswordUI( form ) {
		if ( ! form || ! form.classList.contains( 'oomt-password-form' ) ) {
			return;
		}

		syncPasswordLength( form, true );
	}

	function findThemeToggle( wrapper ) {
		return wrapper
			? wrapper.querySelector(
					'.oomt-suite-controls [data-oomt-theme-toggle], .oomt-suite-controls .oomt-theme-toggle'
			  )
			: null;
	}

	function applyTheme( wrapper, darkMode ) {
		if ( ! wrapper ) {
			return;
		}

		wrapper.classList.toggle( 'oomt-theme-dark', !! darkMode );

		const toggle = findThemeToggle( wrapper );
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

	function cleanDnsUrlInput( input ) {
		const raw = ( input.value || '' ).trim();
		if ( ! raw || raw.indexOf( '://' ) === -1 ) {
			return;
		}

		try {
			const parsed = new URL( raw );
			if ( parsed.hostname ) {
				input.value = parsed.hostname;
			}
		} catch ( error ) {
			// Leave raw input unchanged so normal server validation reports the error.
		}
	}

	function splitSubnetCidrInput( form ) {
		const ipField = form.querySelector( '[name="ip"]' );
		const cidrField = form.querySelector( '[name="cidr"]' );
		if ( ! ipField || ! cidrField ) {
			return;
		}

		const match = ( ipField.value || '' )
			.trim()
			.match( /^(\d{1,3}(?:\.\d{1,3}){3})\/(\d{1,2})$/ );
		if ( ! match ) {
			return;
		}

		const cidr = Number( match[ 2 ] );
		if ( cidr >= 0 && cidr <= 32 ) {
			ipField.value = match[ 1 ];
			cidrField.value = String( cidr );
		}
	}

	function buildSubnetCsv( form ) {
		const table = form.querySelector( '.oomt-divide-table' );
		if ( ! table ) {
			return '';
		}

		const csvEscape = function ( cellText ) {
			const cleaned = String( cellText || '' ).trim();
			if ( /[",\r\n]/.test( cleaned ) ) {
				return '"' + cleaned.replace( /"/g, '""' ) + '"';
			}
			return cleaned;
		};

		const rows = [];
		table.querySelectorAll( 'tr' ).forEach( function ( tr ) {
			const cells = [];
			tr.querySelectorAll( 'th, td' ).forEach( function ( cell ) {
				cells.push( csvEscape( cell.textContent ) );
			} );
			if ( cells.length ) {
				rows.push( cells.join( ',' ) );
			}
		} );

		return rows.join( '\r\n' );
	}

	function downloadSubnetCsv( button ) {
		const form = button.closest( '.oomt-form' );
		if ( ! form ) {
			return;
		}

		const csv = buildSubnetCsv( form );
		if ( ! csv ) {
			setMessage(
				form,
				config.nothingToCopyText || 'Nothing to copy yet.',
				false
			);
			return;
		}

		const blob = new window.Blob( [ csv ], {
			type: 'text/csv;charset=utf-8;',
		} );
		const url = window.URL.createObjectURL( blob );
		const link = document.createElement( 'a' );
		link.href = url;
		link.setAttribute( 'download', 'subnets.csv' );
		document.body.appendChild( link );
		link.click();
		document.body.removeChild( link );
		window.URL.revokeObjectURL( url );
		setMessage(
			form,
			config.csvDownloadedText || 'CSV file downloaded.',
			false
		);
	}

	async function submitTool( form, silent ) {
		if ( form.classList.contains( 'oomt-password-form' ) ) {
			syncPasswordLength( form, true );
		}

		if ( form.getAttribute( 'data-tool' ) === 'dns' ) {
			const domainField = form.querySelector( '[name="domain"]' );
			if ( domainField ) {
				cleanDnsUrlInput( domainField );
			}
		}

		if ( form.getAttribute( 'data-tool' ) === 'subnet' ) {
			splitSubnetCidrInput( form );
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

			clearToolResults( form );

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

	function extractDiffColumnText( button ) {
		const col = button.closest( '.oomt-diff-col' );
		if ( ! col ) {
			return '';
		}

		const lines = [];
		col.querySelectorAll( '.oomt-diff-line' ).forEach( function ( line ) {
			if ( line.classList.contains( 'is-empty' ) ) {
				return;
			}
			const textNode = line.querySelector( '.oomt-diff-line-text' );
			lines.push( textNode ? textNode.textContent || '' : '' );
		} );

		return lines.join( '\n' );
	}

	async function copyTextFallback( text, target ) {
		if ( target && 'select' in target ) {
			target.select();
			const copied = document.execCommand( 'copy' );
			if ( ! copied ) {
				throw new Error( 'copy-failed' );
			}
			return;
		}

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

	async function copyResult( button ) {
		const isDiffColCopy = button.hasAttribute( 'data-copy-diff-col' );
		const isSiblingCopy = button.hasAttribute( 'data-copy-sibling' );
		const isCsvCopy = button.hasAttribute( 'data-oomt-csv-copy' );
		let target = null;
		let text = '';

		if ( isCsvCopy ) {
			const csvForm = button.closest( '.oomt-form' );
			text = csvForm ? buildSubnetCsv( csvForm ) : '';
		} else if ( isDiffColCopy ) {
			text = extractDiffColumnText( button );
		} else if ( isSiblingCopy ) {
			const row = button.closest( '.oomt-copy-list-item' );
			const valueNode = row
				? row.querySelector( '.oomt-copy-list-value' )
				: null;
			text = valueNode ? valueNode.textContent || '' : '';
		} else {
			const card =
				button.closest( '.oomt-tool-card, .oomt-tabs-wrapper' ) ||
				document;
			const targetSelector = button.getAttribute( 'data-target' );
			target = targetSelector
				? card.querySelector( targetSelector )
				: null;

			if ( ! target ) {
				return;
			}

			text = 'value' in target ? target.value : target.textContent || '';
		}

		const form = button.closest( '.oomt-form' );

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

		if ( button._oomtCopyTimer ) {
			window.clearTimeout( button._oomtCopyTimer );
		}

		try {
			if ( window.navigator.clipboard && window.isSecureContext ) {
				await window.navigator.clipboard.writeText( text );
			} else {
				await copyTextFallback( text, target );
			}

			button.classList.add( 'is-success' );
			button.textContent = config.copyLabel || 'Copied!';
			setMessage(
				form,
				config.copiedMessage || 'Copied to clipboard.',
				false
			);
			button._oomtCopyTimer = window.setTimeout( function () {
				button.classList.remove( 'is-success' );
				button.textContent =
					button.dataset.originalText || config.copyText || 'Copy';
				button._oomtCopyTimer = null;
			}, 1200 );
		} catch ( error ) {
			button.classList.remove( 'is-success' );
			button.textContent = config.copyFailedText || 'Copy failed.';
			setMessage( form, config.copyFailedText || 'Copy failed.', true );
			button._oomtCopyTimer = window.setTimeout( function () {
				button.textContent =
					button.dataset.originalText || config.copyText || 'Copy';
				button._oomtCopyTimer = null;
			}, 1500 );
		}
	}

	function swapMorseDirection( form ) {
		const input = form.querySelector( '[name="text"]' );
		const output = form.querySelector( '.oomt-result-output' );
		const toMorse = form.querySelector(
			'input[name="direction"][value="text_to_morse"]'
		);
		const toText = form.querySelector(
			'input[name="direction"][value="morse_to_text"]'
		);

		if ( input && output && output.value.trim() ) {
			input.value = output.value;
			output.value = '';
		}

		if ( toMorse && toText ) {
			if ( toMorse.checked ) {
				toText.checked = true;
			} else {
				toMorse.checked = true;
			}
		}

		setMessage(
			form,
			config.morseSwappedText ||
				'Swapped input and flipped conversion direction.',
			false
		);
	}

	function swapCompareTexts( form ) {
		const leftField = form.querySelector( '[name="left_text"]' );
		const rightField = form.querySelector( '[name="right_text"]' );

		if ( ! leftField || ! rightField ) {
			return;
		}

		const temp = leftField.value;
		leftField.value = rightField.value;
		rightField.value = temp;
		setMessage(
			form,
			config.swappedText || 'Source and compared text swapped.',
			false
		);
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
				const toggle = findThemeToggle( wrapper );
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

		const subnetForm = event.target.closest(
			'.oomt-form[data-tool="subnet"]'
		);
		if ( subnetForm && event.target.matches( '[name="ip"]' ) ) {
			splitSubnetCidrInput( subnetForm );
			return;
		}

		const passwordForm = event.target.closest( '.oomt-password-form' );
		if ( ! passwordForm ) {
			return;
		}

		if ( event.target.matches( '[data-password-length-range]' ) ) {
			const number = passwordForm.querySelector(
				'[data-password-length-number]'
			);
			if ( number ) {
				number.value = event.target.value;
			}
			estimatePasswordStrength( passwordForm );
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
		if ( event.target.classList.contains( 'oomt-diff-only-toggle' ) ) {
			const results = event.target.closest( '.oomt-diff-results' );
			if ( results ) {
				results.classList.toggle(
					'is-diff-only',
					!! event.target.checked
				);
			}
			return;
		}

		const dnsForm = event.target.closest( '.oomt-form[data-tool="dns"]' );
		if ( dnsForm && event.target.matches( '[name="domain"]' ) ) {
			cleanDnsUrlInput( event.target );
			return;
		}

		const passwordForm = event.target.closest( '.oomt-password-form' );
		if ( ! passwordForm ) {
			return;
		}

		if ( event.target.matches( '[data-password-length-range]' ) ) {
			const number = passwordForm.querySelector(
				'[data-password-length-number]'
			);
			if ( number ) {
				number.value = event.target.value;
			}
			estimatePasswordStrength( passwordForm );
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

		const csvDownloadButton = event.target.closest(
			'[data-oomt-csv-download]'
		);
		if ( csvDownloadButton ) {
			downloadSubnetCsv( csvDownloadButton );
			return;
		}

		const copyButton = event.target.closest( '.oomt-copy-btn' );
		if ( copyButton ) {
			copyResult( copyButton );
			return;
		}

		const presetButton = event.target.closest( '[data-password-preset]' );
		if ( presetButton ) {
			const form = presetButton.closest( '.oomt-password-form' );
			const number = form
				? form.querySelector( '[data-password-length-number]' )
				: null;
			if ( form && number ) {
				number.value = presetButton.getAttribute(
					'data-password-preset'
				);
				syncPasswordLength( form, true );
			}
			return;
		}

		const morseSwapButton = event.target.closest(
			'[data-oomt-morse-swap]'
		);
		if ( morseSwapButton ) {
			const form = morseSwapButton.closest( '.oomt-form' );
			if ( form ) {
				swapMorseDirection( form );
			}
			return;
		}

		const swapButton = event.target.closest( '[data-oomt-swap]' );
		if ( swapButton ) {
			const form = swapButton.closest( '.oomt-form' );
			if ( form ) {
				swapCompareTexts( form );
			}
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
