<?php
/**
 * 404 Error Page
 */
get_header(); ?>

<div class="nv-error-page">
  <div class="nv-error-icon">🏚️</div>
  <div class="nv-error-code"><?php echo novel_to_persian('404'); ?></div>
  <p class="nv-error-message">
    اوه! این صفحه وجود نداره!
    <br>
    <span class="fs-sm">شاید قهرمان داستان اینجا رو نابود کرده باشه... 🗡️</span>
  </p>
  <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center">
    <a href="<?php echo esc_url(home_url('/')); ?>" class="nv-btn nv-btn-primary">🏠 صفحه اصلی</a>
    <a href="<?php echo esc_url(home_url('/novel/')); ?>" class="nv-btn nv-btn-secondary">📚 رمان‌ها</a>
  </div>

  <?php
  // پیشنهاد رمان‌های محبوب
  $popular = get_posts([
      'post_type'      => 'novel',
      'post_status'    => 'publish',
      'posts_per_page' => 4,
      'meta_key'       => 'novel_views_total',
      'orderby'        => 'meta_value_num',
      'order'          => 'DESC',
  ]);
  if ($popular): ?>
    <div style="margin-top:40px;width:100%;max-width:800px">
      <h3 class="nv-section-title text-center" style="margin-bottom:16px">شاید اینا رو بخوای بخونی 📖</h3>
      <div class="nv-grid nv-grid-4">
        <?php foreach ($popular as $post):
            setup_postdata($post);
            get_template_part('template-parts/novel-card');
        endforeach;
        wp_reset_postdata(); ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php get_footer(); ?>