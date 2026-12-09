<?php
/**
 * Validation helpers, CV data access and PDF export.
 *
 * @package sably
 */

/**
 * Unslashes, strips tags and trims a request value (input cleaning; output is escaped separately).
 *
 * @param mixed $notSafe Raw request value.
 * @return string Cleaned value.
 */
function sably_clean( $notSafe ): string {
	return trim( wp_strip_all_tags( wp_unslash( (string) $notSafe ) ) );
}

/**
 * Raw POST field (unslashed, untrimmed) for passwords, which must not be altered.
 *
 * @param string $key Field name.
 * @return string Field value, '' if missing.
 */
function sably_post_raw( string $key ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the caller checks the nonce; passwords are used as typed.
	return isset( $_POST[ $key ] ) ? (string) wp_unslash( $_POST[ $key ] ) : '';
}

/**
 * Cleaned POST field (see sably_clean()).
 *
 * @param string $key Field name.
 * @return string Cleaned value, '' if missing.
 */
function sably_post( string $key ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
	return isset( $_POST[ $key ] ) ? sably_clean( $_POST[ $key ] ) : '';
}

/**
 * True if the POSTed _sably_nonce field is a valid nonce for $action.
 *
 * @param string $action Nonce action.
 * @return bool
 */
function sably_nonce_ok( string $action ): bool {
	return isset( $_POST['_sably_nonce'] ) && false !== wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_sably_nonce'] ) ), $action );
}

/**
 * Sanitized query-string parameter, '' if missing.
 *
 * Only used for values that select what to display (status messages, CV id) or that carry
 * their own single-use token (e-mail links), so there is no nonce to check.
 *
 * @param string $key Parameter name.
 * @return string
 */
function sably_get( string $key ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
	return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
}

/**
 * Checks that a required text field is between $min and $max characters long.
 *
 * @param array  $errors Errors so far, keyed by field.
 * @param string $value  Field value.
 * @param string $key    Field name (key of the error).
 * @param int    $min    Minimum length.
 * @param int    $max    Maximum length.
 * @return array Errors, with this field's error added if any.
 */
function sably_valid_text( $errors, $value, $key, $min, $max ) {
	if ( ! empty( $value ) ) {
		if ( mb_strlen( $value ) < $min ) {
			$errors[ $key ] = 'Veuillez renseigner au moins ' . $min . ' caractères';
		} elseif ( mb_strlen( $value ) > $max ) {
			$errors[ $key ] = 'Veuillez renseigner moins de ' . $max . ' caractères';
		}
	} else {
		$errors[ $key ] = 'Veuillez renseigner ce champ';
	}
	return $errors;
}

/**
 * Checks that a required field is a valid e-mail address.
 *
 * @param array  $errors Errors so far, keyed by field.
 * @param string $value  Field value.
 * @param string $key    Field name (key of the error).
 * @return array Errors, with this field's error added if any.
 */
function sably_valid_mail( $errors, $value, $key ) {
	if ( ! empty( $value ) ) {
		if ( ! is_email( $value ) ) {
			$errors[ $key ] = 'Cette adresse e-mail n\'est pas valide';
		}
	} else {
		$errors[ $key ] = 'Veuillez renseigner un e-mail';
	}
	return $errors;
}

/**
 * Checks a new password and its confirmation (both filled, identical, $min to $max characters).
 *
 * @param array  $errors    Errors so far, keyed by field.
 * @param string $password1 Password.
 * @param string $key1      Field name of the password (key of the error).
 * @param string $password2 Confirmation.
 * @param int    $min       Minimum length.
 * @param int    $max       Maximum length.
 * @return array Errors, with the password error added if any.
 */
function sably_valid_pass( $errors, $password1, $key1, $password2, $min, $max ) {
	if ( '' !== $password1 && '' !== $password2 ) {
		if ( $password1 === $password2 ) {
			if ( mb_strlen( $password1 ) < $min ) {
				$errors[ $key1 ] = 'Veuillez renseigner au moins ' . $min . ' caractères';
			} elseif ( mb_strlen( $password1 ) > $max ) {
				$errors[ $key1 ] = 'Veuillez renseigner moins de ' . $max . ' caractères';
			}
		} else {
			$errors[ $key1 ] = 'Les deux mots de passe ne sont pas identiques';
		}
	} else {
		$errors[ $key1 ] = 'Veuillez remplir les deux champs mot de passe';
	}
	return $errors;
}

/**
 * Formats a stored date as "d/m/Y à H:i" (shown as stored: WordPress runs PHP in UTC, so this is what date() did).
 *
 * @param string $valueDate Date understood by strtotime().
 * @return string Formatted date.
 */
function sably_format_date( $valueDate ): string {
	return gmdate( 'd/m/Y à H:i', strtotime( (string) $valueDate ) );
}

/**
 * Data-words attribute value for the typing animation (escaped).
 *
 * @param string[] $words Words to type.
 * @return string JSON list, escaped for an HTML attribute.
 */
function sably_typewriter_words( array $words ): string {
	return esc_attr( wp_json_encode( array_values( $words ) ) );
}

/**
 * First name, or login if no first name, of a user.
 *
 * @param WP_User $user User.
 * @return string Name to display.
 */
function sably_display_first_name( WP_User $user ): string {
	return '' !== $user->first_name ? $user->first_name : $user->user_login;
}

