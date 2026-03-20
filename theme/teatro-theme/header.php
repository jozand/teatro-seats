<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<header class="site-header">
  <a class="site-title" href="<?php echo home_url('/'); ?>">🎭 <?php bloginfo('name'); ?></a>
  <nav class="site-nav">
    <?php wp_nav_menu(['theme_location' => 'primary', 'fallback_cb' => function() {
      $pages = get_pages(['sort_column' => 'menu_order']);
      foreach ($pages as $p) {
        echo '<a href="' . get_permalink($p->ID) . '">' . esc_html($p->post_title) . '</a>';
      }
    }]); ?>
  </nav>
</header>
<main class="site-content">
