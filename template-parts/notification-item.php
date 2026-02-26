<?php
/**
 * Single Notification Item
 *
 * Expected: $notification object with properties:
 *   id, user_id, type, title, message, link, is_read, created_at
 */
defined('ABSPATH') || exit;

if (empty($notification)) return;

$is_unread = empty($notification->is_read);
$icon      = novel_notification_icon($notification->type);
$time_str  = novel_relative_time(strtotime($notification->created_at));
$link      = !empty($notification->link) ? $notification->link : '#';
?>

<a href="<?php echo esc_url($link); ?>"
   class="nv-notification-item <?php echo $is_unread ? 'nv-unread' : ''; ?>"
   data-notif-id="<?php echo (int) $notification->id; ?>"
   style="display:flex;align-items:flex-start;gap:12px;padding:12px 16px;border-bottom:1px solid var(--border);text-decoration:none;color:var(--text-primary);transition:background 150ms;<?php echo $is_unread ? 'background:rgba(0,122,255,.04);' : ''; ?>">

  <!-- آیکون -->
  <div style="font-size:24px;flex-shrink:0;line-height:1"><?php echo $icon; ?></div>

  <!-- محتوا -->
  <div style="flex:1;min-width:0">
    <div class="fs-sm" style="line-height:1.5;<?php echo $is_unread ? 'font-weight:600;' : ''; ?>">
      <?php echo esc_html($notification->title); ?>
    </div>
    <?php if (!empty($notification->message)): ?>
      <div class="fs-xs text-muted line-clamp-2" style="margin-top:2px">
        <?php echo esc_html(mb_substr($notification->message, 0, 80, 'UTF-8')); ?>
      </div>
    <?php endif; ?>
    <div class="fs-xs text-muted" style="margin-top:4px"><?php echo $time_str; ?></div>
  </div>

  <!-- نشانگر خوانده‌نشده -->
  <?php if ($is_unread): ?>
    <span style="width:8px;height:8px;border-radius:50%;background:var(--accent-blue);flex-shrink:0;margin-top:6px"></span>
  <?php endif; ?>
</a>