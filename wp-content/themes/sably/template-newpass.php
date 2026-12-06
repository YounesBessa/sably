<?php
/*
Template Name: newpass
*/

if (is_user_logged_in()) {
    sably_redirect(sably_user_home(wp_get_current_user()));
}

// Password reset link: /newpass/?uid=<user id>&token=<64 hex chars>, single use, 30 minutes.
$userId = isset($_GET['uid']) ? absint($_GET['uid']) : 0;
$token  = isset($_GET['token']) ? preg_replace('/[^a-f0-9]/', '', (string) $_GET['token']) : '';
$valid  = sably_check_token($userId, 'reset', $token);
$errors = array();

if ($valid && !empty($_POST['submitted'])) {
    $password  = sably_post_raw('password');
    $password1 = sably_post_raw('password1');

    $errors = validPass($errors, $password, 'password', $password1, 8, 64);
    if (empty($errors)) {
        sably_consume_token($userId, 'reset');
        wp_set_password($password, $userId); // also logs out every session of this user
        // Receiving the link proves the address, so an unvalidated account becomes valid.
        if (!sably_is_email_validated($userId)) {
            update_user_meta($userId, 'valid_mail', 'valid');
        }
        sably_redirect('login', ['id' => 'reset']);
    }
}

get_header();
?>

<section id="intro">
    <p class="welcome">Nouveau mot de passe</p>
</section>

<div class="wrap-sheet">
    <div id="sheet">
        <?php if (!$valid) { ?>
            <h2 class="titleSection">Lien invalide ou expiré</h2>
            <p class="empty-state">Ce lien n'est plus valable : il a déjà été utilisé ou il a expiré (30 minutes).</p>
            <p class="empty-state"><a class="loginbutton" href="<?php echo esc_url(home_url('forgot/')); ?>">Demander un nouveau lien</a></p>
        <?php } else { ?>
            <form id="formlogin" method="post" action="">
                <section id="login">
                    <h2 class="titleSection">Nouveau mot de passe</h2>

                    <div class="input-area-login">
                        <label for="user-password">Mot de passe</label>
                        <i class="fas fa-arrow-right"></i>
                        <input type="password" name="password" id="user-password" autocomplete="new-password" placeholder="8 caractères minimum">
                    </div>
                    <div class="input-area-login">
                        <label for="user-password1">Confirmation</label>
                        <i class="fas fa-arrow-right"></i>
                        <input type="password" name="password1" id="user-password1" autocomplete="new-password">
                    </div>
                    <span class="error-login error-username-login"><?php echo esc_html($errors['password'] ?? ''); ?></span>

                    <div class="submitButtonlogin">
                        <input class="btn-submit-userInfo loginbutton" type="submit" name="submitted" value="Envoyer">
                    </div>
                </section>
            </form>
        <?php } ?>
    </div>
</div>

<?php
get_footer();
