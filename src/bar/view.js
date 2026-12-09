/**
 * The slider: each message shows for a few seconds. Rotation stops while the pointer is over
 * the bar, while keyboard focus is inside it, after the pause button, and always when the
 * visitor prefers reduced motion. Each message gets a full turn from the moment it shows or the
 * visitor lets go of the bar. While it rotates, changes aren't announced; after the visitor's
 * own action they are (aria-live). WebsiteNotice\Block renders the same state first.
 */
import {
	store,
	getContext,
	getElement,
	withScope,
} from '@wordpress/interactivity';

// How often the slider checks whether the current message's turn is over, in milliseconds.
const TICK = 500;

/**
 * Whether the slider rotates. Block::rotating() has the same rule.
 *
 * @param {Object} context The slider's context.
 * @return {boolean} Whether it rotates.
 */
const rotating = ( context ) =>
	! context.stopped &&
	! context.hovered &&
	! context.focused &&
	! context.reduced;

/**
 * Starts the current message's turn again.
 *
 * @param {Object} context The slider's context.
 */
const restart = ( context ) => {
	context.since = Date.now();
};

/**
 * Shows another message, for a full turn.
 *
 * @param {Object} context The slider's context.
 * @param {number} step    1 for the next message, -1 for the previous one.
 */
const move = ( context, step ) => {
	context.current =
		( context.current + step + context.count ) % context.count;
	restart( context );
};

/**
 * Holds the slider, or lets go of it: either way, the message on show gets a full turn once
 * the slider rotates again.
 *
 * @param {Object}  context The slider's context.
 * @param {string}  reason  "stopped", "hovered", "focused" or "reduced".
 * @param {boolean} value   Whether that reason holds now.
 */
const hold = ( context, reason, value ) => {
	context[ reason ] = value;
	restart( context );
};

const { state } = store( 'website-notice', {
	state: {
		get isCurrent() {
			const context = getContext();
			return context.index === context.current;
		},
		get live() {
			return rotating( getContext() ) ? 'off' : 'polite';
		},
		get rotationLabel() {
			return getContext().stopped ? state.playLabel : state.pauseLabel;
		},
	},
	actions: {
		previous() {
			move( getContext(), -1 );
		},
		next() {
			move( getContext(), 1 );
		},
		toggle() {
			const context = getContext();
			hold( context, 'stopped', ! context.stopped );
		},
		hover() {
			hold( getContext(), 'hovered', true );
		},
		unhover() {
			hold( getContext(), 'hovered', false );
		},
		focus() {
			hold( getContext(), 'focused', true );
		},
		blur( event ) {
			if ( ! getElement().ref.contains( event.relatedTarget ) ) {
				hold( getContext(), 'focused', false );
			}
		},
	},
	callbacks: {
		start() {
			const context = getContext();
			const motion = window.matchMedia(
				'(prefers-reduced-motion: reduce)'
			);
			const onMotion = withScope( ( event ) => {
				hold( context, 'reduced', event.matches );
			} );
			context.reduced = motion.matches;
			restart( context );
			motion.addEventListener( 'change', onMotion );
			const timer = window.setInterval(
				withScope( () => {
					if (
						rotating( context ) &&
						Date.now() - context.since >= context.interval
					) {
						move( context, 1 );
					}
				} ),
				TICK
			);
			context.ready = true;
			// The runtime calls this when the bar leaves the page.
			return () => {
				window.clearInterval( timer );
				motion.removeEventListener( 'change', onMotion );
			};
		},
	},
} );
