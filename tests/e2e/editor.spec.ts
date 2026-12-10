/**
 * The message editor offers only what the bar shows: no media, one row of buttons, a short
 * Text tab.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test( 'a message has only the buttons the bar shows', async ( {
	page,
	admin,
} ) => {
	await admin.visitAdminPage( 'post-new.php', 'post_type=website_notice' );
	await expect( page.locator( '#content_ifr' ) ).toBeVisible();

	await expect( page.locator( '#wp-content-media-buttons' ) ).toHaveCount(
		0
	);
	const toolbars = page.locator(
		'#wp-content-editor-container .mce-toolbar'
	);
	await expect( toolbars ).toHaveCount( 1 );
	await expect( toolbars.locator( '.mce-btn' ) ).toHaveCount( 6 );
	for ( const name of [
		'Bold',
		'Italic',
		'Underline',
		'Strikethrough',
		'Text color',
		'Insert/edit link',
	] ) {
		await expect(
			toolbars.getByRole( 'button', { name: new RegExp( `^${ name }` ) } )
		).toBeVisible();
	}

	await page.locator( '#content-html' ).click();
	expect(
		await page
			.locator( '#ed_toolbar input' )
			.evaluateAll( ( buttons ) =>
				buttons.map(
					( button ) => ( button as HTMLInputElement ).value
				)
			)
	).toEqual( [ 'b', 'i', 'link', 'del' ] );
	// The editor remembers the tab: back to Visual for the next test.
	await page.locator( '#content-tmce' ).click();
} );
