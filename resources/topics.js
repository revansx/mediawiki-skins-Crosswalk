/**
 * The topics of a talk page of Extension:Flow, in the Page Menu. They replace "Browse topics" above
 * the topics and the bar that stays at the top while scrolling. Flow keeps the list of topics; this
 * shows it, and asks the server for more. If Flow does not start, its own button stays.
 */
const { closeMenuOnSmallScreen } = require( './panes.js' ),
	AT_FIRST = 10,
	BATCH = 50,
	SETTLE = 3000,
	group = document.querySelector( '.crosswalk-topics' ),
	header = document.querySelector( '.crosswalk-header' );

function showTopics( system, flowBoard ) {
	const list = group.querySelector( 'ul' ),
		more = group.querySelector( 'button' ),
		board = system.getBoard(),
		api = new mw.Api();

	let limit = AT_FIRST,
		// Flow starts with the first 50. What it says itself about the rest is not reliable.
		isComplete = board.getItemCount() < BATCH,
		isSorting = false,
		isWaiting = false,
		current = null,
		// The reader's choice stays current until the next scroll by hand: a topic near the end of the
		// page may not get to the top.
		chosen = null,
		arrival = null;

	/* ---------- The list ---------- */

	function makeItem( topic ) {
		const item = document.createElement( 'li' ),
			link = document.createElement( 'a' ),
			name = document.createElement( 'span' );
		name.textContent = topic.getContent( 'plaintext' );
		link.append( name );
		link.href = mw.util.getUrl( 'Topic:' + topic.getId() );
		link.dataset.topic = topic.getId();
		if ( topic.getModerationState() === 'lock' ) {
			const check = document.createElement( 'span' ),
				text = document.createElement( 'span' );
			check.className = 'crosswalk-topic-check';
			check.setAttribute( 'aria-hidden', 'true' );
			text.className = 'crosswalk-hidden';
			text.textContent = mw.msg( 'crosswalk-topic-resolved' );
			link.append( check, text );
		}
		item.append( link );
		return item;
	}

	/** Marks the current topic. It shows even if it is further down than the list goes so far. */
	function mark() {
		Array.from( list.children ).forEach( ( item, index ) => {
			const link = item.firstChild,
				isCurrent = link.dataset.topic === current;
			if ( isCurrent ) {
				link.setAttribute( 'aria-current', 'true' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
			item.hidden = index >= limit && !isCurrent;
		} );
	}

	function draw() {
		isWaiting = false;
		if ( isSorting ) {
			return;
		}
		const topics = board.getItems().filter( ( topic ) =>
			!topic.isModerated() || topic.getModerationState() === 'lock' );
		list.replaceChildren( ...topics.map( makeItem ) );
		more.hidden = isComplete && topics.length <= limit;
		group.hidden = !topics.length;
		mark();
	}

	/** Flow reports one change in several steps. */
	function drawSoon() {
		if ( !isWaiting ) {
			isWaiting = true;
			setTimeout( draw );
		}
	}

	/* ---------- More topics ---------- */

	function fetchTopics() {
		const last = board.getItems().pop(),
			order = flowBoard.topicIdSort,
			query = {
				action: 'flow',
				submodule: 'view-topiclist',
				page: system.getPageTitle().getPrefixedDb(),
				vtltoconly: true,
				vtllimit: BATCH,
				vtlsortby: order,
				// Several topics can have the same time, so the last one is asked for again.
				'vtlinclude-offset': true
			};

		if ( order === 'updated' ) {
			query.vtloffset = new Date( last.getLastUpdate() ).toISOString().replace( /\D/g, '' ).slice( 0, 14 );
		} else {
			query[ 'vtloffset-id' ] = last.getId();
		}

		return api.get( query ).then( ( data ) => {
			if ( isSorting || order !== flowBoard.topicIdSort ) {
				return;
			}
			const result = data.flow[ 'view-topiclist' ].result.topiclist,
				topics = mw.flow.dm.Topic.static.extractTopicsFromAPI( result )
					.filter( ( topic ) => !board.getItemById( topic.getId() ) );
			isComplete = !topics.length || !( result.links.pagination || {} ).fwd;
			board.addItems( topics );
		} );
	}

	more.addEventListener( 'click', () => {
		const wanted = limit < BATCH ? BATCH : limit + BATCH,
			first = limit,
			show = () => {
				limit = wanted;
				draw();
				more.disabled = false;
				// The button may be gone, and the keyboard focus with it.
				const item = list.children[ first ];
				if ( item && ( document.activeElement === more || document.activeElement === document.body ) ) {
					item.firstChild.focus( { preventScroll: true } );
				}
			};

		if ( isComplete || board.getItemCount() >= wanted ) {
			show();
		} else {
			more.disabled = true;
			fetchTopics().then( show, () => {
				more.disabled = false;
			} );
		}
	} );

	/* ---------- To a topic ---------- */

	const find = ( id ) => document.getElementById( 'flow-topic-' + id ),
		// Flow also loads the topics above the one that it was asked for, which pushes it down.
		// The page keeps its place meanwhile, unless the reader scrolls.
		keeper = new ResizeObserver( () => {
			if ( chosen && find( chosen ) ) {
				find( chosen ).scrollIntoView();
			}
		} );
	let settling = null;

	function goTo( topic, hasKeyboard ) {
		topic.scrollIntoView();
		if ( hasKeyboard ) {
			const title = topic.querySelector( '.flow-topic-title' );
			title.tabIndex = -1;
			title.focus( { preventScroll: true } );
		}
	}

	list.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( 'a' );
		if ( !link || event.ctrlKey || event.metaKey || event.shiftKey ) {
			return;
		}
		event.preventDefault();

		const id = link.dataset.topic,
			hasKeyboard = event.detail === 0;
		chosen = current = id;
		mark();
		closeMenuOnSmallScreen();
		clearTimeout( settling );
		keeper.disconnect();
		if ( arrival ) {
			arrival.disconnect();
			arrival = null;
		}
		if ( find( id ) ) {
			goTo( find( id ), hasKeyboard );
			return;
		}

		// Flow loads it, and scrolls to where the header covers the title.
		arrival = new MutationObserver( () => {
			if ( find( id ) ) {
				arrival.disconnect();
				arrival = null;
				goTo( find( id ), hasKeyboard );
				keeper.observe( document.querySelector( '.flow-board' ) );
				settling = setTimeout( () => keeper.disconnect(), SETTLE );
			}
		} );
		arrival.observe( document.querySelector( '.flow-component' ), { childList: true, subtree: true } );
		flowBoard.jumpToTopic( id );
	} );

	/* ---------- The topic that the reader is at ---------- */

	let isLooking = false;

	function look() {
		isLooking = false;
		const line = Math.max( 0, header ? header.getBoundingClientRect().bottom : 0 ) + 60,
			above = Array.from( document.querySelectorAll( '.flow-topic' ) )
				.filter( ( topic ) => topic.getBoundingClientRect().top <= line ).pop(),
			id = chosen || ( above ? above.dataset.flowId : null );
		if ( id !== current ) {
			current = id;
			mark();
		}
	}

	window.addEventListener( 'scroll', () => {
		if ( !isLooking ) {
			isLooking = true;
			requestAnimationFrame( look );
		}
	}, { passive: true } );
	[ 'wheel', 'touchmove', 'keydown', 'pointerdown' ].forEach( ( name ) => {
		document.addEventListener( name, ( event ) => {
			if ( !group.contains( event.target ) ) {
				chosen = null;
			}
		}, { passive: true } );
	} );

	/* ---------- Changes ---------- */

	system.on( 'resetBoardStart', () => {
		isSorting = true;
	} );
	system.on( 'resetBoardEnd', () => {
		isSorting = false;
		chosen = null;
		limit = AT_FIRST;
		isComplete = board.getItemCount() < BATCH;
		drawSoon();
	} );
	system.on( 'populate', drawSoon );
	[ 'add', 'remove', 'topicContentChange' ].forEach( ( name ) => board.on( name, drawSoon ) );
	// Marked as resolved, hidden or deleted
	flowBoard.on( 'refreshTopic', drawSoon );

	draw();
	look();
	document.documentElement.classList.add( 'crosswalk-has-topics' );
}

const newTopic = document.querySelector( '.crosswalk-new-topic' );

if ( newTopic && document.querySelector( '.flow-newtopic-form, .flow-ui-newTopicWidget' ) ) {
	newTopic.addEventListener( 'click', ( event ) => {
		if ( !event.ctrlKey && !event.metaKey && !event.shiftKey ) {
			event.preventDefault();
			window.scrollTo( 0, 0 );
			closeMenuOnSmallScreen();
		}
	} );
}

if ( group && document.querySelector( '.flow-board-navigation' ) ) {
	// Flow starts when its script has loaded and the page is ready; this waits behind it.
	mw.loader.using( 'ext.flow' ).then( () => $( () => {
		const element = $( '.flow-board' );
		if ( mw.flow.system && element.length ) {
			showTopics( mw.flow.system,
				mw.flow.getPrototypeMethod( 'component', 'getInstanceByElement' )( element ) );
		}
	} ) );
}
