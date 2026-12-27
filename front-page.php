<?php

/**
 * Curato: Front page router
 *
 * Renders one of three selectable homepage layouts configured in
 * WP Admin → Curato → Quick Setup or Appearance → Customize → Homepage.
 *
 * @package WordPress
 * @subpackage Curato
 */

get_header();

$layout = Curato\Helpers::get_active_homepage_layout();
Curato\Helpers::get_template_part('home/' . $layout);

get_footer();
