<?php
/**
 * Template Name: recruitersingle
 *
 * @package sably
 */

sably_require_role( 'recruiter' );

// The CV id is the only parameter; its owner is read from the database.
$cv     = sably_get_cv( absint( sably_get( 'cvid' ) ) );
$cvUser = $cv ? get_userdata( (int) $cv->id_user ) : false;

if ( ! $cv || ! $cvUser ) {
	status_header( 404 );
	get_header(); ?>
	<div id="recruiterBackground">
	<div class="wrap-sheet">
		<div id="sheet">
		<h2 class="titleSection">CV introuvable</h2>
		<p class="empty-state">Ce CV n'existe pas ou a été supprimé par son auteur.</p>
		<p class="empty-state"><a class="loginbutton" href="<?php echo esc_url( home_url( 'recruiter/' ) ); ?>">Retour à la liste</a></p>
		</div>
	</div>
	</div>
	<?php
	get_footer();
	return;
}

$sections = sably_get_cv_sections( (int) $cv->id );

// PDF download or preview: read-only, so no nonce (the page is already restricted to recruiters).
// phpcs:disable WordPress.Security.NonceVerification.Missing
if ( ! empty( $_POST['download-cv-recruiter'] ) || ! empty( $_POST['apercu-cv-recruiter'] ) ) {
	sably_create_cv( ! empty( $_POST['download-cv-recruiter'] ) ? 'D' : 'I', $cvUser, $sections );
}
// phpcs:enable

$name    = sably_full_name( $cvUser->first_name, $cvUser->last_name, $cvUser->user_login );
$titles  = array(
	'experience' => 'Expériences',
	'formation'  => 'Formation',
	'skill'      => 'Compétences',
	'loisir'     => 'Loisirs',
	'reward'     => 'Récompenses',
);
$selfUrl = add_query_arg( 'cvid', (int) $cv->id, home_url( 'recruitersingle/' ) );

get_header();
?>

<div id="recruiterBackground">

	<section id="intro">
	<div class="petite-boite">
		<h1 class="titleWebSite"><span class="txt-type" data-wait="3000" data-words="<?php echo sably_typewriter_words( array( 'CV de ' . $name, 'Trouvez le bon candidat !' ) ); ?>"></span>|</h1>
	</div>
	<p class="subTitleWebSite">Espace recruteur</p>
	</section>

	<div class="wrap-sheet">
	<div id="sheet">
		<p class="back-link"><a href="<?php echo esc_url( home_url( 'recruiter/' ) ); ?>"><i class="fas fa-arrow-left"></i> Tous les CV</a></p>

		<div class="cv-header">
		<div>
			<h2 class="cv-name"><?php echo esc_html( $name ); ?></h2>
			<?php if ( ! empty( $sections['experience'][0] ) ) { ?>
			<p class="cv-headline"><?php echo esc_html( $sections['experience'][0]->title ); ?></p>
			<?php } ?>
			<ul class="cv-contact">
			<li><i class="far fa-envelope"></i> <a href="<?php echo esc_url( 'mailto:' . $cvUser->user_email ); ?>"><?php echo esc_html( $cvUser->user_email ); ?></a></li>
			<?php if ( sably_user_field( $cvUser, 'telephone' ) !== '' ) { ?>
				<li><i class="fas fa-phone"></i> <?php echo esc_html( sably_user_field( $cvUser, 'telephone' ) ); ?></li>
			<?php } ?>
			<?php if ( sably_user_field( $cvUser, 'adresse' ) !== '' ) { ?>
				<li><i class="fas fa-map-marker-alt"></i> <?php echo esc_html( sably_user_field( $cvUser, 'adresse' ) ); ?></li>
			<?php } ?>
			<?php if ( sably_user_field( $cvUser, 'age' ) !== '' ) { ?>
				<li><i class="fas fa-birthday-cake"></i> <?php echo esc_html( sably_user_field( $cvUser, 'age' ) ); ?> ans</li>
			<?php } ?>
			</ul>
		</div>
		<div class="parametreButton3">
			<form method="post" action="<?php echo esc_url( $selfUrl ); ?>" target="_blank">
			<button class="apercuButton" type="submit" name="apercu-cv-recruiter" value="1"><i class="far fa-eye"></i> Aperçu PDF</button>
			</form>
			<form method="post" action="<?php echo esc_url( $selfUrl ); ?>">
			<button class="downloadButton" type="submit" name="download-cv-recruiter" value="1"><i class="fas fa-file-download"></i> Télécharger</button>
			</form>
		</div>
		</div>

		<div class="detail">
		<?php
		foreach ( $titles as $key => $sectionTitle ) {
			if ( empty( $sections[ $key ] ) ) {
				continue;
			}
			?>
			<section class="cv-section cv-section--<?php echo esc_attr( $key ); ?>">
			<h3 class="titleCvSection"><?php echo esc_html( $sectionTitle ); ?></h3>
			<?php if ( 'skill' === $key || 'loisir' === $key ) { ?>
				<ul class="cv-tags">
				<?php foreach ( $sections[ $key ] as $row ) { ?>
					<li><?php echo esc_html( $row->title ) . ( ! empty( $row->subtitle ) ? ' <span>' . esc_html( $row->subtitle ) . '</span>' : '' ); ?></li>
				<?php } ?>
				</ul>
			<?php } else { ?>
				<?php foreach ( $sections[ $key ] as $row ) { ?>
				<div class="cv-entry">
					<h4><?php echo esc_html( $row->title ); ?></h4>
					<?php if ( ! empty( $row->subtitle ) || ! empty( $row->date ) ) { ?>
					<p class="cv-entry-meta"><?php echo esc_html( $row->subtitle ?? $row->date ); ?></p>
					<?php } ?>
					<?php if ( ! empty( $row->description ) ) { ?>
					<p><?php echo nl2br( esc_html( $row->description ) ); ?></p>
					<?php } ?>
				</div>
				<?php } ?>
			<?php } ?>
			</section>
		<?php } ?>
		</div>
	</div>
	</div>
</div>

<?php
get_footer();
