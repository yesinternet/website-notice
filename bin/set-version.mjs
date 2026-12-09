#!/usr/bin/env node
/**
 * Sets the plugin's version everywhere it is written: `npm run set-version -- 1.2.0` changes the
 * plugin header, WEBSITE_NOTICE_VERSION, readme.txt's Stable tag, and (through `npm version`)
 * package.json and its lock.
 */
import { execFileSync } from 'node:child_process';
import { readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(
	path.dirname( fileURLToPath( import.meta.url ) ),
	'..'
);

/**
 * Replaces a version in a file, failing if it isn't there.
 *
 * @param {string} dir         The plugin's folder.
 * @param {string} file        The file.
 * @param {RegExp} pattern     Where the version is.
 * @param {string} replacement The new text.
 */
function replace( dir, file, pattern, replacement ) {
	const target = path.join( dir, file );
	const before = readFileSync( target, 'utf8' );
	if ( ! pattern.test( before ) ) {
		throw new Error( `${ file }: no version found.` );
	}
	writeFileSync( target, before.replace( pattern, replacement ) );
}

/**
 * Sets the version in the plugin file and readme.txt.
 *
 * @param {string} version x.y.z.
 * @param {string} dir     The plugin's folder.
 */
export function setVersion( version, dir = ROOT ) {
	if ( ! /^\d+\.\d+\.\d+$/.test( String( version ) ) ) {
		throw new Error( `Not a version: ${ version }` );
	}
	replace(
		dir,
		'website-notice.php',
		/^( \* Version:\s+)\S+$/m,
		`$1${ version }`
	);
	replace(
		dir,
		'website-notice.php',
		/(define\( 'WEBSITE_NOTICE_VERSION', ')[^']+(' \);)/,
		`$1${ version }$2`
	);
	replace( dir, 'readme.txt', /^(Stable tag:\s*)\S+$/m, `$1${ version }` );
}

if ( process.argv[ 1 ] === fileURLToPath( import.meta.url ) ) {
	const version = process.argv[ 2 ];
	try {
		setVersion( version );
		execFileSync(
			'npm',
			[
				'version',
				version,
				'--no-git-tag-version',
				'--allow-same-version',
			],
			{ cwd: ROOT, stdio: 'inherit' }
		);
		process.stdout.write(
			`Version ${ version } set. Add its CHANGELOG.md section next.\n`
		);
	} catch ( error ) {
		process.stderr.write( `${ error.message }\n` );
		process.exit( 1 );
	}
}
