( function () {
	'use strict';

	var cfg = window.LDDDUEL;
	var C = window.LDDC;
	var root = document.getElementById( 'ldd-duel' );
	if ( ! cfg || ! C || ! root ) {
		return;
	}
	var el = C.el;
	var $ = function ( sel ) { return root.querySelector( sel ); };

	var bossWrap = $( '[data-duel-boss]' );
	var poolEl = $( '[data-duel-pool]' );
	var lineupEl = $( '[data-duel-lineup]' );
	var startBtn = $( '[data-duel-start]' );
	var redoBtn = $( '[data-duel-redo]' );
	var setup = $( '[data-duel-setup]' );
	var arena = $( '[data-duel-arena]' );
	var scoreEl = $( '[data-duel-score]' );
	var roundEl = $( '[data-duel-round]' );
	var playerSlot = $( '[data-duel-player]' );
	var bossSlot = $( '[data-duel-bossslot]' );
	var calcP = $( '[data-duel-calc-player]' );
	var calcB = $( '[data-duel-calc-boss]' );
	var endEl = $( '[data-duel-end]' );
	var logEl = $( '[data-duel-log]' );
	var skipBtn = $( '[data-duel-skip]' );

	var selected = [];
	var timers = [];
	var current = null;

	var byKey = {};
	cfg.pool.forEach( function ( c ) { byKey[ c.key ] = c; } );
	cfg.boss.cards.forEach( function ( c ) { byKey[ c.key ] = c; } );

	/* ---------- Aufbau ---------- */

	cfg.boss.cards.forEach( function ( card ) {
		var wrap = el( 'div', 'ldd-cardwrap' );
		wrap.appendChild( C.buildFront( card ) );
		bossWrap.appendChild( wrap );
	} );

	function renderPool() {
		poolEl.textContent = '';
		cfg.pool.forEach( function ( card ) {
			var li = el( 'li', 'ldd-slot ldd-pick' + ( selected.indexOf( card.key ) > -1 ? ' is-selected' : '' ) );
			var b = el( 'button', 'ldd-pick__btn' );
			b.type = 'button';
			b.setAttribute( 'aria-pressed', selected.indexOf( card.key ) > -1 ? 'true' : 'false' );
			b.setAttribute( 'aria-label', card.name + ', Kraft ' + card.power + ', ' + card.style_label );
			b.appendChild( C.buildFront( card ) );
			b.addEventListener( 'click', function () { toggle( card.key ); } );
			li.appendChild( b );
			if ( card.qty > 1 ) { li.appendChild( el( 'span', 'ldd-qty', '×' + card.qty ) ); }
			var pos = selected.indexOf( card.key );
			if ( pos > -1 ) { li.appendChild( el( 'span', 'ldd-pick__pos', String( pos + 1 ) ) ); }
			poolEl.appendChild( li );
		} );
	}

	function renderLineup() {
		var slots = lineupEl.children;
		for ( var i = 0; i < 3; i++ ) {
			var slot = slots[ i ];
			slot.textContent = '';
			slot.classList.toggle( 'is-filled', !! selected[ i ] );
			if ( selected[ i ] ) {
				var b = el( 'button', 'ldd-pick__btn' );
				b.type = 'button';
				b.setAttribute( 'aria-label', 'Aus Runde ' + ( i + 1 ) + ' entfernen' );
				b.appendChild( C.buildFront( byKey[ selected[ i ] ] ) );
				( function ( key ) { b.addEventListener( 'click', function () { toggle( key ); } ); } )( selected[ i ] );
				slot.appendChild( b );
			}
			slot.appendChild( el( 'span', null, 'Runde ' + ( i + 1 ) ) );
		}
		if ( ! setup.classList.contains( 'is-locked' ) && startBtn.textContent !== 'Heute schon gekämpft' ) {
			startBtn.disabled = selected.length !== 3;
		}
	}

	function toggle( key ) {
		var pos = selected.indexOf( key );
		if ( pos > -1 ) {
			selected.splice( pos, 1 );
		} else if ( selected.length < 3 ) {
			selected.push( key );
		}
		renderPool();
		renderLineup();
	}

	/* ---------- Kampf ---------- */

	function later( fn, ms ) { timers.push( setTimeout( fn, ms ) ); }
	function clearTimers() { timers.forEach( clearTimeout ); timers = []; }

	function calcLine( side ) {
		var box = el( 'div', 'ldd-calc' );
		var sum = el( 'p', 'ldd-calc__sum' );
		sum.appendChild( el( 'span', null, 'Kraft ' + side.base ) );
		if ( side.bonus ) { sum.appendChild( el( 'span', 'ldd-calc__bonus', ' + Bonus ' + side.bonus ) ); }
		sum.appendChild( el( 'span', null, ' + Würfel ' + side.die ) );
		box.appendChild( sum );
		box.appendChild( el( 'p', 'ldd-calc__total', String( side.total ) ) );
		side.notes.forEach( function ( n ) { box.appendChild( el( 'span', 'ldd-chip', n ) ); } );
		return box;
	}

	function showRound( data, i, instant ) {
		var r = data.rounds[ i ];
		roundEl.textContent = 'Runde ' + ( i + 1 ) + ' von 3';
		playerSlot.textContent = '';
		bossSlot.textContent = '';
		calcP.textContent = '';
		calcB.textContent = '';

		var pCard = el( 'div', 'ldd-cardwrap' );
		pCard.appendChild( C.buildFront( byKey[ r.player.key ] ) );
		var bCard = el( 'div', 'ldd-cardwrap' );
		bCard.appendChild( C.buildFront( byKey[ r.boss.key ] ) );
		playerSlot.appendChild( pCard );
		bossSlot.appendChild( bCard );

		var dieP = el( 'span', 'ldd-die', '?' );
		var dieB = el( 'span', 'ldd-die', '?' );
		playerSlot.appendChild( dieP );
		bossSlot.appendChild( dieB );

		var resolve = function () {
			dieP.textContent = r.player.die;
			dieB.textContent = r.boss.die;
			dieP.classList.add( 'is-set' );
			dieB.classList.add( 'is-set' );
			calcP.appendChild( calcLine( r.player ) );
			calcB.appendChild( calcLine( r.boss ) );
		};
		var decide = function () {
			if ( r.winner === 'player' ) {
				pCard.classList.add( 'is-winner' );
				bCard.classList.add( 'is-loser' );
				if ( ! instant ) { C.burst( playerSlot, C.colors[ byKey[ r.player.key ].rarity ] || '#FBF6EA', 16 ); }
			} else if ( r.winner === 'boss' ) {
				bCard.classList.add( 'is-winner' );
				pCard.classList.add( 'is-loser' );
			} else {
				pCard.classList.add( 'is-tie' );
				bCard.classList.add( 'is-tie' );
			}
			var li = el( 'li', 'ldd-log__item ldd-log__item--' + r.winner );
			li.textContent = 'Runde ' + ( i + 1 ) + ': ' + byKey[ r.player.key ].name + ' (' + r.player.total + ') gegen ' + byKey[ r.boss.key ].name + ' (' + r.boss.total + '), ' +
				( r.winner === 'player' ? 'gewonnen' : r.winner === 'boss' ? 'verloren' : 'unentschieden' );
			logEl.appendChild( li );
		};

		if ( instant ) {
			resolve();
			decide();
			return;
		}
		pCard.classList.add( 'is-entering-left' );
		bCard.classList.add( 'is-entering-right' );
		dieP.classList.add( 'is-rolling' );
		dieB.classList.add( 'is-rolling' );
		var flick = setInterval( function () {
			dieP.textContent = 1 + Math.floor( Math.random() * 4 );
			dieB.textContent = 1 + Math.floor( Math.random() * 4 );
		}, 70 );
		later( function () {
			clearInterval( flick );
			dieP.classList.remove( 'is-rolling' );
			dieB.classList.remove( 'is-rolling' );
			resolve();
		}, 1100 );
		later( function () {
			decide();
			var s = scoreAfter( data, i );
			scoreEl.textContent = s[ 0 ] + ' : ' + s[ 1 ];
			scoreEl.classList.remove( 'is-bump' );
			void scoreEl.offsetWidth;
			scoreEl.classList.add( 'is-bump' );
		}, 1800 );
	}

	function scoreAfter( data, i ) {
		var p = 0, b = 0;
		for ( var k = 0; k <= i; k++ ) {
			if ( data.rounds[ k ].winner === 'player' ) { p++; }
			if ( data.rounds[ k ].winner === 'boss' ) { b++; }
		}
		return [ p, b ];
	}

	function showEnd( data, instant ) {
		skipBtn.hidden = true;
		endEl.textContent = '';
		scoreEl.textContent = data.score[ 0 ] + ' : ' + data.score[ 1 ];
		var title = { win: 'Sieg!', loss: 'Niederlage', draw: 'Unentschieden' }[ data.outcome ];
		var banner = el( 'div', 'ldd-banner ldd-banner--' + data.outcome );
		banner.appendChild( el( 'p', 'ldd-banner__title', title ) );

		var msg;
		if ( data.guest ) {
			msg = 'Das war ein Probeduell mit Leihkarten. Mit einem Konto kämpfst du mit deiner eigenen Sammlung.';
		} else if ( data.outcome === 'win' ) {
			msg = data.reward ? 'Du hast den Boss der Woche besiegt und bekommst einen Bonus-Zug für Daily Draw.' : 'Stark gespielt. Den Bonus-Zug für diese Woche hast du bereits erhalten.';
		} else if ( data.outcome === 'loss' ) {
			msg = 'Der Boss war heute stärker. Morgen hast du den nächsten Versuch, vielleicht mit einer neuen Karte aus Daily Draw.';
		} else {
			msg = 'Gleichstand. Morgen gibt es die Revanche.';
		}
		banner.appendChild( el( 'p', 'ldd-banner__text', msg ) );

		if ( data.guest ) {
			var a = el( 'a', 'button', 'Konto erstellen oder anmelden' );
			a.href = cfg.accountUrl;
			banner.appendChild( a );
		} else if ( data.reward && cfg.drawUrl ) {
			var d = el( 'a', 'button', 'Bonus-Zug einlösen' );
			d.href = cfg.drawUrl;
			banner.appendChild( d );
		}
		endEl.appendChild( banner );

		if ( ! instant ) {
			if ( data.outcome === 'win' ) {
				C.celebrate( endEl, 'secret' );
			} else if ( data.outcome === 'loss' ) {
				arena.classList.add( 'is-shaking' );
				setTimeout( function () { arena.classList.remove( 'is-shaking' ); }, 600 );
			}
		}
		if ( redoBtn && cfg.testTools && ! data.guest ) {
			redoBtn.hidden = false;
			redoBtn.disabled = false;
		}
	}

	function play( data, instant ) {
		current = data;
		clearTimers();
		arena.hidden = false;
		logEl.textContent = '';
		endEl.textContent = '';
		scoreEl.textContent = '0 : 0';
		skipBtn.hidden = !! instant || C.reduced;

		if ( instant || C.reduced ) {
			for ( var i = 0; i < 3; i++ ) { showRound( data, i, true ); }
			roundEl.textContent = 'Letzte Runde';
			showEnd( data, true );
			return;
		}
		arena.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		[ 0, 1, 2 ].forEach( function ( i ) {
			later( function () { showRound( data, i, false ); }, 400 + i * 2800 );
		} );
		later( function () { showEnd( data, false ); }, 400 + 3 * 2800 );
	}

	skipBtn.addEventListener( 'click', function () {
		if ( ! current ) { return; }
		play( current, true );
	} );

	function start( redo ) {
		if ( selected.length !== 3 ) {
			window.alert( 'Wähle zuerst drei Karten für deine Aufstellung.' );
			return;
		}
		startBtn.disabled = true;
		startBtn.textContent = 'Der Boss mischt …';
		if ( redoBtn ) { redoBtn.disabled = true; }

		fetch( cfg.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce, 'Content-Type': 'application/json' },
			body: JSON.stringify( { lineup: selected, redo: redo === true } )
		} )
			.then( function ( res ) {
				return res.json().then( function ( body ) { return { status: res.status, body: body }; } );
			} )
			.then( function ( r ) {
				if ( r.status === 409 && r.body.duel ) {
					lock();
					play( r.body.duel, true );
					return;
				}
				if ( r.status !== 200 || ! r.body.rounds ) {
					throw new Error( r.body && r.body.message ? r.body.message : 'Fehler' );
				}
				if ( r.body.guest ) {
					startBtn.disabled = false;
					startBtn.textContent = 'Nochmals probieren';
				} else {
					lock();
				}
				play( r.body, false );
			} )
			.catch( function ( err ) {
				startBtn.disabled = false;
				startBtn.textContent = 'Duell starten';
				window.alert( 'Das hat nicht geklappt: ' + err.message );
			} );
	}

	function lock() {
		startBtn.disabled = true;
		startBtn.textContent = 'Heute schon gekämpft';
		if ( ! cfg.testTools ) {
			setup.classList.add( 'is-locked' );
		}
	}

	startBtn.addEventListener( 'click', function () { start( false ); } );
	if ( redoBtn ) { redoBtn.addEventListener( 'click', function () { start( true ); } ); }

	// Startzustand
	renderPool();
	renderLineup();
	if ( cfg.today ) {
		lock();
		play( cfg.today, true );
	}
} )();
