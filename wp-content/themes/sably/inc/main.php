<?php

/**
 * sably functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package sably
 */

if ( ! defined( '_S_VERSION' ) ) {
	// Replace the version number of the theme on each release.
	define( '_S_VERSION', '1.1.0' );
}

if ( ! function_exists( 'sably_setup' ) ) :

	function sably_setup() {
		load_theme_textdomain( 'sably', get_template_directory() . '/languages' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		register_nav_menus(
			array(
				'menu-1' => esc_html__( 'Primary', 'sably' ),
			)
		);
		add_theme_support( 'customize-selective-refresh-widgets' );
	}
endif;
add_action( 'after_setup_theme', 'sably_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function sably_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'sably_content_width', 640 );
}
add_action( 'after_setup_theme', 'sably_content_width', 0 );

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function sably_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'sably' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'sably' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'sably_widgets_init' );

// Custom redirect on logout
function redirect_to_custom_login_page() {
	wp_redirect( site_url() );
	exit();
}
add_action( 'wp_logout', 'redirect_to_custom_login_page' );
/**
 * Enqueue scripts and styles.
 */
function sably_scripts() {

	// Include custom Jquery
	wp_deregister_script( 'jquery' );
	wp_enqueue_script( 'jquery', get_template_directory_uri() . '/assets/js/jquery-3.8.0.min.js', array(), null, true );

	// Fonts: Dosis (Google Fonts) and Font Awesome 5 Free icons
	wp_enqueue_style( 'sably-fonts', 'https://fonts.googleapis.com/css2?family=Dosis:wght@400;500;600;700&display=swap', array(), null );
	wp_enqueue_style( 'font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css', array(), null );

	// Magnific popup
	wp_enqueue_script( 'magnific-popup-js', get_template_directory_uri() . '/assets/js/jquery.magnific-popup.js', array(), null, true );
	wp_enqueue_style( 'magnific-popup-style', get_template_directory_uri() . '/assets/css/magnific-popup.css', array(), '' );

	// Micromodal
	wp_enqueue_script( 'micromodal-js', get_template_directory_uri() . '/assets/js/micromodal.min.js', array(), null, true );
	wp_enqueue_style( 'micromodal-style', get_template_directory_uri() . '/assets/css/micromodal-style.css', array(), '' );

	// Main js
	wp_enqueue_script( 'mainJs', get_template_directory_uri() . '/assets/js/main.js', array(), null, true );
	// AJAX
	wp_add_inline_script( 'mainJs', 'var ajaxurl = ' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';', 'before' );

	wp_enqueue_style( 'sably-style-2', get_template_directory_uri() . '/assets/css/style.css', array(), '' );
	wp_enqueue_style( 'sably-style', get_stylesheet_uri(), array(), _S_VERSION );
	wp_enqueue_style( 'sably-polish', get_template_directory_uri() . '/assets/css/polish.css', array( 'sably-style' ), _S_VERSION );
}
add_action( 'wp_enqueue_scripts', 'sably_scripts' );




// CUSTOM ADMIN ////

/**
 * "Contact" admin page listing the messages sent with the contact form.
 */
function sably_register_contact_page() {
	add_menu_page( 'Messages de contact', 'Contact', 'manage_options', 'sably-contact', 'sably_contact_page', 'dashicons-email', 6 );
}
add_action( 'admin_menu', 'sably_register_contact_page' );

function sably_contact_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wpdb;
	$table    = sably_table( 'contact' );
	$messages = $wpdb->get_results( "SELECT * FROM $table ORDER BY id DESC" );
	?>
	<div class="wrap">
		<h1>Messages de contact</h1>
		<?php if ( empty( $messages ) ) : ?>
			<p>Aucun message pour le moment.</p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr><th>Date</th><th>Nom</th><th>Prénom</th><th>E-mail</th><th>Sujet</th><th>Message</th></tr>
				</thead>
				<tbody>
					<?php foreach ( $messages as $m ) : ?>
						<tr>
							<td><?php echo esc_html( formatageDate( $m->created_at ) ); ?></td>
							<td><?php echo esc_html( $m->lastname ); ?></td>
							<td><?php echo esc_html( $m->firstname ); ?></td>
							<td><a href="<?php echo esc_url( 'mailto:' . $m->email ); ?>"><?php echo esc_html( $m->email ); ?></a></td>
							<td><?php echo esc_html( $m->subject ); ?></td>
							<td><?php echo nl2br( esc_html( $m->message ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Redirects to a theme page and stops.
 */
function sably_redirect( string $slug, array $args = array() ): void {
	wp_safe_redirect( add_query_arg( $args, home_url( $slug . '/' ) ) );
	exit;
}

/**
 * Page access: $role 'client' (candidates and admins) or 'recruiter' (recruiters and admins).
 */
function sably_require_role( string $role ): WP_User {
	if ( ! is_user_logged_in() ) {
		sably_redirect( 'login' );
	}
	$user  = wp_get_current_user();
	$roles = (array) $user->roles;
	if ( ! in_array( $role, $roles, true ) && ! in_array( 'administrator', $roles, true ) ) {
		sably_redirect( 'forbidden' );
	}
	return $user;
}

/** Home URL of the logged-in user's area (profile or recruiter list). */
function sably_user_home( WP_User $user ): string {
	return in_array( 'recruiter', (array) $user->roles, true ) ? 'recruiter' : 'profile';
}

/** Candidates and recruiters never see the WordPress toolbar on the site. */
add_filter(
	'show_admin_bar',
	function ( $show ) {
		return $show && current_user_can( 'edit_posts' );
	}
);
