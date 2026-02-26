<?php
defined('ABSPATH') || exit;

/* ═══════════════════════════════════════
   تاریخ شمسی
   ═══════════════════════════════════════ */

function novel_jalali_date(string $format, ?int $timestamp = null): string {
    $ts = $timestamp ?? time();
    $d  = getdate($ts);
    [$jy, $jm, $jd] = novel_gregorian_to_jalali($d['year'], $d['mon'], $d['mday']);

    $months = ['','فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
               'مهر','آبان','آذر','دی','بهمن','اسفند'];

    $map = [
        'Y' => (string) $jy,
        'y' => substr((string) $jy, -2),
        'm' => str_pad($jm, 2, '0', STR_PAD_LEFT),
        'n' => (string) $jm,
        'd' => str_pad($jd, 2, '0', STR_PAD_LEFT),
        'j' => (string) $jd,
        'F' => $months[$jm] ?? '',
        'H' => date('H', $ts),
        'i' => date('i', $ts),
        's' => date('s', $ts),
    ];

    $result = strtr($format, $map);
    return novel_to_persian($result);
}

function novel_gregorian_to_jalali(int $gy, int $gm, int $gd): array {
    $g_dm = [0,31,59,90,120,151,181,212,243,273,304,334];
    $gy2  = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4)
          - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400)
          + $gd + $g_dm[$gm - 1];
    $jy   = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy  += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy  += intdiv($days - 1, 365);
        $days  = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

function novel_relative_time(int $timestamp): string {
    $diff = time() - $timestamp;
    if ($diff < 0) return novel_to_persian('لحظاتی بعد');

    return match (true) {
        $diff < 60        => 'لحظاتی پیش',
        $diff < 3600      => novel_to_persian(intdiv($diff, 60)) . ' دقیقه پیش',
        $diff < 86400     => novel_to_persian(intdiv($diff, 3600)) . ' ساعت پیش',
        $diff < 172800    => 'دیروز',
        $diff < 2592000   => novel_to_persian(intdiv($diff, 86400)) . ' روز پیش',
        default           => novel_jalali_date('j F Y', $timestamp),
    };
}

/* ═══════════════════════════════════════
   اعداد فارسی
   ═══════════════════════════════════════ */

function novel_to_persian(string|int $str): string {
    return str_replace(
        ['0','1','2','3','4','5','6','7','8','9'],
        ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],
        (string) $str
    );
}

function novel_format_number(int|float $number): string {
    return novel_to_persian(number_format((float) $number));
}

/* ═══════════════════════════════════════
   آواتار + تصاویر
   ═══════════════════════════════════════ */

function novel_get_avatar(int $user_id, int $size = 64): string {
    if (class_exists('Novel_Users')) {
        return Novel_Users::get_avatar($user_id, $size);
    }
    return get_avatar($user_id, $size, '', '', ['class' => 'nv-avatar', 'loading' => 'lazy']);
}

function novel_get_cover(int $post_id, string $size = 'novel-card'): string {
    if (has_post_thumbnail($post_id)) {
        return (string) get_the_post_thumbnail_url($post_id, $size);
    }
    return NOVEL_URI . '/assets/img/default-cover.jpg';
}

/* ═══════════════════════════════════════
   ماژول + تنظیمات
   ═══════════════════════════════════════ */

function novel_is_active(string $module): bool {
    return Novel_Core::is_module_active($module);
}

function novel_setting(string $key, mixed $default = ''): mixed {
    return Novel_Core::get_setting($key, $default);
}

/* ═══════════════════════════════════════
   لاگ
   ═══════════════════════════════════════ */

function novel_log(string $message, string $level = 'info', array $context = []): void {
    if (!defined('WP_DEBUG') || !WP_DEBUG) return;
    $ctx = $context ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    error_log(sprintf('[Novel %s] [%s] %s%s', NOVEL_VERSION, strtoupper($level), $message, $ctx));
}

/* ═══════════════════════════════════════
   امنیت
   ═══════════════════════════════════════ */

function novel_verify_nonce(string $action = 'novel_nonce'): void {
    if (!check_ajax_referer($action, 'nonce', false)) {
        wp_send_json_error(['msg' => 'درخواست نامعتبر'], 403);
    }
}

