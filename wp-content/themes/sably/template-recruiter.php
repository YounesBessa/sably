<?php
/*
Template Name: Home recruiter
*/
$user = sably_require_role('recruiter');
$cvs  = sably_get_active_cvs();

get_header();
?>

<div id="recruiterBackground">

  <section id="intro">
    <div class="petite-boite">
      <h1 class="titleWebSite"><span class="txt-type" data-wait="3000" data-words="<?php echo sably_typewriter_words(['Bonjour ' . sably_display_first_name($user) . ' !', 'Voici la liste des CV.', 'Trouvez le bon candidat !']); ?>"></span>|</h1>
    </div>
    <p class="subTitleWebSite">Bienvenue sur l'espace recruteur</p>
  </section>

  <div class="wrap-sheet">
    <div id="sheet">
      <h2 class="titleSection">Espace recruteur</h2>
      <p class="cv-count"><?php echo esc_html(sprintf(_n('%d CV disponible', '%d CV disponibles', count($cvs), 'sably'), count($cvs))); ?></p>

      <?php if (empty($cvs)) { ?>
        <p class="empty-state">Aucun CV n'a encore été publié.</p>
      <?php } else { ?>
        <div class="table-scroll">
          <table class="table">
            <thead>
              <tr>
                <th class="cellule">Candidat</th>
                <th class="cellule">Dernier poste</th>
                <th class="cellule">Publié le</th>
                <th class="cellule"><span class="screen-reader-text">Action</span></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cvs as $cv) { ?>
                <tr>
                  <td class="cellule cellule-name"><?php echo esc_html(sably_full_name($cv->first_name, $cv->last_name, $cv->user_login)); ?></td>
                  <td class="cellule"><?php echo esc_html($cv->headline ?: '—'); ?></td>
                  <td class="cellule"><?php echo esc_html(date('d/m/Y', strtotime($cv->created_at))); ?></td>
                  <td class="cellule"><a class="table-link" href="<?php echo esc_url(add_query_arg('cvid', (int) $cv->id, home_url('recruitersingle/'))); ?>">Voir le CV <i class="fas fa-arrow-right"></i></a></td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      <?php } ?>
    </div>
  </div>
</div>

<?php
get_footer();
