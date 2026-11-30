<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// PHPMailer ships with WordPress (5.5+) in wp-includes/PHPMailer, no Composer vendor/ folder needed.
require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';

/*
 * SMTP settings are read from constants defined in wp-config.php, e.g.:
 *
 *   define('SABLY_SMTP_HOST', 'smtp.example.com');
 *   define('SABLY_SMTP_PORT', 465);
 *   define('SABLY_SMTP_SECURE', 'ssl');
 *   define('SABLY_SMTP_USER', 'no-reply@example.com');
 *   define('SABLY_SMTP_PASS', 'change-me');
 *
 * Never commit real credentials (wp-config.php is not part of this repository).
 */

function sendMailer($mailexpediteur,$passwordmail,$mailrecepteur,$object,$message)
{
  // Fallback to the SMTP account configured in wp-config.php
  if (empty($mailexpediteur) && defined('SABLY_SMTP_USER')) {
    $mailexpediteur = SABLY_SMTP_USER;
  }
  if (empty($passwordmail) && defined('SABLY_SMTP_PASS')) {
    $passwordmail = SABLY_SMTP_PASS;
  }

  $mail = new PHPMailer(true);

  try {

      $mail->SMTPDebug = 0;
      // Mettre 4 pour faire des test

      $mail->isSMTP();

      $mail->Host = defined('SABLY_SMTP_HOST') ? SABLY_SMTP_HOST : 'smtp.gmail.com';
      $mail->SMTPAuth = true;
      $mail->Username = $mailexpediteur;
      $mail->Password = $passwordmail;
      $mail->SMTPSecure = defined('SABLY_SMTP_SECURE') ? SABLY_SMTP_SECURE : 'ssl';

      $mail->Port = defined('SABLY_SMTP_PORT') ? SABLY_SMTP_PORT : 465;

      $mail->CharSet = 'UTF-8';
      $mail->setFrom($mailexpediteur);
      $mail->addAddress($mailrecepteur);

      // Content
      $mail->isHTML(true);
      $mail->Subject = $object;
      $mail->Body = $message;


      $mail->send();
  } catch (Exception $e) {
      echo "Mail ne peut être envoyé, erreur : {$mail->ErrorInfo}";
  }
}
