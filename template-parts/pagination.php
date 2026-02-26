<?php
/**
 * Shared Pagination
 * Uses global $wp_query or custom query passed via set_query_var('novel_query', $query)
 */
defined('ABSPATH') || exit;

$custom_query = get_query_var('novel_query');
$query = $custom_query ?: $GLOBALS['wp_query'];

$total   = (int) ($query->max_num_pages ?? 1);
$current = max(1, (int) get_query_var('paged', 1));

if ($total <= 1) return;
?>

<nav class="nv-pagination" aria-label="<?php esc_attr_e('صفحه‌بندی', 'flavor-novel'); ?>">
  <div class="nv-flex nv-flex-center" style="gap:4px;margin-top:24px;flex-wrap:wrap">
    <?php
    // قبلی
    if ($current > 1): ?>
      <a href="<?php echo esc_url(get_pagenum_link($current - 1)); ?>" class="nv-btn nv-btn-secondary nv-btn-sm" aria-label="صفحه قبل">→</a>
    <?php endif;

    // شماره صفحات
    $start = max(1, $current - 2);
    $end   = min($total, $current + 2);

    if ($start > 1): ?>
      <a href="<?php echo esc_url(get_pagenum_link(1)); ?>" class="nv-btn nv-btn-ghost nv-btn-sm"><?php echo novel_to_persian(1); ?></a>
      <?php if ($start > 2): ?>
        <span class="nv-btn nv-btn-ghost nv-btn-sm" style="cursor:default">…</span>
      <?php endif;
    endif;

    for ($i = $start; $i <= $end; $i++):
        if ($i === $current): ?>
          <span class="nv-btn nv-btn-primary nv-btn-sm" aria-current="page"><?php echo novel_to_persian($i); ?></span>
        <?php else: ?>
          <a href="<?php echo esc_url(get_pagenum_link($i)); ?>" class="nv-btn nv-btn-ghost nv-btn-sm"><?php echo novel_to_persian($i); ?></a>
        <?php endif;
    endfor;

    if ($end < $total):
        if ($end < $total - 1): ?>
          <span class="nv-btn nv-btn-ghost nv-btn-sm" style="cursor:default">…</span>
        <?php endif; ?>
      <a href="<?php echo esc_url(get_pagenum_link($total)); ?>" class="nv-btn nv-btn-ghost nv-btn-sm"><?php echo novel_to_persian($total); ?></a>
    <?php endif;

    // بعدی
    if ($current < $total): ?>
      <a href="<?php echo esc_url(get_pagenum_link($current + 1)); ?>" class="nv-btn nv-btn-secondary nv-btn-sm" aria-label="صفحه بعد">←</a>
    <?php endif; ?>
  </div>
  <div class="text-center text-muted fs-xs" style="margin-top:8px">
    صفحه <?php echo novel_to_persian($current); ?> از <?php echo novel_to_persian($total); ?>
  </div>
</nav>