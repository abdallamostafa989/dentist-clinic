<?php
require_once __DIR__ . '/../includes/functions.php';
ensure_admin();

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'الصفحة انتهت صلاحيتها، جرّب تاني.';
    } else {
        $user = trim((string) ($_POST['username'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $st = db()->prepare('SELECT * FROM admins WHERE username = ?');
        $st->execute([$user]);
        $admin = $st->fetch();
        if ($admin && password_verify($pass, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = ['id' => (int) $admin['id'], 'username' => $admin['username'], 'name' => $admin['name']];
            redirect('index.php');
        }
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
    }
}

$clinic = setting('clinic_name', 'عيادة سمايل كير');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تسجيل الدخول | <?= e($clinic) ?></title>
<meta name="robots" content="noindex">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/admin.css">
</head>
<body>
<div class="login-screen">
  <div class="login-card">
    <div class="login-brand">
      <span class="brand-mark">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c-2.3 0-3.4 1.2-5.2 1.2S3.2 2 3.2 6c0 3.2 1.5 4.8 1.8 8 .3 3.3.8 6 2 6s1.3-3.4 2-3.4S10.6 20 11.8 20s1.5-2.7 1.8-6c.3-3.2 1.8-4.8 1.8-8 0-4-1.8-4-3.6-4S14.3 2 12 2z"/></svg>
      </span>
      <span>
        <strong><?= e($clinic) ?></strong>
        <small>لوحة تحكم العيادة</small>
      </span>
    </div>

    <h1>تسجيل الدخول</h1>
    <p>الدخول للطبيب أو المسؤول عن العيادة فقط.</p>

    <?php if ($error): ?>
      <div class="login-error show"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php">
      <?= csrf_field() ?>
      <div class="field">
        <label for="username">اسم المستخدم</label>
        <input class="input" id="username" name="username" type="text" autocomplete="username" required>
      </div>
      <div class="field">
        <label for="password">كلمة المرور</label>
        <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary btn-block" type="submit">دخول</button>
    </form>

    <div class="login-hint">
      أول مرة تدخل؟ بيانات الدخول الافتراضية <b>admin</b> / <b>admin123</b> — غيّرها من إعدادات العيادة بعد الدخول.
    </div>
    <a class="login-back" href="../index.php">← رجوع لموقع العيادة</a>
  </div>
</div>
</body>
</html>
