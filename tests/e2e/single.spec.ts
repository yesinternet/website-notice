/**
 * No message: no bar. One message: plain text, its link underlined and tall enough to tap, the
 * height variable right, readable focus, no axe violations. Struck-through text stays crossed out.
 * Padding: the stylesheet's by default, the settings' pixels.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import {
	BAR,
	VISITOR,
	createMessage,
	expectNoAxeViolations,
	heightVariable,
	resetSite,
	setSettings,
	themeOf,
} from './utils';

test.use( { storageState: VISITOR } );

test.describe( 'no message', () => {
	test.beforeAll( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		await createMessage( requestUtils, 'Switched off', { active: false } );
	} );

	test( 'no bar, no variable', async ( { page } ) => {
		await page.goto( '/' );
		await expect( page.locator( BAR ) ).toHaveCount( 0 );
		expect( await heightVariable( page ) ).toBe( '' );
	} );
} );

test.describe( 'one message', () => {
	test.beforeAll( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		await createMessage(
			requestUtils,
			'One message, long enough to wrap onto a second line on a narrow phone screen, <a href="/">read more</a>'
		);
	} );

	test( 'plain text, no slider', async ( { page } ) => {
		await page.goto( '/' );
		const bar = page.locator( BAR );
		await expect( bar ).toHaveCount( 1 );
		await expect( bar ).toContainText( /^One message, long enough/ );
		await expect(
			page.getByRole( 'region', { name: 'Announcements' } )
		).toHaveCount( 0 );
		await expect( bar.getByRole( 'button' ) ).toHaveCount( 0 );
	} );

	test( 'the link is underlined and at least 24 px tall', async ( {
		page,
	} ) => {
		await page.goto( '/' );
		const link = page.locator( BAR ).getByRole( 'link', {
			name: 'read more',
		} );
		await expect( link ).toHaveCSS( 'text-decoration-line', 'underline' );
		const box = await link.boundingBox();
		expect( box!.height ).toBeGreaterThanOrEqual( 24 );
	} );

	test( 'Review Focus 1: a focused link stays readable', async ( {
		page,
	} ) => {
		await page.goto( '/' );
		const bar = page.locator( BAR );
		const link = bar.getByRole( 'link', { name: 'read more' } );
		await link.focus();
		const colours = await link.evaluate( ( element ) => ( {
			background: getComputedStyle( element ).backgroundColor,
			color: getComputedStyle( element ).color,
			barColor: getComputedStyle(
				element.closest( '.wp-block-website-notice-bar' )!
			).color,
		} ) );
		expect( colours.background ).toBe( 'rgba(0, 0, 0, 0)' );
		expect( colours.color ).toBe( colours.barColor );
	} );

	test( 'the height variable follows the bar', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 800 } );
		await page.goto( '/' );
		const bar = page.locator( BAR );
		await expect( bar ).toHaveAttribute( 'data-website-notice-ready', '' );
		const wide = ( await bar.boundingBox() )!.height;
		expect( parseFloat( await heightVariable( page ) ) ).toBeCloseTo(
			wide,
			0
		);

		await page.setViewportSize( { width: 320, height: 800 } );
		await expect
			.poll( async () => parseFloat( await heightVariable( page ) ) )
			.toBeGreaterThan( wide );
		const narrow = ( await bar.boundingBox() )!.height;
		expect( parseFloat( await heightVariable( page ) ) ).toBeCloseTo(
			narrow,
			0
		);
	} );

	test( 'axe', async ( { page } ) => {
		await page.goto( '/' );
		await expectNoAxeViolations( page );
	} );
} );

test.describe( 'struck-through text', () => {
	test.beforeAll( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		// As the classic editor's Strikethrough writes it.
		await createMessage( requestUtils, 'Was <del>€50</del>, now €30' );
	} );

	test( 'shows crossed out', async ( { page } ) => {
		await page.goto( '/' );
		const struck = page.locator( `${ BAR } del` );
		await expect( struck ).toHaveText( '€50' );
		await expect( struck ).toHaveCSS(
			'text-decoration-line',
			'line-through'
		);
	} );
} );

test.describe( 'a span with a class and a font size', () => {
	test.beforeAll( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		// As typed in the Code tab.
		await createMessage(
			requestUtils,
			'Sale <span class="promo" id="x" style="font-size: 30px; position: fixed">today</span>'
		);
	} );

	test( 'keeps its class and font size, nothing else', async ( { page } ) => {
		await page.goto( '/' );
		const span = page.locator( `${ BAR } .website-notice__text span` );
		await expect( span ).toHaveText( 'today' );
		await expect( span ).toHaveAttribute( 'class', 'promo' );
		await expect( span ).toHaveAttribute( 'style', 'font-size: 30px' );
		await expect( span ).not.toHaveAttribute( 'id' );
		await expect( span ).toHaveCSS( 'font-size', '30px' );
	} );
} );

test.describe( 'padding', () => {
	test.beforeAll( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		await createMessage( requestUtils, 'Padded' );
	} );

	test( 'half the font size above and below, the font size on the sides, by default', async ( {
		page,
	} ) => {
		await page.goto( '/' );
		const padding = await page.locator( BAR ).evaluate( ( element ) => {
			const style = getComputedStyle( element );
			const size = parseFloat( style.fontSize );
			return [
				parseFloat( style.paddingTop ) / size,
				parseFloat( style.paddingBottom ) / size,
				parseFloat( style.paddingLeft ) / size,
				parseFloat( style.paddingRight ) / size,
			];
		} );
		expect( padding ).toEqual( [ 0.5, 0.5, 1, 1 ] );
	} );

	test( 'the settings’ pixels', async ( { page, requestUtils } ) => {
		await setSettings( requestUtils, {
			padding_vertical: 0,
			padding_horizontal: 20,
		} );
		await page.goto( '/' );
		const bar = page.locator( BAR );
		await expect( bar ).toHaveCSS( 'padding', '0px 20px' );
	} );
} );
