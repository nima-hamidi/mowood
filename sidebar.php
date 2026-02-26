<?php
/**
 * Sidebar template
 */
defined('ABSPATH') || exit;
?>
<aside class="nv-sidebar" role="complementary">
  <?php if (is_active_sidebar('main-sidebar')): ?>
    <?php dynamic_sidebar('main-sidebar'); ?>
  <?php endif; ?>
</aside>