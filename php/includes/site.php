<?php
require_once __DIR__ . '/functions.php';

function site_header($title = null)
{
    $clinic = setting('clinic_name', 'عيادة سمايل كير');
    $tagline = setting('tagline', 'أسنان صحية وابتسامة تفرق');
    $phone = setting('phone', '0100 000 0000');
    $title = $title ?: ($clinic . ' | حجز موعد أونلاين');
    ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="index.php">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c-2.3 0-3.4 1.2-5.2 1.2S3.2 2 3.2 6c0 3.2 1.5 4.8 1.8 8 .3 3.3.8 6 2 6s1.3-3.4 2-3.4S10.6 20 11.8 20s1.5-2.7 1.8-6c.3-3.2 1.8-4.8 1.8-8 0-4-1.8-4-3.6-4S14.3 2 12 2z"/></svg>
      </span>
      <span>
        <span><?= e($clinic) ?></span>
        <small><?= e($tagline) ?></small>
      </span>
    </a>
    <nav class="nav">
      <a href="index.php">الرئيسية</a>
      <a href="index.php#services">الخدمات</a>
      <a href="index.php#about">عن العيادة</a>
      <a href="index.php#hours">المواعيد</a>
      <a href="index.php#booking">احجز</a>
    </nav>
    <div class="header-actions">
      <a class="header-phone" href="tel:<?= e(str_replace(' ', '', $phone)) ?>"><?= e($phone) ?></a>
      <a class="btn btn-primary btn-sm" href="index.php#booking">احجز موعد</a>
    </div>
  </div>
</header>
<main>
<?php
}

function site_footer()
{
    $clinic = setting('clinic_name', 'عيادة سمايل كير');
    $phone = setting('phone', '0100 000 0000');
    $email = setting('email', 'info@smilecare.clinic');
    $address = setting('address', '١٢ شارع ٩، المعادي، القاهرة');
    ?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="brand" style="color:#fff;margin-bottom:.8rem;">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c-2.3 0-3.4 1.2-5.2 1.2S3.2 2 3.2 6c0 3.2 1.5 4.8 1.8 8 .3 3.3.8 6 2 6s1.3-3.4 2-3.4S10.6 20 11.8 20s1.5-2.7 1.8-6c.3-3.2 1.8-4.8 1.8-8 0-4-1.8-4-3.6-4S14.3 2 12 2z"/></svg>
          </span>
          <span><span><?= e($clinic) ?></span><small style="color:rgba(255,255,255,.55)"><?= e(setting('tagline', '')) ?></small></span>
        </div>
        <p style="color:rgba(255,255,255,.62);font-size:.9rem;max-width:22rem;">
          عيادة متخصصة في طب وتجميل الأسنان، بحجز أونلاين وتأكيد فوري.
        </p>
      </div>
      <div>
        <h4>روابط سريعة</h4>
        <ul class="footer-list">
          <li><a href="index.php#services">الخدمات</a></li>
          <li><a href="index.php#about">عن العيادة</a></li>
          <li><a href="index.php#hours">مواعيد العمل</a></li>
          <li><a href="index.php#booking">حجز موعد</a></li>
        </ul>
      </div>
      <div>
        <h4>تواصل</h4>
        <ul class="footer-list">
          <li><a href="tel:<?= e(str_replace(' ', '', $phone)) ?>"><?= e($phone) ?></a></li>
          <li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
          <li><?= e($address) ?></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= ar_digits(date('Y')) ?> <?= e($clinic) ?> — كل الحقوق محفوظة.</span>
      <a href="admin/login.php">لوحة تحكم العيادة</a>
    </div>
  </div>
</footer>
</body>
</html>
<?php
}
