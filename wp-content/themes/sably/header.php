<?php
/**
 * Site header: document head, logo and navigation (candidate or recruiter variant).
 *
 * @package sably
 */

$sablyUser      = wp_get_current_user();
$sablyRoles     = (array) $sablyUser->roles;
$sablyRecruiter = is_page_template( array( 'template-recruiter.php', 'template-recruitersingle.php' ) );
$sablyIsHome    = is_front_page() || is_page( 'home' );
$sablyLogo      = $sablyRecruiter ? 'logo_bleu' : 'logo_jaune';
?>
<!doctype html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<div class="<?php echo $sablyRecruiter ? 'wrap-recruiter' : 'wrap'; ?>">
		<div id="page" class="site">
			<header id="masthead" class="site-header">
				<div class="header-wrap">
					<div class="nav_logo">
						<div class="logoSably tabButton<?php echo $sablyIsHome ? '' : ' button-home'; ?>">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" id="home" aria-label="Sably, accueil">
								<img class="image_on" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/' . $sablyLogo . '1.png' ); ?>" alt="Sably" />
								<img class="image_off" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/' . $sablyLogo . '2.png' ); ?>" alt="" />
							</a>
						</div>
					</div>
					<nav class="nav_buttons" aria-label="Navigation principale">
						<?php if ( $sablyIsHome ) { ?>
							<div><a class="tabButton button-home" href="#home-tab">Accueil</a></div>
							<div><a class="tabButton button-about" href="#about">À propos</a></div>
						<?php } else { ?>
							<div><a class="tabButton" href="<?php echo esc_url( home_url( '/' ) ); ?>">Accueil</a></div>
						<?php } ?>
						<div><a class="tabButton button-contact" href="<?php echo esc_url( home_url( 'contact/' ) ); ?>">Contact</a></div>
						<?php if ( is_user_logged_in() ) { ?>
							<div><a class="tabButton button-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Déconnexion</a></div>
						<?php } ?>
					</nav>
					<div class="nav_login">
						<?php if ( is_user_logged_in() && in_array( 'recruiter', $sablyRoles, true ) ) { ?>
							<a class="tabButton button-login button-login--recruiter" href="<?php echo esc_url( home_url( 'recruiter/' ) ); ?>"><i class="fas fa-user"></i> Espace recruteur</a>
						<?php } elseif ( is_user_logged_in() ) { ?>
							<a class="tabButton button-login" href="<?php echo esc_url( home_url( 'profile/' ) ); ?>"><i class="fas fa-user"></i> Mon profil</a>
						<?php } else { ?>
							<a class="tabButton button-login" href="<?php echo esc_url( home_url( 'login/' ) ); ?>">Connexion / Inscription</a>
						<?php } ?>
					</div>
				</div>
			</header><!-- #masthead -->
