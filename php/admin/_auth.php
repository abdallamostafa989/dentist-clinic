<?php
require_once __DIR__ . '/../includes/functions.php';
ensure_admin();
require_admin();

function admin_header($title, $active)
{
    $clinic = setting('clinic_name', 'مثال للأسنان');
    $items = [
        'dashboard'    => ['index.php', 'لوحة التحكم', '▦'],
        'appointments' => ['appointments.php', 'المواعيد', '🗓'],
        'register'     => ['register.php', 'سجل الكشف', '📋'],
        'services'     => ['services.php', 'الخدمات والأسعار', '🦷'],
        'hours'        => ['hours.php', 'ساعات العمل', '🕑'],
        'settings'     => ['settings.php', 'إعدادات العيادة', '⚙'],
    ];
    ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e($clinic) ?></title>
<meta name="robots" content="noindex">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/admin.css">
</head>
<body>
<div class="app show">
  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c-2.3 0-3.4 1.2-5.2 1.2S3.2 2 3.2 6c0 3.2 1.5 4.8 1.8 8 .3 3.3.8 6 2 6s1.3-3.4 2-3.4S10.6 20 11.8 20s1.5-2.7 1.8-6c.3-3.2 1.8-4.8 1.8-8 0-4-1.8-4-3.6-4S14.3 2 12 2z"/></svg>
      </span>
      <span>
        <strong><?= e($clinic) ?></strong>
        <small>لوحة التحكم</small>
      </span>
    </div>
    <nav class="side-nav">
      <?php foreach ($items as $key => $it): ?>
        <a href="<?= e($it[0]) ?>" style="text-decoration:none;">
          <button class="<?= $key === $active ? 'active' : '' ?>" style="width:100%;">
            <span class="ico"><?= $it[2] ?></span> <?= e($it[1]) ?>
          </button>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="../index.php" target="_blank" rel="noopener">↗ عرض الموقع</a>
      <a href="logout.php">→ تسجيل الخروج</a>
    </div>
  </aside>
  <main class="main">
    <div class="topbar">
      <div>
        <h1><?= e($title) ?></h1>
        <div class="sub"><?= e(fmt_date(date('Y-m-d'))) ?> — أهلاً <?= e(setting('doctor_name', '')) ?></div>
      </div>
      <div class="topbar-actions">
        <a class="btn btn-primary btn-sm" href="appointments.php?new=1">+ حجز موعد يدوي</a>
      </div>
    </div>
    <?php
    if (!empty($_SESSION['flash_ok'])) {
        echo '<div class="toast show" style="opacity:1;transform:none;position:static;margin-bottom:1rem;">' . e($_SESSION['flash_ok']) . '</div>';
        unset($_SESSION['flash_ok']);
    }
}

function admin_footer()
{
    ?>
  </main>
</div>
</body>
</html>
    <?php
}

function flash_ok($msg)
{
    $_SESSION['flash_ok'] = $msg;
}
