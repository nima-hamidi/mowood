<?php
/**
 * Generic page template
 */
get_header(); ?>

<div class="nv-container" style="padding:24px 16px">
  <?php while (have_posts()): the_post(); ?>
    <article>
      <h1 class="fs-xl fw-bold" style="margin-bottom:16px"><?php the_title(); ?></h1>
      <div class="nv-page-content" style="line-height:2;font-size:var(--fs-md)">
        <?php the_content(); ?>
      </div>
    </article>
  <?php endwhile; ?>
</div>

<?php get_footer(); ?>