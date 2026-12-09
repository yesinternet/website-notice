/**
 * The release scripts: versions must agree with the tag; the notes come from CHANGELOG.md and
 * end with the requirements the updater reads.
 */
// Node's own test runner: no test framework to install.
// eslint-disable-next-line vitest/no-import-node-test
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { check, notes, versions } from '../../bin/release.mjs';
import { setVersion } from '../../bin/set-version.mjs';

/**
 * A plugin folder with its four version strings at 0.1.0.
 *
 * @return {string} Its path.
 */
function fixture() {
	const dir = mkdtempSync( path.join( tmpdir(), 'wn-release-' ) );
	writeFileSync(
		path.join( dir, 'website-notice.php' ),
		"<?php\n/**\n * Plugin Name:       Website Notice\n * Version:           0.1.0\n * Requires at least: 6.8\n * Requires PHP:      8.1\n */\ndefine( 'WEBSITE_NOTICE_VERSION', '0.1.0' );\n"
	);
	writeFileSync(
		path.join( dir, 'readme.txt' ),
		'=== Website Notice ===\nTested up to: 7.2\nStable tag: 0.1.0\n'
	);
	writeFileSync(
		path.join( dir, 'package.json' ),
		'{\n\t"name": "website-notice",\n\t"version": "0.1.0"\n}\n'
	);
	writeFileSync(
		path.join( dir, 'CHANGELOG.md' ),
		'# Changelog\n\n## 0.2.0\n\n- Something new\n\n## 0.1.0\n\n- First release\n'
	);
	return dir;
}

test( 'versions are read from the four places', () => {
	assert.deepEqual( versions( fixture() ), {
		header: '0.1.0',
		constant: '0.1.0',
		readme: '0.1.0',
		package: '0.1.0',
	} );
} );

test( 'check accepts a matching tag, with or without v', () => {
	const dir = fixture();
	assert.equal( check( 'v0.1.0', dir ), '0.1.0' );
	assert.equal( check( '0.1.0', dir ), '0.1.0' );
} );

test( 'check names every place that disagrees', () => {
	assert.throws(
		() => check( 'v0.2.0', fixture() ),
		/header: 0\.1\.0, constant: 0\.1\.0, readme: 0\.1\.0, package: 0\.1\.0/
	);
} );

test( 'setVersion updates the plugin file and readme.txt', () => {
	const dir = fixture();
	setVersion( '0.2.0', dir );
	const found = versions( dir );
	assert.equal( found.header, '0.2.0' );
	assert.equal( found.constant, '0.2.0' );
	assert.equal( found.readme, '0.2.0' );
	assert.throws( () => setVersion( '0.2', dir ), /Not a version/ );
} );

test( 'notes: the version’s section, then the requirements', () => {
	assert.equal(
		notes( '0.2.0', fixture() ),
		'- Something new\n\nRequires at least: 6.8\nRequires PHP: 8.1\nTested up to: 7.2\n'
	);
	assert.throws(
		() => notes( '9.9.9', fixture() ),
		/no "## 9\.9\.9" section/
	);
} );
