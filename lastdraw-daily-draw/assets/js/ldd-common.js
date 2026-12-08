/* Last Draw – gemeinsame Bausteine: Kartenaufbau und Effekte */
( function () {
	'use strict';

	var reduced = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	var COLORS = {
		common: '#A3A7B3',
		uncommon: '#5B8DEF',
		rare: '#E33639',
		super: '#D9A93F',
		secret: '#FBF6EA',
		boss: '#E33639',
		loaner: '#6E7383'
	};

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) { node.className = cls; }
		if ( text !== undefined && text !== null ) { node.textContent = text; }
		return node;
	}

	function buildFront( card ) {
		var c = el( 'div', 'ldd-card ldd-card--front ldd-r-' + card.rarity );
		c.style.setProperty( '--hue', card.hue );

		var top = el( 'div', 'ldd-card__top' );
		top.appendChild( el( 'span', 'ldd-card__name', card.name ) );
		top.appendChild( el( 'span', 'ldd-card__gem' ) );
		c.appendChild( top );

		var art = el( 'div', 'ldd-card__art' );
		var img = el( 'img' );
		img.src = card.image;
		img.alt = '';
		art.appendChild( img );
		if ( card.power ) {
			art.appendChild( el( 'span', 'ldd-card__power', String( card.power ) ) );
		}
		if ( card.style_label ) {
			art.appendChild( el( 'span', 'ldd-card__style ldd-style-' + card.style, card.style_label ) );
		}
		c.appendChild( art );

		c.appendChild( el( 'div', 'ldd-card__rarity', card.rarity_label ) );
		if ( card.ability_label ) {
			var ab = el( 'p', 'ldd-card__ability' );
			ab.appendChild( el( 'strong', null, card.ability_label + ': ' ) );
			ab.appendChild( document.createTextNode( card.ability_text ) );
			c.appendChild( ab );
		} else {
			c.appendChild( el( 'p', 'ldd-card__text', card.text ) );
		}
		if ( card.number ) {
			c.appendChild( el( 'div', 'ldd-card__num', card.number ) );
		}
		if ( card.rarity === 'secret' ) {
			c.appendChild( el( 'span', 'ldd-foil' ) );
		}
		return c;
	}

	function buildBack( image ) {
		var b = el( 'div', 'ldd-card ldd-card--back' );
		var img = el( 'img' );
		img.src = image;
		img.alt = '';
		b.appendChild( img );
		return b;
	}

	/* ---------------- Effekte ---------------- */

	function fxLayer( container, back ) {
		var cls = back ? 'ldd-fx ldd-fx--back' : 'ldd-fx';
		var layer = container.querySelector( ':scope > .' + ( back ? 'ldd-fx--back' : 'ldd-fx:not(.ldd-fx--back)' ) );
		if ( ! layer ) {
			layer = el( 'div', cls );
			container.appendChild( layer );
		}
		return layer;
	}

	// Funkenregen aus der Mitte
	function burst( container, color, count ) {
		if ( reduced ) { return; }
		var layer = fxLayer( container );
		for ( var i = 0; i < count; i++ ) {
			var p = el( 'span', 'ldd-spark' );
			var angle = Math.random() * Math.PI * 2;
			var dist = 120 + Math.random() * 220;
			p.style.setProperty( '--dx', Math.cos( angle ) * dist + 'px' );
			p.style.setProperty( '--dy', Math.sin( angle ) * dist + 'px' );
			p.style.setProperty( '--c', i % 3 === 0 ? '#FBF6EA' : color );
			p.style.setProperty( '--s', ( 4 + Math.random() * 7 ) + 'px' );
			p.style.animationDelay = ( Math.random() * 120 ) + 'ms';
			layer.appendChild( p );
			setTimeout( ( function ( node ) { return function () { node.remove(); }; } )( p ), 1600 );
		}
	}

	// Rotierende Lichtstrahlen hinter der Karte
	function rays( container, color, rainbow ) {
		if ( reduced ) { return; }
		var layer = fxLayer( container, true );
		var r = el( 'span', 'ldd-rays' + ( rainbow ? ' ldd-rays--rainbow' : '' ) );
		r.style.setProperty( '--c', color );
		layer.appendChild( r );
		setTimeout( function () { r.classList.add( 'is-fading' ); }, 2600 );
		setTimeout( function () { r.remove(); }, 3600 );
	}

	// Schockwelle (Ring)
	function ring( container, color ) {
		if ( reduced ) { return; }
		var layer = fxLayer( container );
		var r = el( 'span', 'ldd-ring' );
		r.style.setProperty( '--c', color );
		layer.appendChild( r );
		setTimeout( function () { r.remove(); }, 1000 );
	}

	// Bildschirmblitz
	function flash( color ) {
		if ( reduced ) { return; }
		var f = el( 'div', 'ldd-flash' );
		f.style.setProperty( '--c', color );
		document.body.appendChild( f );
		setTimeout( function () { f.remove(); }, 700 );
	}

	/**
	 * Enthüllungs-Show je nach Seltenheit.
	 * Gibt die Dauer der Vorspannung (ms) zurück, damit die Karte danach umgedreht wird.
	 */
	function chargeTime( rarity ) {
		if ( reduced ) { return 0; }
		return { common: 350, uncommon: 550, rare: 900, super: 1300, secret: 1900 }[ rarity ] || 350;
	}

	function celebrate( container, rarity ) {
		var color = COLORS[ rarity ] || COLORS.common;
		if ( rarity === 'common' ) {
			burst( container, color, 10 );
		} else if ( rarity === 'uncommon' ) {
			ring( container, color );
			burst( container, color, 18 );
		} else if ( rarity === 'rare' ) {
			ring( container, color );
			rays( container, color );
			burst( container, color, 30 );
		} else if ( rarity === 'super' ) {
			flash( 'rgba(217,169,63,0.35)' );
			ring( container, color );
			rays( container, color );
			burst( container, color, 45 );
		} else if ( rarity === 'secret' ) {
			flash( 'rgba(255,255,255,0.55)' );
			ring( container, '#FBF6EA' );
			rays( container, color, true );
			burst( container, '#E33639', 30 );
			setTimeout( function () { burst( container, '#5B8DEF', 30 ); ring( container, '#D9A93F' ); }, 250 );
			setTimeout( function () { burst( container, '#D9A93F', 30 ); }, 500 );
		}
	}

	window.LDDC = {
		reduced: reduced,
		colors: COLORS,
		el: el,
		buildFront: buildFront,
		buildBack: buildBack,
		burst: burst,
		rays: rays,
		ring: ring,
		flash: flash,
		chargeTime: chargeTime,
		celebrate: celebrate
	};
} )();
