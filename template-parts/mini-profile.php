<?php
/**
 * Mini Profile Card — shown on hover (desktop) or tap (mobile)
 * AJAX response template
 *
 * Expected: $user (WP_User), $stats (array)
 */
defined('ABSPATH') || exit;

if (empty($user)) return;

$uid         = (int) $user->ID;
$display     = esc_html($user->display_name);
$bio         = esc_html(get_user_meta($uid, 'description', true));
$stats       = $stats ?? [];
$novels      = (int) ($stats['novels']    ?? 0);
$comments    = (int) ($stats['comments']  ?? 0);
$followers   = (int) ($stats['followers'] ?? 0);
$is_admin    = user_can($uid, 'manage_options');
$last_active = (int) get_user_meta($uid, 'novel_last_active', true);
$online_diff = time() - $last_active;
$online_cls  = $online_diff < 300 ? 'online' : ($online_diff < 3600 ? 'recent' : 'offline');

// آیا کاربر فعلی فالو کرده؟
$is_following = false;
if (is_user_logged_in() && class_exists('Novel_Social')) {
    $is_following = Novel_Social::is_following(get_current_user_id(), 'user', $uid);
}
?>

<div class="nv-mini-profile nv-card" style="padding:16px;width:260px;text-align:center">
  <!-- آواتار -->
  <div class="nv-online-indicator" style="display:inline-block;margin:0 auto">
    <?php echo novel_get_avatar($uid, 64); ?>
    <span class="nv-online-dot <?php echo $online_cls; ?>"></span>
  </div>

  <!-- نام -->
  <div class="fw-bold fs-sm" style="margin-top:8px"><?php echo $display; ?></div>

  <!-- بج‌ها -->
  <div class="nv-flex nv-flex-center" style="gap:4px;margin:4px 0;flex-wrap:wrap">
    <?php if ($is_admin): ?>
      <span class="nv-badge nv-badge-admin">👑 مدیر</span>
    <?php endif; ?>
    <?php do_action('novel_mini_profile_badges', $uid); ?>
  </div>

  <!-- بیو -->
  <?php if ($bio): ?>
    <div class="fs-xs text-muted line-clamp-2" style="margin:6px 0"><?php echo $bio; ?></div>
  <?php endif; ?>

  <div class="nv-divider" style="margin:10px 0"></div>

  <!-- آمار -->
  <div class="nv-flex nv-flex-center" style="gap:16px;font-size:var(--fs-xs)">
    <span title="رمان‌ها">📖 <?php echo novel_format_number($novels); ?></span>
    <span title="دیدگاه‌ها">💬 <?php echo novel_format_number($comments); ?></span>
    <span title="دنبال‌کنندگان" class="follower-count">❤ <?php echo novel_format_number($followers); ?></span>
  </div>

  <!-- آنلاین بودن -->
  <div class="fs-xs text-muted" style="margin-top:6px">
    <?php
    if ($online_diff < 300):
        echo '🟢 آنلاین';
    elseif ($online_diff < 3600):
        echo '🟡 ' . novel_relative_time($last_active);
    else:
        echo '⚫ ' . novel_relative_time($last_active);
    endif;
    ?>
  </div>

  <!-- دکمه‌ها -->
  <div class="nv-flex nv-flex-center" style="gap:8px;margin-top:12px">
    <a href="<?php echo esc_url(get_author_posts_url($uid)); ?>" class="nv-btn nv-btn-secondary nv-btn-sm">
      👤 پروفایل
    </a>
    <?php if (is_user_logged_in() && get_current_user_id() !== $uid): ?>
      <button class="nv-btn nv-btn-sm nv-follow-btn <?php echo $is_following ? 'nv-btn-ghost active' : 'nv-btn-primary'; ?>"
              data-type="user" data-target="<?php echo $uid; ?>">
        <?php echo $is_following ? '✓ دنبال شده' : '❤ فالو'; ?>
      </button>
    <?php endif; ?>
  </div>
</div>