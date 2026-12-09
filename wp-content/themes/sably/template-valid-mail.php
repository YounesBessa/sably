<?php
/**
 * Template Name: validmail
 *
 * @package sably
 */

// Account validation link: /validmail/?uid=<user id>&token=<64 hex chars>, single use, 24 h.
$userId = absint( sably_get( 'uid' ) );
$token  = preg_replace( '/[^a-f0-9]/', '', sably_get( 'token' ) );

// E-mail change link: same parameters plus change=email.
if ( 'email' === sably_get( 'change' ) ) {
	if ( sably_confirm_email_change( $userId, $token ) ) {
		if ( get_current_user_id() === $userId ) {
			sably_redirect( 'profile', array( 'email' => 'changed' ) );
		}
		sably_redirect( 'login', array( 'id' => 'email' ) );
	}
} elseif ( sably_check_token( $userId, 'validation', $token ) ) {
	sably_consume_token( $userId, 'validation' );
	update_user_meta( $userId, 'valid_mail', 'valid' );
	sably_redirect( 'login', array( 'id' => 'new' ) );
}

get_header();
?>

<section id="intro">
	<p class="welcome">Validation du compte</p>
</section>

<div class="wrap-sheet">
	<div id="sheet">
		<h2 class="titleSection">Lien invalide ou expiré</h2>
		<p class="empty-state">Ce lien de validation n'est plus valable : il a déjà été utilisé ou il a expiré (24 h).</p>
		<?php if ( 'email' === sably_get( 'change' ) ) { ?>
			<p class="empty-state">Pour changer d'adresse, saisissez-la de nouveau depuis votre profil.</p>
			<p class="empty-state"><a class="loginbutton" href="<?php echo esc_url( home_url( 'profile/' ) ); ?>">Mon profil</a></p>
		<?php } else { ?>
			<p class="empty-state"><a class="loginbutton" href="<?php echo esc_url( add_query_arg( 'resend', '1', home_url( 'login/' ) ) ); ?>">Recevoir un nouveau lien</a></p>
		<?php } ?>
	</div>
</div>

<?php
get_footer();