/**
 * Meta value of a candidate profile field, '' if empty or the old "default" placeholder.
 *
 * @param WP_User $user User.
 * @param string  $key  Meta key.
 * @return string Value.
 */
function sably_user_field( WP_User $user, string $key ): string {
	$value = (string) get_user_meta( $user->ID, $key, true );
	return 'default' === $value ? '' : $value;
}

/**
 * Active CV row of a user, or null.
 *
 * @param int $userId User id.
 * @return object|null CV row.
 */
function sably_get_user_cv( int $userId ): ?object {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id_user = %d AND status = 1 LIMIT 1', sably_table( 'cv' ), $userId ) );
}

/**
 * Active CV row by its id, or null.
 *
 * @param int $cvId CV id.
 * @return object|null CV row.
 */
function sably_get_cv( int $cvId ): ?object {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d AND status = 1', sably_table( 'cv' ), $cvId ) );
}

/**
 * Active entries of every CV section: ['experience' => [...], 'formation' => [...], ...].
 *
 * @param int $cvId CV id.
 * @return array Rows by section.
 */
function sably_get_cv_sections( int $cvId ): array {
	global $wpdb;
	$sections = array();
	foreach ( sably_cv_sections() as $name ) {
		$sections[ $name ] = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE id_cv = %d AND status = 1 ORDER BY id', sably_table( $name ), $cvId ) );
	}
	return $sections;
}

/**
 * All active CVs with their owner, newest first.
 *
 * @return array CV rows (id, id_user, created_at, user_login, first_name, last_name, headline).
 */
function sably_get_active_cvs(): array {
	global $wpdb;
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT cv.id, cv.id_user, cv.created_at,
                u.user_login,
                fn.meta_value AS first_name,
                ln.meta_value AS last_name,
                (SELECT e.title FROM %i e WHERE e.id_cv = cv.id AND e.status = 1 ORDER BY e.id LIMIT 1) AS headline
           FROM %i cv
           JOIN %i u ON u.ID = cv.id_user
           LEFT JOIN %i fn ON fn.user_id = cv.id_user AND fn.meta_key = 'first_name'
           LEFT JOIN %i ln ON ln.user_id = cv.id_user AND ln.meta_key = 'last_name'
          WHERE cv.status = 1
          ORDER BY cv.created_at DESC, cv.id DESC",
			sably_table( 'experience' ),
			sably_table( 'cv' ),
			$wpdb->users,
			$wpdb->usermeta,
			$wpdb->usermeta
		)
	);
}

/**
 * "Firstname Lastname" of a user, or the login if both are empty.
 *
 * @param string $firstName First name.
 * @param string $lastName  Last name.
 * @param string $login     Login.
 * @return string Name.
 */
function sably_full_name( $firstName, $lastName, $login ): string {
	$name = trim( ucfirst( (string) $firstName ) . ' ' . mb_strtoupper( (string) $lastName ) );
	return '' !== $name ? $name : (string) $login;
}

/**
 * Converts UTF-8 text for the FPDF core fonts (Windows-1252).
 *
 * @param string $text UTF-8 text.
 * @return string Windows-1252 text, '' if it cannot be converted.
 */
function sably_pdf_text( $text ): string {
	// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- iconv() emits a notice for characters it cannot transliterate; the false result is handled below.
	$converted = @iconv( 'UTF-8', 'windows-1252//TRANSLIT', (string) $text );
	return false === $converted ? '' : $converted;
}

/**
 * Outputs a CV as PDF and stops the request.
 *
 * @param string  $type     'D' = download, 'I' = inline preview.
 * @param WP_User $cvUser   Owner of the CV.
 * @param array   $sections Entries by section (see sably_get_cv_sections()).
 */
function sably_create_cv( string $type, WP_User $cvUser, array $sections ): void {
	$pdf  = new Sably_CV_PDF();
	$name = sably_full_name( $cvUser->first_name, $cvUser->last_name, $cvUser->user_login );
	$pdf->SetTitle( sably_pdf_text( 'CV de ' . $name ) );
	$pdf->SetAuthor( sably_pdf_text( $name ) );
	$pdf->AddPage();

	$pdf->titleContent( $name );
	$pdf->descriptionContent( 'Email : ' . $cvUser->user_email );
	foreach ( array(
		'age'       => 'Âge',
		'adresse'   => 'Adresse',
		'telephone' => 'Téléphone',
	) as $key => $label ) {
		$value = sably_user_field( $cvUser, $key );
		if ( '' !== $value ) {
			$pdf->descriptionContent( $label . ' : ' . $value );
		}
	}

	$titles = array(
		'experience' => 'Expériences',
		'formation'  => 'Formation',
		'skill'      => 'Compétences',
		'loisir'     => 'Loisirs',
		'reward'     => 'Récompenses',
	);
	foreach ( $titles as $key => $title ) {
		if ( empty( $sections[ $key ] ) ) {
			continue;
		}
		$pdf->TitreSection( $title );
		foreach ( $sections[ $key ] as $row ) {
			$pdf->titleContent( '- ' . $row->title );
			if ( ! empty( $row->subtitle ) ) {
				$pdf->subtitleContent( $row->subtitle );
			}
			if ( ! empty( $row->date ) ) {
				$pdf->subtitleContent( $row->date );
			}
			if ( ! empty( $row->description ) ) {
				$pdf->descriptionContent( $row->description );
			}
		}
	}

	$file = sanitize_file_name( 'cv-' . $name . '.pdf' );
	$pdf->Output( $type, $file );
	exit;
}
