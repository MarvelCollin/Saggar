<?php

$domain = 'saggar-longton.co.uk';
$options = [
    'admin_email'                              => "studio@{$domain}",
    'woocommerce_email_from_name'              => 'Saggar',
    'woocommerce_email_from_address'           => "shop@{$domain}",
    'woocommerce_email_base_color'             => '#5a2519',
    'woocommerce_email_background_color'       => '#2e0f06',
    'woocommerce_email_body_background_color'  => '#fbf6ef',
    'woocommerce_email_text_color'             => '#2e0f06',
    'woocommerce_email_footer_text_color'      => '#7a4a3a',
    'woocommerce_email_header_image_width'     => 240,
    'woocommerce_email_reply_to_enabled'       => 'yes',
    'woocommerce_email_reply_to_name'          => 'Saggar studio',
    'woocommerce_email_reply_to_address'       => "studio@{$domain}",
    'woocommerce_stock_email_recipient'        => "studio@{$domain}",
    'new_admin_email'                          => "studio@{$domain}",
    'woocommerce_email_header_alignment'       => 'center',
    'woocommerce_email_font_family'            => 'Georgia',
    'woocommerce_email_header_image'           => get_theme_file_uri('assets/media/email-header.png'),
    'woocommerce_email_footer_text'            => 'Saggar, {store_address}<br>A demo store built as a portfolio project; no real orders are taken.',
    'blogdescription'                          => 'Stoneware by the firing, from one kiln in Longton',
    'date_format'                              => 'j F Y',
    'time_format'                              => 'H:i',
    'start_of_week'                            => 1,
    'woocommerce_enable_reviews'               => 'yes',
    'woocommerce_enable_review_rating'         => 'yes',
    'woocommerce_review_rating_required'       => 'yes',
    'woocommerce_review_rating_verification_label' => 'yes',
    'comment_moderation'                       => 1,
];
foreach ($options as $name => $value) {
    update_option($name, $value);
}

$settings = get_option('saggar_settings', []);
$settings = is_array($settings) ? $settings : [];
$settings['studio_email'] = "studio@{$domain}";
update_option('saggar_settings', array_merge(saggar_settings(), $settings));

$terms = get_page_by_path('terms-of-sale');
$content = <<<HTML
<!-- wp:paragraph -->
<p>Saggar is a portfolio project. These terms read like a real studio's, but no order placed here is made, charged or posted.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2>Who you are buying from</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Saggar, Unit 4, Uttoxeter Road, Longton, Stoke-on-Trent ST3 1PH. Write to studio@{$domain}.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2>The pieces</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Every piece is thrown and glazed by hand and fired in one kiln, so colour, size and glaze run differ a little from the photographs. Those differences are not faults. Sizes are given to the nearest centimetre or 50ml.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2>Prices and payment</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Prices are in pounds sterling and include UK VAT. For delivery outside the UK the VAT is taken off at checkout, and any import duty is paid by you when the parcel arrives. Payment is taken when you place the order.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2>Delivery</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Orders are packed on Mondays and Thursdays and sent tracked. UK delivery is £6.50 and free over £120; Europe is £18 and the rest of the world £32.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2>Changing your mind</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Under the Consumer Contracts Regulations you can cancel within 14 days of the parcel arriving. Tell us within that time, send the piece back unused within a further 14 days, and we refund the price and the standard delivery charge. You pay the return postage.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2>Breakages</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>If a piece arrives broken, send a photograph of it and the box within 7 days. We replace it from the same firing if one is left, or refund it in full. This does not affect your statutory rights.</p>
<!-- /wp:paragraph -->
HTML;
$terms_id = wp_insert_post([
    'ID'           => $terms ? $terms->ID : 0,
    'post_type'    => 'page',
    'post_status'  => 'publish',
    'post_title'   => 'Terms of sale',
    'post_name'    => 'terms-of-sale',
    'post_content' => $content,
]);
update_option('woocommerce_terms_page_id', $terms_id);

$legal = wp_get_nav_menu_object('Legal');
if ($legal) {
    $has = array_filter((array) wp_get_nav_menu_items($legal->term_id), fn($item) => (int) $item->object_id === (int) $terms_id);
    if (!$has) {
        wp_update_nav_menu_item($legal->term_id, 0, [
            'menu-item-title'     => 'Terms of sale',
            'menu-item-object'    => 'page',
            'menu-item-object-id' => $terms_id,
            'menu-item-type'      => 'post_type',
            'menu-item-status'    => 'publish',
        ]);
    }
}

wp_update_post(['ID' => wc_get_page_id('cart'), 'post_title' => 'Basket']);

deactivate_plugins(['woocommerce-paypal-payments/woocommerce-paypal-payments.php', 'woocommerce-gateway-stripe/woocommerce-gateway-stripe.php']);
WP_CLI::log("Polish applied, terms page {$terms_id}");

require __DIR__ . '/setup-icon.php';
