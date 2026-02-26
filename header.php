<?php defined('ABSPATH') || exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> data-theme="<?php echo esc_attr($_COOKIE['novel_theme'] ?? 'light'); ?>">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#007aff">
<?php do_action('novel_head_meta'); ?>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link sr-only" href="#main-content"><?php esc_html_e('رفتن به محتوا', 'flavor-novel'); ?></a>

<?php do_action('novel_before_header'); ?>

<?php
// بنر اطلاعیه ادمین
$admin_banner = get_option('novel_admin_banner', []);
if (!empty($admin_banner['active']) && !empty($admin_banner['text'])): 
    $ab_color = $admin_banner['color'] ?? 'info';
    $ab_colors = [
        'info'    => 'background:#cce5ff;color:#004085;',
        'warning' => 'background:#fff3cd;color:#856404;',
        'danger'  => 'background:#f8d7da;color:#721c24;',
        'success' => 'background:#d4edda;color:#155724;',
    ];
?>
<div class="nv-admin-banner" style="<?php echo $ab_colors[$ab_color] ?? $ab_colors['info']; ?>padding:10px 16px;text-align:center;font-size:var(--fs-sm);position:relative;z-index:1001">
    <?php echo esc_html($admin_banner['text']); ?>
    <?php if (!empty($admin_banner['link'])): ?>
        <a href="<?php echo esc_url($admin_banner['link']); ?>" style="margin-right:8px;font-weight:600">بیشتر ←</a>
    <?php endif; ?>
    <button onclick="this.parentElement.remove()" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;opacity:.6">✕</button>
</div>
<?php endif; ?>

<?php do_action('novel_admin_banner'); ?>

<header class="nv-header" role="banner">
  <div class="nv-header-inner nv-container">

    <!-- موبایل: دکمه منو -->
    <button class="nv-header-btn nv-mobile-only" id="nv-menu-toggle" aria-label="<?php esc_attr_e('منو', 'flavor-novel'); ?>">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
    </button>

    <!-- لوگو -->
    <a href="<?php echo esc_url(home_url('/')); ?>" class="nv-logo" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
      <?php if (has_custom_logo()): ?>
        <?php
        $logo_id = get_theme_mod('custom_logo');
        $logo_url = wp_get_attachment_image_url($logo_id, 'full');
        ?>
        <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" height="32" width="auto" loading="eager">
      <?php else: ?>
        <span class="fw-bold fs-lg"><?php bloginfo('name'); ?></span>
      <?php endif; ?>
    </a>

    <!-- دسکتاپ: منوی اصلی -->
    <nav class="nv-desktop-nav nv-desktop-only" role="navigation" aria-label="<?php esc_attr_e('منوی اصلی', 'flavor-novel'); ?>">
      <?php
      wp_nav_menu([
          'theme_location' => 'primary',
          'container'      => false,
          'menu_class'     => 'nv-menu-list',
          'fallback_cb'    => false,
          'depth'          => 2,
      ]);
      ?>
    </nav>

    <!-- دکمه‌های هدر -->
    <div class="nv-header-actions">
      <?php do_action('novel_header_actions'); ?>

      <!-- جستجو -->
      <button class="nv-header-btn nv-search-toggle" aria-label="<?php esc_attr_e('جستجو', 'flavor-novel'); ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      </button>
      <div class="nv-search-expanded hidden">
        <div class="nv-input-group">
          <span class="nv-input-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          </span>
          <input type="text" id="nv-search-input" class="nv-input" placeholder="<?php esc_attr_e('جستجوی رمان...', 'flavor-novel'); ?>" aria-label="<?php esc_attr_e('جستجو', 'flavor-novel'); ?>" autocomplete="off">
        </div>
        <div class="nv-search-results nv-dropdown"></div>
      </div>

      <!-- دارک‌مود -->
      <button class="nv-header-btn" id="nv-dark-toggle" aria-label="<?php esc_attr_e('تغییر تم', 'flavor-novel'); ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/></svg>
      </button>

      <?php if (is_user_logged_in()):
          $cu = wp_get_current_user();
          $cu_id = $cu->ID;
      ?>
        <!-- اعلان‌ها -->
        <div class="nv-header-btn" id="nv-notif-toggle" aria-label="<?php esc_attr_e('اعلان‌ها', 'flavor-novel'); ?>" role="button" tabindex="0">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span class="nv-notif-badge" data-type="notifications" style="display:none">۰</span>
        </div>
        <div class="nv-notif-dropdown nv-dropdown" role="menu">
          <div class="nv-loading"></div>
        </div>

        <!-- پروفایل -->
        <div class="nv-header-btn" id="nv-profile-toggle" role="button" tabindex="0" aria-expanded="false">
          <?php echo novel_get_avatar($cu_id, 28); ?>
        </div>
        <div class="nv-profile-dropdown nv-dropdown" role="menu">
          <div style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px">
            <?php echo novel_get_avatar($cu_id, 40); ?>
            <div>
              <strong class="fs-sm"><?php echo esc_html($cu->display_name); ?></strong>
              <div class="fs-xs text-muted"><?php echo esc_html($cu->user_email); ?></div>
            </div>
          </div>
          <a href="<?php echo esc_url(home_url('/dashboard/')); ?>" class="nv-dropdown-item">📊 داشبورد</a>
          <a href="<?php echo esc_url(home_url('/dashboard/?tab=library')); ?>" class="nv-dropdown-item">📚 کتابخانه</a>
          <a href="<?php echo esc_url(home_url('/dashboard/?tab=coins')); ?>" class="nv-dropdown-item">🪙 سکه: <span id="nv-coin-count">۰</span></a>
          <a href="<?php echo esc_url(home_url('/dashboard/?tab=settings')); ?>" class="nv-dropdown-item">⚙️ تنظیمات</a>
          <div class="nv-dropdown-divider"></div>
          <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" class="nv-dropdown-item">🚪 خروج</a>
        </div>

      <?php else: ?>
        <a href="<?php echo esc_url(home_url('/login/')); ?>" class="nv-btn nv-btn-primary nv-btn-sm">ورود</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- منوی موبایل -->
