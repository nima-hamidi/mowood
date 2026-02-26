<?php
/**
 * Fallback template
 */
get_header(); ?>

<div class="nv-container" style="padding:24px 16px">
  <?php if (have_posts()): ?>
    <div class="nv-grid nv-grid-3">
      <?php while (have_posts()): the_post(); ?>
        <article class="nv-card" style="padding:16px">
          <?php if (has_post_thumbnail()): ?>
            <a href="<?php the_permalink(); ?>">
              <?php the_post_thumbnail('novel-card-sm', ['class' => 'nv-novel-card-img', 'loading' => 'lazy']); ?>
            </a>
          <?php endif; ?>
          <h2 class="fs-md fw-bold" style="margin:8px 0 4px">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
          </h2>
          <div class="text-muted fs-xs"><?php echo novel_relative_time(get_the_time('U')); ?></div>
          <div class="fs-sm" style="margin-top:8px;line-height:1.7"><?php the_excerpt(); ?></div>
        </article>
      <?php endwhile; ?>
    </div>
    <?php get_template_part('template-parts/pagination'); ?>
  <?php else: ?>
    <div class="nv-empty">
      <div class="nv-empty-icon">📭</div>
      <p>محتوایی یافت نشد.</p>
    </div>
  <?php endif; ?>
</div>

<?php get_footer(); ?>