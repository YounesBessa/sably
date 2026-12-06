<?php
/**
 * Validation helpers, CV data access and PDF export.
 *
 * @package sably
 */

/** Trims and strips tags from a request value (input cleaning; output is escaped separately). */
function cleanXSS($notSafe): string
{
    return trim(strip_tags(wp_unslash((string) $notSafe)));
}

/** Raw POST field (unslashed, untrimmed) for passwords, which must not be altered. */
function sably_post_raw(string $key): string
{
    return isset($_POST[$key]) ? (string) wp_unslash($_POST[$key]) : '';
}

/** Cleaned POST field. */
function sably_post(string $key): string
{
    return isset($_POST[$key]) ? cleanXSS($_POST[$key]) : '';
}

function validText($errors, $value, $key, $min, $max)
{
    if (!empty($value)) {
        if (mb_strlen($value) < $min) {
            $errors[$key] = 'Veuillez renseigner au moins ' . $min . ' caractères';
        } elseif (mb_strlen($value) > $max) {
            $errors[$key] = 'Veuillez renseigner moins de ' . $max . ' caractères';
        }
    } else {
        $errors[$key] = 'Veuillez renseigner ce champ';
    }
    return $errors;
}

function validMail($errors, $value, $key)
{
    if (!empty($value)) {
        if (!is_email($value)) {
            $errors[$key] = 'Cette adresse e-mail n\'est pas valide';
        }
    } else {
        $errors[$key] = 'Veuillez renseigner un e-mail';
    }
    return $errors;
}

function validPass($errors, $password1, $key1, $password2, $min, $max)
{
    if ($password1 !== '' && $password2 !== '') {
        if ($password1 === $password2) {
            if (mb_strlen($password1) < $min) {
                $errors[$key1] = 'Veuillez renseigner au moins ' . $min . ' caractères';
            } elseif (mb_strlen($password1) > $max) {
                $errors[$key1] = 'Veuillez renseigner moins de ' . $max . ' caractères';
            }
        } else {
            $errors[$key1] = 'Les deux mots de passe ne sont pas identiques';
        }
    } else {
        $errors[$key1] = 'Veuillez remplir les deux champs mot de passe';
    }
    return $errors;
}

function formatageDate($valueDate): string
{
    return date('d/m/Y à H:i', strtotime((string) $valueDate));
}

/** data-words attribute value for the typing animation (escaped). */
function sably_typewriter_words(array $words): string
{
    return esc_attr(wp_json_encode(array_values($words)));
}

/** First name, or login if no first name, of a user. */
function sably_display_first_name(WP_User $user): string
{
    return $user->first_name !== '' ? $user->first_name : $user->user_login;
}

/** Meta value of a candidate profile field, '' if empty or the old "default" placeholder. */
function sably_user_field(WP_User $user, string $key): string
{
    $value = (string) get_user_meta($user->ID, $key, true);
    return $value === 'default' ? '' : $value;
}

/** Active CV row of a user, or null. */
function sably_get_user_cv(int $userId): ?object
{
    global $wpdb;
    $table = sably_table('cv');
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id_user = %d AND status = 1 LIMIT 1", $userId));
}

/** Active CV row by its id, or null. */
function sably_get_cv(int $cvId): ?object
{
    global $wpdb;
    $table = sably_table('cv');
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d AND status = 1", $cvId));
}

/** Active entries of every CV section: ['experience' => [...], 'formation' => [...], ...]. */
function sably_get_cv_sections(int $cvId): array
{
    global $wpdb;
    $sections = [];
    foreach (sably_cv_sections() as $name) {
        $table = sably_table($name);
        $sections[$name] = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE id_cv = %d AND status = 1 ORDER BY id", $cvId));
    }
    return $sections;
}

