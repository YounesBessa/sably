<?php
/*
Template Name: profile
*/
$user   = sably_require_role('client');
$userId = $user->ID;
$errors = array();
$notice = '';

/**
 * CV sections: table => [heading, add button label, fields].
 * Field: name => [label, required, min, max, input type].
 */
$sectionsConfig = [
    'experience' => ['Mes expériences', 'Ajouter une expérience', [
        'title'       => ['Poste', true, 2, 100, 'text'],
        'subtitle'    => ['Entreprise, lieu, dates', true, 2, 100, 'text'],
        'description' => ['Description', true, 2, 10000, 'textarea'],
    ]],
    'formation' => ['Ma formation', 'Ajouter une formation', [
        'title'       => ['Diplôme', true, 2, 100, 'text'],
        'subtitle'    => ['École, dates', true, 2, 100, 'text'],
        'description' => ['Description', true, 2, 10000, 'textarea'],
    ]],
    'skill' => ['Mes compétences', 'Ajouter une compétence', [
        'title'       => ['Compétence', true, 2, 100, 'text'],
        'subtitle'    => ['Niveau (optionnel)', false, 2, 100, 'text'],
        'description' => ['Description (optionnel)', false, 2, 10000, 'textarea'],
    ]],
    'loisir' => ['Mes loisirs', 'Ajouter un loisir', [
        'title'    => ['Loisir', true, 2, 100, 'text'],
        'subtitle' => ['Précision (optionnel)', false, 2, 100, 'text'],
    ]],
    'reward' => ['Mes récompenses', 'Ajouter une récompense', [
        'title'       => ['Récompense', true, 2, 100, 'text'],
        'date'        => ['Date', true, 2, 30, 'text'],
        'description' => ['Description (optionnel)', false, 2, 10000, 'textarea'],
    ]],
];

