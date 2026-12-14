/* Progressive enhancement: live price and date hints. The server validates everything again. */
( function () {
	var form = document.querySelector( '.sb-form' );
	if ( ! form || ! window.stayBooking ) {
		return;
	}
	var cfg = window.stayBooking;
	var unit = form.elements.unit_id;
	var inEl = form.elements.check_in;
	var outEl = form.elements.check_out;
	var guests = form.elements.guests;
	var box = form.querySelector( '[data-sb-total]' );
	var lang = document.documentElement.lang || 'en';

	function money( n ) {
		return cfg.currency + ' ' + n.toLocaleString( lang );
	}
	function nights() {
		if ( ! inEl.value || ! outEl.value ) {
			return 0;
		}
		return Math.round( ( new Date( outEl.value ) - new Date( inEl.value ) ) / 86400000 );
	}
	function update() {
		var opt = unit.options[ unit.selectedIndex ];
		var price = opt ? parseInt( opt.dataset.price || '0', 10 ) : 0;
		var max = opt ? parseInt( opt.dataset.max || '0', 10 ) : 0;
		var n = nights();
		var msg = '';
		var tip = '';

		if ( max ) {
			guests.max = max;
		}
		if ( inEl.value ) {
			var next = new Date( inEl.value );
			next.setDate( next.getDate() + 1 );
			outEl.min = next.toISOString().slice( 0, 10 );
		}
		if ( inEl.value && outEl.value && n < 1 ) {
			tip = cfg.i18n.order;
		} else if ( n > cfg.maxNights ) {
			tip = cfg.i18n.long;
		} else if ( max && parseInt( guests.value || '0', 10 ) > max ) {
			tip = cfg.i18n.guests;
		} else if ( price && n > 0 ) {
			msg = cfg.i18n.summary.replace( '%1$s', n ).replace( '%2$s', money( price ) ).replace( '%3$s', money( price * n ) );
		}
		box.textContent = tip || msg;
		box.classList.toggle( 'sb-warn', !! tip );
	}
	form.addEventListener( 'input', update );
	form.addEventListener( 'change', update );
	update();
}() );
