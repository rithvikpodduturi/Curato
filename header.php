<?php

/**
 * Curato: Header
 *
 * @package WordPress
 * @subpackage Curato
 */
?>
<?php $curato_scheme = Curato\Helpers::get_theme_option('color_scheme', 'dark') === 'light' ? 'light' : 'dark'; ?>
<!doctype html>
<html <?php language_attributes(); ?> data-theme="<?php echo esc_attr($curato_scheme); ?>">

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="robots" content="noodp">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>try{var t=localStorage.getItem('curato-theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>

    <?php wp_head(); ?>
</head>

<body <?php body_class('l-body'); ?> data-ajax-source="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-login-url="<?php echo esc_url(wp_login_url(home_url(add_query_arg([], $wp->request)))); ?>">

    <?php wp_body_open(); ?>

    <?php Curato\Helpers::get_template_part('partials/page-head'); ?>