$userCV = sably_get_user_cv($userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!wp_verify_nonce($_POST['_sably_nonce'] ?? '', 'sably_profile')) {
        wp_die('La page a expiré, veuillez réessayer.', 'Sably', ['response' => 403, 'back_link' => true]);
    }

    //---------------------------
    // Change personal data
    //---------------------------
    if (!empty($_POST['submittedInfoUser'])) {
        $update = ['ID' => $userId];

        foreach (['last_name' => 'name-infoUser', 'first_name' => 'firstname-infoUser'] as $field => $key) {
            $value = sably_post($key);
            if ($value !== '' && $value !== $user->$field) {
                $errors = validText($errors, $value, $key, 2, 30);
                $update[$field] = $value;
            }
        }

        $newEmail = '';
        $email = sably_post('email-infoUser');
        if ($email !== '' && $email !== $user->user_email) {
            $errors = validMail($errors, $email, 'email-infoUser');
            if (empty($errors['email-infoUser']) && email_exists($email)) {
                $errors['email-infoUser'] = 'Cette adresse est déjà utilisée';
            }
            $newEmail = $email; // applied only once the new address is confirmed
        }

        $meta = [];
        $age  = sably_post('age-infoUser');
        if ($age !== '') {
            if (!ctype_digit($age) || (int) $age < 14 || (int) $age > 99) {
                $errors['age-infoUser'] = 'Veuillez saisir un âge entre 14 et 99';
            }
            $meta['age'] = (string) (int) $age;
        }
        $adresse = sably_post('adresse-infoUser');
        if ($adresse !== '') {
            $errors = validText($errors, $adresse, 'adresse-infoUser', 2, 100);
            $meta['adresse'] = $adresse;
        }
        $telephone = sably_post('telephone-infoUser');
        if ($telephone !== '') {
            if (!preg_match('/^\+?[0-9 .-]{6,20}$/', $telephone)) {
                $errors['telephone-infoUser'] = 'Veuillez saisir un numéro de téléphone valide';
            }
            $meta['telephone'] = $telephone;
        }

        $newPassword = sably_post_raw('newPassword-infoUser');
        if ($newPassword !== '') {
            $errors = validPass($errors, $newPassword, 'newPassword-infoUser', sably_post_raw('newPasswordConfirm-infoUser'), 8, 64);
            $update['user_pass'] = $newPassword;
        }

        if (empty($errors)) {
            if (count($update) > 1) {
                wp_update_user($update); // keeps the current session when the password changes
            }
            foreach ($meta as $key => $value) {
                update_user_meta($userId, $key, $value);
            }
            $args = ['saved' => 1];
            if ($newEmail !== '') {
                sably_send_email_change_email($user, $newEmail);
                $args['email'] = 'pending';
            }
            sably_redirect('profile', $args);
        }
    }

    //---------------
    // Create CV
    //---------------
    if (!empty($_POST['submit_create_CV']) && !$userCV) {
        $wpdb->insert(sably_table('cv'), ['id_user' => $userId, 'created_at' => current_time('mysql')], ['%d', '%s']);
        sably_mail($user->user_email, 'Votre CV Sably', '<p>Bravo, votre CV est créé ! Complétez-le depuis votre espace profil.</p>');
        sably_redirect('profile');
    }

    if ($userCV) {
        //------------------------
        // Delete CV
        //------------------------
        if (!empty($_POST['delete-cv'])) {
            $wpdb->update(sably_table('cv'), ['status' => 0], ['id' => $userCV->id], ['%d'], ['%d']);
            sably_redirect('profile');
        }

        //---------------------------
        // Add an entry to a CV section
        //---------------------------
        $section = sably_post('cv-section');
        if (!empty($_POST['submitted-add']) && isset($sectionsConfig[$section])) {
            $row    = ['id_cv' => (int) $userCV->id];
            $format = ['%d'];
            foreach ($sectionsConfig[$section][2] as $field => [$label, $required, $min, $max]) {
                $value = sably_post($section . '-' . $field);
                if ($required || $value !== '') {
                    $errors = validText($errors, $value, $section . '-' . $field, $min, $max);
                }
                if ($value !== '') {
                    $row[$field] = $value;
                    $format[]    = '%s';
                }
            }
            if (empty($errors)) {
                $wpdb->insert(sably_table($section), $row, $format);
                sably_redirect('profile');
            }
        }

        //---------------------------
        // Delete an entry (soft delete), only in the user's own CV
        //---------------------------
        if (!empty($_POST['delete-data-cv'])) {
            $type = sably_post('delete-type');
            $id   = absint(sably_post('delete-id'));
            if ($id && in_array($type, sably_cv_sections(), true)) {
                $wpdb->update(sably_table($type), ['status' => 0], ['id' => $id, 'id_cv' => (int) $userCV->id], ['%d'], ['%d', '%d']);
            }
            sably_redirect('profile');
        }

        //---------------------------
        // PDF: download or preview
        //---------------------------
        if (!empty($_POST['download-cv']) || !empty($_POST['apercu-cv'])) {
            createCv(!empty($_POST['download-cv']) ? 'D' : 'I', $user, sably_get_cv_sections((int) $userCV->id));
        }
    }
}

$cvData = $userCV ? sably_get_cv_sections((int) $userCV->id) : [];
$openSection = !empty($errors) ? sably_post('cv-section') : '';

/** Value of a profile field for an input (POSTed value after an error, else the stored one). */
$fieldValue = function (string $postKey, string $stored): string {
    return isset($_POST[$postKey]) ? sably_post($postKey) : $stored;
};

get_header();
?>

<section id="intro">
    <div class="petite-boite">
        <h1 class="titleWebSite"><span class="txt-type" data-wait="3000" data-words="<?php echo sably_typewriter_words(['Bonjour ' . sably_display_first_name($user) . ' !', 'Voici votre profil', 'Retrouvez votre CV plus bas !']); ?>"></span>|</h1>
    </div>
    <p class="subTitleWebSite">Bienvenue sur votre espace candidat</p>
