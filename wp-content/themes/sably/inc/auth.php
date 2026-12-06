<?php
/**
 * Account e-mail validation and password reset tokens.
 *
 * Tokens are 64 hex characters from random_bytes(32). Only their SHA-256 hash and an
 * expiry timestamp are stored in user meta; a token is deleted as soon as it is used.
 * Lifetimes: the original 3 minutes was shorter than common e-mail delivery delays, so
 * the validation link lasts 24 hours (a new one can be requested from the login page)
 * and the password reset link 30 minutes.
 *
 * @package sably
 */

const SABLY_TOKEN_TTL = [
    'validation' => DAY_IN_SECONDS,
    'reset'      => 30 * MINUTE_IN_SECONDS,
    'email'      => DAY_IN_SECONDS,
];
const SABLY_RESEND_DELAY = MINUTE_IN_SECONDS;

function sably_issue_token(int $userId, string $purpose): string
{
    $token = bin2hex(random_bytes(32));
    update_user_meta($userId, "sably_{$purpose}_hash", hash('sha256', $token));
    update_user_meta($userId, "sably_{$purpose}_expires", time() + SABLY_TOKEN_TTL[$purpose]);
    return $token;
}

function sably_check_token(int $userId, string $purpose, string $token): bool
{
    if ($userId <= 0 || $token === '') {
        return false;
    }
    $hash    = (string) get_user_meta($userId, "sably_{$purpose}_hash", true);
    $expires = (int) get_user_meta($userId, "sably_{$purpose}_expires", true);
    if ($hash === '' || $expires < time()) {
        return false;
    }
    return hash_equals($hash, hash('sha256', $token));
}

function sably_consume_token(int $userId, string $purpose): void
{
    delete_user_meta($userId, "sably_{$purpose}_hash");
    delete_user_meta($userId, "sably_{$purpose}_expires");
}

/** True if a token for this purpose was issued less than SABLY_RESEND_DELAY seconds ago. */
function sably_token_recently_issued(int $userId, string $purpose): bool
{
    $expires = (int) get_user_meta($userId, "sably_{$purpose}_expires", true);
    return $expires > 0 && time() - ($expires - SABLY_TOKEN_TTL[$purpose]) < SABLY_RESEND_DELAY;
}

function sably_token_link(string $page, int $userId, string $token): string
{
    return add_query_arg(['uid' => $userId, 'token' => $token], home_url($page . '/'));
}

function sably_is_email_validated(int $userId): bool
{
    return get_user_meta($userId, 'valid_mail', true) !== 'no_valid';
}

function sably_send_validation_email(WP_User $user): bool
{
    $token   = sably_issue_token($user->ID, 'validation');
    $link    = sably_token_link('validmail', $user->ID, $token);
    $expires = wp_date('d/m/Y à H:i', time() + SABLY_TOKEN_TTL['validation']);
    $message = '<p>Bienvenue sur Sably !</p>'
        . '<p>Cliquez sur ce lien pour valider votre compte : <a href="' . esc_url($link) . '">valider mon adresse e-mail</a>.</p>'
        . '<p>Le lien est valable jusqu\'au ' . esc_html($expires) . ' et ne peut être utilisé qu\'une fois.</p>';
    return sably_mail($user->user_email, 'Validez votre compte Sably', $message);
}

function sably_send_reset_email(WP_User $user): bool
{
    $token   = sably_issue_token($user->ID, 'reset');
    $link    = sably_token_link('newpass', $user->ID, $token);
    $expires = wp_date('d/m/Y à H:i', time() + SABLY_TOKEN_TTL['reset']);
    $message = '<p>Vous avez demandé un nouveau mot de passe.</p>'
        . '<p><a href="' . esc_url($link) . '">Choisir un nouveau mot de passe</a></p>'
        . '<p>Le lien est valable jusqu\'au ' . esc_html($expires) . ' et ne peut être utilisé qu\'une fois. '
        . 'Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet e-mail.</p>';
    return sably_mail($user->user_email, 'Sably : mot de passe oublié', $message);
}

/**
 * E-mail change: the new address is kept in user meta and only replaces the current one
 * when the link sent to it is opened (same token rules as the account validation).
 */
function sably_send_email_change_email(WP_User $user, string $newEmail): bool
{
    update_user_meta($user->ID, 'sably_pending_email', $newEmail);
    $token   = sably_issue_token($user->ID, 'email');
    $link    = add_query_arg('change', 'email', sably_token_link('validmail', $user->ID, $token));
    $expires = wp_date('d/m/Y à H:i', time() + SABLY_TOKEN_TTL['email']);
    $message = '<p>Vous avez demandé à utiliser cette adresse pour votre compte Sably.</p>'
        . '<p><a href="' . esc_url($link) . '">Confirmer ma nouvelle adresse e-mail</a></p>'
        . '<p>Le lien est valable jusqu\'au ' . esc_html($expires) . ' et ne peut être utilisé qu\'une fois. '
        . 'Votre ancienne adresse reste active tant que la nouvelle n\'est pas confirmée.</p>';
    return sably_mail($newEmail, 'Sably : confirmez votre nouvelle adresse e-mail', $message);
}

/** Address waiting for confirmation, '' if none or if its link has expired. */
function sably_pending_email(int $userId): string
{
    $expires = (int) get_user_meta($userId, 'sably_email_expires', true);
    return $expires >= time() ? (string) get_user_meta($userId, 'sably_pending_email', true) : '';
}

/**
 * Applies a confirmed e-mail change. Returns false if the link is invalid, expired, used,
 * or if the address was taken by another account in the meantime.
 */
function sably_confirm_email_change(int $userId, string $token): bool
{
    if (!sably_check_token($userId, 'email', $token)) {
        return false;
    }
    $newEmail = (string) get_user_meta($userId, 'sably_pending_email', true);
    sably_consume_token($userId, 'email');
    delete_user_meta($userId, 'sably_pending_email');
    $owner = email_exists($newEmail);
    if (!is_email($newEmail) || ($owner && (int) $owner !== $userId)) {
        return false;
    }
    $result = wp_update_user(['ID' => $userId, 'user_email' => $newEmail]);
    return !is_wp_error($result);
}

/**
 * Refuses to log in accounts whose e-mail address has not been validated yet
 * (theme login page and wp-login.php alike). Accounts created in the admin have no
 * "valid_mail" meta and are not affected.
 */
function sably_block_unvalidated_login($user)
{
    if ($user instanceof WP_User && !sably_is_email_validated($user->ID)) {
        return new WP_Error(
            'sably_email_not_validated',
            'Votre adresse e-mail n\'est pas encore validée. Cliquez sur le lien reçu par e-mail, ou '
            . '<a href="' . esc_url(add_query_arg('resend', '1', home_url('login/'))) . '">recevez un nouveau lien</a>.'
        );
    }
    return $user;
}
add_filter('authenticate', 'sably_block_unvalidated_login', 30);
