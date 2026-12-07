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
<header class="nav">
    <nav class="nav__main" aria-label="Main">
        <a href="<?php echo esc_url(home_url('/')); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>Home</a>
        <a href="<?php echo esc_url(home_url('/#studio')); ?>">Studio</a>
        <a href="<?php echo esc_url(home_url('/#kiln')); ?>">The kiln</a>
        <a href="<?php echo esc_url(home_url('/#glazes')); ?>">Glazes</a>
        <a href="<?php echo esc_url(home_url('/#visit')); ?>">Visit</a>
    </nav>
    <?php if (!is_front_page()) : ?>
        <a class="nav__mark" href="<?php echo esc_url(home_url('/')); ?>">saggar</a>
    <?php endif; ?>
    <nav class="nav__shop" aria-label="Shop">
        <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"<?php echo is_shop() || is_product_taxonomy() || is_product() ? ' aria-current="page"' : ''; ?>>Shop</a>
        <a href="<?php echo esc_url(wc_get_cart_url()); ?>">Basket <span class="bar__count">(<?php echo esc_html((string) saggar_basket_count()); ?>)</span></a>
    </nav>
</header>
