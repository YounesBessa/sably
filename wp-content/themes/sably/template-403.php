<?php
/**
 * Template Name: 403
 *
 * @package sably
 */

status_header( 403 );
get_header();
?>

<div class="wrap-sheet">
	<div id="sheet">
		<section class="error-403 forbidden">
			<div class="page-content-403">
				<img class="forbiddensvg" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/svg/403.svg' ); ?>" alt="">
				<h1 class="introuvable">Accès refusé</h1>
				<p class="empty-state">Cette page est réservée à un autre type de compte.</p>
				<?php if ( is_user_logged_in() ) { ?>
					<p class="empty-state"><a class="loginbutton" href="<?php echo esc_url( home_url( sably_user_home( wp_get_current_user() ) . '/' ) ); ?>">Retour à mon espace</a></p>
				<?php } ?>
			</div>
		</section>
	</div>
</div>

<?php
get_footer();
