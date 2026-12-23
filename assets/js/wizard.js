/**
 * Mednex Theme Setup Wizard - admin UI behaviour.
 *
 * Drives the "Plugins" and "Content" steps as sequential AJAX queues so a
 * large install/import never risks a single PHP request timing out: one
 * item is processed per request, and each item may itself take several
 * round-trips (e.g. a content type is imported one batch of posts at a time).
 *
 * @package Mednex\ThemeSetupWizard
 */

/* global jQuery, mednexTsw */

( function ( $ ) {
	'use strict';

	if ( 'undefined' === typeof mednexTsw ) {
		return;
	}

	/**
	 * Runs a list of jQuery elements through an async `step( $item, done )`
	 * one at a time, then calls `onComplete`.
	 *
	 * @param {jQuery}   $items     Elements to process, in order.
	 * @param {Function} step       ( $item, done ) - call done() to advance.
	 * @param {Function} onComplete Called once every item has been processed.
	 */
	function runQueue( $items, step, onComplete ) {
		var index = -1;

		function next() {
			index++;

			if ( index >= $items.length ) {
				onComplete();
				return;
			}

			step( $items.eq( index ), next );
		}

		next();
	}

	/**
	 * Logs any `logs`/`errors` arrays present in an AJAX response.
	 *
	 * @param {Object} response Decoded AJAX response data.
	 */
	function logResponse( response ) {
		if ( ! response ) {
			return;
		}

		( response.logs || [] ).forEach( function ( message ) {
			window.console.log( '[Mednex TSW] ' + message );
		} );

		( response.errors || [] ).forEach( function ( message ) {
			window.console.warn( '[Mednex TSW] ' + message );
		} );
	}

	/**
	 * Drives the Plugins step: for each `li[data-slug]`, asks the wizard
	 * what TGMPA action it needs, then (if any) submits that action to
	 * TGMPA's own bulk-installer endpoint, polling until TGMPA reports the
	 * plugin is settled.
	 *
	 * @param {jQuery} $button The "Install & Continue" button that was clicked.
	 */
	function runPluginsQueue( $button ) {
		var $items = $button.closest( '.mednex-tsw-panel' ).find( '.mednex-tsw-plugins li[data-slug]:not(.is-complete)' );

		runQueue(
			$items,
			function ( $item, done ) {
				processPlugin( $item, done, '' );
			},
			function () {
				window.location.href = $button.attr( 'href' );
			}
		);
	}

	/**
	 * @param {jQuery}   $item     Current `li[data-slug]`.
	 * @param {Function} done      Advances the queue.
	 * @param {string}   lastHash  Hash of the previous response for this item, to detect loops.
	 */
	function processPlugin( $item, done, lastHash ) {
		var slug = $item.data( 'slug' );

		setStatus( $item, mednexTsw.i18n.installing, 'busy' );

		$.post( mednexTsw.ajaxUrl, {
			action: 'mednex_tsw_install_plugins',
			nonce: mednexTsw.nonce,
			slug: slug,
		} ).done( function ( response ) {
			var data = response && response.data ? response.data : null;

			if ( ! response || ! response.success || ! data ) {
				setStatus( $item, mednexTsw.i18n.failed, 'failed' );
				done();
				return;
			}

			if ( data.done ) {
				setStatus( $item, mednexTsw.i18n.done, 'done' );
				done();
				return;
			}

			if ( data.url ) {
				if ( data.hash && data.hash === lastHash ) {
					// Same action requested twice in a row: TGMPA isn't
					// making progress, stop instead of looping forever.
					setStatus( $item, mednexTsw.i18n.failed, 'failed' );
					done();
					return;
				}

				setStatus( $item, data.message || mednexTsw.i18n.verifying, 'busy' );

				$.post( data.url, data ).always( function () {
					processPlugin( $item, done, data.hash );
				} );
				return;
			}

			setStatus( $item, mednexTsw.i18n.failed, 'failed' );
			done();
		} ).fail( function () {
			setStatus( $item, mednexTsw.i18n.failed, 'failed' );
			done();
		} );
	}

	/**
	 * Drives the Content step: for each checked `tr[data-content]`,
	 * imports it (possibly across several batched requests).
	 *
	 * @param {jQuery} $button The "Import & Continue" button that was clicked.
	 */
	function runContentQueue( $button ) {
		var $panel = $button.closest( '.mednex-tsw-panel' );
		var demoId = $panel.data( 'demo' );
		var $checked = $panel.find( '.mednex-tsw-content-rows input[type="checkbox"]:checked' );

		$panel.find( 'input[name="mednex_tsw_demo"]:checked' ).each( function () {
			demoId = $( this ).val();
		} );

		var $rows = $checked.closest( 'tr' );

		runQueue(
			$rows,
			function ( $row, done ) {
				processContentRow( $row, demoId, 0, done );
			},
			function () {
				window.location.href = $button.attr( 'href' );
			}
		);
	}

	/**
	 * @param {jQuery}   $row        Current `tr[data-content]`.
	 * @param {string}   demoId      Selected demo package id.
	 * @param {number}   retryCount  Batch offset to request.
	 * @param {Function} done        Advances the queue.
	 */
	function processContentRow( $row, demoId, retryCount, done ) {
		var contentKey = $row.data( 'content' );

		setRowStatus( $row, mednexTsw.i18n.importing, 'busy' );

		$.post( mednexTsw.ajaxUrl, {
			action: 'mednex_tsw_import_content',
			nonce: mednexTsw.nonce,
			content: contentKey,
			demo: demoId,
			retry_count: retryCount,
		} ).done( function ( response ) {
			var data = response && response.data ? response.data : null;

			logResponse( data );

			if ( ! response || ! response.success || ! data ) {
				setRowStatus( $row, mednexTsw.i18n.failed, 'failed' );
				done();
				return;
			}

			if ( data.retry ) {
				processContentRow( $row, demoId, data.retry_count || retryCount + 1, done );
				return;
			}

			setRowStatus( $row, mednexTsw.i18n.done, 'done' );
			done();
		} ).fail( function () {
			setRowStatus( $row, mednexTsw.i18n.failed, 'failed' );
			done();
		} );
	}

	/**
	 * Updates a plugin `<li>`'s status pill/spinner.
	 *
	 * @param {jQuery} $item Target `li`.
	 * @param {string} text  Status text.
	 * @param {string} state One of 'busy', 'done', 'failed'.
	 */
	function setStatus( $item, text, state ) {
		$item
			.find( '.mednex-tsw-pill' )
			.text( text )
			.removeClass( 'is-pending is-busy is-done is-failed' )
			.addClass( 'is-' + state );
		$item.toggleClass( 'is-complete', 'done' === state );
		$item.find( '.mednex-tsw-spinner' ).toggleClass( 'is-active', 'busy' === state );
	}

	/**
	 * Updates a content `<tr>`'s status pill/spinner.
	 *
	 * @param {jQuery} $row  Target `tr`.
	 * @param {string} text  Status text.
	 * @param {string} state One of 'busy', 'done', 'failed'.
	 */
	function setRowStatus( $row, text, state ) {
		$row
			.find( '.mednex-tsw-pill' )
			.text( text )
			.removeClass( 'is-pending is-busy is-done is-failed' )
			.addClass( 'is-' + state );
		$row.toggleClass( 'is-complete', 'done' === state );
		$row.find( '.mednex-tsw-spinner' ).toggleClass( 'is-active', 'busy' === state );
	}

	/**
	 * Opens the WP media uploader and fills a hidden field + preview image
	 * for any `.mednex-tsw-upload-button` on the page (e.g. a logo picker
	 * added by a theme via a custom step).
	 *
	 * @param {jQuery} $button Clicked upload button.
	 */
	function openMediaUploader( $button ) {
		var targetId = $button.data( 'target' );
		var $target = $( '#' + targetId );
		var $preview = $( '#' + targetId + '-preview' );

		var frame = wp.media( {
			title: $button.data( 'title' ) || '',
			multiple: false,
		} );

		frame.on( 'select', function () {
			var attachment = frame.state().get( 'selection' ).first().toJSON();
			$target.val( attachment.id );
			if ( $preview.length ) {
				$preview.attr( 'src', attachment.url ).show();
			}
		} );

		frame.open();
	}

	$( function () {
		$( document ).on( 'click', '.mednex-tsw-button-next[data-callback]', function ( event ) {
			var $button = $( this );
			var callback = $button.data( 'callback' );

			if ( 'install_plugins' !== callback && 'install_content' !== callback ) {
				return;
			}

			event.preventDefault();
			$button.addClass( 'is-busy' ).prop( 'disabled', true );

			if ( 'install_plugins' === callback ) {
				runPluginsQueue( $button );
			} else {
				runContentQueue( $button );
			}
		} );

		$( document ).on( 'click', '.mednex-tsw-upload-button', function ( event ) {
			event.preventDefault();
			openMediaUploader( $( this ) );
		} );
	} );
} )( jQuery );
