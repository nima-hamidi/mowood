<?php
/**
 * Search results template
 */
get_header(); ?>

<div class="nv-container" style="padding:24px 16px">
  <h1 class="nv-section-title" style="margin-bottom:16px">
    نتایج جستجو: «<?php echo esc_html(get_search_query()); ?>»
    <span class="text-muted fs-sm fw-normal" style="margin-right:8px">
      <?php echo novel_format_number((int) $wp_query->found_posts); ?> نتیجه
    </span>
  </h1>

  <?php do_action('novel_search_advanced_form'); ?>

  <?php if (have_posts()): ?>
    <div class="nv-grid nv-grid-3">
      <?php while (have_posts()): the_post(); ?>
        <?php
        if (get_post_type() === 'novel'):
            get_template_part('template-parts/novel-card');
        else:
        ?>
          <article class="nv-card" style="padding:16px">
            <div class="nv-badge nv-badge-level" style="margin-bottom:6px">
              <?php
              $labels = ['post' => 'مقاله', 'page' => 'صفحه', 'chapter' => 'قسمت'];
              echo esc_html($labels[get_post_type()] ?? get_post_type());
              ?>
            </div>
            <h2 class="fs-md fw-bold" style="margin-bottom:4px">
              <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
            </h2>
            <div class="text-muted fs-xs"><?php echo novel_relative_time(get_the_time('U')); ?></div>
            <div class="fs-sm line-clamp-3" style="margin-top:8px"><?php the_excerpt(); ?></div>
          </article>
        <?php endif; ?>
      <?php endwhile; ?>
    </div>
    <?php get_template_part('template-parts/pagination'); ?>
  <?php else: ?>
    <div class="nv-error-page" style="min-height:30vh">
      <div class="nv-error-icon">🔍</div>
      <p class="nv-error-message">
        نتیجه‌ای یافت نشد.
        <br>
        <span class="fs-sm">عبارت دیگری جستجو کنید یا فیلترها را تغییر دهید.</span>
      </p>
      <a href="<?php echo esc_url(home_url('/novel/')); ?>" class="nv-btn nv-btn-primary">📚 مرور رمان‌ها</a>
    </div>
  <?php endif; ?>
</div>

<?php get_footer(); ?>