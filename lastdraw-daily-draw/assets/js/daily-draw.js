( function () {
	'use strict';

	var cfg = window.LDD;
	var C = window.LDDC;
	var root = document.getElementById( 'ldd' );
	if ( ! cfg || ! C || ! root ) {
		return;
	}
	var el = C.el;

	var btn = root.querySelector( '[data-ldd-draw]' );
	var deck = root.querySelector( '[data-ldd-deck]' );
	var flip = root.querySelector( '[data-ldd-flip]' );
	var front = root.querySelector( '[data-ldd-front]' );
	var result = root.querySelector( '[data-ldd-result]' );
	var collectionEl = root.querySelector( '[data-ldd-collection]' );
	var countEl = root.querySelector( '[data-ldd-count]' );
	var redrawBtn = root.querySelector( '[data-ldd-redraw]' );
	var resetBtn = root.querySelector( '[data-ldd-reset]' );
	var bonusDraws = cfg.bonusDraws || 0;

	function renderCollection( collection ) {
		if ( ! collectionEl ) { return; }
		collectionEl.textContent = '';
		var owned = 0;
		cfg.cards.forEach( function ( card ) {
			var qty = collection && collection[ card.key ] ? collection[ card.key ] : 0;
			var li = el( 'li', 'ldd-slot' + ( qty ? '' : ' ldd-slot--missing' ) );
			if ( qty ) {
				owned++;
				li.appendChild( C.buildFront( card ) );
				if ( qty > 1 ) { li.appendChild( el( 'span', 'ldd-qty', '×' + qty ) ); }
				li.title = card.name + ' (' + card.rarity_label + ')';
			} else {
				li.appendChild( C.buildBack( cfg.backImage ) );
				li.title = 'Noch nicht gezogen';
			}
			collectionEl.appendChild( li );
		} );
		if ( countEl ) { countEl.textContent = owned + ' / ' + cfg.cards.length; }
	}

	function updateMainButton() {
		if ( bonusDraws > 0 ) {
			btn.disabled = false;
			btn.textContent = 'Bonus-Zug ziehen (' + bonusDraws + ')';
			btn.dataset.mode = 'bonus';
		} else {
			btn.disabled = true;
			btn.textContent = 'Heute schon gezogen';
			btn.dataset.mode = '';
		}
	}

	function renderResult( data, already ) {
		var card = data.card;
		result.textContent = '';
		result.style.setProperty( '--rc', C.colors[ card.rarity ] );

		result.appendChild( el( 'p', 'ldd-rarity', card.rarity_label ) );
		result.appendChild( el( 'h2', null, card.name ) );

		if ( data.prize ) {
			var box = el( 'div', 'ldd-prize' );
			if ( data.prize.coupon ) {
				box.appendChild( el( 'p', null, 'Gewonnen: ' + data.prize.label ) );
				var p = el( 'p', null, 'Dein Code: ' );
				p.appendChild( el( 'code', null, data.prize.coupon ) );
				box.appendChild( p );
			} else if ( data.test_mode ) {
				box.appendChild( el( 'p', null, 'Das wäre ein Gewinn: ' + data.prize.label ) );
				box.appendChild( el( 'p', 'ldd-example', '(Beispiel, Testphase: keine echten Preise)' ) );
			} else if ( data.cap_hit ) {
				box.appendChild( el( 'p', null, 'Seltener Zug! Die Preise für heute sind leider schon vergeben. Die Karte gehört trotzdem dir.' ) );
			}
			if ( box.childNodes.length ) { result.appendChild( box ); }
		}

		if ( data.guest ) {
			result.appendChild( el( 'p', null, data.repeat
				? 'Das ist dein Probezug von heute. Mit einem Konto sammelst du jeden Tag eine Karte.'
				: 'Probezug ohne Konto. Mit einem Konto sammelst du jeden Tag eine Karte und kannst Preise gewinnen.' ) );
			var a = el( 'a', 'button', 'Konto erstellen oder anmelden' );
			a.href = cfg.accountUrl;
			result.appendChild( a );
		} else {
			result.appendChild( el( 'p', null, already
				? 'Das ist deine letzte Karte von heute. Morgen wartet die nächste.'
				: 'Die Karte ist in deiner Sammlung. Morgen wartet die nächste.' ) );
			if ( cfg.duelUrl ) {
				var d = el( 'a', 'ldd-link', 'Mit deinen Karten gegen den Boss der Woche antreten' );
				d.href = cfg.duelUrl;
				result.appendChild( d );
			}
		}
	}

	function afterReveal( data, already ) {
		renderResult( data, already );
		if ( data.collection ) { renderCollection( data.collection ); }
		if ( typeof data.bonus_draws === 'number' ) { bonusDraws = data.bonus_draws; }
		if ( data.guest ) {
			btn.disabled = true;
			btn.textContent = 'Probezug gemacht';
		} else {
			updateMainButton();
		}
		if ( redrawBtn && cfg.testTools && ! data.guest ) { redrawBtn.hidden = false; redrawBtn.disabled = false; }
	}

	function reveal( data, animate, already ) {
		front.textContent = '';
		front.appendChild( C.buildFront( data.card ) );

		if ( ! animate || C.reduced ) {
			flip.classList.add( 'is-flipped' );
			afterReveal( data, already );
			return;
		}

		// 1. Vorspannung: Karte hebt ab, zittert und leuchtet in der Farbe der Seltenheit
		var rarity = data.card.rarity;
		flip.style.setProperty( '--glow', C.colors[ rarity ] );
		flip.classList.add( 'is-charging', 'is-charging--' + rarity );
		deck.classList.add( 'is-charging' );

		setTimeout( function () {
			// 2. Umdrehen + Effekte
			flip.classList.remove( 'is-charging', 'is-charging--' + rarity );
			deck.classList.remove( 'is-charging' );
			flip.classList.add( 'is-flipped' );
			setTimeout( function () {
				C.celebrate( deck, rarity );
				deck.classList.add( 'is-landed', 'is-landed--' + rarity );
				setTimeout( function () { deck.classList.remove( 'is-landed', 'is-landed--' + rarity ); }, 700 );
			}, 380 );
			setTimeout( function () { afterReveal( data, already ); }, 750 );
		}, C.chargeTime( rarity ) );
	}

	function draw( redraw ) {
		btn.disabled = true;
		btn.textContent = 'Wird gezogen …';
		if ( redrawBtn ) { redrawBtn.disabled = true; }

		fetch( cfg.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce, 'Content-Type': 'application/json' },
			body: JSON.stringify( { redraw: redraw === true } )
		} )
			.then( function ( res ) {
				return res.json().then( function ( body ) { return { status: res.status, body: body }; } );
			} )
			.then( function ( r ) {
				if ( r.status === 409 && r.body.draw ) {
					reveal( r.body.draw, false, true );
					return;
				}
				if ( r.status !== 200 || ! r.body.card ) {
					throw new Error( r.body && r.body.message ? r.body.message : 'Fehler' );
				}
				reveal( r.body, true, false );
			} )
			.catch( function ( err ) {
				btn.disabled = false;
				btn.textContent = 'Karte ziehen';
				result.textContent = '';
				result.appendChild( el( 'p', null, 'Das hat nicht geklappt. Lade die Seite neu und versuche es nochmals. (' + err.message + ')' ) );
			} );
	}

	// Karte zurückdrehen und erneut ziehen (Testzug oder Bonus-Zug)
	function drawAgain( isTestRedraw ) {
		if ( redrawBtn ) { redrawBtn.disabled = true; }
		btn.disabled = true;
		result.textContent = '';
		flip.classList.remove( 'is-flipped' );
		setTimeout( function () {
			front.textContent = '';
			draw( isTestRedraw );
		}, C.reduced ? 0 : 700 );
	}

	function resetCollection() {
		if ( ! window.confirm( 'Deine ganze Sammlung wird gelöscht. Nur für die Testphase gedacht. Fortfahren?' ) ) {
			return;
		}
		resetBtn.disabled = true;
		fetch( cfg.resetEndpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce }
		} )
			.then( function ( res ) {
				if ( ! res.ok ) { throw new Error( 'HTTP ' + res.status ); }
				window.location.reload();
			} )
			.catch( function ( err ) {
				resetBtn.disabled = false;
				window.alert( 'Zurücksetzen hat nicht geklappt (' + err.message + ').' );
			} );
	}

	if ( redrawBtn ) { redrawBtn.addEventListener( 'click', function () { drawAgain( true ); } ); }
	if ( resetBtn ) { resetBtn.addEventListener( 'click', resetCollection ); }

	btn.addEventListener( 'click', function () {
		if ( btn.dataset.mode === 'bonus' ) {
			drawAgain( false );
		} else {
			draw( false );
		}
	} );

	// Startzustand
	renderCollection( cfg.collection );
	if ( cfg.today ) {
		reveal( cfg.today, false, true );
	}
} )();
