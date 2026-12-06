<?php
/**
 * Demo data: one recruiter and eight candidates with complete CVs.
 * Run with WP-CLI: wp eval-file tools/seed.php (tools/setup.sh does it for you).
 * Re-running it deletes the previous demo accounts (e-mails @example.com, except the
 * admin) and their CVs, then recreates them.
 */

if (!function_exists('sably_table')) {
    WP_CLI::error('Activate the sably theme first.');
}

global $wpdb;
require_once ABSPATH . 'wp-admin/includes/user.php';

// ---- reset ---------------------------------------------------------------
$old = get_users(['search' => '*@example.com', 'search_columns' => ['user_email'], 'fields' => 'ID']);
foreach ($old as $id) {
    if ((int) $id === 1) {
        continue;
    }
    $cvIds = $wpdb->get_col($wpdb->prepare('SELECT id FROM ' . sably_table('cv') . ' WHERE id_user = %d', $id));
    foreach ($cvIds as $cvId) {
        foreach (sably_cv_sections() as $section) {
            $wpdb->delete(sably_table($section), ['id_cv' => $cvId], ['%d']);
        }
    }
    $wpdb->delete(sably_table('cv'), ['id_user' => $id], ['%d']);
    wp_delete_user($id);
}
$wpdb->query('DELETE FROM ' . sably_table('contact') . " WHERE email LIKE '%@example.com'");

// ---- accounts ------------------------------------------------------------
$password = 'demo-password';

$recruiterId = wp_insert_user([
    'user_login' => 'recruteur',
    'user_email' => 'recruteur@example.com',
    'user_pass'  => $password,
    'first_name' => 'Nadia',
    'last_name'  => 'Morel',
    'role'       => 'recruiter',
]);

