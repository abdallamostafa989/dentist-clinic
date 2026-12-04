<?php
require_once __DIR__ . '/_auth.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'الصفحة انتهت صلاحيتها، جرّب تاني.';
    } elseif (($_POST['action'] ?? '') === 'clinic') {
        $fields = ['clinic_name', 'tagline', 'doctor_name', 'doctor_title', 'phone', 'whatsapp', 'email', 'address', 'currency'];
        foreach ($fields as $f) {
            save_setting($f, trim((string) ($_POST[$f] ?? '')));
        }
        flash_ok('تم حفظ بيانات العيادة');
        redirect('settings.php');
    } elseif (($_POST['action'] ?? '') === 'creds') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $admin = current_admin();
        if (mb_strlen($username) < 3) {
            $error = 'اسم المستخدم قصير.';
        } elseif ($pass !== '' && mb_strlen($pass) < 6) {
            $error = 'كلمة المرور لازم ٦ حروف على الأقل.';
        } else {
            if ($pass !== '') {
                $st = db()->prepare('UPDATE admins SET username = ?, password_hash = ? WHERE id = ?');
                $st->execute([$username, password_hash($pass, PASSWORD_DEFAULT), $admin['id']]);
            } else {
                $st = db()->prepare('UPDATE admins SET username = ? WHERE id = ?');
                $st->execute([$username, $admin['id']]);
            }
            $_SESSION['admin']['username'] = $username;
            flash_ok('تم حفظ بيانات الدخول');
            redirect('settings.php');
        }
    }
}

admin_header('إعدادات العيادة', 'settings');
if ($error) {
    echo '<div class="login-error show" style="margin-bottom:1rem;">' . e($error) . '</div>';
}
?>
<div class="panel">
  <div class="panel-head"><h2>بيانات العيادة</h2></div>
  <div class="panel-body">
    <form method="post" action="settings.php" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="clinic">
      <div class="field">
        <label>اسم العيادة</label>
        <input class="input" name="clinic_name" value="<?= e(setting('clinic_name')) ?>">
      </div>
      <div class="field">
        <label>الجملة التعريفية</label>
        <input class="input" name="tagline" value="<?= e(setting('tagline')) ?>">
      </div>
      <div class="field">
        <label>اسم الطبيب</label>
        <input class="input" name="doctor_name" value="<?= e(setting('doctor_name')) ?>">
      </div>
      <div class="field">
        <label>التخصص</label>
        <input class="input" name="doctor_title" value="<?= e(setting('doctor_title')) ?>">
      </div>
      <div class="field">
        <label>رقم التليفون</label>
        <input class="input" name="phone" value="<?= e(setting('phone')) ?>" inputmode="tel">
      </div>
      <div class="field">
        <label>رقم واتساب (دولي)</label>
        <input class="input" name="whatsapp" value="<?= e(setting('whatsapp')) ?>" inputmode="tel">
      </div>
      <div class="field">
        <label>الإيميل</label>
        <input class="input" name="email" type="email" value="<?= e(setting('email')) ?>">
      </div>
      <div class="field">
        <label>العنوان</label>
        <input class="input" name="address" value="<?= e(setting('address')) ?>">
      </div>
      <div class="field">
        <label>العملة</label>
        <input class="input" name="currency" value="<?= e(setting('currency', 'ج.م')) ?>">
      </div>
      <div class="full">
        <button class="btn btn-primary" type="submit">حفظ البيانات</button>
      </div>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2>بيانات الدخول</h2></div>
  <div class="panel-body">
    <form method="post" action="settings.php" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="creds">
      <div class="field">
        <label>اسم المستخدم</label>
        <input class="input" name="username" value="<?= e(current_admin()['username']) ?>" autocomplete="username">
      </div>
      <div class="field">
        <label>كلمة مرور جديدة <span class="hint">(اتركها فاضية لو مش عايز تغيرها)</span></label>
        <input class="input" name="password" type="password" autocomplete="new-password">
      </div>
      <div class="full">
        <button class="btn btn-primary" type="submit">حفظ بيانات الدخول</button>
      </div>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2>معلومات السيرفر</h2></div>
  <div class="panel-body">
    <p class="hint">
      النسخة دي بتشتغل على PHP + MySQL، وكل البيانات محفوظة في قاعدة البيانات، يعني الحجز من أي جهاز بيظهر
      في لوحة التحكم على طول. قاعدة البيانات اسمها <code><?= e(DB_NAME) ?></code>.
    </p>
  </div>
</div>
<?php admin_footer(); ?>
