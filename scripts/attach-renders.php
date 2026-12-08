<?php

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

const SAGGAR_RENDER_VIEWS = [
    'hero'   => '%s in %s',
    'top'    => '%s in %s, from above',
    'detail' => '%s in %s, glaze close up',
];

function saggar_render_attachment(string $file, string $title, string $alt, int $parent): int
{
    $slug = sanitize_title($title . ' photo');
    $existing = get_posts(['post_type' => 'attachment', 'name' => $slug, 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'inherit']);
    if ($existing) {
        update_post_meta((int) $existing[0], '_wp_attachment_image_alt', $alt);
        return (int) $existing[0];
    }
    $tmp = wp_tempnam($file);
    copy($file, $tmp);
    $id = media_handle_sideload(['name' => basename($file), 'tmp_name' => $tmp], $parent, $title, ['post_name' => $slug]);
    if (is_wp_error($id)) {
        WP_CLI::warning($id->get_error_message());
        return 0;
    }
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    return (int) $id;
}

foreach (SAGGAR_SHAPES as $shape) {
    $post = get_page_by_path($shape, OBJECT, 'product');
    if (!$post) {
        continue;
    }
    $product = wc_get_product($post->ID);
    $views = [];
    foreach (array_keys(SAGGAR_GLAZES) as $glaze) {
        foreach (SAGGAR_RENDER_VIEWS as $view => $pattern) {
            $file = "/scripts/out/render/{$shape}-{$glaze}-{$view}.webp";
            if (!file_exists($file)) {
                continue;
            }
            $title = sprintf($pattern, $product->get_name(), SAGGAR_GLAZES[$glaze]['name']);
            $alt = ucfirst(strtolower($title));
            $id = saggar_render_attachment($file, $title, $alt, $post->ID);
            if ($id) {
                $views[$glaze][$view] = $id;
            }
        }
    }
    if (!$views) {
        continue;
    }
    update_post_meta($post->ID, '_saggar_views', $views);
    $lead = $views['celadon'] ?? reset($views);
    $product->set_image_id($lead['hero'] ?? 0);
    $product->set_gallery_image_ids(array_values(array_filter([$lead['top'] ?? 0, $lead['detail'] ?? 0])));
    $product->save();
    foreach ($product->get_children() as $child_id) {
        $variation = wc_get_product($child_id);
        $glaze = $variation->get_attributes()['pa_glaze'] ?? '';
        if (isset($views[$glaze]['hero'])) {
            $variation->set_image_id($views[$glaze]['hero']);
            $variation->save();
        }
    }
    WP_CLI::log(sprintf('%s: %d photos', $shape, array_sum(array_map('count', $views))));
}

delete_transient('saggar_catalog');
