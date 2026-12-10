/**
 * Keeps --website-notice-height on <html> equal to the bar's height (0px once it is closed), so
 * a theme can offset a sticky header, and makes the close button work: the bar stays closed in
 * this browser until the messages change (their key, set by the server). Loaded wherever the
 * bar is printed.
 */
( () => {
	const DISMISSED = 'website-notice-dismissed';
	const root = document.documentElement;
	const bar = document.querySelector( '.wp-block-website-notice-bar' );
	const setHeight = ( pixels ) =>
		root.style.setProperty( '--website-notice-height', `${ pixels }px` );

	if ( ! bar || root.classList.contains( DISMISSED ) ) {
		setHeight( 0 );
		return;
	}

	const measure = () => setHeight( bar.getBoundingClientRect().height );
	measure();
	new window.ResizeObserver( measure ).observe( bar );

	// Hides the bar, and moves focus to the next thing the visitor can use after it.
	const hide = () => {
		const focusable = [
			...document.querySelectorAll(
				'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
			),
		].find(
			( element ) =>
				// eslint-disable-next-line no-bitwise
				bar.compareDocumentPosition( element ) &
					window.Node.DOCUMENT_POSITION_FOLLOWING &&
				! bar.contains( element ) &&
				element.getClientRects().length > 0
		);
		root.classList.add( DISMISSED );
		setHeight( 0 );
		if ( focusable ) {
			focusable.focus();
		} else {
			document.body.setAttribute( 'tabindex', '-1' );
			document.body.focus();
		}
	};

	/*
	 * With the animation on, the bar folds up from its height before it goes (the stylesheet's
	 * .is-leaving), unless the visitor asks for less motion. A timer closes it even if a theme
	 * removed the animation, so no animationend ever comes.
	 */
	const slideUp = ( done ) => {
		if (
			! bar.classList.contains( 'is-animated' ) ||
			window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
		) {
			done();
			return;
		}
		let finished = false;
		const finish = () => {
			if ( ! finished ) {
				finished = true;
				done();
			}
		};
		bar.addEventListener( 'animationend', ( event ) => {
			if (
				event.target === bar &&
				event.animationName === 'website-notice-out'
			) {
				finish();
			}
		} );
		window.setTimeout( finish, 500 );
		bar.style.setProperty(
			'--website-notice-closing-height',
			`${ bar.getBoundingClientRect().height }px`
		);
		bar.classList.remove( 'is-entering' );
		bar.classList.add( 'is-leaving' );
	};

	const close = bar.querySelector( '.website-notice__close' );
	if ( close ) {
		close.addEventListener( 'click', () => {
			if ( bar.classList.contains( 'is-leaving' ) ) {
				return;
			}
			try {
				window.localStorage.setItem(
					DISMISSED,
					bar.dataset.websiteNoticeKey || ''
				);
			} catch {
				// Storage blocked: the bar is closed for this page only.
			}
			slideUp( hide );
		} );
	}

	bar.setAttribute( 'data-website-notice-ready', '' );
} )();
