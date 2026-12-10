/**
 * The optional slide: on the homepage the bar's colour is there from the first frame and its
 * content slides in from the top, without moving the page; still on other pages and for
 * visitors who ask for less motion; closing folds the bar up.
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
 * The CSS animations of the bar's content (its children), without repeats.
 *
 * @param bar The bar.
 */
const contentAnimations = ( bar: Locator ): Promise< string[] > =>
	bar.evaluate( ( element ) => [
		...new Set(
			[ ...element.children ]
				.map( ( child ) => getComputedStyle( child ).animationName )
				.filter( ( name ) => 'none' !== name )
		),
	] );

/**
 * Waits until the bar's animations end.
 *
 * @param bar The bar.
 */
const settled = ( bar: Locator ): Promise< unknown > =>
	bar.evaluate( ( element ) =>
		Promise.all(
			element
				.getAnimations( { subtree: true } )
				.map( ( running ) => running.finished )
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
	expect( await animation( bar ) ).toBe( 'none' );
	expect( await contentAnimations( bar ) ).toEqual( [ 'website-notice-in' ] );
	await settled( bar );
	await expect( bar ).toBeVisible();
	await expect( bar.locator( '.website-notice__message' ) ).toHaveCSS(
		'transform',
		'none'
	);
	expect( await layoutShift( page ) ).toBe( 0 );
} );

test( 'the bar’s colour is there from the first frame', async ( { page } ) => {
	await page.goto( '/' );
	const bar = page.locator( BAR );
	// The first frame of the slide: whatever is at the bar's top is the bar, not the page
	// behind it (a white strip above a dark header).
	const covered = await bar.evaluate( ( element ) => {
		for ( const running of element.getAnimations( { subtree: true } ) ) {
			running.pause();
			running.currentTime = 0;
		}
		const box = element.getBoundingClientRect();
		const hit = element.ownerDocument.elementFromPoint(
			box.left + 5,
			box.top + 2
		);
		return !! hit && element.contains( hit );
	} );
	expect( covered ).toBe( true );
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
	expect( await contentAnimations( bar ) ).toEqual( [] );
} );

test( 'still for visitors who ask for less motion', async ( { page } ) => {
	await page.emulateMedia( { reducedMotion: 'reduce' } );
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toBeVisible();
	expect( await animation( bar ) ).toBe( 'none' );
	expect( await contentAnimations( bar ) ).toEqual( [] );
} );

test( 'still when the setting is off', async ( { page, requestUtils } ) => {
	await setSettings( requestUtils, { animate: false } );
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toBeVisible();
	expect( await animation( bar ) ).toBe( 'none' );
	expect( await contentAnimations( bar ) ).toEqual( [] );
} );

test( 'folds up when closed', async ( { page, requestUtils } ) => {
	await setSettings( requestUtils, { animate: true, dismissible: true } );
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toHaveAttribute( 'data-website-notice-ready', '' );
	await settled( bar );
	// Right after the click the bar is still there, folding up: halfway, it is shorter and
	// still at the top (it doesn't slide away and leave its space empty).
	const leaving = await bar.evaluate( ( element ) => {
		const before = element.getBoundingClientRect();
		element
			.querySelector< HTMLButtonElement >( '.website-notice__close' )
			?.click();
		const running = element.getAnimations();
		const display = getComputedStyle( element ).display;
		for ( const each of running ) {
			each.pause();
			each.currentTime = 150;
		}
		const halfway = element.getBoundingClientRect();
		for ( const each of running ) {
			each.play();
		}
		return {
			display,
			running: running.map(
				( each ) => ( each as CSSAnimation ).animationName
			),
			shorter: halfway.height < before.height - 1,
			top: halfway.top - before.top,
		};
	} );
	expect( leaving.display ).not.toBe( 'none' );
	expect( leaving.running ).toEqual( [ 'website-notice-out' ] );
	expect( leaving.shorter ).toBe( true );
	expect( leaving.top ).toBe( 0 );
	await expect( bar ).toBeHidden();
	expect( await heightVariable( page ) ).toBe( '0px' );
	expect(
		await bar.evaluate( ( element ) =>
			element.contains( element.ownerDocument.activeElement )
		)
	).toBe( false );
} );
