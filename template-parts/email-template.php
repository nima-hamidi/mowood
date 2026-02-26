<?php
/**
 * Shared HTML Email Template
 *
 * Variables expected:
 *   $email_title    (string) — عنوان ایمیل
 *   $email_body     (string) — محتوای HTML ایمیل
 *   $email_cta_text (string) — متن دکمه (اختیاری)
 *   $email_cta_url  (string) — لینک دکمه (اختیاری)
 */
defined('ABSPATH') || exit;

$site_name = get_bloginfo('name');
$email_title    = $email_title    ?? '';
$email_body     = $email_body     ?? '';
$email_cta_text = $email_cta_text ?? '';
$email_cta_url  = $email_cta_url  ?? '';
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html($email_title); ?></title>
<style>
body{font-family:Tahoma,Arial,sans-serif;background:#f5f5f7;margin:0;padding:20px;direction:rtl;-webkit-text-size-adjust:100%}
.ec{max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08)}
.eh{background:linear-gradient(135deg,#007aff,#af52de);padding:24px;text-align:center;color:#fff}
.eh h2{margin:0;font-size:20px;font-weight:700}
.eb{padding:24px;line-height:1.8;color:#333;font-size:15px}
.eb p{margin:0 0 12px}
.ea{display:inline-block;background:#007aff;color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-weight:600;margin:16px 0}
.ea:hover{background:#0066d6}
.ef{padding:16px 24px;background:#f9f9f9;text-align:center;font-size:12px;color:#999;border-top:1px solid #eee}
</style>
</head>
<body>
<div class="ec">
  <div class="eh">
    <h2><?php echo esc_html($email_title); ?></h2>
  </div>
  <div class="eb">
    <?php echo wp_kses_post($email_body); ?>
    <?php if ($email_cta_url): ?>
      <div style="text-align:center">
        <a href="<?php echo esc_url($email_cta_url); ?>" class="ea"><?php echo esc_html($email_cta_text ?: 'مشاهده'); ?></a>
      </div>
    <?php endif; ?>
  </div>
  <div class="ef">
    <?php echo esc_html($site_name); ?> — این ایمیل به‌صورت خودکار ارسال شده است.
    <br>
    <a href="<?php echo esc_url(home_url('/dashboard/?tab=settings')); ?>" style="color:#999">تنظیمات اعلان‌ها</a>
  </div>
</div>
</body>
</html>