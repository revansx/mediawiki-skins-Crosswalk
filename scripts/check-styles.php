<?php
/**
 * Compiles the skin's style sheets with MediaWiki's own LESS compiler and stops on an error.
 *
 * Usage: php scripts/check-styles.php /path/to/mediawiki
 */
require $argv[1] . '/vendor/autoload.php';

foreach ( glob( dirname( __DIR__ ) . '/resources/*.less' ) as $file ) {
	try {
		$parser = new Less_Parser();
		$parser->parseFile( $file );
		$parser->getCss();
	} catch ( Exception $e ) {
		fwrite( STDERR, basename( $file ) . ': ' . $e->getMessage() . "\n" );
		exit( 1 );
	}
}
