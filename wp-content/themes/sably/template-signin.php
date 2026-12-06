<?php
/*
Template Name: signin
*/
if (is_user_logged_in()) {
    sably_redirect(sably_user_home(wp_get_current_user()));
}

$errors  = array();
$success = false;

// REGISTER PROCESS
if (!empty($_POST['submitted-reg'])) {
    $username  = sably_post('username-signin');
    $email     = sably_post('email-signin');
    $password  = sably_post_raw('password-signin');
    $password2 = sably_post_raw('password2-signin');

    if (!wp_verify_nonce($_POST['_sably_nonce'] ?? '', 'sably_signin')) {
        $errors['username-signin'] = 'La page a expiré, veuillez réessayer.';
    }
    $errors = validText($errors, $username, 'username-signin', 2, 30);
    if (empty($errors['username-signin']) && sanitize_user($username, true) !== $username) {
        $errors['username-signin'] = 'Utilisez uniquement des lettres, chiffres, espaces et les caractères . - _ @';
    } elseif (empty($errors['username-signin']) && username_exists($username)) {
        $errors['username-signin'] = 'Ce nom d\'utilisateur est déjà pris';
    }
    $errors = validMail($errors, $email, 'email-signin');
    if (empty($errors['email-signin']) && email_exists($email)) {
        $errors['email-signin'] = 'Un compte attaché à cette adresse existe déjà';
    }
    $errors = validPass($errors, $password, 'password-signin', $password2, 8, 64);

    if (empty($errors)) {
        $id = wp_insert_user(array(
            'user_login' => $username,
            'user_email' => $email,
            'user_pass'  => $password,
            'role'       => 'client',
        ));

        if (is_wp_error($id)) {
            $errors['username-signin'] = $id->get_error_message();
        } else {
            update_user_meta($id, 'valid_mail', 'no_valid');
            sably_send_validation_email(get_userdata($id));
            $success = true;
        }
    }
}

get_header();
?>

<section id="intro">
    <div class="petite-boite">
        <h1 class="titleWebSite"><span class="txt-type" data-wait="3000" data-words="<?php echo sably_typewriter_words(['Rejoignez-nous !', 'Tout est gratuit !']); ?>"></span>|</h1>
    </div>
</section>

<div class="wrap-sheet">
    <div id="sheet">
      <?php if ($success) { ?>
        <h2 class="titleSection">Inscription</h2>
        <p class="registok">Un e-mail de confirmation vient de vous être envoyé. Cliquez sur le lien qu'il contient (valable 24 h) pour activer votre compte.</p>
      <?php } else { ?>
        <form id="formsignin" action="" method="post">
            <h2 class="titleSection">Inscription</h2>
            <?php wp_nonce_field('sably_signin', '_sably_nonce'); ?>
            <section id="signin">
                <div class="columnUser">

                    <div class="input-area-signin">
                        <label for="username-signin">Nom d'utilisateur</label>
                        <i class="fas fa-arrow-right"></i>
                        <input type="text" name="username-signin" id="username-signin" autocomplete="username" value="<?php echo esc_attr(sably_post('username-signin')); ?>">
                    </div>
                    <span class="error error-username-signin"><?php echo esc_html($errors['username-signin'] ?? ''); ?></span>

                    <div class="input-area-signin">
                        <label for="email-signin">E-mail</label>
                        <i class="fas fa-arrow-right"></i>
                        <input type="email" name="email-signin" id="email-signin" autocomplete="email" value="<?php echo esc_attr(sably_post('email-signin')); ?>">
                    </div>
                    <span class="error error-email-signin"><?php echo esc_html($errors['email-signin'] ?? ''); ?></span>

                    <div class="input-area-signin">
                        <label for="password-signin">Mot de passe</label>
                        <i class="fas fa-arrow-right"></i>
                        <input type="password" name="password-signin" id="password-signin" autocomplete="new-password" placeholder="8 caractères minimum">
                    </div>
                    <span class="error error-password-signin"><?php echo esc_html($errors['password-signin'] ?? ''); ?></span>

                    <div class="input-area-signin">
                        <label for="password2-signin">Confirmer le mot de passe</label>
                        <i class="fas fa-arrow-right"></i>
                        <input type="password" name="password2-signin" id="password2-signin" autocomplete="new-password">
                    </div>

                    <div class="submitButtonsignin">
                        <input type="submit" name="submitted-reg" id="submitted-reg" value="S'inscrire">
                    </div>
                </div>
            </section>
        </form>
      <?php } ?>
    </div>
</div>
<?php
get_footer();
