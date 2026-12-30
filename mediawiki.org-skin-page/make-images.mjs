// Takes the screenshots for the skin's page on mediawiki.org. See README.md.
import { chromium, devices } from 'playwright';
import path from 'path';

const BASE = process.env.CW_WIKI_URL,
	OUT = process.argv[ 2 ],
	ONLY = process.argv.slice( 3 ),
	HEADERS = JSON.parse( process.env.CW_HEADERS || '{}' ),
	PAGE = 'Tides_and_Currents';

if ( !BASE || !OUT ) {
	console.error( 'Usage: CW_WIKI_URL=https://wiki.example/w node make-images.mjs <folder> [image …]' );
	process.exit( 2 );
}

const pane = ( name ) => `.crosswalk-pane-${ name }`;
const open = async ( page, name ) => {
	await page.locator( `${ pane( name ) } .crosswalk-pane-bar` ).click();
	// Clicking moves the focus into the pane; a reader who hovers does not see a focus ring.
	await page.evaluate( () => document.activeElement.blur() );
	await page.waitForTimeout( 400 );
};
/** The site's or process's own menu, with the menus of the group, person and category folded away. */
const showMenu = async ( page ) => {
	await open( page, 'menu' );
	await page.evaluate( () => document.querySelectorAll( '.crosswalk-pane-menu details' ).forEach( ( details ) => {
		if ( /^(Administrators|My links|This exhibit)/.test( details.textContent.trim() ) ) {
			details.open = false;
		}
	} ) );
	await page.locator( '.crosswalk-pane-menu' ).getByText( 'Page Menu', { exact: true } ).last().hover();
};
const expand = ( page, heading ) => page.locator( `${ pane( 'menu' ) } summary:visible`, { hasText: heading } )
	.evaluate( ( summary ) => {
		summary.parentNode.open = true;
	} );

/** Numbered markers beside parts of the page, explained in the text of the skin's page. */
const mark = ( page, marks ) => page.evaluate( ( list ) => {
	list.forEach( ( [ selector, index, text, side ], i ) => {
		const element = [ ...document.querySelectorAll( selector ) ]
				.filter( ( e ) => e.getClientRects().length && ( !text || e.textContent.trim().startsWith( text ) ) )[ index ],
			box = element.getBoundingClientRect(),
			badge = document.createElement( 'div' );
		badge.textContent = i + 1;
		badge.style.cssText = 'position:fixed;z-index:9999;width:28px;height:28px;border-radius:50%;background:#ffd23f;' +
			'color:#111;font:700 16px/28px sans-serif;text-align:center;box-shadow:0 0 0 3px #111;' +
			`top:${ side === 'below' ? box.bottom + 6 : box.top + box.height / 2 - 14 }px;` +
			`left:${ side === 'below' ? box.left + box.width / 2 - 14 : box.right - 90 }px`;
		document.body.append( badge );
	} );
}, marks );

const IMAGES = {
	'dark mode': {},
	'light mode': { cookie: 'mode=light' },
	'mixed mode': { cookie: 'mode=mixed' },
	'UI Mode': {
		cookie: 'mode=mixed',
		act: async ( page ) => {
			await page.locator( '.crosswalk-person-button' ).click();
			await page.locator( '.crosswalk-mode' ).hover();
		}
	},
	'Page Menu for a site': { act: showMenu },
	'Page Menu for a tool': { cookie: 'by=process', act: showMenu },
	'menu pages': {
		height: 1060,
		act: async ( page ) => {
			await open( page, 'menu' );
			await expand( page, 'Exhibits' );
			await mark( page, [
				[ `${ pane( 'menu' ) } summary`, 0, 'Administrators' ],
				[ `${ pane( 'menu' ) } summary`, 0, 'My links' ],
				[ `${ pane( 'menu' ) } summary`, 0, 'This exhibit' ],
				[ '.crosswalk-menu-of', 0, '' ],
				[ '.crosswalk-toggle', 0, '', 'below' ],
				[ '.crosswalk-choose', 0, '', 'below' ],
				[ '#mw-navigation .nav-item', 1, '', 'below' ]
			] );
		}
	},
	'Page Menu with Make room': { cookie: 'menu=1,1,400' },
	'site list': { act: ( page ) => page.locator( '.crosswalk-choose:visible button' ).click() },
	'tool list': { cookie: 'by=process', act: ( page ) => page.locator( '.crosswalk-choose:visible button' ).click() },
	'Find in menu': {
		act: async ( page ) => {
			await page.keyboard.press( '/' );
			await page.keyboard.type( 'harbor sch' );
			await page.waitForTimeout( 300 );
		}
	},
	'Page Comments': { act: ( page ) => open( page, 'comments' ) },
	'both panes pinned': { width: 1600, cookie: 'mode=light&menu=1,1,360&comments=1,1,400' },
	phone: { device: 'iPhone 13' },
	'phone with Page Menu': { device: 'iPhone 13', act: ( page ) => open( page, 'menu' ) }
};

const browser = await chromium.launch();
for ( const [ name, image ] of Object.entries( IMAGES ) ) {
	if ( ONLY.length && !ONLY.includes( name ) ) {
		continue;
	}
	const context = await browser.newContext( {
		...( image.device ? devices[ image.device ] : {
			viewport: { width: image.width || 1280, height: image.height || 800 }, deviceScaleFactor: 1.5
		} ),
		extraHTTPHeaders: HEADERS
	} );
	await context.addCookies( [ { name: 'crosswalk', value: encodeURIComponent( image.cookie || 'mode=dark' ), url: BASE } ] );
	const page = await context.newPage();
	await page.goto( `${ BASE }/index.php?title=${ PAGE }&useskin=crosswalk`, { waitUntil: 'load' } );
	await page.waitForFunction( () => window.mw && mw.loader.getState( 'skins.crosswalk' ) === 'ready' );
	await page.waitForTimeout( 1500 );
	if ( image.act ) {
		await image.act( page );
	}
	await page.waitForTimeout( 300 );
	await page.screenshot( { path: path.join( OUT, `Crosswalk skin ${ name }.png` ) } );
	console.log( name );
	await context.close();
}
await browser.close();
