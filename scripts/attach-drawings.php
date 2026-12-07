<?php

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

function saggar_attachment_for(string $file, string $title, int $parent): int
{
    $existing = get_posts(['post_type' => 'attachment', 'name' => sanitize_title($title), 'posts_per_page' => 1, 'fields' => 'ids']);
    if ($existing) {
        return (int) $existing[0];
    }
    $tmp = wp_tempnam($file);
    copy($file, $tmp);
    $id = media_handle_sideload(['name' => basename($file), 'tmp_name' => $tmp], $parent, $title, ['post_name' => sanitize_title($title)]);
    if (is_wp_error($id)) {
        WP_CLI::warning($id->get_error_message());
        return 0;
    }
    return (int) $id;
}

foreach (SAGGAR_SHAPES as $shape) {
    $post = get_page_by_path($shape, OBJECT, 'product');
    if (!$post) {
        continue;
    }
    $product = wc_get_product($post->ID);
    $by_glaze = [];
    foreach (array_keys(SAGGAR_GLAZES) as $glaze) {
        $title = sprintf('%s in %s', $product->get_name(), SAGGAR_GLAZES[$glaze]['name']);
        $id = saggar_attachment_for("/scripts/out/{$shape}-{$glaze}.webp", $title, $post->ID);
        if ($id) {
            update_post_meta($id, '_wp_attachment_image_alt', 'Drawing of the ' . strtolower($title));
            $by_glaze[$glaze] = $id;
        }
    }
    $product->set_image_id($by_glaze['celadon'] ?? 0);
    $product->set_gallery_image_ids([]);
    $product->save();
    foreach ($product->get_children() as $child_id) {
        $variation = wc_get_product($child_id);
        $glaze = $variation->get_attributes()['pa_glaze'] ?? '';
        if (isset($by_glaze[$glaze])) {
            $variation->set_image_id($by_glaze[$glaze]);
            $variation->save();
        }
    }
    WP_CLI::log("{$shape}: " . count($by_glaze) . ' images');
}
