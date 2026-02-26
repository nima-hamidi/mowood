<?php
/**
 * Unified comments template
 * Used by: single-novel, single-chapter, single (blog post)
 * All rendering done via hooks — modules inject their content
 */
defined('ABSPATH') || exit;

if (post_password_required()) return;

$post_id = get_the_ID();
?>

<section class="nv-comments" id="comments" aria-label="<?php esc_attr_e('دیدگاه‌ها', 'flavor-novel'); ?>" data-post-id="<?php echo (int) $post_id; ?>">

  <?php do_action('novel_comments_before', $post_id); ?>

  <!-- متن تشویقی -->
  <?php do_action('novel_comments_motivational'); ?>

  <!-- باکس هشدار -->
  <?php do_action('novel_comments_warning'); ?>

  <!-- تب‌ها: دیدگاه | نقد | تئوری | صدای خوانندگان -->
  <?php do_action('novel_comments_tabs', $post_id); ?>

  <!-- دکمه‌های مرتب‌سازی -->
  <?php do_action('novel_comments_sort'); ?>

  <!-- شمارنده -->
  <div class="nv-comment-count">
    <?php
    if (has_action('novel_comments_count')):
        do_action('novel_comments_count', $post_id);
    else:
        $count = (int) get_comments_number($post_id);
        if ($count > 0):
            echo novel_format_number($count) . ' دیدگاه';
        else:
            echo 'هنوز دیدگاهی ثبت نشده. اولین نفر باشید! 💬';
        endif;
    endif;
    ?>
  </div>

  <!-- لیست دیدگاه‌ها -->
  <div class="nv-comments-list" id="nv-comments-list">
    <?php
    if (has_action('novel_comments_list')):
        do_action('novel_comments_list', $post_id);
    else:
        // Fallback: استفاده از wp_list_comments
        $comments = get_comments([
            'post_id' => $post_id,
            'status'  => 'approve',
            'parent'  => 0,
            'number'  => 20,
            'orderby' => 'comment_date_gmt',
            'order'   => 'DESC',
        ]);
        if ($comments):
            foreach ($comments as $comment):
                $is_pinned = get_comment_meta($comment->comment_ID, 'is_pinned', true);
                $depth = 0;
                set_query_var('is_pinned', $is_pinned);
                set_query_var('depth', $depth);
                set_query_var('comment', $comment);
                get_template_part('template-parts/comment-item');
            endforeach;
        endif;
    endif;
    ?>
  </div>

  <!-- صفحه‌بندی -->
  <?php do_action('novel_comments_pagination'); ?>

  <!-- فرم ارسال -->
  <?php
  if (has_action('novel_comments_form')):
      do_action('novel_comments_form', $post_id);
  elseif (is_user_logged_in()):
  ?>
    <div class="nv-comment-form" style="margin-top:20px">
      <form action="#" method="post">
        <div class="nv-form-group">
          <label class="nv-form-label">دیدگاه شما</label>
          <textarea name="comment_content" class="nv-textarea nv-input" rows="4"
                    placeholder="دیدگاه خود را بنویسید..."
                    minlength="<?php echo (int) novel_setting('min_comment_length', 10); ?>"
                    maxlength="<?php echo (int) novel_setting('max_comment_length', 1000); ?>"
                    required></textarea>
          <div class="nv-flex" style="justify-content:space-between;margin-top:4px">
            <label class="nv-checkbox">
              <input type="checkbox" name="is_spoiler"> <span class="fs-xs">اسپویلر</span>
            </label>
            <span class="nv-char-counter fs-xs">۰</span>
          </div>
        </div>
        <button type="submit" class="nv-btn nv-btn-primary">ارسال دیدگاه</button>
      </form>
    </div>
  <?php else: ?>
    <div class="nv-comment-form" style="margin-top:20px;text-align:center">
      <p class="text-muted fs-sm">
        برای ارسال دیدگاه
        <a href="<?php echo esc_url(home_url('/login/?redirect_to=' . urlencode(get_permalink()))); ?>">وارد شوید</a>.
      </p>
    </div>
  <?php endif; ?>

  <?php do_action('novel_comments_after', $post_id); ?>
</section>