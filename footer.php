<?php defined('ABSPATH') || exit; ?>
</main><!-- #main-content -->

<?php do_action('novel_before_footer'); ?>

<footer class="nv-footer" role="contentinfo">
  <div class="nv-container">
    <div class="nv-footer-grid">

      <!-- ستون ۱: لوگو + توضیح -->
      <div class="nv-footer-col">
        <?php if (has_custom_logo()): ?>
          <?php
          $logo_id = get_theme_mod('custom_logo');
          $logo_url = wp_get_attachment_image_url($logo_id, 'full');
          ?>
          <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" height="28" width="auto" loading="lazy">
        <?php else: ?>
          <strong class="fs-lg"><?php bloginfo('name'); ?></strong>
        <?php endif; ?>
        <p class="text-muted fs-sm" style="margin-top:8px"><?php echo esc_html(get_bloginfo('description')); ?></p>
        <div class="nv-footer-social" style="margin-top:12px">
          <?php
          $socials = [
              'telegram'  => ['url' => novel_setting('social_telegram'),  'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.446 1.394c-.14.18-.357.295-.6.295l.213-3.053 5.56-5.023c.242-.213-.054-.334-.373-.121l-6.871 4.326-2.962-.924c-.643-.204-.657-.643.136-.953l11.57-4.461c.537-.194 1.006.13.832.942z"/></svg>'],
              'instagram' => ['url' => novel_setting('social_instagram'), 'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>'],
              'twitter'   => ['url' => novel_setting('social_twitter'),   'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>'],
          ];
          foreach ($socials as $key => $s):
              if (empty($s['url'])) continue;
          ?>
            <a href="<?php echo esc_url($s['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($key); ?>"><?php echo $s['icon']; ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ستون ۲: لینک‌های سریع -->
      <div class="nv-footer-col">
        <h4>لینک‌های سریع</h4>
        <?php
        wp_nav_menu([
            'theme_location' => 'footer',
            'container'      => false,
            'menu_class'     => 'nv-footer-links',
            'fallback_cb'    => false,
            'depth'          => 1,
        ]);
        ?>
      </div>

      <!-- ستون ۳: راهنما -->
      <div class="nv-footer-col">
        <h4>راهنما</h4>
        <?php
        $rules_id   = (int) novel_setting('rules_page_id', 0);
        $comment_id = (int) novel_setting('rules_comment_page_id', 0);
        ?>
        <?php if ($rules_id): ?>
          <a href="<?php echo esc_url(get_permalink($rules_id)); ?>">قوانین سایت</a>
        <?php endif; ?>
        <?php if ($comment_id): ?>
          <a href="<?php echo esc_url(get_permalink($comment_id)); ?>">قوانین دیدگاه</a>
        <?php endif; ?>
        <a href="<?php echo esc_url(home_url('/faq/')); ?>">سوالات متداول</a>
        <a href="<?php echo esc_url(home_url('/contact/')); ?>">تماس با ما</a>
      </div>

      <!-- ستون ۴: آمار -->
      <div class="nv-footer-col">
        <h4>آمار سایت</h4>
        <?php do_action('novel_footer_stats'); ?>
        <?php
        // اگر ماژول آمار لود نشده → آمار ساده
        if (!has_action('novel_footer_stats')):
            $total_novels   = wp_count_posts('novel')->publish ?? 0;
            $total_chapters = wp_count_posts('chapter')->publish ?? 0;
            $total_users    = (int) count_users()['total_users'];
        ?>
          <div class="nv-footer-stats">
            <span>📖 <?php echo novel_format_number($total_novels); ?> رمان</span>
            <span>📄 <?php echo novel_format_number($total_chapters); ?> قسمت</span>
            <span>👥 <?php echo novel_format_number($total_users); ?> کاربر</span>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php do_action('novel_footer_content'); ?>

    <div class="nv-footer-bottom">
      © <?php echo novel_jalali_date('Y'); ?> <?php bloginfo('name'); ?>.
      تمامی حقوق محفوظ است.
    </div>
  </div>
</footer>

<!-- Bottom Navigation Bar -->
<nav class="nv-bottom-nav" role="navigation" aria-label="<?php esc_attr_e('منوی پایین', 'flavor-novel'); ?>">
  <?php
  $bnav_items = [
      ['url' => '/',                         'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>', 'label' => 'خانه',     'check' => is_front_page()],
      ['url' => '/novel/',                   'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>', 'label' => 'جستجو',    'check' => is_search() || is_post_type_archive('novel')],
      ['url' => '/dashboard/?tab=library',   'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>', 'label' => 'کتابخانه',  'check' => false],
      ['url' => '/dashboard/?tab=notifications', 'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>', 'label' => 'اعلان‌ها', 'check' => false, 'badge' => true],
  ];

  foreach ($bnav_items as $item): ?>
    <a href="<?php echo esc_url(home_url($item['url'])); ?>" class="nv-bnav-item <?php echo $item['check'] ? 'active' : ''; ?>">
      <span class="bnav-icon"><?php echo $item['icon']; ?></span>
      <span><?php echo esc_html($item['label']); ?></span>
      <?php if (!empty($item['badge'])): ?>
        <span class="nv-notif-badge" data-type="notifications" style="display:none">۰</span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>

  <?php if (is_user_logged_in()): ?>
    <a href="<?php echo esc_url(home_url('/dashboard/')); ?>" class="nv-bnav-item">
      <span class="bnav-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
      <span>پروفایل</span>
    </a>
  <?php else: ?>
    <a href="<?php echo esc_url(home_url('/login/')); ?>" class="nv-bnav-item">
      <span class="bnav-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg></span>
      <span>ورود</span>
    </a>
  <?php endif; ?>

  <?php do_action('novel_bottom_nav_items'); ?>
</nav>

<?php do_action('novel_before_body_close'); ?>
<?php wp_footer(); ?>
</body>
</html>