function novel_require_login(): void {
    if (!is_user_logged_in()) {
        wp_send_json_error(['msg' => 'لطفاً وارد شوید'], 401);
    }
}

function novel_require_verified(): void {
    novel_require_login();
    if (!get_user_meta(get_current_user_id(), 'email_verified', true)) {
        wp_send_json_error(['msg' => 'ایمیل تأیید نشده'], 403);
    }
}

function novel_rate_limit(string $key, int $max, int $window): void {
    $tk       = 'rl_' . md5($key);
    $attempts = (int) get_transient($tk);
    if ($attempts >= $max) {
        wp_send_json_error(['msg' => 'تعداد درخواست زیاد. کمی صبر کنید.'], 429);
    }
    set_transient($tk, $attempts + 1, $window);
}

/* ═══════════════════════════════════════
   شمارنده‌های cached
   ═══════════════════════════════════════ */

function novel_get_count(string $type, int $id): int {
    $key   = "novel_count_{$type}_{$id}";
    $count = get_transient($key);
    if ($count !== false) return (int) $count;

    global $wpdb;
    $count = match ($type) {
        'comments' => (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_post_ID=%d AND comment_approved='1'", $id
        )),
        'chapters' => (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='chapter' AND post_status='publish' AND post_parent=%d", $id
        )),
        'followers' => (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}follows WHERE follow_type='novel' AND follow_target_id=%d", $id
        )),
        'user_followers' => (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}follows WHERE follow_type='user' AND follow_target_id=%d", $id
        )),
        'views' => (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(views),0) FROM {$wpdb->prefix}novel_views WHERE post_id=%d", $id
        )),
        default => 0,
    };

    set_transient($key, $count, HOUR_IN_SECONDS);
    return $count;
}

function novel_invalidate_count(string $type, int $id): void {
    delete_transient("novel_count_{$type}_{$id}");
}

/* ═══════════════════════════════════════
   صفحه‌بندی
   ═══════════════════════════════════════ */

function novel_get_pagination_args(int $per_page = 20): array {
    $paged  = max(1, absint($_GET['pg'] ?? get_query_var('paged', 1)));
    $offset = ($paged - 1) * $per_page;
    return ['paged' => $paged, 'offset' => $offset, 'per_page' => $per_page];
}

/* ═══════════════════════════════════════
   Sanitize
   ═══════════════════════════════════════ */

function novel_sanitize_content(string $text): string {
    $clean = wp_kses($text, [
        'a'      => ['href' => [], 'title' => [], 'rel' => []],
        'strong' => [], 'em' => [], 'br' => [], 'p' => [],
        'span'   => ['class' => []],
    ]);
    // حداکثر ۲ لینک
    if (substr_count($clean, '<a ') > 2) {
        $clean = preg_replace('/<a [^>]+>(.*?)<\/a>/i', '$1', $clean, substr_count($clean, '<a ') - 2);
    }
    // nofollow ugc
    $clean = preg_replace('/<a /', '<a rel="nofollow ugc" ', $clean);
    return $clean;
}

function novel_strip_bad_words(string $text): string {
    $words = array_filter(explode("\n", novel_setting('bad_words', '')));
    if (empty($words)) return $text;
    return str_ireplace($words, array_fill(0, count($words), '***'), $text);
}

/* ═══════════════════════════════════════
   آیکون اعلان‌ها
   ═══════════════════════════════════════ */

function novel_notification_icon(string $type): string {
    return match ($type) {
        'new_chapter'       => '📖',
        'comment_reply'     => '💬',
        'comment_like'      => '👍',
        'mention'           => '📣',
        'novel_approved'    => '✅',
        'novel_rejected'    => '❌',
        'system'            => '📢',
        'report_result'     => '🚩',
        'new_follower'      => '👥',
        'author_review'     => '⭐',
        'quiz_result'       => '🏆',
        'achievement'       => '🎖',
        'prediction_result' => '🔮',
        'banner_approved'   => '🖼',
        'banner_rejected'   => '🖼',
        'banner_expiring'   => '⏰',
        'payout_completed'  => '💰',
        'weekly_challenge'  => '🎯',
        default             => '🔔',
    };
}