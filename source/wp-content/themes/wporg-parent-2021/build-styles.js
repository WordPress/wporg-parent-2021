/* eslint-disable no-console */
/**
 * External dependencies.
 */
const autoprefixer = require( 'autoprefixer' );
const { dirname, resolve } = require( 'path' );
const fs = require( 'fs' ); // eslint-disable-line id-length
const { pathToFileURL } = require( 'url' );
const postcss = require( 'postcss' );
const rtlcss = require( 'rtlcss' );
const sass = require( 'sass' );

// An importer that redirects relative URLs starting with "~" to `node_modules`.
// See https://sass-lang.com/documentation/js-api/interfaces/FileImporter.
const nodePackageImporter = {
	findFileUrl( url ) {
		if ( ! url.startsWith( '~' ) ) {
			return null;
		}
		const file = url.substring( 1 );
		const targetDir = dirname( file ) === '.' ? file : dirname( file );
		let currentDir = process.cwd();
		// Search upwards for the file, since it could be hoisted up to the parent project.
		while ( ! fs.existsSync( resolve( currentDir, 'node_modules', targetDir ) ) ) {
			const parentDir = dirname( currentDir );
			if ( parentDir === currentDir ) {
				return null;
			}
			currentDir = parentDir;
		}

		// Build new URL with the found path.
		return pathToFileURL( resolve( currentDir, 'node_modules', file ) );
	},
};

/**
 * Write a PostCSS Result to the given file destination.
 *
 * @param {string} outputFile The file path to write to.
 *
 * @return {Function} The callback used in the promise resolution.
 */
function writePostCSSResult( outputFile ) {
	return async ( res ) => {
		res.warnings().forEach( ( warn ) => {
			console.warn( warn.toString() );
		} );
		await fs.promises.writeFile( outputFile, res.css );
	};
}

/**
 * Build the CSS for the theme. First run sass to compile down to plain CSS, then run PostCSS to apply
 * autoprefixer. If the `--no-rtl` flag is passed, that's all. If not, another PostCSS process is run to
 * apply rtlcss and autoprefixer to the Sass output, and save that to the `[file]-rtl.css` file.
 *
 * This assumes your main sass file will be `sass/style.scss`, and should be built into `build/style.css`.
 * It will also build any other top-level Sass files (unless they start with `_`) into `build`.
 */
async function build() {
	const inputDir = resolve( 'sass' );
	const outputDir = resolve( 'build' );
	const skipRTL = process.argv.slice( 2 ).includes( '--no-rtl' );

	if ( ! fs.existsSync( outputDir ) ) {
		fs.mkdirSync( outputDir, { recursive: true } );
	}

	const sassRe = /^[^_].*\.scss$/i;
	const files = fs.readdirSync( inputDir ).filter( ( name ) => sassRe.test( name ) );
	const tasks = [];

	for ( const file of files ) {
		const inputFile = resolve( inputDir, file );
		const outputFile = resolve( outputDir, file.replace( /\.scss$/i, '.css' ) );

		const result = sass.compile( inputFile, {
			style: 'compressed',
			importers: [ nodePackageImporter ],
		} );

		// Build LTR file.
		tasks.push(
			postcss( [ autoprefixer ] )
				.process( result.css, { from: outputFile } )
				.then( writePostCSSResult( outputFile ) )
		);

		// Build RTL file if needed.
		if ( ! skipRTL ) {
			tasks.push(
				postcss( [ rtlcss, autoprefixer ] )
					.process( result.css, { from: outputFile } )
					.then( writePostCSSResult( outputFile.replace( /\.css$/, '-rtl.css' ) ) )
			);
		}
	}

	await Promise.all( tasks );
}

build().catch( ( error ) => {
	console.error( error );
	process.exitCode = 1;
} );
