<?php
/**
 * Single Comment Item
 * Used by: comments.php fallback, AJAX responses, walker
 *
 * Expected variables (via set_query_var or extract):
 *   $comment   — WP_Comment object
 *   $depth     — nesting depth
 *   $is_pinned — bool
 */
defined('ABSPATH') || exit;

$comment    = $comment    ?? get_query_var('comment');
$depth      = $depth      ?? get_query_var('depth', 0);
$is_pinned  = $is_pinned  ?? get_query_var('is_pinned', false);

if (!$comment) return;

$comment_id  = (int) $comment->comment_ID;
$user_id     = (int) $comment->user_id;
$post_id     = (int) $comment->comment_post_ID;
$is_spoiler  = (bool) get_comment_meta($comment_id, 'is_spoiler', true);
$is_edited   = (bool) get_comment_meta($comment_id, 'last_edited', true);
$is_author   = ($user_id && $user_id === (int) get_post_field('post_author', $post_id));
$current_uid = get_current_user_id();
$can_edit    = ($current_uid === $user_id && $user_id > 0);

// زمان مجاز ویرایش
if ($can_edit) {
    $edit_minutes = (int) novel_setting('comment_edit_time', 15);
    $comment_age  = time() - strtotime($comment->comment_date);
    $can_edit     = ($comment_age < $edit_minutes * 60);
}
?>

<div class="nv-comment-item <?php echo $is_pinned ? 'nv-pinned-comment' : ''; ?>"
     id="comment-<?php echo $comment_id; ?>"
     data-comment-id="<?php echo $comment_id; ?>"
     data-depth="<?php echo (int) $depth; ?>">

  <?php if ($is_pinned): ?>
    <div class="nv-badge nv-badge-author" style="margin-bottom:8px">📌 پین شده</div>
  <?php endif; ?>

  <!-- ارجاع به والد -->
  <?php
  if ($comment->comment_parent):
      $parent = get_comment($comment->comment_parent);
      if ($parent):
  ?>
    <div class="nv-comment-ref" data-target="#comment-<?php echo (int) $parent->comment_ID; ?>" title="رفتن به دیدگاه اصلی">
      ↩ <?php echo esc_html(mb_substr($parent->comment_content, 0, 60, 'UTF-8')); ?>…
    </div>
  <?php
      endif;
  endif;
  do_action('novel_comment_reference', $comment);
  ?>

  <div class="nv-comment-header">
    <!-- آواتار -->
    <div class="nv-online-indicator">
      <?php echo novel_get_avatar($user_id, 36); ?>
      <?php
      if ($user_id):
          $last_active = (int) get_user_meta($user_id, 'novel_last_active', true);
          $diff = time() - $last_active;
          $dot_class = $diff < 300 ? 'online' : ($diff < 3600 ? 'recent' : 'offline');
      ?>
        <span class="nv-online-dot <?php echo $dot_class; ?>"></span>
      <?php endif; ?>
    </div>

    <div style="flex:1;min-width:0">
      <div class="nv-flex" style="gap:6px;flex-wrap:wrap">
        <!-- نام -->
        <span class="nv-comment-name" data-user-id="<?php echo $user_id; ?>">
          <?php echo esc_html($comment->comment_author); ?>
        </span>

        <!-- بج‌ها -->
        <?php if (user_can($user_id, 'manage_options')): ?>
          <span class="nv-badge nv-badge-admin">👑 مدیر</span>
        <?php elseif ($is_author): ?>
          <span class="nv-badge nv-badge-author">✍️ نویسنده</span>
        <?php endif; ?>

        <?php do_action('novel_comment_badges', $user_id, $post_id); ?>
      </div>
    </div>

    <!-- تاریخ -->
    <span class="nv-comment-date">
      <?php echo novel_relative_time(strtotime($comment->comment_date)); ?>
      <?php if ($is_edited): ?>
        <span class="text-muted">(ویرایش‌شده)</span>
      <?php endif; ?>
    </span>
  </div>

  <!-- محتوا -->
  <div class="nv-comment-body <?php echo $is_spoiler ? 'nv-spoiler-blur' : ''; ?>">
    <?php if ($is_spoiler): ?>
      <div class="nv-spoiler-label">⚠️ اسپویلر — برای مشاهده کلیک کنید</div>
    <?php endif; ?>
    <div class="nv-comment-text"><?php comment_text($comment_id); ?></div>
  </div>

  <!-- اکشن‌ها -->
  <div class="nv-comment-actions">
    <!-- لایک/دیسلایک -->
    <?php
    if (has_action('novel_comment_votes')):
        do_action('novel_comment_votes', $comment_id);
    else:
        $likes    = (int) get_comment_meta($comment_id, 'likes_count', true);
        $dislikes = (int) get_comment_meta($comment_id, 'dislikes_count', true);
    ?>
      <button class="nv-comment-vote-btn" data-vote="like" aria-label="لایک">
        👍 <span class="vc"><?php echo novel_to_persian($likes); ?></span>
      </button>
      <button class="nv-comment-vote-btn" data-vote="dislike" aria-label="دیسلایک">
        👎 <span class="vc"><?php echo novel_to_persian($dislikes); ?></span>
      </button>
    <?php endif; ?>

    <!-- ری‌اکشن‌ها -->
    <?php do_action('novel_comment_reactions', $comment_id); ?>

    <!-- تعداد پاسخ -->
    <?php
    $reply_count = (int) get_comment_meta($comment_id, 'reply_count', true);
    if (!$reply_count) {
        // fallback count
        global $wpdb;
        $reply_count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_parent = %d AND comment_approved = '1'",
            $comment_id
        ));
    }
    if ($reply_count > 0): ?>
      <button class="nv-replies-toggle nv-btn nv-btn-ghost nv-btn-sm" data-comment-id="<?php echo $comment_id; ?>">
        💬 <?php echo novel_format_number($reply_count); ?> پاسخ
      </button>
    <?php endif; ?>

    <!-- دکمه پاسخ -->
    <button class="nv-reply-btn nv-btn nv-btn-ghost nv-btn-sm">↩ پاسخ</button>

    <!-- ویرایش -->
    <?php if ($can_edit): ?>
      <button class="nv-comment-edit-btn nv-btn nv-btn-ghost nv-btn-sm">✏️</button>
    <?php endif; ?>
    <?php do_action('novel_comment_edit_btn', $comment); ?>

    <!-- گزارش -->
    <?php if ($current_uid && $current_uid !== $user_id): ?>
      <button class="nv-comment-report-btn nv-btn nv-btn-ghost nv-btn-sm" aria-label="گزارش">🚩</button>
    <?php endif; ?>
    <?php do_action('novel_comment_report_btn', $comment_id); ?>
  </div>

  <!-- ناحیه پاسخ‌ها (AJAX) -->
  <div class="nv-comment-replies" id="replies-<?php echo $comment_id; ?>" style="display:none">
    <!-- AJAX filled -->
  </div>
</div>