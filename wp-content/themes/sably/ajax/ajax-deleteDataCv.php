<?php

// Soft-deletes (status = 0) one entry of the logged-in user's CV.
// Only registered for logged-in users (no wp_ajax_nopriv_ hook) and restricted
// to the known CV tables and to rows belonging to the current user's CV.
function mainJs_delete_data_CV() {

    global $wpdb;
    $id = cleanXSS($_POST['id']);
    $type = cleanXSS($_POST['typeData']);

    $allowedTypes = ['experience', 'formation', 'skill', 'loisir', 'reward'];

    if (is_numeric($id) && in_array($type, $allowedTypes, true)) {
        $idCv = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM sbl_cv WHERE id_user = %d AND status = 1",
            get_current_user_id()
        ));
        if (!empty($idCv)) {
            $data = ['status' => '0'];
            $where = ['id' => (int) $id, 'id_cv' => (int) $idCv];
            $wpdb->update('sbl_' . $type, $data, $where);
        }
    }

    wp_redirect(site_url() . "/profile");
    wp_die();
}

add_action( 'wp_ajax_delete_data_CV', 'mainJs_delete_data_CV' );
