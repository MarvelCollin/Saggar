<?php

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$saggar_icon = get_posts(['post_type' => 'attachment', 'name' => 'saggar-site-icon', 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'inherit']);
$saggar_icon_id = $saggar_icon ? (int) $saggar_icon[0] : 0;
if (!$saggar_icon_id) {
    $tmp = wp_tempnam('site-icon.png');
    copy(get_theme_file_path('assets/media/site-icon.png'), $tmp);
    $saggar_icon_id = (int) media_handle_sideload(['name' => 'site-icon.png', 'tmp_name' => $tmp], 0, 'Saggar site icon', ['post_name' => 'saggar-site-icon']);
}
if ($saggar_icon_id > 0) {
    update_option('site_icon', $saggar_icon_id);
}
