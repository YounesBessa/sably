<?php
/**
 * Sably theme bootstrap: loads the theme code from inc/.
 *
 * @package sably
 */

$sably_inc = get_template_directory() . '/inc/';

require $sably_inc . 'setup.php';
require $sably_inc . 'main.php';
require $sably_inc . 'fpdf.php';
require $sably_inc . 'class-sably-cv-pdf.php';
require $sably_inc . 'func.php';
require $sably_inc . 'function-mail.php';
require $sably_inc . 'auth.php';

require $sably_inc . 'extra/template-tags.php';
require $sably_inc . 'extra/template-functions.php';
