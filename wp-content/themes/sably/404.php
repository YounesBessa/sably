<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @package sably
 */

get_header();
?>

	<main id="primary" class="site-main">
		<div class="wrap-sheet">
			<div id="sheet">
				<section class="error-404 not-found">
					<div class="page-content-404">
						<img class="notfoundsvg" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/svg/404.svg' ); ?>" alt="">
						<h1 class="introuvable">Erreur 404 : page introuvable</h1>
						<p class="empty-state"><a class="loginbutton" href="<?php echo esc_url( home_url( '/' ) ); ?>">Retour à l'accueil</a></p>
					</div>
				</section>
			</div>
		</div>
	</main><!-- #main -->

<?php
get_footer();
