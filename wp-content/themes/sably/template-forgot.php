<?php
/*
Template Name: forgot
*/

if (is_user_logged_in()) {
    sably_redirect(sably_user_home(wp_get_current_user()));
}

$errors  = array();
$success = false;

if (!empty($_POST['submitted'])) {
    $useremail = sably_post('user-email');

    if (!wp_verify_nonce($_POST['_sably_nonce'] ?? '', 'sably_forgot')) {
        $errors['user-email'] = 'La page a expiré, veuillez réessayer.';
    }
    $errors = validMail($errors, $useremail, 'user-email');
    if (empty($errors)) {
        $user = get_user_by('email', $useremail);
        if ($user && !sably_token_recently_issued($user->ID, 'reset')) {
            sably_send_reset_email($user);
        }
        // Same answer whether the address is known or not (no account enumeration).
        $success = true;
    }
}

get_header();
?>

<section id="intro">
    <p class="welcome">Mot de passe oublié</p>
</section>

<div class="wrap-sheet">
    <div id="sheet">
        <form id="formlogin" method="post" action="">
            <section id="login">
                <h2 class="titleSection">Mot de passe oublié</h2>
                <?php wp_nonce_field('sably_forgot', '_sably_nonce'); ?>

                <?php if ($success) { ?>
                    <p class="form-message form-message--success">Si un compte correspond à cette adresse, un e-mail contenant un lien (valable 30 minutes) vient de lui être envoyé.</p>
                <?php } ?>

                <div class="input-area-login">
                    <label for="user-email">E-mail</label>
                    <i class="fas fa-arrow-right"></i>
                    <input type="email" name="user-email" id="user-email" autocomplete="email" value="<?php echo esc_attr(sably_post('user-email')); ?>">
                </div>
                <span class="error-login error-username-login"><?php echo esc_html($errors['user-email'] ?? ''); ?></span>

                <div class="submitButtonlogin">
                    <input class="btn-submit-userInfo loginbutton" type="submit" name="submitted" value="Envoyer">
                </div>
            </section>
        </form>
    </div>
</div>

<?php
get_footer();
