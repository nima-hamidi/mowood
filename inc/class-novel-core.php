<?php
defined('ABSPATH') || exit;

final class Novel_Core {

    private static ?Novel_Core $instance = null;

    public static function getInstance(): self {
        return self::$instance ??= new self();
    }

    private function __construct() {
        add_action('after_switch_theme', [$this, 'activate']);
        add_action('switch_theme', [$this, 'deactivate']);
        add_action('init', [$this, 'check_db_version'], 1);
        add_action('init', [$this, 'maybe_seed'], 2);
        add_action('template_redirect', [$this, 'maintenance_mode']);
        add_action('wp_login', [$this, 'update_last_active'], 10, 2);
        add_action('init', [$this, 'maybe_redirect_wp_login']);
        add_filter('login_url', [$this, 'custom_login_url'], 10, 1);
    }

    /* ═══ ACTIVATE ═══ */
    public function activate(): void {
        if (version_compare(PHP_VERSION, NOVEL_MIN_PHP, '<')) {
            wp_die('نیازمند PHP ' . NOVEL_MIN_PHP . ' یا بالاتر');
        }
        $this->create_tables();
        update_option('novel_db_version', NOVEL_DB_VERSION);
        $this->set_default_options();
        $this->create_pages();
        update_option('novel_needs_seed', 1);
        flush_rewrite_rules();
    }

    /* ═══ DEACTIVATE ═══ */
    public function deactivate(): void {
        flush_rewrite_rules();
        $hooks = [
            'novel_hourly_cron', 'novel_daily_cron', 'novel_weekly_cron',
            'novel_email_cron', 'novel_cleanup_cron',
        ];
        foreach ($hooks as $h) wp_clear_scheduled_hook($h);
    }

    /* ═══ 30 TABLES ═══ */
    private function create_tables(): void {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $c = $wpdb->get_charset_collate();
        $p = $wpdb->prefix;

        $tables = [];

        /* 1 */ $tables[] = "CREATE TABLE {$p}content_votes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            content_type ENUM('comment','chapter','author_review') NOT NULL,
            content_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            vote TINYINT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_vote (content_type, content_id, user_id),
            KEY idx_content (content_type, content_id)
        ) ENGINE=InnoDB {$c};";

