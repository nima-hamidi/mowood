<?php
/**
 * Generic archive template
 */
get_header(); ?>

<div class="nv-container nv-archive" style="padding:24px 16px">
  <div class="nv-archive-header">
    <div>
      <h1 class="nv-section-title"><?php the_archive_title(); ?></h1>
      <?php the_archive_description('<p class="text-muted fs-sm" style="margin-top:4px">', '</p>'); ?>
    </div>
    <?php do_action('novel_archive_view_toggle'); ?>
  </div>

  <?php do_action('novel_archive_filters'); ?>
  <?php do_action('novel_archive_sort'); ?>

  <?php if (have_posts()): ?>
    <div class="nv-archive-results">
      <div class="nv-grid nv-grid-3">
        <?php while (have_posts()): the_post(); ?>
          <?php
          $pt = get_post_type();
          if ($pt === 'novel'):
              get_template_part('template-parts/novel-card');
          else:
          ?>
            <article class="nv-card" style="padding:16px">
              <h2 class="fs-md fw-bold" style="margin-bottom:4px">
                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
              </h2>
              <div class="text-muted fs-xs"><?php echo novel_relative_time(get_the_time('U')); ?></div>
              <div class="fs-sm" style="margin-top:8px"><?php the_excerpt(); ?></div>
            </article>
          <?php endif; ?>
        <?php endwhile; ?>
      </div>
    </div>
    <?php get_template_part('template-parts/pagination'); ?>
  <?php else: ?>
    <div class="nv-empty">
      <div class="nv-empty-icon">📭</div>
      <p>محتوایی یافت نشد.</p>
    </div>
  <?php endif; ?>

  <?php do_action('novel_archive_pagination'); ?>
</div>

<?php get_footer(); ?>