$candidates = [
    [
        'login' => 'camille', 'first' => 'Camille', 'last' => 'Laurent', 'age' => 27,
        'adresse' => 'Rouen (76)', 'tel' => '06 12 48 73 90', 'days' => 2,
        'experience' => [
            ['Développeuse web full-stack', 'Agence Pixel Normand, Rouen · 2023 – aujourd\'hui', "Développement de sites WordPress et d'applications Symfony pour des PME.\nMise en place de l'intégration continue et des tests automatisés."],
            ['Développeuse front-end (alternance)', 'Groupe Matmut, Rouen · 2021 – 2023', 'Refonte de l\'espace client en React, accessibilité RGAA, collaboration avec l\'équipe UX.'],
        ],
        'formation' => [
            ['Concepteur développeur d\'applications (Bac +3)', 'NFactory, Rouen · 2021 – 2023', 'Titre RNCP niveau 6 en alternance : PHP, Symfony, React, bases de données.'],
            ['DUT Métiers du multimédia et de l\'internet', 'IUT d\'Elbeuf · 2019 – 2021', 'Intégration web, design graphique, gestion de projet.'],
        ],
        'skill' => [['PHP / Symfony', 'Avancé'], ['JavaScript / React', 'Avancé'], ['WordPress', 'Avancé'], ['MySQL / MariaDB', 'Intermédiaire'], ['Docker', 'Intermédiaire'], ['Anglais', 'B2']],
        'loisir' => [['Escalade', 'En salle, deux fois par semaine'], ['Photographie', null], ['Jeux de société', null]],
        'reward' => [['Lauréate du hackathon Normandie Web', '2022', 'Application de covoiturage pour les étudiants, développée en 48 h en équipe de quatre.']],
    ],
    [
        'login' => 'thomas.bernard', 'first' => 'Thomas', 'last' => 'Bernard', 'age' => 34,
        'adresse' => 'Paris (75)', 'tel' => '06 45 21 87 32', 'days' => 4,
        'experience' => [
            ['Chef de projet digital', 'Fnac Darty, Ivry-sur-Seine · 2020 – aujourd\'hui', 'Pilotage des évolutions du site e-commerce, équipe de huit personnes, méthode Scrum.'],
            ['Product owner', 'Leboncoin, Paris · 2016 – 2020', 'Gestion du backlog de la messagerie, suivi des indicateurs et tests A/B.'],
        ],
        'formation' => [['Master Management des systèmes d\'information', 'IAE Paris-Sorbonne · 2014 – 2016', 'Gestion de projet, stratégie numérique, conduite du changement.']],
        'skill' => [['Gestion de projet agile', 'Certifié PSM I'], ['Jira / Confluence', null], ['Analyse de données', 'SQL, Looker'], ['Anglais', 'C1']],
        'loisir' => [['Course à pied', 'Semi-marathons'], ['Cuisine', null]],
        'reward' => [],
    ],
    [
        'login' => 'ines.haddad', 'first' => 'Inès', 'last' => 'Haddad', 'age' => 24,
        'adresse' => 'Lyon (69)', 'tel' => '07 81 36 54 20', 'days' => 6,
        'experience' => [['Graphiste UI/UX (stage)', 'Studio Kiosk, Lyon · 2024', 'Maquettes Figma pour une application mobile de réservation, tests utilisateurs.']],
        'formation' => [['Bachelor Design graphique', 'ECV Lyon · 2021 – 2024', 'Identité visuelle, design d\'interface, motion design.']],
        'skill' => [['Figma', 'Avancé'], ['Adobe Illustrator', 'Avancé'], ['HTML / CSS', 'Intermédiaire'], ['Arabe', 'Langue maternelle']],
        'loisir' => [['Illustration', 'Carnets de voyage'], ['Danse contemporaine', null]],
        'reward' => [['Prix du jury, concours d\'affiches de la Fête des Lumières', '2023', null]],
    ],
    [
        'login' => 'julien.petit', 'first' => 'Julien', 'last' => 'Petit', 'age' => 41,
        'adresse' => 'Nantes (44)', 'tel' => '06 98 12 45 67', 'days' => 9,
        'experience' => [
            ['Administrateur systèmes et réseaux', 'CHU de Nantes · 2015 – aujourd\'hui', 'Maintien en condition opérationnelle de 300 serveurs Linux et Windows, sauvegardes, supervision.'],
            ['Technicien support', 'Orange Business, Nantes · 2008 – 2015', 'Support niveau 2 des clients entreprises.'],
        ],
        'formation' => [['BTS Services informatiques aux organisations', 'Lycée Livet, Nantes · 2006 – 2008', 'Option solutions d\'infrastructure, systèmes et réseaux.']],
        'skill' => [['Linux (Debian, RHEL)', 'Expert'], ['VMware / Proxmox', 'Avancé'], ['Ansible', 'Intermédiaire'], ['Cybersécurité', 'ANSSI SecNumacadémie']],
        'loisir' => [['Voile', 'Skipper amateur'], ['Bénévolat', 'Repair café du quartier']],
        'reward' => [],
    ],
    [
        'login' => 'sarah.nguyen', 'first' => 'Sarah', 'last' => 'Nguyen', 'age' => 29,
        'adresse' => 'Lille (59)', 'tel' => '06 33 74 18 52', 'days' => 12,
        'experience' => [['Data analyst', 'Decathlon, Villeneuve-d\'Ascq · 2021 – aujourd\'hui', 'Tableaux de bord des ventes en ligne, prévisions de stock avec Python.']],
        'formation' => [['Master Statistique et science des données', 'Université de Lille · 2019 – 2021', 'Apprentissage automatique, statistique bayésienne, visualisation.']],
        'skill' => [['Python (pandas, scikit-learn)', 'Avancé'], ['SQL', 'Avancé'], ['Power BI', 'Intermédiaire'], ['Vietnamien', 'Courant']],
        'loisir' => [['Badminton', 'En club'], ['Lecture', 'Romans policiers']],
        'reward' => [['Top 10 % Kaggle, compétition prévision de ventes', '2022', null]],
    ],
    [
        'login' => 'mehdi.benali', 'first' => 'Mehdi', 'last' => 'Benali', 'age' => 31,
        'adresse' => 'Marseille (13)', 'tel' => '06 27 59 83 41', 'days' => 15,
        'experience' => [['Commercial B2B', 'Bureau Vallée, Marseille · 2018 – aujourd\'hui', 'Portefeuille de 120 entreprises clientes, + 18 % de chiffre d\'affaires en 2023.']],
        'formation' => [['BTS Négociation et digitalisation de la relation client', 'Lycée Marseilleveyre · 2014 – 2016', 'Prospection, négociation, e-commerce.']],
        'skill' => [['Négociation commerciale', null], ['Salesforce', 'Intermédiaire'], ['Anglais', 'B2'], ['Arabe', 'Courant']],
        'loisir' => [['Football', 'Entraîneur des moins de 13 ans'], ['Randonnée', 'Calanques']],
        'reward' => [['Meilleur vendeur de la région Sud', '2023', null]],
    ],
    [
        'login' => 'lea.fontaine', 'first' => 'Léa', 'last' => 'Fontaine', 'age' => 26,
        'adresse' => 'Bordeaux (33)', 'tel' => '07 52 64 19 08', 'days' => 18,
        'experience' => [['Chargée de communication', 'Région Nouvelle-Aquitaine, Bordeaux · 2022 – aujourd\'hui', 'Réseaux sociaux, communiqués de presse, organisation d\'événements.']],
        'formation' => [['Master Communication des organisations', 'Université Bordeaux Montaigne · 2020 – 2022', 'Stratégie de communication, relations presse, communication publique.']],
        'skill' => [['Rédaction', 'Avancé'], ['Canva / Photoshop', 'Intermédiaire'], ['Espagnol', 'C1']],
        'loisir' => [['Théâtre', 'Troupe amateur'], ['Podcasts', null]],
        'reward' => [],
    ],
    [
        'login' => 'antoine.girard', 'first' => 'Antoine', 'last' => 'Girard', 'age' => 22,
        'adresse' => 'Caen (14)', 'tel' => '06 71 30 92 64', 'days' => 21,
        'experience' => [['Développeur mobile (stage)', 'Ouest-France, Rennes · 2024', 'Ajout du mode hors ligne dans l\'application Flutter du journal.']],
        'formation' => [['BUT Informatique', 'IUT Grand Ouest Normandie, Caen · 2021 – 2024', 'Développement d\'applications, bases de données, réseaux.']],
        'skill' => [['Flutter / Dart', 'Intermédiaire'], ['Java', 'Intermédiaire'], ['Git', 'Avancé']],
        'loisir' => [['Jeux vidéo', 'Speedrun'], ['Vélo', null]],
        'reward' => [],
    ],
];

