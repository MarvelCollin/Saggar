<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<?php if (!is_front_page()) : ?>
<header class="bar">
    <a class="bar__mark" href="<?php echo esc_url(home_url('/')); ?>">Saggar</a>
    <nav class="bar__nav" aria-label="Main">
        <?php foreach (saggar_nav_links() as [$label, $url]) : ?>
            <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
    </nav>
    <a class="bar__basket" href="<?php echo esc_url(wc_get_cart_url()); ?>">Basket <span class="bar__count"><?php echo esc_html((string) saggar_basket_count()); ?></span></a>
</header>
<?php endif; ?>