</section>

<div class="wrap-sheet">
    <div id="sheet">
        <h2 class="titleSection">Mon profil</h2>
        <h3 class="featuredInformation">Informations personnelles</h3>
        <?php $pendingEmail = sably_pending_email($userId); ?>
        <?php if ($pendingEmail !== '') { ?>
            <p class="form-message form-message--success">Un lien de confirmation a été envoyé à <strong><?php echo esc_html($pendingEmail); ?></strong> (valable 24 h). Votre adresse actuelle reste active jusqu'à la validation.</p>
        <?php } ?>
        <?php if (!empty($_GET['email']) && $_GET['email'] === 'changed') { ?>
            <p class="form-message form-message--success">Votre nouvelle adresse e-mail est confirmée.</p>
        <?php } ?>
        <?php if (!empty($_GET['saved'])) { ?>
            <p class="form-message form-message--success">Vos informations ont été enregistrées.</p>
        <?php } ?>
        <form id="formInfoUser" method="post" action="<?php echo esc_url(home_url('profile/')); ?>">
            <?php wp_nonce_field('sably_profile', '_sably_nonce'); ?>
            <section id="infoUser">
                <?php
                $columns = [
                    'leftColumnUser' => [
                        'name-infoUser'      => ['Nom', 'text', $user->last_name, 'Dupont', 'family-name'],
                        'firstname-infoUser' => ['Prénom', 'text', $user->first_name, 'Camille', 'given-name'],
                        'email-infoUser'     => ['E-mail', 'email', $user->user_email, 'vous@exemple.fr', 'email'],
                        'age-infoUser'       => ['Âge', 'number', sably_user_field($user, 'age'), 'Votre âge', 'off'],
                    ],
                    'rightColumnUser' => [
                        'adresse-infoUser'            => ['Adresse', 'text', sably_user_field($user, 'adresse'), 'Ville ou adresse', 'street-address'],
                        'telephone-infoUser'          => ['Téléphone', 'tel', sably_user_field($user, 'telephone'), '06 12 34 56 78', 'tel'],
                        'newPassword-infoUser'        => ['Nouveau mot de passe', 'password', '', 'Laisser vide pour ne pas changer', 'new-password'],
                        'newPasswordConfirm-infoUser' => ['Confirmer', 'password', '', '', 'new-password'],
                    ],
                ];
                foreach ($columns as $class => $inputs) { ?>
                    <div class="<?php echo esc_attr($class); ?>">
                        <?php foreach ($inputs as $key => [$label, $type, $stored, $placeholder, $autocomplete]) { ?>
                            <div class="input-area-infoUser">
                                <label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                                <i class="fas fa-arrow-right"></i>
                                <input type="<?php echo esc_attr($type); ?>" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($key); ?>"
                                    value="<?php echo $type === 'password' ? '' : esc_attr($fieldValue($key, (string) $stored)); ?>"
                                    placeholder="<?php echo esc_attr($placeholder); ?>" autocomplete="<?php echo esc_attr($autocomplete); ?>">
                            </div>
                            <span class="error-infoUser"><?php echo esc_html($errors[$key] ?? ''); ?></span>
                        <?php } ?>
                    </div>
                    <?php if ($class === 'leftColumnUser') { ?><div class="dividerUser"></div><?php } ?>
                <?php } ?>
            </section>

            <div class="submitButtonInfoUser">
                <input class="btn-submit-userInfo loginbutton" type="submit" name="submittedInfoUser" value="Sauvegarder">
            </div>
        </form>

        <section class="divider">
            <div class="dividerHorizontale"></div>
        </section>

        <section id="myCV">
            <h2 class="titleSection">Mon CV</h2>
            <?php if ($userCV) { ?>

                <div class="optionCV">
                    <div class="parametreButton2">
                        <form method="post" action="<?php echo esc_url(home_url('profile/')); ?>" target="_blank">
                            <?php wp_nonce_field('sably_profile', '_sably_nonce', false); ?>
                            <button class="apercuButton" type="submit" name="apercu-cv" value="1"><i class="far fa-eye"></i> Aperçu PDF</button>
                        </form>
                        <form method="post" action="<?php echo esc_url(home_url('profile/')); ?>">
                            <?php wp_nonce_field('sably_profile', '_sably_nonce', false); ?>
                            <button class="downloadButton" type="submit" name="download-cv" value="1"><i class="fas fa-file-download"></i> Télécharger</button>
                        </form>
                        <button class="deleteButtonCV" type="button"><i class="far fa-trash-alt"></i> Supprimer</button>
                    </div>
                </div>

                <div class="infosCvUser">
                    <?php
                    $infos = [
                        'Nom'       => sably_full_name($user->first_name, $user->last_name, $user->user_login),
                        'E-mail'    => $user->user_email,
                        'Âge'       => sably_user_field($user, 'age') !== '' ? sably_user_field($user, 'age') . ' ans' : '',
                        'Adresse'   => sably_user_field($user, 'adresse'),
                        'Téléphone' => sably_user_field($user, 'telephone'),
                    ];
                    foreach ($infos as $label => $value) {
                        if ($value === '') {
                            continue;
                        } ?>
                        <div class="infoCvContent">
                            <div class="titleInfo"><?php echo esc_html($label); ?> :</div>
                            <div class="contentInfo"><?php echo esc_html($value); ?></div>
                        </div>
                    <?php } ?>
                </div>

                <?php foreach ($sectionsConfig as $section => [$heading, $addLabel, $fields]) {
                    $formId = 'Add' . ucfirst($section); ?>
                    <section class="divider">
                        <div class="dividerHorizontale"></div>
                    </section>

                    <h3 class="titleCvSection"><?php echo esc_html($heading); ?></h3>
                    <section id="My<?php echo esc_attr(ucfirst($section)); ?>">
                        <div class="listing">
                            <?php if (empty($cvData[$section])) { ?>
                                <p class="empty-state">Rien pour le moment.</p>
                            <?php } ?>
                            <?php foreach ($cvData[$section] as $entry) { ?>
                                <div class="singleContent" data-type="<?php echo esc_attr($section); ?>" data-id="<?php echo esc_attr($entry->id); ?>">
                                    <div class="titleContent"><?php echo esc_html($entry->title); ?></div>
                                    <?php if (!empty($entry->subtitle)) { ?>
                                        <div class="subtitleContent"><?php echo esc_html($entry->subtitle); ?></div>
                                    <?php } ?>
                                    <?php if (!empty($entry->date)) { ?>
                                        <div class="dateContent"><?php echo esc_html($entry->date); ?></div>
                                    <?php } ?>
                                    <?php if (!empty($entry->description)) { ?>
                                        <div class="descContent"><?php echo nl2br(esc_html($entry->description)); ?></div>
                                    <?php } ?>
                                    <div class="parametreButton">
                                        <button type="button" class="deleteButton"><i class="far fa-trash-alt"></i> Supprimer</button>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>

                        <div class="formContainer">
                            <button type="button" id="<?php echo esc_attr($formId); ?>-Button" class="showFormButton"><?php echo esc_html($addLabel); ?></button>

                            <form action="<?php echo esc_url(home_url('profile/') . '#My' . ucfirst($section)); ?>" class="formSlideEffect<?php echo $openSection === $section ? '' : ' hidden'; ?>" method="post" id="form<?php echo esc_attr($formId); ?>">
                                <?php wp_nonce_field('sably_profile', '_sably_nonce', false); ?>
                                <input type="hidden" name="cv-section" value="<?php echo esc_attr($section); ?>">
                                <div class="row">
                                    <?php foreach ($fields as $field => [$label, $required, $min, $max, $type]) {
                                        if ($type === 'textarea') {
                                            continue;
                                        }
                                        $key = $section . '-' . $field; ?>
                                        <div class="input-area">
                                            <label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                                            <i class="fas fa-arrow-right"></i>
                                            <input type="text" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($key); ?>" maxlength="<?php echo (int) $max; ?>"
                                                value="<?php echo $openSection === $section ? esc_attr(sably_post($key)) : ''; ?>">
                                            <span class="error"><?php echo esc_html($errors[$key] ?? ''); ?></span>
                                        </div>
                                    <?php } ?>
                                </div>
                                <?php if (isset($fields['description'])) {
                                    $key = $section . '-description'; ?>
                                    <div class="textArea">
                                        <label class="titleTextArea" for="<?php echo esc_attr($key); ?>"><?php echo esc_html($fields['description'][0]); ?></label>
                                        <div class="textContent">
                                            <textarea name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($key); ?>"><?php echo $openSection === $section ? esc_textarea(sably_post($key)) : ''; ?></textarea>
                                            <span class="error"><?php echo esc_html($errors[$key] ?? ''); ?></span>
                                        </div>
                                    </div>
                                <?php } ?>
                                <div class="submitButtonAdd">
                                    <input type="submit" name="submitted-add" value="Sauvegarder">
                                </div>
                            </form>
                        </div>
                    </section>
                <?php } ?>

            <?php } else { ?>
                <p class="uDontHaveCv">Vous n'avez pas encore de CV ? Créez-en un dès maintenant !</p>
                <form id="formCreateCV" action="<?php echo esc_url(home_url('profile/') . '#myCV'); ?>" method="post">
                    <?php wp_nonce_field('sably_profile', '_sably_nonce', false); ?>
                    <input type="submit" id="submit_create_CV" name="submit_create_CV" value="Créer mon CV">
                </form>
            <?php } ?>
        </section>
    </div>
</div>

<?php if ($userCV) { ?>
  <div class="modal micromodal-slide" id="modal-delete" aria-hidden="true">
    <div class="modal__overlay" tabindex="-1" data-micromodal-close>
      <div class="modal__container" role="dialog" aria-modal="true" aria-labelledby="modal-delete-title">
        <header class="modal__header">
          <h2 class="modal__title" id="modal-delete-title">Supprimer cet élément ?</h2>
          <button class="modal__close" aria-label="Fermer" data-micromodal-close></button>
        </header>
        <main class="modal__content">
          <form action="<?php echo esc_url(home_url('profile/')); ?>" method="post">
            <?php wp_nonce_field('sably_profile', '_sably_nonce', false); ?>
            <input id="deleteDataInCv1" type="hidden" name="delete-id" value="">
            <input id="deleteDataInCv2" type="hidden" name="delete-type" value="">
            <input class="boutonsupprimer" type="submit" name="delete-data-cv" value="Supprimer">
          </form>
        </main>
      </div>
    </div>
  </div>

  <div class="modal micromodal-slide" id="modal-deleteCv" aria-hidden="true">
    <div class="modal__overlay" tabindex="-1" data-micromodal-close>
      <div class="modal__container" role="dialog" aria-modal="true" aria-labelledby="modal-deleteCv-title">
        <header class="modal__header">
          <h2 class="modal__title" id="modal-deleteCv-title">Supprimer votre CV ?</h2>
          <button class="modal__close" aria-label="Fermer" data-micromodal-close></button>
        </header>
        <main class="modal__content">
          <p>Les recruteurs ne pourront plus le consulter.</p>
          <form method="post" action="<?php echo esc_url(home_url('profile/')); ?>" id="formDeleteCV">
            <?php wp_nonce_field('sably_profile', '_sably_nonce', false); ?>
            <input class="boutonsupprimer" type="submit" name="delete-cv" value="Supprimer">
          </form>
        </main>
      </div>
    </div>
  </div>
<?php } ?>

<?php
get_footer();
