<?php
/*
Template Name: validmail
*/

// Account validation link: /validmail/?uid=<user id>&token=<64 hex chars>, single use, 24 h.
$userId = isset($_GET['uid']) ? absint($_GET['uid']) : 0;
$token  = isset($_GET['token']) ? preg_replace('/[^a-f0-9]/', '', (string) $_GET['token']) : '';

if (sably_check_token($userId, 'validation', $token)) {
    sably_consume_token($userId, 'validation');
    update_user_meta($userId, 'valid_mail', 'valid');
    sably_redirect('login', ['id' => 'new']);
}

get_header();
?>

<section id="intro">
    <p class="welcome">Validation du compte</p>
</section>

<div class="wrap-sheet">
    <div id="sheet">
        <h2 class="titleSection">Lien invalide ou expiré</h2>
        <p class="empty-state">Ce lien de validation n'est plus valable : il a déjà été utilisé ou il a expiré (24 h).</p>
        <p class="empty-state"><a class="loginbutton" href="<?php echo esc_url(add_query_arg('resend', '1', home_url('login/'))); ?>">Recevoir un nouveau lien</a></p>
    </div>
</div>

<?php
get_footer();
