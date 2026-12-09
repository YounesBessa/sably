<?php
/**
 * Template Name: Contact
 *
 * @package sably
 */

$formErrors = array();
$success    = false;
$fields     = array(
	'lastname'  => '',
	'firstname' => '',
	'mail'      => '',
	'subject'   => '',
	'message'   => '',
);

if ( ! empty( $_POST['submitted'] ) ) {
	foreach ( $fields as $key => $unused ) {
		$fields[ $key ] = sably_post( $key );
	}
	if ( ! sably_nonce_ok( 'sably_contact' ) ) {
		$formErrors['message'] = 'La page a expiré, veuillez réessayer.';
	}
	$formErrors = sably_valid_text( $formErrors, $fields['lastname'], 'lastname', 2, 50 );
	$formErrors = sably_valid_text( $formErrors, $fields['firstname'], 'firstname', 2, 50 );
	$formErrors = sably_valid_text( $formErrors, $fields['subject'], 'subject', 3, 100 );
	$formErrors = sably_valid_text( $formErrors, $fields['message'], 'message', 3, 2000 );
	$formErrors = sably_valid_mail( $formErrors, $fields['mail'], 'mail' );

	if ( empty( $formErrors ) ) {
		global $wpdb;
		$wpdb->insert(
			sably_table( 'contact' ),
			array(
				'lastname'  => $fields['lastname'],
				'firstname' => $fields['firstname'],
				'email'     => $fields['mail'],
				'subject'   => $fields['subject'],
				'message'   => $fields['message'],
			),
			array( '%s', '%s', '%s', '%s', '%s' )
		);
		$success = true;
	}
}

$visitor = wp_get_current_user();
$hello   = $visitor->exists() ? 'Bonjour ' . sably_display_first_name( $visitor ) . ' !' : 'Bonjour !';
get_header();
?>

	<section id="intro">
		<div class="petite-boite-contact">
			<h1 class="titleWebSite"><span class="txt-type" data-wait="3000" data-words="<?php echo sably_typewriter_words( array( $hello, 'Comment pouvons-nous vous aider ?', 'Contactez-nous !' ) ); ?>"></span>|</h1>
		</div>
	</section>

	<div class="wrap-sheet">
		<div id="sheet" class="sheet">
			<section id="contact" class="tab tab-3">
				<h2 class="titleSection">Contact</h2>
				<?php if ( $success ) { ?>
				<p class="form-message form-message--success">Merci, votre message a bien été envoyé. Nous vous répondrons rapidement.</p>
				<p class="empty-state"><a class="loginbutton" href="<?php echo esc_url( home_url( 'contact/' ) ); ?>">Envoyer un nouveau message</a></p>
				<?php } else { ?>
				<div class="formContainer">
					<form id="formContact" action="" method="POST" class="formSlideEffect">
						<?php wp_nonce_field( 'sably_contact', '_sably_nonce' ); ?>
						<div class="row-contact">
							<?php
							foreach ( array(
								'lastname'  => array( 'nom', 'text' ),
								'firstname' => array( 'prénom', 'text' ),
								'mail'      => array( 'e-mail', 'email' ),
								'subject'   => array( 'objet', 'text' ),
							) as $key => [$label, $inputType] ) {
								?>
								<div class="input-area input-area-contact">
									<label for="contact-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
									<i class="fas fa-arrow-right"></i>
									<input class="input" type="<?php echo esc_attr( $inputType ); ?>" id="contact-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" placeholder="<?php echo esc_attr( ucfirst( $label ) ); ?>" value="<?php echo esc_attr( $fields[ $key ] ); ?>">
									<span class="error"><?php echo esc_html( $formErrors[ $key ] ?? '' ); ?></span>
								</div>
							<?php } ?>
						</div>
						<div class="textArea">
							<div class="titleTextArea">Message</div>
							<div class="textContent">
								<textarea id="message" class="text" name="message"><?php echo esc_textarea( $fields['message'] ); ?></textarea>
								<span class="error"><?php echo esc_html( $formErrors['message'] ?? '' ); ?></span>
							</div>
						</div>
						<div class="submitButtonContact">
							<input type="submit" name="submitted" class="btn-submit-Contact" value="Envoyer">
						</div>
					</form>
				</div>
				<?php } ?>
			</section>
		</div>
	</div>

<?php
get_footer();
