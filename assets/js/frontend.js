/**
 * Dua Library — Frontend JS
 * ------------------------------------------------------------
 * - AJAX search (debounced)
 * - AJAX category filter (dropdown + pills)
 * - AJAX pagination (no page reload)
 * - Copy link + Print buttons
 *
 * Developed by Kanzoo Global.
 */
( function ( $ ) {
	'use strict';

	if ( typeof DuaLibrary === 'undefined' ) {
		return;
	}

	var DEBOUNCE_MS = 350;

	/**
	 * Debounce util.
	 */
	function debounce( fn, wait ) {
		var t = null;
		return function () {
			var ctx = this;
			var args = arguments;
			clearTimeout( t );
			t = setTimeout( function () {
				fn.apply( ctx, args );
			}, wait );
		};
	}

	/**
	 * DuaArchive controller per wrapper.
	 */
	function DuaArchive( $wrapper ) {
		this.$wrapper    = $wrapper;
		this.$search     = $wrapper.find( '.dua-search' ).first();
		this.$filter     = $wrapper.find( '.dua-filter' ).first();
		this.$pills      = $wrapper.find( '.dua-pills .dua-pill' );
		this.$results    = $wrapper.find( '.dua-archive__results' );
		this.$pagination = $wrapper.find( '.dua-archive__pagination' );

		this.state = {
			search:   '',
			// Prefer the visible dropdown; when the filter is hidden
			// (show_category_filter="no"), fall back to the server-provided
			// default category so it survives AJAX search/pagination.
			category: this.$filter.length ? ( this.$filter.val() || '' ) : ( $wrapper.attr( 'data-default-category' ) || '' ),
			paged:    1,
			perPage:  parseInt( $wrapper.data( 'per-page' ), 10 ) || 10,
			orderby:  $wrapper.data( 'orderby' ) || 'date',
			order:    $wrapper.data( 'order' ) || 'DESC',
		};

		// Inject loader.
		if ( ! $wrapper.find( '.dua-archive__loader' ).length ) {
			$wrapper.append( '<div class="dua-archive__loader" aria-hidden="true"></div>' );
		}

		this.bind();
	}

	DuaArchive.prototype.bind = function () {
		var self = this;

		// Search (debounced).
		if ( this.$search.length ) {
			this.$search.on(
				'input',
				debounce( function () {
					self.state.search = $( this ).val();
					self.state.paged  = 1;
					self.fetch();
				}, DEBOUNCE_MS )
			);
		}

		// Filter dropdown.
		if ( this.$filter.length ) {
			this.$filter.on( 'change', function () {
				self.state.category = $( this ).val();
				self.state.paged    = 1;
				self.fetch();
			} );
		}

		// Pagination — event delegated.
		this.$wrapper.on( 'click', '.dua-pagination__link[data-paged]', function ( e ) {
			e.preventDefault();
			var paged = parseInt( $( this ).data( 'paged' ), 10 );
			if ( isNaN( paged ) || paged < 1 ) {
				return;
			}
			self.state.paged = paged;
			self.fetch( true );
		} );
	};

	DuaArchive.prototype.fetch = function ( scrollToTop ) {
		var self = this;
		this.$wrapper.addClass( 'is-loading' );

		$.ajax( {
			url:      DuaLibrary.ajaxUrl,
			method:   'POST',
			dataType: 'json',
			data: {
				action:   'dua_library_query',
				nonce:    DuaLibrary.nonce,
				search:   self.state.search,
				category: self.state.category,
				paged:    self.state.paged,
				per_page: self.state.perPage,
				orderby:  self.state.orderby,
				order:    self.state.order,
			},
		} )
			.done( function ( response ) {
				if ( response && response.success && response.data ) {
					self.$results.html( response.data.html );
					if ( self.$pagination.length ) {
						self.$pagination.html( response.data.pagination );
					}
					if ( scrollToTop ) {
						var offset = self.$wrapper.offset();
						if ( offset ) {
							$( 'html, body' ).animate( { scrollTop: offset.top - 40 }, 300 );
						}
					}
				} else {
					self.$results.html( '<div class="dua-empty">' + DuaLibrary.i18n.noResults + '</div>' );
					if ( self.$pagination.length ) {
						self.$pagination.empty();
					}
				}
			} )
			.fail( function () {
				self.$results.html( '<div class="dua-empty">' + DuaLibrary.i18n.noResults + '</div>' );
			} )
			.always( function () {
				self.$wrapper.removeClass( 'is-loading' );
			} );
	};

	/**
	 * Init all archive instances.
	 */
	function initArchives( $scope ) {
		$scope = $scope || $( document );
		$scope.find( '.dua-archive' ).each( function () {
			var $w = $( this );
			if ( $w.data( 'dua-inited' ) ) {
				return;
			}
			$w.data( 'dua-inited', true );
			$w.data( 'dua-instance', new DuaArchive( $w ) );
		} );
	}

	/**
	 * Init standalone pills (event target: archive wrapper).
	 */
	function initPills( $scope ) {
		$scope = $scope || $( document );
		$scope.find( '.dua-pills' ).each( function () {
			var $group = $( this );
			if ( $group.data( 'dua-pills-inited' ) ) {
				return;
			}
			$group.data( 'dua-pills-inited', true );

			$group.on( 'click', '.dua-pill', function ( e ) {
				e.preventDefault();
				var $btn     = $( this );
				var value    = $btn.data( 'value' ) || '';
				var targetId = $group.data( 'target' );
				var $archive = targetId ? $( '#' + targetId ) : $( '.dua-archive' ).first();

				$group.find( '.dua-pill' ).removeClass( 'is-active' );
				$btn.addClass( 'is-active' );

				if ( ! $archive.length ) {
					// No archive on page — go to main archive with category.
					if ( DuaLibrary.archiveUrl ) {
						window.location.href = DuaLibrary.archiveUrl + ( value ? '?dua_category=' + encodeURIComponent( value ) : '' );
					}
					return;
				}

				var instance = $archive.data( 'dua-instance' );
				if ( instance ) {
					instance.state.category = value;
					instance.state.paged    = 1;
					// Also sync dropdown if present.
					var $filter = $archive.find( '.dua-filter' );
					if ( $filter.length ) {
						$filter.val( value );
					}
					instance.fetch();
				}
			} );
		} );
	}

	/**
	 * Init standalone search / filter widgets that target an archive.
	 */
	function initStandalone( $scope ) {
		$scope = $scope || $( document );

		$scope.find( '.dua-standalone-search' ).each( function () {
			var $el      = $( this );
			if ( $el.data( 'dua-standalone-inited' ) ) {
				return;
			}
			$el.data( 'dua-standalone-inited', true );

			var targetId = $el.data( 'target' );
			var $input   = $el.find( '.dua-search' );

			$input.on(
				'input',
				debounce( function () {
					var value    = $( this ).val();
					var $archive = targetId ? $( '#' + targetId ) : $( '.dua-archive' ).first();
					if ( ! $archive.length ) {
						return;
					}
					var instance = $archive.data( 'dua-instance' );
					if ( instance ) {
						instance.state.search = value;
						instance.state.paged  = 1;
						instance.fetch();
					}
				}, DEBOUNCE_MS )
			);

			$input.on( 'keydown', function ( e ) {
				if ( e.key !== 'Enter' ) { return; }
				var $archive = targetId ? $( '#' + targetId ) : $( '.dua-archive' ).first();
				if ( ! $archive.length && DuaLibrary.archiveUrl ) {
					e.preventDefault();
					window.location.href = DuaLibrary.archiveUrl + '?s=' + encodeURIComponent( $input.val() );
				}
			} );
		} );

		$scope.find( '.dua-standalone-filter' ).each( function () {
			var $el      = $( this );
			if ( $el.data( 'dua-standalone-inited' ) ) {
				return;
			}
			$el.data( 'dua-standalone-inited', true );

			var targetId = $el.data( 'target' );
			var $select  = $el.find( '.dua-filter' );

			$select.on( 'change', function () {
				var value    = $( this ).val();
				var $archive = targetId ? $( '#' + targetId ) : $( '.dua-archive' ).first();
				if ( ! $archive.length ) {
					if ( DuaLibrary.archiveUrl ) {
						window.location.href = DuaLibrary.archiveUrl + ( value ? '?dua_category=' + encodeURIComponent( value ) : '' );
					}
					return;
				}
				var instance = $archive.data( 'dua-instance' );
				if ( instance ) {
					instance.state.category = value;
					instance.state.paged    = 1;
					instance.fetch();
				}
			} );
		} );
	}

	/**
	 * Copy link buttons.
	 */
	function initCopyLink( $scope ) {
		$scope = $scope || $( document );
		$scope.on( 'click.duaCopy', '.dua-copy-link', function ( e ) {
			e.preventDefault();
			var $btn    = $( this );
			var url     = $btn.data( 'url' ) || window.location.href;
			var copied  = $btn.data( 'copied' ) || DuaLibrary.i18n.copied;
			var $label  = $btn.find( '.dua-copy-link__label' );
			var original = $label.length ? $label.text() : '';

			var done = function () {
				$btn.addClass( 'is-copied' );
				if ( $label.length ) {
					$label.text( copied );
				}
				setTimeout( function () {
					$btn.removeClass( 'is-copied' );
					if ( $label.length ) {
						$label.text( original );
					}
				}, 1800 );
			};

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( url ).then( done ).catch( function () {
					fallback( url );
					done();
				} );
			} else {
				fallback( url );
				done();
			}
		} );

		function fallback( text ) {
			var ta = document.createElement( 'textarea' );
			ta.value    = text;
			ta.setAttribute( 'readonly', '' );
			ta.style.position = 'fixed';
			ta.style.opacity  = '0';
			document.body.appendChild( ta );
			ta.select();
			try { document.execCommand( 'copy' ); } catch ( e ) {}
			document.body.removeChild( ta );
		}
	}

	/**
	 * Print button.
	 */
	function initPrint( $scope ) {
		$scope = $scope || $( document );
		$scope.on( 'click.duaPrint', '.dua-print-btn', function ( e ) {
			e.preventDefault();
			window.print();
		} );
	}

	/**
	 * Auto-detect Arabic paragraphs inside Dua content and tag them with
	 * .dua-arabic-text so the stylesheet can render them with proper Arabic
	 * typography even when the editor hasn't explicitly marked them as RTL.
	 *
	 * @param {Element|Document} [root] Optional scope to limit the search.
	 */
	function initArabicDetection( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		// Arabic Unicode ranges (basic + supplement + extended + presentation forms).
		var arabicChar = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/g;
		var nonSpace   = /\S/g;
		var blocks = scope.querySelectorAll(
			'.dua-single-content p, .dua-single-content div, ' +
			'.dua-single-content h1, .dua-single-content h2, .dua-single-content h3, ' +
			'.dua-single-content h4, .dua-single-content h5, .dua-single-content h6, ' +
			'.dua-single-content li, .dua-single-content blockquote, ' +
			'.dua-library-content p, .dua-library-content div, ' +
			'.dua-library-content h1, .dua-library-content h2, .dua-library-content h3, ' +
			'.dua-library-content h4, .dua-library-content h5, .dua-library-content h6, ' +
			'.dua-library-content li, .dua-library-content blockquote'
		);
		blocks.forEach( function ( el ) {
			if ( el.classList.contains( 'dua-arabic-text' ) ) { return; }
			// Skip wrappers that contain a tagged Arabic child — let the child render.
			if ( el.querySelector( '.dua-arabic-text, [dir="rtl"], .arabic' ) ) { return; }
			var text = el.textContent || '';
			var totalMatches   = text.match( nonSpace );
			var arabicMatches  = text.match( arabicChar );
			var total  = totalMatches  ? totalMatches.length  : 0;
			var arabic = arabicMatches ? arabicMatches.length : 0;
			if ( total === 0 ) { return; }
			// If at least 40% of the non-whitespace characters are Arabic, tag it.
			if ( arabic / total >= 0.4 ) {
				el.classList.add( 'dua-arabic-text' );
			}
		} );
	}

	/**
	 * Boot.
	 */
	$( function () {
		initArchives();
		initPills();
		initStandalone();
		initCopyLink();
		initPrint();
		initArabicDetection();
	} );

	// Re-init inside Elementor editor (frontend preview).
	if ( window.elementorFrontend ) {
		window.elementorFrontend.hooks &&
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
				initArchives();
				initPills();
				initStandalone();
				initArabicDetection( $scope && $scope[0] ? $scope[0] : undefined );
			} );
	}

} )( jQuery );
