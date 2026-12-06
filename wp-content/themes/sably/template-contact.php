<?php
/*
Template Name: Contact
*/
$errors  = array();
$success = false;
$fields  = ['lastname' => '', 'firstname' => '', 'mail' => '', 'subject' => '', 'message' => ''];

if (!empty($_POST['submitted'])) {
  foreach ($fields as $key => $unused) {
    $fields[$key] = sably_post($key);
  }
  if (!wp_verify_nonce($_POST['_sably_nonce'] ?? '', 'sably_contact')) {
    $errors['message'] = 'La page a expiré, veuillez réessayer.';
  }
  $errors = validText($errors, $fields['lastname'], 'lastname', 2, 50);
  $errors = validText($errors, $fields['firstname'], 'firstname', 2, 50);
  $errors = validText($errors, $fields['subject'], 'subject', 3, 100);
  $errors = validText($errors, $fields['message'], 'message', 3, 2000);
  $errors = validMail($errors, $fields['mail'], 'mail');

  if (empty($errors)) {
    global $wpdb;
    $wpdb->insert(
      sably_table('contact'),
      ['lastname' => $fields['lastname'], 'firstname' => $fields['firstname'], 'email' => $fields['mail'], 'subject' => $fields['subject'], 'message' => $fields['message']],
      ['%s', '%s', '%s', '%s', '%s']
    );
    $success = true;
  }
}

$visitor = wp_get_current_user();
$hello   = $visitor->exists() ? 'Bonjour ' . sably_display_first_name($visitor) . ' !' : 'Bonjour !';
get_header();
?>

  <section id="intro">
      <div class="petite-boite-contact">
          <h1 class="titleWebSite"><span class="txt-type" data-wait="3000" data-words="<?php echo sably_typewriter_words([$hello, 'Comment pouvons-nous vous aider ?', 'Contactez-nous !']); ?>"></span>|</h1>
      </div>
  </section>

  <div class="wrap-sheet">
      <div id="sheet" class="sheet">
          <section id="contact" class="tab tab-3">
              <h2 class="titleSection">Contact</h2>
              <?php if ($success) { ?>
                <p class="form-message form-message--success">Merci, votre message a bien été envoyé. Nous vous répondrons rapidement.</p>
                <p class="empty-state"><a class="loginbutton" href="<?php echo esc_url(home_url('contact/')); ?>">Envoyer un nouveau message</a></p>
              <?php } else { ?>
                <div class="formContainer">
                  <form id="formContact" action="" method="POST" class="formSlideEffect">
                        <?php wp_nonce_field('sably_contact', '_sably_nonce'); ?>
                        <div class="row-contact">
                            <?php foreach (['lastname' => ['nom', 'text'], 'firstname' => ['prénom', 'text'], 'mail' => ['e-mail', 'email'], 'subject' => ['objet', 'text']] as $key => [$label, $type]) { ?>
                                <div class="input-area input-area-contact">
                                    <label for="contact-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                                    <i class="fas fa-arrow-right"></i>
                                    <input class="input" type="<?php echo esc_attr($type); ?>" id="contact-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" placeholder="<?php echo esc_attr(ucfirst($label)); ?>" value="<?php echo esc_attr($fields[$key]); ?>">
                                    <span class="error"><?php echo esc_html($errors[$key] ?? ''); ?></span>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="textArea">
                            <div class="titleTextArea">Message</div>
                            <div class="textContent">
                                <textarea id="message" class="text" name="message"><?php echo esc_textarea($fields['message']); ?></textarea>
                                <span class="error"><?php echo esc_html($errors['message'] ?? ''); ?></span>
                            </div>
                        </div>
                        <div class="submitButtonContact">
                            <input type="submit" name="submitted" class="btn-submit-Contact" value="Envoyer">
                        </div>
                  </form>
              </div>
              <?php } ?>
          </section>
      </div>
  </div>

<?php
get_footer();
