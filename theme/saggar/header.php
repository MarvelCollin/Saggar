<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e('Skip to content', 'saggar'); ?></a>
<header class="nav">
    <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="site-menu"><span class="nav__burger" aria-hidden="true"></span><?php esc_html_e('Menu', 'saggar'); ?></button>
    <nav class="nav__main" id="site-menu" aria-label="<?php esc_attr_e('Main', 'saggar'); ?>">
        <?php echo saggar_menu('primary'); ?>
    </nav>
    <?php if (!is_front_page()) : ?>
        <a class="nav__mark" href="<?php echo esc_url(home_url('/')); ?>">saggar</a>
    <?php endif; ?>
    <nav class="nav__shop" aria-label="<?php esc_attr_e('Shop', 'saggar'); ?>">
        <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"<?php echo is_shop() || is_product_taxonomy() || is_product() ? ' aria-current="page"' : ''; ?>><?php esc_html_e('Shop', 'saggar'); ?></a>
        <a href="<?php echo esc_url(wc_get_cart_url()); ?>"><?php esc_html_e('Basket', 'saggar'); ?> <span class="bar__count" data-count-url="<?php echo esc_url(rest_url('wc/store/v1/cart')); ?>">(<?php echo esc_html((string) saggar_basket_count()); ?>)</span></a>
    </nav>
</header>
