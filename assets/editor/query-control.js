/**
 * Editor view of the AJAX select control. Hand-written: not processed by Vite.
 */
( function ( $ ) {
	'use strict';

	$( window ).on( 'elementor:init', function () {
		const request = ( data ) =>
			$.post( window.mddpdEditor.ajaxUrl, {
				action: window.mddpdEditor.action,
				nonce: window.mddpdEditor.nonce,
				...data,
			} );

		elementor.addControlView(
			'mddpd_query_select',
			elementor.modules.controls.Select2.extend( {
				// Inside a repeater the post type lives on a parent container.
				getPostType() {
					let container = this.container || this.options.container;
					while ( container ) {
						const postType = container.settings && container.settings.get( 'post_type' );
						if ( postType ) {
							return postType;
						}
						container = container.parent;
					}
					return 'post';
				},

				getSelect2DefaultOptions() {
					const object = this.model.get( 'object' );
					return {
						allowClear: true,
						placeholder: '',
						tags: 'meta' === object,
						dir: elementorCommon.config.isRTL ? 'rtl' : 'ltr',
						ajax: {
							delay: 250,
							transport: ( params, success, failure ) =>
								request( {
									object,
									post_type: this.getPostType(),
									search: params.data.term || '',
								} ).then( success, failure ),
							processResults: ( response ) => ( { results: response.success ? response.data : [] } ),
						},
					};
				},

				onReady() {
					elementor.modules.controls.Select2.prototype.onReady.apply( this, arguments );

					const object = this.model.get( 'object' );
					const ids = [].concat( this.getControlValue() || [] ).filter( Boolean );
					if ( 'meta' === object || ! ids.length ) {
						return;
					}

					request( { object, post_type: this.getPostType(), ids } ).then( ( response ) => {
						if ( ! response.success || this.isDestroyed ) {
							return;
						}
						response.data.forEach( ( { id, text } ) => {
							this.ui.select.find( 'option' ).filter( ( i, option ) => option.value === String( id ) ).text( text );
						} );
						// Redraws the labels without marking the document as changed.
						this.ui.select.trigger( 'change.select2' );
					} );
				},
			} )
		);
	} );
} )( jQuery );