        /* 2 */ $tables[] = "CREATE TABLE {$p}comment_reactions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            comment_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            reaction VARCHAR(20) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_react (comment_id, user_id),
            KEY idx_cmnt (comment_id)
        ) ENGINE=InnoDB {$c};";

        /* 3 */ $tables[] = "CREATE TABLE {$p}review_helpfulness (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            review_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            helpful TINYINT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_help (review_id, user_id),
            KEY idx_rev (review_id)
        ) ENGINE=InnoDB {$c};";

        /* 4 */ $tables[] = "CREATE TABLE {$p}follows (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            follower_id BIGINT UNSIGNED NOT NULL,
            follow_type ENUM('user','novel') NOT NULL,
            follow_target_id BIGINT UNSIGNED NOT NULL,
            notify_new_chapter TINYINT DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_follow (follower_id, follow_type, follow_target_id),
            KEY idx_target (follow_type, follow_target_id)
        ) ENGINE=InnoDB {$c};";

        /* 5 */ $tables[] = "CREATE TABLE {$p}notifications (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            type VARCHAR(30) NOT NULL,
            title VARCHAR(300) NOT NULL,
            message TEXT NULL,
            link VARCHAR(500) NULL,
            is_read TINYINT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user (user_id, is_read, created_at),
            KEY idx_created (created_at)
        ) ENGINE=InnoDB {$c};";

        /* 6 */ $tables[] = "CREATE TABLE {$p}author_reviews (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            author_id BIGINT UNSIGNED NOT NULL,
            reviewer_id BIGINT UNSIGNED NOT NULL,
            content TEXT NOT NULL,
            rating TINYINT UNSIGNED DEFAULT 0,
            parent_id BIGINT UNSIGNED DEFAULT 0,
            status VARCHAR(20) DEFAULT 'approved',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_author (author_id),
            KEY idx_parent (parent_id)
        ) ENGINE=InnoDB {$c};";

        /* 7 */ $tables[] = "CREATE TABLE {$p}reports (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            reporter_id BIGINT UNSIGNED NOT NULL,
            reported_type ENUM('chapter','comment','user') NOT NULL,
            reported_id BIGINT UNSIGNED NOT NULL,
            reason VARCHAR(50) NOT NULL,
            description TEXT NULL,
            status ENUM('pending','reviewed','resolved','rejected') DEFAULT 'pending',
            reviewed_by BIGINT UNSIGNED NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            reviewed_at DATETIME NULL,
            UNIQUE KEY uq_report (reporter_id, reported_type, reported_id),
            KEY idx_status (status)
        ) ENGINE=InnoDB {$c};";

        /* 8 */ $tables[] = "CREATE TABLE {$p}user_library (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            novel_id BIGINT UNSIGNED NOT NULL,
            list_type ENUM('reading','plan','completed','dropped','on_hold') NOT NULL,
            last_chapter_id BIGINT UNSIGNED NULL,
            progress SMALLINT UNSIGNED DEFAULT 0,
            added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_lib (user_id, novel_id),
            KEY idx_user_list (user_id, list_type)
        ) ENGINE=InnoDB {$c};";

        /* 9 */ $tables[] = "CREATE TABLE {$p}reading_history (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            chapter_id BIGINT UNSIGNED NOT NULL,
            novel_id BIGINT UNSIGNED NOT NULL,
            read_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            reading_time_sec INT UNSIGNED DEFAULT 0,
            UNIQUE KEY uq_hist (user_id, chapter_id),
            KEY idx_user_date (user_id, read_at)
        ) ENGINE=InnoDB {$c};";

        /* 10 */ $tables[] = "CREATE TABLE {$p}novel_views (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            post_id BIGINT UNSIGNED NOT NULL,
            view_date DATE NOT NULL,
            views INT UNSIGNED DEFAULT 1,
            UNIQUE KEY uq_view (post_id, view_date),
            KEY idx_date (view_date)
        ) ENGINE=InnoDB {$c};";

        /* 11 */ $tables[] = "CREATE TABLE {$p}user_coins (
            user_id BIGINT UNSIGNED PRIMARY KEY,
            balance INT UNSIGNED DEFAULT 0,
            total_earned INT UNSIGNED DEFAULT 0,
            total_spent INT UNSIGNED DEFAULT 0,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB {$c};";

        /* 12 */ $tables[] = "CREATE TABLE {$p}coin_transactions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            amount INT NOT NULL,
            type VARCHAR(30) NOT NULL,
            reference_id BIGINT UNSIGNED NULL,
            description VARCHAR(300) NULL,
            balance_after INT UNSIGNED NOT NULL,
            expires_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user (user_id, created_at),
            KEY idx_expires (expires_at)
        ) ENGINE=InnoDB {$c};";

        /* 13 */ $tables[] = "CREATE TABLE {$p}chapter_purchases (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            chapter_id BIGINT UNSIGNED NOT NULL,
            novel_id BIGINT UNSIGNED NOT NULL,
            coins_spent INT UNSIGNED NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_purchase (user_id, chapter_id),
            KEY idx_novel (novel_id)
        ) ENGINE=InnoDB {$c};";

        /* 14 */ $tables[] = "CREATE TABLE {$p}author_earnings (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            author_id BIGINT UNSIGNED NOT NULL,
            novel_id BIGINT UNSIGNED NOT NULL,
            chapter_id BIGINT UNSIGNED NULL,
            type ENUM('chapter_sale','banner_revenue','daily_highlight') NOT NULL,
            amount DECIMAL(12,0) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_author (author_id, created_at),
            KEY idx_novel (novel_id)
        ) ENGINE=InnoDB {$c};";

        /* 15 */ $tables[] = "CREATE TABLE {$p}author_payouts (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            author_id BIGINT UNSIGNED NOT NULL,
            amount DECIMAL(12,0) NOT NULL,
            status ENUM('pending','processing','completed','cancelled') DEFAULT 'pending',
            bank_info TEXT NOT NULL,
            admin_note TEXT NULL,
            requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            processed_at DATETIME NULL,
            processed_by BIGINT UNSIGNED NULL,
            KEY idx_author (author_id),
            KEY idx_status (status)
        ) ENGINE=InnoDB {$c};";

        /* 16 */ $tables[] = "CREATE TABLE {$p}polls (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(300) NOT NULL,
            description TEXT NULL,
            type ENUM('single','multiple') DEFAULT 'single',
            status ENUM('active','closed') DEFAULT 'active',
            end_date DATETIME NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB {$c};";

        /* 17 */ $tables[] = "CREATE TABLE {$p}poll_options (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            poll_id BIGINT UNSIGNED NOT NULL,
            option_text VARCHAR(300) NOT NULL,
            votes_count INT UNSIGNED DEFAULT 0,
            KEY idx_poll (poll_id)
        ) ENGINE=InnoDB {$c};";

        /* 18 */ $tables[] = "CREATE TABLE {$p}poll_votes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            poll_id BIGINT UNSIGNED NOT NULL,
            option_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_vote (poll_id, user_id)
        ) ENGINE=InnoDB {$c};";

        /* 19 */ $tables[] = "CREATE TABLE {$p}quizzes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(300) NOT NULL,
            novel_id BIGINT UNSIGNED NULL,
            type ENUM('manual','daily_auto') DEFAULT 'manual',
            status ENUM('draft','active','finished') DEFAULT 'draft',
            time_per_question TINYINT UNSIGNED DEFAULT 20,
            reward_1st INT UNSIGNED DEFAULT 10,
            reward_2nd INT UNSIGNED DEFAULT 5,
            reward_3rd INT UNSIGNED DEFAULT 3,
            reward_participate INT UNSIGNED DEFAULT 1,
            start_at DATETIME NULL,
            end_at DATETIME NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB {$c};";

        /* 20 */ $tables[] = "CREATE TABLE {$p}quiz_questions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            quiz_id BIGINT UNSIGNED NOT NULL,
            question TEXT NOT NULL,
            options JSON NOT NULL,
            correct_option TINYINT UNSIGNED NOT NULL,
            sort_order SMALLINT UNSIGNED DEFAULT 0,
            KEY idx_quiz (quiz_id, sort_order)
        ) ENGINE=InnoDB {$c};";

        /* 21 */ $tables[] = "CREATE TABLE {$p}quiz_attempts (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            quiz_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            score SMALLINT UNSIGNED DEFAULT 0,
            total_questions SMALLINT UNSIGNED NOT NULL,
            time_taken INT UNSIGNED DEFAULT 0,
            coins_earned INT UNSIGNED DEFAULT 0,
            rank_position SMALLINT UNSIGNED NULL,
            started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            finished_at DATETIME NULL,
            UNIQUE KEY uq_attempt (quiz_id, user_id),
            KEY idx_quiz_score (quiz_id, score)
        ) ENGINE=InnoDB {$c};";

        /* 22 */ $tables[] = "CREATE TABLE {$p}quiz_answers (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            attempt_id BIGINT UNSIGNED NOT NULL,
            question_id BIGINT UNSIGNED NOT NULL,
            selected_option TINYINT UNSIGNED NULL,
            is_correct TINYINT DEFAULT 0,
            time_spent SMALLINT UNSIGNED DEFAULT 0,
            KEY idx_attempt (attempt_id)
        ) ENGINE=InnoDB {$c};";

        /* 23 */ $tables[] = "CREATE TABLE {$p}discussion_rooms (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            novel_id BIGINT UNSIGNED NOT NULL,
            is_active TINYINT DEFAULT 1,
            is_locked TINYINT DEFAULT 0,
            pinned_message_id BIGINT UNSIGNED NULL,
            total_messages BIGINT UNSIGNED DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_novel (novel_id)
        ) ENGINE=InnoDB {$c};";

        /* 24 */ $tables[] = "CREATE TABLE {$p}discussion_messages (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            room_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            message TEXT NOT NULL,
            msg_type ENUM('text','sticker','gif','system','poll') DEFAULT 'text',
            is_spoiler TINYINT DEFAULT 0,
            reply_to BIGINT UNSIGNED NULL,
            extra_data JSON NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            KEY idx_room (room_id, id),
            KEY idx_expires (expires_at)
        ) ENGINE=InnoDB {$c};";

        /* 25 */ $tables[] = "CREATE TABLE {$p}discussion_mutes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            room_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            muted_by BIGINT UNSIGNED NOT NULL,
            reason VARCHAR(200) NULL,
            muted_until DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_mute (room_id, user_id)
        ) ENGINE=InnoDB {$c};";

        /* 26 */ $tables[] = "CREATE TABLE {$p}story_predictions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            chapter_id BIGINT UNSIGNED NOT NULL,
            novel_id BIGINT UNSIGNED NOT NULL,
            author_id BIGINT UNSIGNED NOT NULL,
            question TEXT NOT NULL,
            options JSON NOT NULL,
            correct_option TINYINT NULL,
            status ENUM('active','resolved','expired') DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            resolved_at DATETIME NULL,
            KEY idx_chapter (chapter_id),
            KEY idx_status (status)
        ) ENGINE=InnoDB {$c};";

        /* 27 */ $tables[] = "CREATE TABLE {$p}prediction_votes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            prediction_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            selected_option TINYINT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_pvote (prediction_id, user_id),
            KEY idx_pred (prediction_id)
        ) ENGINE=InnoDB {$c};";

        /* 28 */ $tables[] = "CREATE TABLE {$p}author_banners (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            author_id BIGINT UNSIGNED NOT NULL,
            novel_id BIGINT UNSIGNED NOT NULL,
            banner_image VARCHAR(500) NOT NULL,
            banner_link VARCHAR(500) NOT NULL,
            position ENUM('above','between','both') DEFAULT 'above',
            status ENUM('pending','approved','rejected','expired','deleted') DEFAULT 'pending',
            admin_note TEXT NULL,
            impressions INT UNSIGNED DEFAULT 0,
            clicks INT UNSIGNED DEFAULT 0,
            revenue DECIMAL(12,0) DEFAULT 0,
            submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            approved_at DATETIME NULL,
            expires_at DATETIME NULL,
            KEY idx_author (author_id),
            KEY idx_novel_status (novel_id, status),
            KEY idx_expires (expires_at)
        ) ENGINE=InnoDB {$c};";

        /* 29 */ $tables[] = "CREATE TABLE {$p}user_achievements (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            achievement_key VARCHAR(50) NOT NULL,
            unlocked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_ach (user_id, achievement_key),
            KEY idx_user (user_id)
        ) ENGINE=InnoDB {$c};";

        /* 30 */ $tables[] = "CREATE TABLE {$p}email_queue (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            to_email VARCHAR(200) NOT NULL,
            to_user_id BIGINT UNSIGNED NULL,
            subject VARCHAR(300) NOT NULL,
            body TEXT NOT NULL,
            status ENUM('pending','sent','failed') DEFAULT 'pending',
            attempts TINYINT DEFAULT 0,
            scheduled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME NULL,
            error_msg VARCHAR(500) NULL,
            KEY idx_status (status, scheduled_at)
        ) ENGINE=InnoDB {$c};";

        foreach ($tables as $sql) {
            dbDelta($sql);
        }
    }

    /* ═══ DEFAULT OPTIONS ═══ */
    private function set_default_options(): void {
        $defaults = [
            'novel_active_modules' => [
                'auth' => 1, 'users' => 1, 'novels' => 1, 'chapters' => 1,
                'comments' => 1, 'ratings' => 1, 'social' => 1, 'coins' => 1,
                'library' => 1, 'search' => 1, 'rankings' => 1, 'reports' => 1,
                'polls' => 0, 'quiz' => 0, 'discussions' => 0,
                'predictions' => 0, 'author_banners' => 0,
                'achievements' => 1, 'seo' => 1, 'api' => 1,
                'email_queue' => 1, 'cron' => 1,
                'user_writing' => 1, 'dark_mode' => 1,
                'ambient_music' => 0, 'tts' => 0, 'maintenance' => 0,
            ],
            'novel_homepage_sections' => [
                ['key' => 'admin_banner',     'active' => 1, 'order' => 1],
                ['key' => 'hero_slider',      'active' => 1, 'order' => 2],
                ['key' => 'continue_reading', 'active' => 1, 'order' => 3],
                ['key' => 'daily_highlight',  'active' => 1, 'order' => 4],
                ['key' => 'trending',         'active' => 1, 'order' => 5],
                ['key' => 'active_quiz',      'active' => 1, 'order' => 6],
                ['key' => 'latest_updates',   'active' => 1, 'order' => 7],
                ['key' => 'popular_novels',   'active' => 1, 'order' => 8],
                ['key' => 'newest_novels',    'active' => 1, 'order' => 9],
                ['key' => 'weekly_challenge', 'active' => 1, 'order' => 10],
                ['key' => 'top_authors',      'active' => 1, 'order' => 11],
                ['key' => 'latest_comments',  'active' => 1, 'order' => 12],
                ['key' => 'active_poll',      'active' => 1, 'order' => 13],
                ['key' => 'mood_filter',      'active' => 1, 'order' => 14],
            ],
            'novel_settings' => [
                'min_comment_length'    => 10,
                'max_comment_length'    => 1000,
                'comment_edit_time'     => 15,
                'bad_words'             => '',
                'user_writing'          => true,
                'coin_expiry_days'      => 0,
                'vip_chapter_price'     => 5,
                'discussion_msg_ttl'    => 48,
                'discussion_poll_int'   => 5,
                'banner_duration'       => 30,
                'banner_click_rate'     => 1000,
                'quiz_time_per_q'       => 20,
                'email_batch_size'      => 20,
                'email_batch_interval'  => 60,
                'default_age_rating'    => 'all',
                'rules_page_id'         => 0,
                'rules_comment_page_id' => 0,
                'social_telegram'       => '',
                'social_instagram'      => '',
                'social_twitter'        => '',
            ],
            'novel_admin_banner'  => ['active' => false, 'text' => '', 'color' => 'info', 'link' => ''],
            'novel_maintenance'   => ['active' => false, 'message' => '', 'eta' => ''],
        ];

        foreach ($defaults as $key => $val) {
            if (get_option($key) === false) {
                update_option($key, $val, true);
            }
        }
    }

    /* ═══ CREATE PAGES ═══ */
    private function create_pages(): void {
        $pages = [
            'novel_page_login'     => ['login',     'ورود',      'page-login.php'],
            'novel_page_register'  => ['register',  'ثبت‌نام',   'page-register.php'],
            'novel_page_dashboard' => ['dashboard', 'داشبورد',   'page-dashboard.php'],
        ];

        foreach ($pages as $opt => [$slug, $title, $tpl]) {
            $existing = get_option($opt, 0);
            if ($existing && get_post_status($existing)) continue;

            $id = wp_insert_post([
                'post_title'   => $title,
                'post_name'    => $slug,
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_content' => '',
                'meta_input'   => ['_wp_page_template' => $tpl],
            ], true);

            if (!is_wp_error($id)) {
                update_option($opt, $id);
            }
        }
    }

    /* ═══ SEED TAXONOMIES ═══ */
    public function maybe_seed(): void {
        if (!get_option('novel_needs_seed')) return;
        if (!taxonomy_exists('genre')) return; // ماژول novels هنوز لود نشده

        $genres = [
            'اکشن','فانتزی','ماجراجویی','عاشقانه','کمدی','درام','وحشت',
            'رازآلود','علمی‌تخیلی','اسلایس‌آف‌لایف','ورزشی','مکانیکال',
            'روان‌شناختی','تاریخی','هارم','ایسکای','تراژدی','ابرطبیعی',
        ];
        foreach ($genres as $g) {
            if (!term_exists($g, 'genre')) wp_insert_term($g, 'genre');
        }

        $tags = [
            'OP MC','سیستمی','تناسخ','کالتیویشن','آکادمی','دانجن','برج',
            'المان بازی','بازگشت','جادو','شمشیر','تاریک','انتقام',
            'پادشاهی','هیولا','اژدها','زندگی دوباره','چیت',
        ];
        foreach ($tags as $t) {
            if (!term_exists($t, 'novel_tag')) wp_insert_term($t, 'novel_tag');
        }

        if (taxonomy_exists('novel_status')) {
            $statuses = ['در حال انتشار','تکمیل‌شده','متوقف','رهاشده'];
            foreach ($statuses as $s) {
                if (!term_exists($s, 'novel_status')) wp_insert_term($s, 'novel_status');
            }
        }

        delete_option('novel_needs_seed');
    }

    /* ═══ DB VERSION CHECK ═══ */
    public function check_db_version(): void {
        $current = get_option('novel_db_version', '0');
        if ($current !== NOVEL_DB_VERSION) {
            $this->create_tables();
            update_option('novel_db_version', NOVEL_DB_VERSION);
        }
    }

    /* ═══ MAINTENANCE MODE ═══ */
    public function maintenance_mode(): void {
        $opts = get_option('novel_maintenance', []);
        if (empty($opts['active']) || current_user_can('manage_options')) return;
        status_header(503);
        header('Retry-After: 3600');
        $msg = $opts['message'] ?: 'سایت در حال به‌روزرسانی است...';
        $eta = $opts['eta'] ?? '';
        ?>
        <!DOCTYPE html>
        <html dir="rtl" lang="fa">
        <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <title>در دست تعمیر</title>
        <style>body{font-family:Tahoma,sans-serif;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#1a1a2e;color:#e8e8e8;text-align:center;margin:0}
        .box{max-width:480px;padding:40px}.icon{font-size:80px;margin-bottom:20px}h1{font-size:24px;margin-bottom:12px}p{color:#9ca3af;line-height:1.8}</style>
        </head><body><div class="box"><div class="icon">🔧</div><h1><?php echo esc_html($msg); ?></h1>
        <?php if ($eta): ?><p>زمان تقریبی: <?php echo esc_html($eta); ?></p><?php endif; ?>
        </div></body></html>
        <?php
        exit;
    }

    /* ═══ REDIRECT WP-LOGIN ═══ */
    public function maybe_redirect_wp_login(): void {
        if (!isset($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'wp-login.php') return;
        $action = $_GET['action'] ?? '';
        if (in_array($action, ['logout', 'postpass', 'lostpassword', 'rp', 'resetpass'], true)) return;
        wp_safe_redirect(home_url('/login/'));
        exit;
    }

    public function custom_login_url(string $url): string {
        return home_url('/login/');
    }

    public function update_last_active(string $login, \WP_User $user): void {
        update_user_meta($user->ID, 'novel_last_active', time());
    }

    /* ═══ STATIC HELPERS ═══ */
    public static function get_setting(string $key, mixed $default = ''): mixed {
        static $cache = null;
        if ($cache === null) {
            $cache = wp_cache_get('novel_settings_all');
            if ($cache === false) {
                $cache = get_option('novel_settings', []);
                wp_cache_set('novel_settings_all', $cache, '', HOUR_IN_SECONDS);
            }
        }
        return $cache[$key] ?? $default;
    }

    public static function is_module_active(string $key): bool {
        static $modules = null;
        $modules ??= get_option('novel_active_modules', []);
        return !empty($modules[$key]);
    }
}

Novel_Core::getInstance();