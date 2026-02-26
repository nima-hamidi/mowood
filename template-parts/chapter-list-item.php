<?php
/**
 * Chapter List Item — used in single-novel chapter list
 *
 * Expected: $chapter (WP_Post), $novel_id, $is_read (bool), $is_vip (bool)
 */
defined('ABSPATH') || exit;

if (empty($chapter)) return;

$ch_id      = (int) $chapter->ID;
$ch_number  = get_post_meta($ch_id, 'chapter_number', true);
$ch_title   = get_the_title($ch_id);
$is_vip     = $is_vip ?? (bool) get_post_meta($ch_id, 'is_vip', true);
$is_read    = $is_read ?? false;
$coin_price = $is_vip ? (int) get_post_meta($ch_id, 'chapter_coin_price', true) : 0;
$date       = novel_relative_time(get_post_time('U', false, $ch_id));
$permalink  = get_permalink($ch_id);

$classes = 'nv-chapter-list-item';
if ($is_vip)  $classes .= ' vip';
if ($is_read) $classes .= ' read';
?>

<a href="<?php echo esc_url($permalink); ?>" class="<?php echo esc_attr($classes); ?>" data-chapter-id="<?php echo $ch_id; ?>">
  <div class="chapter-title">
    <?php if ($ch_number): ?>
      <span class="text-muted"><?php echo novel_to_persian($ch_number); ?>.</span>
    <?php endif; ?>
    <?php echo esc_html($ch_title); ?>
    <?php if ($is_vip): ?>
      <span class="nv-badge nv-badge-vip" style="margin-right:6px;font-size:10px">🔒 <?php echo novel_to_persian($coin_price); ?> سکه</span>
    <?php endif; ?>
    <?php if ($is_read): ?>
      <span class="text-muted fs-xs" style="margin-right:4px">✓</span>
    <?php endif; ?>
  </div>
  <div class="chapter-meta">
    <span><?php echo $date; ?></span>
  </div>
</a>