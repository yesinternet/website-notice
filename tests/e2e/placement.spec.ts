/**
 * Placement: the block in a block theme's header with automatic placement prints one bar;
 * manual placement prints the bar only where the shortcode is; the block's editor preview.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import {
	BAR,
	VISITOR,
	createMessage,
	deleteMessages,
	resetSite,
	setSettings,
	themeOf,
} from './utils';

test.describe( 'on the front end', () => {
	test.use( { storageState: VISITOR } );

	test.beforeEach( async ( { requestUtils }, testInfo ) => {
		await resetSite( requestUtils, themeOf( testInfo ) );
		await createMessage( requestUtils, 'A placed message' );
	} );

	test( 'the block in the header, automatic placement: one bar', async ( {
		page,
		requestUtils,
	}, testInfo ) => {
		test.skip(
			themeOf( testInfo ) !== 'twentytwentyfive',
			'Block themes only'
		);
		const path = '/wp/v2/template-parts/twentytwentyfive//header';
		const part = await requestUtils.rest< { content: { raw: string } } >( {
			path,
			params: { context: 'edit' },
		} );
		await requestUtils.rest( {
			method: 'POST',
			path,
			data: {
				content: `<!-- wp:website-notice/bar /-->\n${ part.content.raw }`,
			},
		} );
		await page.goto( '/' );
		await expect( page.locator( BAR ) ).toHaveCount( 1 );
		await expect( page.locator( `header ${ BAR }` ) ).toHaveCount( 1 );
	} );

	test( 'automatic placement: at the top of the page', async ( { page } ) => {
		await page.goto( '/' );
		const first = await page.evaluate(
			() =>
				document.querySelector( '.wp-block-website-notice-bar' )
					?.previousElementSibling?.tagName ?? 'NONE'
		);
		// Only scripts, links or nothing come before the bar in <body>.
		expect( [ 'NONE', 'SCRIPT', 'LINK', 'STYLE' ] ).toContain( first );
	} );

	test( 'Review Focus 1: inside the page, a focused link keeps a visible outline', async ( {
		page,
		requestUtils,
	} ) => {
		await deleteMessages( requestUtils );
		await createMessage(
			requestUtils,
			'A placed message, <a href="/">with a link</a>'
		);
		await setSettings( requestUtils, { placement: 'manual' } );
		const created = ( await requestUtils.createPage( {
			title: 'Shortcode',
			content: '[website_notice]',
			status: 'publish',
		} ) ) as unknown as { link: string };
		await page.goto( created.link );
		const link = page
			.locator( BAR )
			.getByRole( 'link', { name: 'with a link' } );
		await link.focus();
		const style = await link.evaluate( ( element ) => {
			const computed = getComputedStyle( element );
			return {
				outlineColor: computed.outlineColor,
				outlineWidth: parseFloat( computed.outlineWidth ),
				outlineStyle: computed.outlineStyle,
				background: computed.backgroundColor,
			};
		} );
		expect( style.outlineStyle ).toBe( 'solid' );
		expect( style.outlineWidth ).toBeGreaterThanOrEqual( 2 );
		expect( style.outlineColor ).not.toBe( 'rgba(0, 0, 0, 0)' );
		expect( style.background ).toBe( 'rgba(0, 0, 0, 0)' );
	} );

	test( 'Review Focus 1: inside a coloured group, the buttons stay transparent', async ( {
		page,
		requestUtils,
	} ) => {
		await createMessage( requestUtils, 'A second placed message' );
		await setSettings( requestUtils, {
			placement: 'manual',
			dismissible: true,
		} );
		const created = ( await requestUtils.createPage( {
			title: 'Group',
			content:
				'<!-- wp:group {"backgroundColor":"black"} --><div class="wp-block-group has-black-background-color has-background">[website_notice]</div><!-- /wp:group -->',
			status: 'publish',
		} ) ) as unknown as { link: string };
		await page.goto( created.link );
		const buttons = page.locator( BAR ).getByRole( 'button' );
		await expect( buttons ).toHaveCount( 4 );
		await page.mouse.move( 5, 5 );
		for ( const button of await buttons.all() ) {
			await expect( button ).toHaveCSS(
				'background-color',
				'rgba(0, 0, 0, 0)'
			);
		}
	} );

	test( 'manual placement: only where the shortcode is', async ( {
		page,
		requestUtils,
	} ) => {
		await setSettings( requestUtils, { placement: 'manual' } );
		await page.goto( '/' );
		await expect( page.locator( BAR ) ).toHaveCount( 0 );
		const created = ( await requestUtils.createPage( {
			title: 'Shortcode',
			content: '[website_notice]',
			status: 'publish',
		} ) ) as unknown as { link: string };
		await page.goto( created.link );
		await expect( page.locator( BAR ) ).toHaveCount( 1 );
	} );
} );

test( 'the editor shows a placeholder without messages', async ( {
	admin,
	editor,
	requestUtils,
}, testInfo ) => {
	test.skip(
		themeOf( testInfo ) !== 'twentytwentyfive',
		'The editor is the same in both themes'
	);
	await resetSite( requestUtils, themeOf( testInfo ) );
	await deleteMessages( requestUtils );
	await admin.createNewPost();
	await editor.insertBlock( { name: 'website-notice/bar' } );
	await expect(
		editor.canvas.getByText( 'No message is shown today.' )
	).toBeVisible();
} );
