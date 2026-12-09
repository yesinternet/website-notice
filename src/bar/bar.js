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

	const close = bar.querySelector( '.website-notice__close' );
	if ( close ) {
		close.addEventListener( 'click', () => {
			try {
				window.localStorage.setItem(
					DISMISSED,
					bar.dataset.websiteNoticeKey || ''
				);
			} catch {
				// Storage blocked: the bar is closed for this page only.
			}
			// Focus moves to the next thing the visitor can use after the bar.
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
		} );
	}

	bar.setAttribute( 'data-website-notice-ready', '' );
} )();
