#!/usr/bin/env node
/**
 * Release helpers for .github/workflows/release.yml:
 *   node bin/release.mjs check v1.2.0   fails unless every version in the plugin is 1.2.0
 *   node bin/release.mjs notes 1.2.0    prints the release notes: CHANGELOG.md's section, then
 *                                        the requirements (read by WebsiteNotice\Updater)
 */
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(
	path.dirname( fileURLToPath( import.meta.url ) ),
	'..'
);

const read = ( dir, file ) => readFileSync( path.join( dir, file ), 'utf8' );

/**
 * A "Name: value" header's value.
 *
 * @param {string} text The file.
 * @param {string} name The header.
 * @return {string|undefined} Its value.
 */
const header = ( text, name ) =>
	text.match(
		new RegExp( `^[ \\t/*#@]*${ name }:[ \\t]*(.+?)[ \\t]*$`, 'mi' )
	)?.[ 1 ];

/**
 * The version in each place it is written.
 *
 * @param {string} dir The plugin's folder.
 * @return {{header: string, constant: string, readme: string, package: string}} The versions.
 */
export function versions( dir = ROOT ) {
	const plugin = read( dir, 'website-notice.php' );
	return {
		header: header( plugin, 'Version' ),
		constant: plugin.match(
			/define\( 'WEBSITE_NOTICE_VERSION', '([^']+)' \);/
		)?.[ 1 ],
		readme: header( read( dir, 'readme.txt' ), 'Stable tag' ),
		package: JSON.parse( read( dir, 'package.json' ) ).version,
	};
}

/**
 * Checks that every version matches the tag.
 *
 * @param {string} tag The tag, e.g. v1.2.0.
 * @param {string} dir The plugin's folder.
 * @return {string} The version.
 */
export function check( tag, dir = ROOT ) {
	const wanted = String( tag ).replace( /^v/, '' );
	const wrong = Object.entries( versions( dir ) )
		.filter( ( [ , value ] ) => value !== wanted )
		.map( ( [ where, value ] ) => `${ where }: ${ value }` );
	if ( wrong.length ) {
		throw new Error(
			`The tag says ${ wanted }, but ${ wrong.join( ', ' ) }.`
		);
	}
	return wanted;
}

/**
 * The release notes for a version.
 *
 * @param {string} version The version, e.g. 1.2.0.
 * @param {string} dir     The plugin's folder.
 * @return {string} Markdown.
 */
export function notes( version, dir = ROOT ) {
	const lines = read( dir, 'CHANGELOG.md' ).split( '\n' );
	const start = lines.findIndex(
		( line ) => line.trim() === `## ${ version }`
	);
	if ( start < 0 ) {
		throw new Error( `CHANGELOG.md has no "## ${ version }" section.` );
	}
	const rest = lines.slice( start + 1 );
	const end = rest.findIndex( ( line ) => line.startsWith( '## ' ) );
	const body = ( end < 0 ? rest : rest.slice( 0, end ) ).join( '\n' ).trim();
	const plugin = read( dir, 'website-notice.php' );
	return [
		body,
		'',
		`Requires at least: ${ header( plugin, 'Requires at least' ) }`,
		`Requires PHP: ${ header( plugin, 'Requires PHP' ) }`,
		`Tested up to: ${ header( read( dir, 'readme.txt' ), 'Tested up to' ) }`,
		'',
	].join( '\n' );
}

if ( process.argv[ 1 ] === fileURLToPath( import.meta.url ) ) {
	const [ command, value ] = process.argv.slice( 2 );
	try {
		if ( command === 'check' ) {
			process.stdout.write( `Version ${ check( value ) } everywhere.\n` );
		} else if ( command === 'notes' ) {
			process.stdout.write( notes( value ) );
		} else {
			throw new Error(
				'Usage: release.mjs check <tag> | notes <version>'
			);
		}
	} catch ( error ) {
		process.stderr.write( `${ error.message }\n` );
		process.exit( 1 );
	}
}
