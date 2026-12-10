/**
 * Helpers for the bar's browser tests: site set-up through the REST API, Playwright's clock
 * with the Interactivity API, layout shifts and axe.
 */
import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, type TestInfo } from '@playwright/test';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

export const BAR = '.wp-block-website-notice-bar';

/** A visitor: not logged in. */
export const VISITOR = { cookies: [], origins: [] };

export const DEFAULTS = {
	seconds: 4,
	placement: 'auto',
	background: '#1e1e1e',
	color: '#ffffff',
	align: 'center',
	font_size: 0,
	line_height: 1,
	padding_vertical: '' as number | string,
	padding_horizontal: '' as number | string,
	animate: false,
	dismissible: false,
	delete_on_uninstall: false,
};

type Settings = Partial< typeof DEFAULTS >;

/**
 * The theme the current project runs with.
 *
 * @param testInfo The test.
 */
export const themeOf = ( testInfo: TestInfo ): string =>
	testInfo.project.metadata.theme as string;

/**
 * The project's theme, no messages, pages or edited template parts, and these settings.
 *
 * @param requestUtils REST helpers.
 * @param theme        The theme's slug.
 * @param settings     Settings other than the defaults.
 */
export async function resetSite(
	requestUtils: RequestUtils,
	theme: string,
	settings: Settings = {}
): Promise< void > {
	await requestUtils.activateTheme( theme );
	await deleteMessages( requestUtils );
	await requestUtils.deleteAllPages();
	await requestUtils.deleteAllTemplates( 'wp_template_part' );
	await setSettings( requestUtils, settings );
}

/**
 * Saves the settings: the defaults with these changes.
 *
 * @param requestUtils REST helpers.
 * @param settings     Settings other than the defaults.
 */
export async function setSettings(
	requestUtils: RequestUtils,
	settings: Settings = {}
): Promise< void > {
	await requestUtils.rest( {
		method: 'POST',
		path: '/wp/v2/settings',
		data: { website_notice_settings: { ...DEFAULTS, ...settings } },
	} );
}

/**
 * A published message, switched on unless told otherwise.
 *
 * @param requestUtils   REST helpers.
 * @param content        The message.
 * @param options        Its fields.
 * @param options.order  Its order field.
 * @param options.active Whether it is switched on.
 * @param options.start  Its start date, YYYY-MM-DD.
 * @param options.end    Its end date, YYYY-MM-DD.
 * @return Its ID.
 */
export async function createMessage(
	requestUtils: RequestUtils,
	content: string,
	{ order = 0, active = true, start = '', end = '' } = {}
): Promise< number > {
	const post = await requestUtils.rest< { id: number } >( {
		method: 'POST',
		path: '/wp/v2/website_notice',
		data: {
			title: 'Message',
			content,
			status: 'publish',
			menu_order: order,
			meta: {
				website_notice_active: active,
				website_notice_start: start,
				website_notice_end: end,
			},
		},
	} );
	return post.id;
}

/**
 * Deletes every message for good.
 *
 * @param requestUtils REST helpers.
 */
export async function deleteMessages(
	requestUtils: RequestUtils
): Promise< void > {
	const posts = await requestUtils.rest< { id: number }[] >( {
		path: '/wp/v2/website_notice',
		params: { per_page: 100, status: 'publish,draft,trash' },
	} );
	for ( const post of posts ) {
		await requestUtils.rest( {
			method: 'DELETE',
			path: `/wp/v2/website_notice/${ post.id }`,
			params: { force: true },
		} );
	}
}

/**
 * Opens a page on Playwright's clock, with the pointer away from the bar, and waits until the
 * slider runs. The clock's stand-in `performance` has no navigation entry, which the
 * Interactivity runtime reads to know the page has loaded, so the real one is kept.
 *
 * @param page The page.
 * @param path Its path.
 */
export async function openOnClock( page: Page, path = '/' ): Promise< void > {
	type Entries = Performance[ 'getEntriesByType' ];
	await page.addInitScript( () => {
		( window as unknown as { wnEntries: Entries } ).wnEntries =
			performance.getEntriesByType.bind( performance );
	} );
	await page.clock.install();
	await page.addInitScript( () => {
		performance.getEntriesByType = (
			window as unknown as { wnEntries: Entries }
		 ).wnEntries;
	} );
	await page.goto( path );
	await page.mouse.move( 10, 500 );
	const bar = page.locator( BAR );
	for ( let step = 0; step < 50; step++ ) {
		if (
			await bar.evaluate( ( element ) =>
				element.classList.contains( 'is-ready' )
			)
		) {
			break;
		}
		await page.clock.runFor( 100 );
	}
	await expect( bar ).toHaveClass( /\bis-ready\b/ );
}

/**
 * Starts recording layout shifts (not caused by the visitor's input) before the page loads.
 * Read the total with `layoutShift()`. Web fonts are blocked: a theme's font swapping in
 * re-centres every line of text on the page (Twenty Twenty-Five's footer too), which is the
 * theme's shift, not the bar's.
 *
 * @param page The page.
 */
export async function recordLayoutShifts( page: Page ): Promise< void > {
	await page.route( /\.woff2?(\?|$)/, ( route ) => route.abort() );
	await page.addInitScript( () => {
		const win = window as unknown as { wnShift: number };
		win.wnShift = 0;
		new PerformanceObserver( ( list ) => {
			for ( const entry of list.getEntries() as unknown as {
				value: number;
				hadRecentInput: boolean;
			}[] ) {
				if ( ! entry.hadRecentInput ) {
					win.wnShift += entry.value;
				}
			}
		} ).observe( { type: 'layout-shift', buffered: true } );
	} );
}

/**
 * The layout shift recorded since the page loaded.
 *
 * @param page The page.
 */
export const layoutShift = ( page: Page ): Promise< number > =>
	page.evaluate( () => ( window as unknown as { wnShift: number } ).wnShift );

/**
 * --website-notice-height on <html>, as written ("" when unset).
 *
 * @param page The page.
 */
export const heightVariable = ( page: Page ): Promise< string > =>
	page.evaluate( () =>
		getComputedStyle( document.documentElement )
			.getPropertyValue( '--website-notice-height' )
			.trim()
	);

/**
 * Fails on any WCAG 2.0–2.2 A/AA violation in the bar.
 *
 * @param page The page.
 */
export async function expectNoAxeViolations( page: Page ): Promise< void > {
	const { violations } = await new AxeBuilder( { page } )
		.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
		.include( BAR )
		.analyze();
	expect( violations ).toEqual( [] );
}
