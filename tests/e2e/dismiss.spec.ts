/**
 * The optional close button: it hides the bar, the bar stays hidden on the next page with no
 * flash, and it comes back when the messages change.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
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

test.beforeEach( async ( { requestUtils }, testInfo ) => {
	await resetSite( requestUtils, themeOf( testInfo ), { dismissible: true } );
	await createMessage( requestUtils, 'A message you can close' );
} );

test( 'closes, stays closed, returns when the messages change', async ( {
	page,
	requestUtils,
} ) => {
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toHaveAttribute( 'data-website-notice-ready', '' );
	await bar.getByRole( 'button', { name: 'Close announcements' } ).click();
	await expect( bar ).toBeHidden();
	expect( await heightVariable( page ) ).toBe( '0px' );
	// Focus has left the bar.
	expect(
		await bar.evaluate( ( element ) =>
			element.contains( element.ownerDocument.activeElement )
		)
	).toBe( false );

	await recordLayoutShifts( page );
	await page.reload();
	await expect( page.locator( 'html' ) ).toHaveClass(
		/\bwebsite-notice-dismissed\b/
	);
	await expect( bar ).toBeHidden();
	expect( await layoutShift( page ) ).toBe( 0 );

	await createMessage( requestUtils, 'A new message' );
	await page.reload();
	await expect( bar ).toBeVisible();
} );

test( 'no close button unless the setting is on', async ( {
	page,
	requestUtils,
} ) => {
	await setSettings( requestUtils, { dismissible: false } );
	await page.goto( '/' );
	await expect(
		page
			.locator( BAR )
			.getByRole( 'button', { name: 'Close announcements' } )
	).toHaveCount( 0 );
} );

test( 'closing the slider on a wide screen hides it', async ( {
	page,
	requestUtils,
} ) => {
	await createMessage( requestUtils, 'A second message' );
	await page.setViewportSize( { width: 1280, height: 800 } );
	await page.goto( '/' );
	const bar = page.locator( BAR );
	await expect( bar ).toHaveClass( /\bis-slider\b/ );
	await expect( bar ).toHaveAttribute( 'data-website-notice-ready', '' );
	await bar.getByRole( 'button', { name: 'Close announcements' } ).click();
	await expect( bar ).toBeHidden();
	await page.reload();
	await expect( bar ).toBeHidden();
} );
