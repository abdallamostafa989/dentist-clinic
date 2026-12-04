<?php
require_once __DIR__ . '/includes/site.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
if (!csrf_check()) {
    $_SESSION['flash_error'] = 'الصفحة انتهت صلاحيتها، جرّب تحجز تاني.';
    redirect('index.php');
}

$error = null;
$result = add_appointment($_POST, $error);

if (!$result) {
    $_SESSION['flash_error'] = $error;
    $q = http_build_query([
        'service' => (int) ($_POST['service_id'] ?? 0),
        'date'    => $_POST['date'] ?? '',
    ]);
    redirect('index.php?' . $q . '#booking');
}

$appointment = find_appointment($result['id']);
$service = get_service($appointment['service_id']);
$currency = setting('currency', 'ج.م');
site_header('تم الحجز | ' . setting('clinic_name', 'عيادة سمايل كير'));
?>
<section class="section booking" style="min-height:70vh;">
  <div class="container" style="max-width:640px;">
    <div class="booking-shell" style="grid-template-columns:1fr;">
      <div class="booking-body">
        <div class="success-panel show">
          <div class="success-ico">✓</div>
          <h3>تم حجز الموعد بنجاح</h3>
          <p>احتفظ بكود الحجز ده، وهنكلمك على رقمك لتأكيد الموعد.</p>
          <div class="code-chip"><?= e($appointment['code']) ?></div>
          <div class="summary-box">
            <div><span>الاسم</span><span><?= e($appointment['name']) ?></span></div>
            <div><span>الخدمة</span><span><?= e($service['name'] ?? '') ?></span></div>
            <div><span>اليوم</span><span><?= e(fmt_date($appointment['appt_date'])) ?></span></div>
            <div><span>الوقت</span><span><?= fmt_time($appointment['appt_time']) ?></span></div>
            <div><span>السعر التقديري</span><span><?= money($service['price'] ?? 0) ?> <?= e($currency) ?></span></div>
          </div>
          <a class="btn btn-ghost" href="index.php">حجز موعد تاني</a>
        </div>
      </div>
    </div>
  </div>
</section>
<?php site_footer(); ?>