<div class="nv-mobile-overlay" id="nv-mobile-overlay"></div>
<nav class="nv-mobile-menu" id="nv-mobile-menu" role="navigation" aria-label="<?php esc_attr_e('منوی موبایل', 'flavor-novel'); ?>">
  <div style="padding:16px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
    <?php if (is_user_logged_in()): ?>
      <div class="nv-flex" style="gap:10px">
        <?php echo novel_get_avatar(get_current_user_id(), 36); ?>
        <div>
          <strong class="fs-sm"><?php echo esc_html(wp_get_current_user()->display_name); ?></strong>
          <div class="fs-xs text-muted">خوش آمدید</div>
        </div>
      </div>
    <?php else: ?>
      <span class="fw-bold"><?php bloginfo('name'); ?></span>
    <?php endif; ?>
    <button id="nv-mobile-close" aria-label="<?php esc_attr_e('بستن', 'flavor-novel'); ?>" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-primary)">✕</button>
  </div>

  <?php
  wp_nav_menu([
      'theme_location' => 'mobile',
      'container'      => false,
      'fallback_cb'    => function () {
          wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'fallback_cb' => false]);
      },
  ]);
  ?>

  <?php if (is_user_logged_in()): ?>
    <div style="padding:8px 20px;border-top:1px solid var(--border)">
      <a href="<?php echo esc_url(home_url('/dashboard/')); ?>" style="display:block;padding:12px 0;color:var(--text-primary)">📊 داشبورد</a>
      <a href="<?php echo esc_url(home_url('/dashboard/?tab=library')); ?>" style="display:block;padding:12px 0;color:var(--text-primary)">📚 کتابخانه</a>
      <a href="<?php echo esc_url(home_url('/dashboard/?tab=notifications')); ?>" style="display:block;padding:12px 0;color:var(--text-primary)">🔔 اعلان‌ها</a>
    </div>
  <?php else: ?>
    <div style="padding:16px 20px;display:flex;gap:8px">
      <a href="<?php echo esc_url(home_url('/login/')); ?>" class="nv-btn nv-btn-primary nv-btn-full">ورود</a>
      <a href="<?php echo esc_url(home_url('/register/')); ?>" class="nv-btn nv-btn-secondary nv-btn-full">ثبت‌نام</a>
    </div>
  <?php endif; ?>

  <?php do_action('novel_mobile_menu_items'); ?>
</nav>

<?php do_action('novel_after_header'); ?>

<main id="main-content" role="main">