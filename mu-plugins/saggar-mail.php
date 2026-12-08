<?php

add_action('phpmailer_init', function ($mailer) {
    $mailer->isSMTP();
    $mailer->Host = getenv('SAGGAR_SMTP_HOST') ?: 'mailpit';
    $mailer->Port = (int) (getenv('SAGGAR_SMTP_PORT') ?: 1025);
    $mailer->SMTPAuth = false;
    $mailer->SMTPAutoTLS = false;
});

add_filter('wp_mail_from', fn() => 'studio@saggar-longton.co.uk');
add_filter('wp_mail_from_name', fn() => 'Saggar');
