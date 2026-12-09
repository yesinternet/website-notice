/**
 * Browser tests (Playwright + axe) against wp-env's tests site, once with a block theme and once
 * with a classic one. Start the site with `npm run env:start`; run with `npm run test:e2e`.
 * Themes are site-wide, so the tests run one at a time.
 */
import path from 'node:path';
import { defineConfig } from '@playwright/test';

process.env.WP_BASE_URL ??= 'http://localhost:8889';
process.env.WP_USERNAME ??= 'admin';
process.env.WP_PASSWORD ??= 'password';
process.env.STORAGE_STATE_PATH ??= path.join(
	process.cwd(),
	'artifacts/storage-states/admin.json'
);

export default defineConfig( {
	testDir: 'tests/e2e',
	globalSetup: './tests/e2e/global-setup.ts',
	fullyParallel: false,
	workers: 1,
	forbidOnly: !! process.env.CI,
	retries: 0,
	reporter: process.env.CI ? 'github' : 'list',
	outputDir: 'artifacts/test-results',
	use: {
		baseURL: process.env.WP_BASE_URL,
		storageState: process.env.STORAGE_STATE_PATH,
		trace: 'retain-on-failure',
	},
	projects: [
		{ name: 'block-theme', metadata: { theme: 'twentytwentyfive' } },
		{ name: 'classic-theme', metadata: { theme: 'twentytwentyone' } },
	],
} );
