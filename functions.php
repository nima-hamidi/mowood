<?php
defined('ABSPATH') || exit;

define('NOVEL_VERSION', '2.0.0');
define('NOVEL_DB_VERSION', '2.0.0');
define('NOVEL_DIR', get_template_directory());
define('NOVEL_URI', get_template_directory_uri());
define('NOVEL_INC', NOVEL_DIR . '/inc/');
define('NOVEL_MIN_PHP', '8.0');

/* ── ① Theme Setup ── */
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['comment-list','comment-form','search-form','gallery','caption']);
    add_theme_support('custom-logo', ['height' => 40, 'width' => 160, 'flex-width' => true]);
    add_theme_support('automatic-feed-links');
    set_post_thumbnail_size(300, 420, true);
    add_image_size('novel-card', 300, 420, true);
    add_image_size('novel-card-sm', 150, 210, true);
    add_image_size('novel-thumb', 80, 112, true);
    add_image_size('novel-banner', 1200, 400, true);
    add_image_size('novel-avatar-lg', 120, 120, true);
    register_nav_menus([
        'primary' => 'منوی اصلی',
        'footer'  => 'منوی فوتر',
        'mobile'  => 'منوی موبایل',
    ]);
    load_theme_textdomain('flavor-novel', NOVEL_DIR . '/languages');
});

/* ── ② Enqueue Front ── */
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'novel-style',
        get_stylesheet_uri(),
        [],
        (string) filemtime(NOVEL_DIR . '/style.css')
    );
    wp_enqueue_script(
        'novel-main',
        NOVEL_URI . '/assets/js/main.js',
        ['jquery'],
        (string) filemtime(NOVEL_DIR . '/assets/js/main.js'),
        true
    );
    wp_localize_script('novel-main', 'NovelAjax', [
        'url'          => admin_url('admin-ajax.php'),
        'nonce'        => wp_create_nonce('novel_nonce'),
        'rest'         => rest_url('novel/v1/'),
        'restNonce'    => wp_create_nonce('wp_rest'),
        'isLoggedIn'   => is_user_logged_in(),
        'userId'       => get_current_user_id(),
        'loginUrl'     => home_url('/login/'),
        'dashboardUrl' => home_url('/dashboard/'),
        'strings'      => [
            'confirm_delete'  => 'آیا مطمئنید؟',
            'loading'         => 'در حال بارگذاری...',
            'error'           => 'خطایی رخ داد',
            'success'         => 'با موفقیت انجام شد',
            'copied'          => 'کپی شد!',
            'login_required'  => 'برای این کار باید وارد شوید',
            'spoiler_warning' => 'هشدار اسپویلر',
        ],
    ]);
});

/* ── ③ Enqueue Admin ── */
add_action('admin_enqueue_scripts', function (string $hook) {
    $dominated = strpos($hook, 'novel') !== false
              || strpos($hook, 'edit.php') !== false
              || strpos($hook, 'post.php') !== false
              || strpos($hook, 'post-new.php') !== false;
    if (!$dominated) return;
    wp_enqueue_style('novel-admin', NOVEL_URI . '/assets/css/admin.css', [], NOVEL_VERSION);
    wp_enqueue_script('novel-admin-js', NOVEL_URI . '/assets/js/admin.js', ['jquery', 'jquery-ui-sortable'], NOVEL_VERSION, true);
    wp_localize_script('novel-admin-js', 'NovelAdmin', [
        'url'   => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('novel_admin_nonce'),
    ]);
});

/* ── ④ Load Core + Modules ── */
require_once NOVEL_INC . 'helpers.php';
require_once NOVEL_INC . 'class-novel-core.php';

(function () {
    $map = [
        'auth'           => 'class-novel-auth',
        'users'          => 'class-novel-users',
        'novels'         => 'class-novel-novels',
        'chapters'       => 'class-novel-chapters',
        'comments'       => 'class-novel-comments',
        'ratings'        => 'class-novel-ratings',
        'social'         => 'class-novel-social',
        'coins'          => 'class-novel-coins',
        'library'        => 'class-novel-library',
        'search'         => 'class-novel-search',
        'rankings'       => 'class-novel-rankings',
        'reports'        => 'class-novel-reports',
        'polls'          => 'class-novel-polls',
        'quiz'           => 'class-novel-quiz',
        'discussions'    => 'class-novel-discuss',
        'predictions'    => 'class-novel-predict',
        'author_banners' => 'class-novel-banners',
        'achievements'   => 'class-novel-achieve',
        'seo'            => 'class-novel-seo',
        'api'            => 'class-novel-api',
        'email_queue'    => 'class-novel-email',
        'cron'           => 'class-novel-cron',
    ];
    $active = get_option('novel_active_modules', []);
    foreach ($map as $key => $file) {
        if (empty($active[$key])) continue;
        $path = NOVEL_INC . $file . '.php';
        if (!file_exists($path)) continue;
        try {
            require_once $path;
        } catch (\Throwable $e) {
            novel_log("Module {$key} failed: " . $e->getMessage(), 'error');
        }
    }
    if (is_admin()) {
        $adm = NOVEL_INC . 'class-novel-admin.php';
        if (file_exists($adm)) {
            try { require_once $adm; }
            catch (\Throwable $e) { novel_log('Admin module: ' . $e->getMessage(), 'error'); }
        }
    }
})();

/* ── ⑤ Sidebar ── */
add_action('widgets_init', function () {
    register_sidebar([
        'name'          => 'سایدبار اصلی',
        'id'            => 'main-sidebar',
        'before_widget' => '<div class="nv-widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="nv-widget-title">',
        'after_title'   => '</h3>',
    ]);
});