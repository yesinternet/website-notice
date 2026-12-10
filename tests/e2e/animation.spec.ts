/**
 * The optional slide: in from the top on the homepage, without moving the page; still on other
 * pages and for visitors who ask for less motion; up and away when closed.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Locator } from '@playwright/test';
import {
	BAR,
	VISITOR,
	createMessage,
	heightVariable,
	layoutShift,
	recordLayoutShifts,
	resetSite,
	setSettings,
	themeOf,
} from './utils';

test.use( { storageState: VISITOR } );

/**
 * The bar's CSS animation, "none" without one. Read from the style, not from the running
 * animations, so a page that loads slower than the slide doesn't change the answer.
 *
 * @param bar The bar.
 */
const animation = ( bar: Locator ): Promise< string > =>
	bar.evaluate( ( element ) => getComputedStyle( element ).animationName );

/**
 * Waits until the bar's animations end.
 *
 * @param bar The bar.
 */
const settled = ( bar: Locator ): Promise< unknown > =>
	bar.evaluate( ( element ) =>
		Promise.all(
			element.getAnimations().map( ( running ) => running.finished )
		)
	);

test.beforeEach( async ( { requestUtils }, testInfo ) => {
	await resetSite( requestUtils, themeOf( testInfo ), { animate: true } );
	await createMessage( requestUtils, 'A message that slides in' );
} );

test( 'slides in on the homepage without moving the page', async ( {
	page,
} ) => {
	await recordLayoutShifts( page );
	await page.goto( '/' );
	const bar = page.locator( BAR );
	expect( await animation( bar ) ).toBe( 'website-notice-in' );
	await settled( bar );
	await expect( bar ).toBeVisible();
	await expect( bar ).toHaveCSS( 'transform', 'none' );
	expect( await layoutShift( page ) ).toBe( 0 );
} );

test( 'still on other pages', async ( { page, requestUtils } ) => {
	const other = await requestUtils.createPage( {
		title: 'Another page',
		status: 'publish',
	} );
	await page.goto( other.link );
	const bar = page.locator( BAR );
	await expect( bar ).toBeVisible();
	expect( await animation( bar ) ).toBe( 'none' );
} );

test( 'still for visitors who ask for less motion', async ( { page } ) => {
	await page.emulateMedia( { reducedMotion: 'reduce' } );
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toBeVisible();
	expect( await animation( bar ) ).toBe( 'none' );
} );

test( 'still when the setting is off', async ( { page, requestUtils } ) => {
	await setSettings( requestUtils, { animate: false } );
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toBeVisible();
	expect( await animation( bar ) ).toBe( 'none' );
} );

test( 'slides up when closed', async ( { page, requestUtils } ) => {
	await setSettings( requestUtils, { animate: true, dismissible: true } );
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toHaveAttribute( 'data-website-notice-ready', '' );
	await settled( bar );
	// Right after the click the bar is still there, sliding up.
	const leaving = await bar.evaluate( ( element ) => {
		element
			.querySelector< HTMLButtonElement >( '.website-notice__close' )
			?.click();
		return {
			display: getComputedStyle( element ).display,
			running: element
				.getAnimations()
				.map(
					( running ) => ( running as CSSAnimation ).animationName
				),
		};
	} );
	expect( leaving.display ).not.toBe( 'none' );
	expect( leaving.running ).toEqual( [ 'website-notice-out' ] );
	await expect( bar ).toBeHidden();
	expect( await heightVariable( page ) ).toBe( '0px' );
	expect(
		await bar.evaluate( ( element ) =>
			element.contains( element.ownerDocument.activeElement )
		)
	).toBe( false );
} );