foreach ($candidates as $c) {
    $email = ($c['login'] === 'camille') ? 'candidat@example.com' : $c['login'] . '@example.com';
    $id = wp_insert_user([
        'user_login'   => $c['login'],
        'user_email'   => $email,
        'user_pass'    => $password,
        'first_name'   => $c['first'],
        'last_name'    => $c['last'],
        'display_name' => $c['first'] . ' ' . $c['last'],
        'role'         => 'client',
    ]);
    if (is_wp_error($id)) {
        WP_CLI::warning($c['login'] . ': ' . $id->get_error_message());
        continue;
    }
    update_user_meta($id, 'valid_mail', 'valid');
    update_user_meta($id, 'age', (string) $c['age']);
    update_user_meta($id, 'adresse', $c['adresse']);
    update_user_meta($id, 'telephone', $c['tel']);

    $created = gmdate('Y-m-d H:i:s', strtotime('-' . $c['days'] . ' days 10:00') + $c['age'] * 600);
    $wpdb->insert(sably_table('cv'), ['id_user' => $id, 'status' => 1, 'created_at' => $created], ['%d', '%d', '%s']);
    $cvId = (int) $wpdb->insert_id;

    foreach (['experience', 'formation'] as $section) {
        foreach ($c[$section] as [$title, $subtitle, $description]) {
            $wpdb->insert(sably_table($section), ['id_cv' => $cvId, 'title' => $title, 'subtitle' => $subtitle, 'description' => $description]);
        }
    }
    foreach (['skill', 'loisir'] as $section) {
        foreach ($c[$section] as [$title, $subtitle]) {
            $wpdb->insert(sably_table($section), array_filter(['id_cv' => $cvId, 'title' => $title, 'subtitle' => $subtitle], fn($v) => $v !== null));
        }
    }
    foreach ($c['reward'] as [$title, $date, $description]) {
        $wpdb->insert(sably_table('reward'), array_filter(['id_cv' => $cvId, 'title' => $title, 'date' => $date, 'description' => $description], fn($v) => $v !== null));
    }
}

$wpdb->insert(sably_table('contact'), [
    'lastname'  => 'Durand',
    'firstname' => 'Paul',
    'email'     => 'paul.durand@example.com',
    'subject'   => 'Compte recruteur',
    'message'   => "Bonjour,\nje suis responsable RH et je souhaiterais un accès recruteur pour mon entreprise.\nMerci !",
]);

WP_CLI::success(sprintf('Demo data loaded: 1 recruiter, %d candidates. Password for every demo account: %s', count($candidates), $password));
