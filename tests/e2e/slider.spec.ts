/**
 * Two messages: the slider rotates every 4 seconds and stops on hover, on keyboard focus, with
 * its pause button and with reduced motion; a message the visitor moved to gets a full turn; a
 * change is announced only after the visitor's action; nothing shifts. Time runs on
 * Playwright's clock.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import {
	BAR,
	VISITOR,
	createMessage,
	expectNoAxeViolations,
	layoutShift,
	openOnClock,
	recordLayoutShifts,
	resetSite,
	themeOf,
} from './utils';

// The default seconds per message.
const INTERVAL = 4000;
const FIRST = /^First message/;
const SECOND = /^Second message/;

test.use( { storageState: VISITOR } );

test.beforeAll( async ( { requestUtils }, testInfo ) => {
	await resetSite( requestUtils, themeOf( testInfo ) );
	await createMessage(
		requestUtils,
		'First message, <a href="/">with a link</a>',
		{ order: 1 }
	);
	await createMessage( requestUtils, 'Second message', { order: 2 } );
} );

test( 'the first message, then the next one', async ( { page } ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await expect( current ).toHaveText( FIRST );
	await expect( current ).toBeVisible();
	// The next message is painted but unseen (a rotation isn't a late LCP), and inert.
	const next = bar.locator( '.website-notice__slide:not(.is-current)' );
	await expect( next ).toHaveAttribute( 'inert', '' );
	expect(
		Number(
			await next.evaluate(
				( slide ) => getComputedStyle( slide ).opacity
			)
		)
	).toBeLessThan( 0.01 );
	await expect( current ).not.toHaveAttribute( 'inert' );
	await expect( bar.locator( '.website-notice__slides' ) ).toHaveAttribute(
		'aria-live',
		'off'
	);
	await page.clock.runFor( INTERVAL - 1000 );
	await expect( current ).toHaveText( FIRST );
	await page.clock.runFor( 1500 );
	await expect( current ).toHaveText( SECOND );
	await expect( next ).toHaveText( FIRST );
	await expect( next ).toHaveAttribute( 'inert', '' );
	await page.clock.runFor( INTERVAL );
	await expect( current ).toHaveText( FIRST );
} );

test( 'it stops while the pointer is over it', async ( { page } ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await bar.hover();
	await page.clock.runFor( INTERVAL * 3 );
	await expect( current ).toHaveText( FIRST );
	await page.mouse.move( 10, 500 );
	await page.clock.runFor( INTERVAL + 500 );
	await expect( current ).toHaveText( SECOND );
} );

test( 'by keyboard: focus stops it; next and previous are announced', async ( {
	page,
} ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await bar.getByRole( 'button', { name: 'Next message' } ).focus();
	await page.keyboard.press( 'Enter' );
	await expect( current ).toHaveText( SECOND );
	await expect( bar.locator( '.website-notice__slides' ) ).toHaveAttribute(
		'aria-live',
		'polite'
	);
	await page.clock.runFor( INTERVAL * 3 );
	await expect( current ).toHaveText( SECOND );
	await page.keyboard.press( 'Shift+Tab' );
	await page.keyboard.press( 'Shift+Tab' );
	await expect(
		bar.getByRole( 'button', { name: 'Previous message' } )
	).toBeFocused();
	await page.keyboard.press( 'Enter' );
	await expect( current ).toHaveText( FIRST );
} );

test( 'the pause button stops it until it is pressed again', async ( {
	page,
} ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await bar.getByRole( 'button', { name: 'Pause the messages' } ).click();
	await expect(
		bar.getByRole( 'button', { name: 'Play the messages' } )
	).toBeVisible();
	// Pointer and focus leave the bar: only the button holds it now.
	await page.mouse.click( 10, 500 );
	await page.clock.runFor( INTERVAL * 3 );
	await expect( current ).toHaveText( FIRST );
	await expect( bar.locator( '.website-notice__slides' ) ).toHaveAttribute(
		'aria-live',
		'polite'
	);
	await bar.getByRole( 'button', { name: 'Play the messages' } ).click();
	await page.mouse.click( 10, 500 );
	await page.clock.runFor( INTERVAL + 500 );
	await expect( current ).toHaveText( SECOND );
} );

test( 'a message the visitor moved to stays for a full interval', async ( {
	page,
} ) => {
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	// Late in the first message's turn, the visitor moves on, then leaves the bar.
	await page.clock.runFor( INTERVAL - 2000 );
	const next = bar.getByRole( 'button', { name: 'Next message' } );
	await next.click();
	await expect( current ).toHaveText( SECOND );
	await next.evaluate( ( button: HTMLElement ) => button.blur() );
	await page.mouse.move( 10, 500 );
	for ( let waited = 500; waited < INTERVAL; waited += 500 ) {
		await page.clock.runFor( 500 );
		await expect( current, `${ waited } ms after leaving` ).toHaveText(
			SECOND
		);
	}
	await page.clock.runFor( 1000 );
	await expect( current ).toHaveText( FIRST );
} );

test( 'with reduced motion: no rotation, previous and next', async ( {
	page,
} ) => {
	await page.emulateMedia( { reducedMotion: 'reduce' } );
	await openOnClock( page );
	const bar = page.getByRole( 'region', { name: 'Announcements' } );
	const current = bar.locator( '.website-notice__slide.is-current' );
	await expect(
		bar.getByRole( 'button', { name: 'Pause the messages' } )
	).toBeHidden();
	await expect( bar.locator( '.website-notice__slides' ) ).toHaveAttribute(
		'aria-live',
		'polite'
	);
	await page.clock.runFor( INTERVAL * 3 );
	await expect( current ).toHaveText( FIRST );
	await bar.getByRole( 'button', { name: 'Next message' } ).click();
	await expect( current ).toHaveText( SECOND );
} );

test( 'Review Focus 1: targets are transparent and at least 24 px', async ( {
	page,
} ) => {
	await openOnClock( page );
	const buttons = page.locator( BAR ).getByRole( 'button' );
	await expect( buttons ).toHaveCount( 3 );
	for ( const button of await buttons.all() ) {
		const box = ( await button.boundingBox() )!;
		expect( box.width ).toBeGreaterThanOrEqual( 24 );
		expect( box.height ).toBeGreaterThanOrEqual( 24 );
		await expect( button ).toHaveCSS(
			'background-color',
			'rgba(0, 0, 0, 0)'
		);
	}
} );

test( 'no layout shift while it loads and rotates', async ( { page } ) => {
	await recordLayoutShifts( page );
	await openOnClock( page );
	const bar = page.locator( BAR );
	const before = await bar.boundingBox();
	await page.clock.runFor( INTERVAL * 2 + 500 );
	await bar.getByRole( 'button', { name: 'Next message' } ).click();
	await page.mouse.move( 10, 500 );
	expect( await bar.boundingBox() ).toEqual( before );
	expect( await layoutShift( page ) ).toBe( 0 );
} );

test( 'axe', async ( { page } ) => {
	await openOnClock( page );
	await expectNoAxeViolations( page );
} );