/** All active CVs with their owner, newest first. */
function sably_get_active_cvs(): array
{
    global $wpdb;
    $cv = sably_table('cv');
    return $wpdb->get_results(
        "SELECT cv.id, cv.id_user, cv.created_at,
                u.user_login,
                fn.meta_value AS first_name,
                ln.meta_value AS last_name,
                (SELECT e.title FROM " . sably_table('experience') . " e WHERE e.id_cv = cv.id AND e.status = 1 ORDER BY e.id LIMIT 1) AS headline
           FROM $cv cv
           JOIN {$wpdb->users} u ON u.ID = cv.id_user
           LEFT JOIN {$wpdb->usermeta} fn ON fn.user_id = cv.id_user AND fn.meta_key = 'first_name'
           LEFT JOIN {$wpdb->usermeta} ln ON ln.user_id = cv.id_user AND ln.meta_key = 'last_name'
          WHERE cv.status = 1
          ORDER BY cv.created_at DESC, cv.id DESC"
    );
}

/** "Firstname Lastname" of a user, or the login if both are empty. */
function sably_full_name($firstName, $lastName, $login): string
{
    $name = trim(ucfirst((string) $firstName) . ' ' . mb_strtoupper((string) $lastName));
    return $name !== '' ? $name : (string) $login;
}

/** Converts UTF-8 text for the FPDF core fonts (Windows-1252). */
function sably_pdf_text($text): string
{
    $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $text);
    return $converted === false ? '' : $converted;
}

/**
 * Outputs a CV as PDF. $type: 'D' = download, 'I' = inline preview.
 */
function createCv(string $type, WP_User $cvUser, array $sections): void
{
    $pdf = new Sably_CV_PDF();
    $name = sably_full_name($cvUser->first_name, $cvUser->last_name, $cvUser->user_login);
    $pdf->SetTitle(sably_pdf_text('CV de ' . $name));
    $pdf->SetAuthor(sably_pdf_text($name));
    $pdf->AddPage();

    $pdf->titleContent($name);
    $pdf->descriptionContent('Email : ' . $cvUser->user_email);
    foreach (['age' => 'Âge', 'adresse' => 'Adresse', 'telephone' => 'Téléphone'] as $key => $label) {
        $value = sably_user_field($cvUser, $key);
        if ($value !== '') {
            $pdf->descriptionContent($label . ' : ' . $value);
        }
    }

    $titles = [
        'experience' => 'Expériences',
        'formation'  => 'Formation',
        'skill'      => 'Compétences',
        'loisir'     => 'Loisirs',
        'reward'     => 'Récompenses',
    ];
    foreach ($titles as $key => $title) {
        if (empty($sections[$key])) {
            continue;
        }
        $pdf->TitreSection($title);
        foreach ($sections[$key] as $row) {
            $pdf->titleContent('- ' . $row->title);
            if (!empty($row->subtitle)) {
                $pdf->subtitleContent($row->subtitle);
            }
            if (!empty($row->date)) {
                $pdf->subtitleContent($row->date);
            }
            if (!empty($row->description)) {
                $pdf->descriptionContent($row->description);
            }
        }
    }

    $file = sanitize_file_name('cv-' . $name . '.pdf');
    $pdf->Output($type, $file);
    exit;
}

class Sably_CV_PDF extends FPDF
{
    function TitreSection($text)
    {
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(41, 128, 185);
        $this->Cell(0, 8, sably_pdf_text($text), 'B', 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->Ln(4);
    }

    function titleContent($txt)
    {
        $this->SetFont('Arial', 'B', 13);
        $this->MultiCell(0, 6, sably_pdf_text($txt));
        $this->Ln(1);
    }

    function subtitleContent($txt)
    {
        $this->SetFont('Arial', 'I', 11);
        $this->MultiCell(0, 5, sably_pdf_text($txt));
        $this->Ln(1);
    }

    function descriptionContent($txt)
    {
        $this->SetFont('Arial', '', 11);
        $this->MultiCell(0, 5, sably_pdf_text($txt));
        $this->Ln(2);
    }
}
