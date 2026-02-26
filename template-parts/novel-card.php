<?php
/**
 * Novel Card — used in: homepage, archive, search, author page
 * Expects: global $post (novel CPT)
 */
defined('ABSPATH') || exit;

$novel_id = get_the_ID();
$permalink = get_permalink($novel_id);

// Batch-safe: اگر ماژول novels فعال باشد meta از cache خوانده می‌شود
$novel_type   = get_post_meta($novel_id, 'novel_type', true) ?: 'wn';
$age_rating   = get_post_meta($novel_id, 'novel_age_rating', true) ?: 'all';
$cover_url    = novel_get_cover($novel_id, 'novel-card');
$default_cover = NOVEL_URI . '/assets/img/default-cover.jpg';
?>

<article class="nv-card nv-novel-card" data-novel-id="<?php echo (int) $novel_id; ?>">

  <!-- تصویر جلد -->
  <a href="<?php echo esc_url($permalink); ?>" aria-label="<?php the_title_attribute(); ?>">
    <img class="nv-novel-card-img"
         src="<?php echo esc_url($cover_url); ?>"
         alt="<?php the_title_attribute(); ?>"
         width="300" height="420" loading="lazy"
         data-default="<?php echo esc_url($default_cover); ?>"
         onerror="this.src='<?php echo esc_url($default_cover); ?>'">
  </a>

  <!-- بج نوع (LN/WN) -->
  <?php if ($novel_type === 'ln'): ?>
    <span class="nv-badge-type nv-badge-ln">LN</span>
  <?php else: ?>
    <span class="nv-badge-type nv-badge-wn">WN</span>
  <?php endif; ?>

  <?php do_action('novel_card_badge_type', $novel_id); ?>
  <?php do_action('novel_card_badge_vip', $novel_id); ?>

  <div class="nv-novel-card-body">
    <h3 class="nv-novel-card-title">
      <a href="<?php echo esc_url($permalink); ?>"><?php the_title(); ?></a>
    </h3>
    <div class="nv-novel-card-meta">
      <?php
      if (has_action('novel_card_meta')):
          do_action('novel_card_meta', $novel_id);
      else:
          // Fallback meta
          $chapter_count = novel_get_count('chapters', $novel_id);
          $views = novel_get_count('views', $novel_id);
          $rating = get_post_meta($novel_id, 'novel_rating_avg', true);
      ?>
        <?php if ($rating): ?>
          <span>⭐ <?php echo novel_to_persian(number_format((float) $rating, 1)); ?></span>
        <?php endif; ?>
        <span>📖 <?php echo novel_format_number($chapter_count); ?></span>
        <?php if ($views): ?>
          <span>👁 <?php
            if ($views >= 1000):
                echo novel_to_persian(number_format($views / 1000, 1)) . 'K';
            else:
                echo novel_format_number($views);
            endif;
          ?></span>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <?php do_action('novel_card_actions', $novel_id); ?>
</article>