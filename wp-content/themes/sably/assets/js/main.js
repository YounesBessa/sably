/* global $, MicroModal -- jQuery and MicroModal are loaded as separate scripts (see inc/main.php). */
//----------------------------
//DEBUT JQUERY
//----------------------------
$( document ).ready( function () {
	//---------------------------
	//Systeme d'onglet de la home
	//---------------------------

	$( '.nav_buttons .button-home' ).on( 'click', function ( e ) {
		if ( ! $( 'section#home' ).length ) {
			return;
		}
		e.preventDefault();
		$( 'section#about' ).fadeOut( '' );
		setTimeout( function () {
			$( 'section#home' ).fadeIn( '' );
		}, 500 );
	} );

	$( '.nav_buttons .button-about' ).on( 'click', function ( e ) {
		if ( ! $( 'section#about' ).length ) {
			return;
		}
		e.preventDefault();
		$( 'section#home' ).fadeOut( '' );
		setTimeout( function () {
			$( 'section#about' ).fadeIn( '' );
		}, 500 );
	} );

	//------------------------
	//Micromodal
	//------------------------

	MicroModal.init( {
		openTrigger: 'data-custom-open',
		closeTrigger: 'data-custom-close',
		openClass: 'is-open',
		disableScroll: true,
		disableFocus: false,
		awaitOpenAnimation: false,
		awaitCloseAnimation: false,
	} );

	//--------------------
	//Popup plugin (home page video)
	//--------------------

	$( '.logo-play a' ).magnificPopup( {
		type: 'iframe',
	} );

	//------------------
	//PROFILE ADD DATA CV EFFECT
	//------------------

	$( '.showFormButton' ).on( 'click', function () {
		const idButton = $( this ).attr( 'id' ).split( '-' );
		$( 'form#form' + idButton[ 0 ] ).slideToggle( 400 );
	} );

	$( 'input, textarea' ).on( 'focus', function () {
		$( this ).prev( 'i' ).addClass( 'animation' );
	} );

	$( 'input, textarea' ).on( 'blur', function () {
		$( this ).prev( 'i' ).removeClass( 'animation' );
	} );

	//-------------------------------
	//Delete confirmation modals (profile)
	//-------------------------------

	$( '.deleteButton' ).on( 'click', function () {
		const entry = $( this ).closest( '.singleContent' );
		$( '#deleteDataInCv1' ).val( entry.attr( 'data-id' ) );
		$( '#deleteDataInCv2' ).val( entry.attr( 'data-type' ) );
		MicroModal.show( 'modal-delete' );
	} );

	$( '.deleteButtonCV' ).on( 'click', function () {
		MicroModal.show( 'modal-deleteCv' );
	} );
} );

//--------------------
//Typing animation in the page header
//--------------------

class TypeWriter {
	constructor( txtElement, words, wait = 4000 ) {
		this.txtElement = txtElement;
		this.words = words;
		this.txt = '';
		this.wordIndex = 0;
		this.wait = parseInt( wait, 10 );
		this.isDeleting = false;
		this.span = document.createElement( 'span' );
		this.span.className = 'txt';
		this.txtElement.replaceChildren( this.span );
		this.type();
	}

	type() {
		const fullTxt = this.words[ this.wordIndex % this.words.length ];

		this.txt = this.isDeleting
			? fullTxt.substring( 0, this.txt.length - 1 )
			: fullTxt.substring( 0, this.txt.length + 1 );

		// textContent, not innerHTML: the words can contain the user's name
		this.span.textContent = this.txt;

		let typeSpeed = this.isDeleting ? 50 : 100;

		if ( ! this.isDeleting && this.txt === fullTxt ) {
			typeSpeed = this.wait;
			this.isDeleting = true;
		} else if ( this.isDeleting && this.txt === '' ) {
			this.isDeleting = false;
			this.wordIndex++;
			typeSpeed = 500;
		}

		setTimeout( () => this.type(), typeSpeed );
	}
}

document.addEventListener( 'DOMContentLoaded', function () {
	const txtElement = document.querySelector( '.txt-type' );
	if ( ! txtElement ) {
		return;
	}
	const words = JSON.parse( txtElement.getAttribute( 'data-words' ) );
	const wait = txtElement.getAttribute( 'data-wait' );
	new TypeWriter( txtElement, words, wait );
} );
