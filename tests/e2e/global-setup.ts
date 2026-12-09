/**
 * Logs in once and saves the session, for the REST requests that set up each test, and makes
 * sure the plugin is active: `npm run test:php` reinstalls the same tests site, deactivating it.
 */
import { request, type FullConfig } from '@playwright/test';
import { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

export default async function globalSetup(
	config: FullConfig
): Promise< void > {
	const { baseURL, storageState } = config.projects[ 0 ].use;
	const storageStatePath =
		typeof storageState === 'string' ? storageState : undefined;
	const requestContext = await request.newContext( { baseURL } );
	const requestUtils = new RequestUtils( requestContext, {
		storageStatePath,
	} );
	await requestUtils.setupRest();
	await requestUtils.activatePlugin( 'website-notice' );
	await requestContext.dispose();
}
