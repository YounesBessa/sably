<?php
/*
Template Name: login
*/

if (is_user_logged_in()) {
    sably_redirect(sably_user_home(wp_get_current_user()));
}

$errors       = array();
$notice       = '';
$showResend   = !empty($_GET['resend']);
$resendEmail  = '';

// LOGIN
if (!empty($_POST['submittedlogin'])) {
    $verify_user = wp_signon(array(
        'user_login'    => sably_post('username-login'),
        'user_password' => sably_post_raw('password-login'),
        'remember'      => true,
    ), is_ssl());

    if (!is_wp_error($verify_user)) {
        sably_redirect(sably_user_home($verify_user));
    } elseif ($verify_user->get_error_code() === 'sably_email_not_validated') {
        $errors['error-login'] = 'Votre adresse e-mail n\'est pas encore validée. Cliquez sur le lien reçu par e-mail ou demandez-en un nouveau ci-dessous.';
        $showResend = true;
        $login = sably_post('username-login');
        $user  = is_email($login) ? get_user_by('email', $login) : get_user_by('login', $login);
        $resendEmail = $user ? $user->user_email : '';
    } else {
        $errors['error-login'] = 'Identifiant ou mot de passe invalide';
    }
}

// RESEND THE VALIDATION E-MAIL
if (!empty($_POST['resend-validation'])) {
    $showResend = true;
    if (!wp_verify_nonce($_POST['_sably_nonce'] ?? '', 'sably_resend')) {
        $errors['resend'] = 'La page a expiré, veuillez réessayer.';
    } else {
        $email = sably_post('resend-email');
        $user  = is_email($email) ? get_user_by('email', $email) : false;
        if ($user && !sably_is_email_validated($user->ID) && !sably_token_recently_issued($user->ID, 'validation')) {
            sably_send_validation_email($user);
        }
        // Same answer whether the account exists or not (no account enumeration).
        $notice = 'Si un compte non validé correspond à cette adresse, un nouveau lien de validation vient d\'être envoyé.';
    }
}

get_header();
?>

<section id="intro">
    <div class="petite-boite">
        <h1 class="titleWebSite"><span class="txt-type" data-wait="3000" data-words="<?php echo sably_typewriter_words(['Connectez-vous dès maintenant !', 'SABLY, la CVthèque numéro un !', 'Simple et rapide !']); ?>"></span>|</h1>
    </div>

    <?php $status = $_GET['id'] ?? ''; ?>
    <?php if ($status === 'new') { ?>
        <p class="welcome">Votre adresse e-mail est validée, vous pouvez vous connecter.</p>
    <?php } elseif ($status === 'email') { ?>
        <p class="welcome">Votre nouvelle adresse e-mail est confirmée.</p>
    <?php } elseif ($status === 'reset') { ?>
        <p class="welcome">Mot de passe modifié avec succès.</p>
    <?php } ?>
</section>

<div class="wrap-sheet">
    <div id="sheet">
        <form id="formlogin" method="post" action="">
            <section id="login">
                <h2 class="titleSection">Connexion</h2>

                <div class="input-area-login">
                    <label for="username-login">Pseudo ou e-mail</label>
                    <i class="fas fa-arrow-right"></i>
                    <input type="text" name="username-login" id="username-login" autocomplete="username" value="<?php echo esc_attr(sably_post('username-login')); ?>">
                </div>

                <div class="input-area-login">
                    <label for="password-login">Mot de passe</label>
                    <i class="fas fa-arrow-right"></i>
                    <input type="password" name="password-login" id="password-login" autocomplete="current-password">
                </div>

                <?php if (!empty($errors['error-login'])) { ?>
                    <p class="form-message form-message--error"><?php echo esc_html($errors['error-login']); ?></p>
                <?php } ?>

                <div class="submitButtonlogin">
                    <input class="btn-submit-userInfo loginbutton" type="submit" name="submittedlogin" value="Se connecter">
                </div>

                <div class="buttonForSignin">
                    <a href="<?php echo esc_url(home_url('forgot/')); ?>" class="button-forgot">Mot de passe oublié ?</a>
                    <p>Vous n'avez pas encore de compte ? <a href="<?php echo esc_url(home_url('signin/')); ?>" class="button-signin">Inscrivez-vous dès maintenant !</a></p>
                </div>
            </section>
        </form>

        <?php if ($showResend) { ?>
            <form id="formresend" method="post" action="<?php echo esc_url(add_query_arg('resend', '1', home_url('login/'))); ?>">
                <section class="resend-box">
                    <h3>Recevoir un nouveau lien de validation</h3>
                    <?php wp_nonce_field('sably_resend', '_sably_nonce'); ?>
                    <div class="input-area-login">
                        <label for="resend-email">E-mail</label>
                        <i class="fas fa-arrow-right"></i>
                        <input type="email" name="resend-email" id="resend-email" value="<?php echo esc_attr($resendEmail ?: sably_post('resend-email')); ?>">
                    </div>
                    <?php if ($notice) { ?>
                        <p class="form-message form-message--success"><?php echo esc_html($notice); ?></p>
                    <?php } elseif (!empty($errors['resend'])) { ?>
                        <p class="form-message form-message--error"><?php echo esc_html($errors['resend']); ?></p>
                    <?php } ?>
                    <div class="submitButtonlogin">
                        <input class="loginbutton" type="submit" name="resend-validation" value="Renvoyer le lien">
                    </div>
                </section>
            </form>
        <?php } ?>
    </div>
</div>

<?php
get_footer();
