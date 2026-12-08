<?php

defined('ABSPATH') || exit;

$reset_url = add_query_arg(['key' => $reset_key, 'id' => $user_id, 'login' => rawurlencode($user_login)], wc_get_endpoint_url('lost-password', '', wc_get_page_permalink('myaccount')));
$colours = saggar_email_colours();

do_action('woocommerce_email_header', $email_heading, $email);
?>
<div class="email-introduction">
    <p><?php echo esc_html(sprintf(__('Hi %s,', 'saggar'), $user_display_name)); ?></p>
    <p><?php echo wp_kses(sprintf(__('Someone asked for a new password for the Saggar account <b>%s</b>. If that was you, choose one with the button below.', 'saggar'), esc_html($user_login)), ['b' => []]); ?></p>
    <?php echo saggar_email_button($reset_url, __('Choose a new password', 'saggar')); ?>
    <p><?php esc_html_e('The link works once and runs out after 24 hours. If you did not ask for it, ignore this email and your password stays as it is.', 'saggar'); ?></p>
    <p style="font-size:13px;color:<?php echo esc_attr($colours['muted']); ?>;word-break:break-all"><?php esc_html_e('If the button does not open, paste this address into your browser:', 'saggar'); ?><br><?php echo esc_html($reset_url); ?></p>
</div>
<?php
if ($additional_content) {
    echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content email-additional-content-aligned">' . wp_kses_post(wpautop(wptexturize($additional_content))) . '</td></tr></table>';
}

do_action('woocommerce_email_footer', $email);
