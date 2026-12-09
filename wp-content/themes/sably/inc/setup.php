<?php
/**
 * Theme installation: roles, custom tables and pages.
 *
 * Runs on theme activation (after_switch_theme) and again whenever SABLY_DB_VERSION
 * changes, so an existing install is upgraded without re-activating the theme.
 * Every step is idempotent: running it twice changes nothing.
 *
 * @package sably
 */

define( 'SABLY_DB_VERSION', '2' );

/**
 * Name of a Sably custom table, with the WordPress table prefix.
 * CV tables: {prefix}sbl_cv, {prefix}sbl_experience, ...; contact form: {prefix}contact.
 *
 * @param string $name Table name without prefix.
 * @return string
 */
function sably_table( string $name ): string {
	global $wpdb;
	return 'contact' === $name ? $wpdb->prefix . 'contact' : $wpdb->prefix . 'sbl_' . $name;
}

/** CV section tables a candidate can add entries to. */
function sably_cv_sections(): array {
	return array( 'experience', 'formation', 'skill', 'loisir', 'reward' );
}

/**
 * Creates or upgrades the roles, tables and pages.
 */
function sably_install(): void {
	sably_install_roles();
	sably_install_tables();
	sably_install_pages();
	update_option( 'sably_db_version', SABLY_DB_VERSION );
}
add_action( 'after_switch_theme', 'sably_install' );

/**
 * Runs sably_install() once after a theme update that changes SABLY_DB_VERSION.
 */
function sably_maybe_upgrade(): void {
	if ( SABLY_DB_VERSION !== get_option( 'sably_db_version' ) ) {
		sably_install();
	}
}
add_action( 'admin_init', 'sably_maybe_upgrade' );

/**
 * Adds the recruiter and candidate (client) roles.
 */
function sably_install_roles(): void {
	$caps = array( 'read' => true );
	if ( ! get_role( 'recruiter' ) ) {
		add_role( 'recruiter', 'Recruteur', $caps );
	}
	if ( ! get_role( 'client' ) ) {
		add_role( 'client', 'Candidat', $caps );
	}
}

/**
 * Creates or updates the custom tables (dbDelta).
 */
function sably_install_tables(): void {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	// Migration: the first versions created the CV tables without the WordPress prefix
	// (sbl_cv, sbl_experience, ...). Rename them once if the prefixed table does not exist yet.
	foreach ( array_merge( array( 'cv' ), sably_cv_sections() ) as $name ) {
		$old = 'sbl_' . $name;
		$new = sably_table( $name );
		if ( $old === $new ) {
			continue;
		}
		$oldExists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old ) ) === $old;
		$newExists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $new ) ) === $new;
		if ( $oldExists && ! $newExists ) {
			$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $old, $new ) );
		}
	}

	$charset = $wpdb->get_charset_collate();
	$cv      = sably_table( 'cv' );

	// dbDelta needs: one field per line, two spaces before PRIMARY KEY, KEY instead of INDEX.
	$tables = array(
		'CREATE TABLE ' . sably_table( 'contact' ) . " (
  id int(11) NOT NULL AUTO_INCREMENT,
  lastname varchar(50) NOT NULL,
  firstname varchar(50) NOT NULL,
  email varchar(200) NOT NULL,
  subject varchar(100) NOT NULL,
  message text NOT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id)
) $charset;",
		"CREATE TABLE $cv (
  id int(11) NOT NULL AUTO_INCREMENT,
  id_user bigint(20) unsigned NOT NULL,
  status tinyint(1) NOT NULL DEFAULT 1,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY idx_cv_user (id_user)
) $charset;",
		'CREATE TABLE ' . sably_table( 'experience' ) . " (
  id int(11) NOT NULL AUTO_INCREMENT,
  id_cv int(11) NOT NULL,
  title varchar(100) NOT NULL,
  subtitle varchar(100) NOT NULL,
  description text NOT NULL,
  status tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (id),
  KEY idx_experience_cv (id_cv)
) $charset;",
		'CREATE TABLE ' . sably_table( 'formation' ) . " (
  id int(11) NOT NULL AUTO_INCREMENT,
  id_cv int(11) NOT NULL,
  title varchar(100) NOT NULL,
  subtitle varchar(100) NOT NULL,
  description text NOT NULL,
  status tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (id),
  KEY idx_formation_cv (id_cv)
) $charset;",
		'CREATE TABLE ' . sably_table( 'skill' ) . " (
  id int(11) NOT NULL AUTO_INCREMENT,
  id_cv int(11) NOT NULL,
  title varchar(100) NOT NULL,
  subtitle varchar(100) DEFAULT NULL,
  description text DEFAULT NULL,
  status tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (id),
  KEY idx_skill_cv (id_cv)
) $charset;",
		'CREATE TABLE ' . sably_table( 'loisir' ) . " (
  id int(11) NOT NULL AUTO_INCREMENT,
  id_cv int(11) NOT NULL,
  title varchar(100) NOT NULL,
  subtitle varchar(100) DEFAULT NULL,
  status tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (id),
  KEY idx_loisir_cv (id_cv)
) $charset;",
		'CREATE TABLE ' . sably_table( 'reward' ) . " (
  id int(11) NOT NULL AUTO_INCREMENT,
  id_cv int(11) NOT NULL,
  title varchar(100) NOT NULL,
  date varchar(30) NOT NULL,
  description text DEFAULT NULL,
  status tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (id),
  KEY idx_reward_cv (id_cv)
) $charset;",
	);

	dbDelta( $tables );
}

/** Pages the theme needs: slug => [title, page template]. */
function sably_pages(): array {
	return array(
		'home'            => array( 'Accueil', 'template-home.php' ),
		'login'           => array( 'Connexion', 'template-login.php' ),
		'signin'          => array( 'Inscription', 'template-signin.php' ),
		'validmail'       => array( 'Validation de l\'e-mail', 'template-valid-mail.php' ),
		'forgot'          => array( 'Mot de passe oublié', 'template-forgot.php' ),
		'newpass'         => array( 'Nouveau mot de passe', 'template-newpass.php' ),
		'profile'         => array( 'Mon profil', 'template-profile.php' ),
		'recruiter'       => array( 'Espace recruteur', 'template-recruiter.php' ),
		'recruitersingle' => array( 'Détail du CV', 'template-recruitersingle.php' ),
		'contact'         => array( 'Contact', 'template-contact.php' ),
		'legal'           => array( 'Mentions légales', 'template-legal.php' ),
		'forbidden'       => array( 'Accès refusé', 'template-403.php' ),
	);
}

/**
 * Creates the theme pages, each with its page template.
 */
function sably_install_pages(): void {
	foreach ( sably_pages() as $slug => [$title, $template] ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $page ) {
			if ( 'publish' !== $page->post_status ) {
				wp_update_post(
					array(
						'ID'          => $page->ID,
						'post_status' => 'publish',
					)
				);
			}
			$id = $page->ID;
		} else {
			$id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => $title,
					'post_name'   => $slug,
				)
			);
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
		}
		if ( get_post_meta( $id, '_wp_page_template', true ) !== $template ) {
			update_post_meta( $id, '_wp_page_template', $template );
		}
	}

	// Static front page = "home", "Post name" permalinks (the code links to /profile, /login, ...).
	$home = get_page_by_path( 'home', OBJECT, 'page' );
	if ( $home ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home->ID );
	}
	if ( get_option( 'permalink_structure' ) === '' ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}
	flush_rewrite_rules( false );
}
