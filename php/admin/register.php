<?php
require_once __DIR__ . '/_auth.php';

/* ---------- تسجيل الحضور ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_check()) {
        flash_ok('الصفحة انتهت صلاحيتها، جرّب تاني.');
        redirect('register.php');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'];
    $map = ['done' => 'done', 'noshow' => 'noshow', 'undo' => 'confirmed'];
    if ($id && isset($map[$action])) {
        $st = db()->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $st->execute([$map[$action], $id]);
        flash_ok($action === 'done' ? 'تم تسجيل حضور المريض' : ($action === 'noshow' ? 'تم تسجيل إن المريض مجاش' : 'تم التراجع عن تسجيل الحضور'));
    }
    $q = http_build_query(['m' => $_POST['m'] ?? '', 'service' => $_POST['service'] ?? '', 'attend' => $_POST['attend'] ?? '']);
    redirect('register.php?' . $q);
}

/* ---------- الشهر والفلتر ---------- */
$month = $_GET['m'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));
$serviceFilter = (int) ($_GET['service'] ?? 0);
$attendFilter = $_GET['attend'] ?? '';

$where = ['a.appt_date BETWEEN ? AND ?'];
$params = [$start, $end];
if ($serviceFilter) {
    $where[] = 'a.service_id = ?';
    $params[] = $serviceFilter;
}

function attendance_of($a)
{
    if ($a['status'] === 'done') {
        return ['came', 'حضر', 'done'];
    }
    if ($a['status'] === 'noshow') {
        return ['missed', 'لم يحضر', 'noshow'];
    }
    if ($a['status'] === 'cancelled') {
        return ['cancelled', 'ملغي', 'cancelled'];
    }
    if ($a['appt_date'] < date('Y-m-d')) {
        return ['waiting', 'لسه مجاش', 'pending'];
    }
    return ['waiting', 'قادم', 'confirmed'];
}

$rows = appointments_query($where, $params, 'a.appt_date ASC, a.appt_time ASC', 2000);
if ($attendFilter !== '') {
    $rows = array_values(array_filter($rows, function ($a) use ($attendFilter) {
        return attendance_of($a)[0] === $attendFilter;
    }));
}

$servicesInMonth = appointments_query(['a.appt_date BETWEEN ? AND ?'], [$start, $end], 'a.appt_date ASC', 2000);
$usedServices = [];
foreach ($servicesInMonth as $r) {
    if ($r['service_id']) {
        $usedServices[(int) $r['service_id']] = $r['service_name'];
    }
}

/* ---------- تصدير Excel ---------- */
if (isset($_GET['export'])) {
    $filename = 'register-' . $month . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM عشان العربي يظهر صح في Excel
    fputcsv($out, ['الاسم', 'الموبايل', 'النوع', 'التاريخ', 'الوقت', 'الحضور', 'حالة الموعد', 'كود الحجز']);
    foreach ($rows as $a) {
        $att = attendance_of($a);
        fputcsv($out, [
            $a['name'],
            $a['phone'],
            $a['service_name'] ?: '—',
            $a['appt_date'],
            substr($a['appt_time'], 0, 5),
            $att[1],
            status_label($a['status']),
            $a['code'],
        ]);
    }
    fclose($out);
    exit;
}

/* ---------- الإحصائيات ---------- */
$total = count($rows);
$came = 0;
$missed = 0;
$checks = 0;
$follows = 0;
$patients = [];
foreach ($rows as $a) {
    $att = attendance_of($a);
    if ($att[0] === 'came') {
        $came++;
    }
    if ($att[0] === 'missed') {
        $missed++;
    }
    if ($a['service_name'] === 'كشف') {
        $checks++;
    }
    if ($a['service_name'] === 'متابعة') {
        $follows++;
    }
    $patients[$a['phone']] = true;
}

$qs = function ($extra = []) use ($month, $serviceFilter, $attendFilter) {
    $base = ['m' => $month, 'service' => $serviceFilter ?: '', 'attend' => $attendFilter];
    return http_build_query(array_merge($base, $extra));
};

admin_header('سجل الكشف', 'register');
?>
<div class="panel">
  <div class="panel-head">
    <h2>سجل الكشف الشهري</h2>
    <form class="filters" method="get" action="register.php">
      <div class="field">
        <input class="input" type="month" name="m" value="<?= e($month) ?>" onchange="this.form.submit()">
      </div>
      <div class="field">
        <select class="select" name="service" onchange="this.form.submit()">
          <option value="">كل الخدمات</option>
          <?php foreach ($usedServices as $sid => $sname): ?>
            <option value="<?= (int) $sid ?>"<?= $serviceFilter === (int) $sid ? ' selected' : '' ?>><?= e($sname) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <select class="select" name="attend" onchange="this.form.submit()">
          <option value="">الكل</option>
          <option value="came"<?= $attendFilter === 'came' ? ' selected' : '' ?>>حضر</option>
          <option value="missed"<?= $attendFilter === 'missed' ? ' selected' : '' ?>>لم يحضر</option>
          <option value="waiting"<?= $attendFilter === 'waiting' ? ' selected' : '' ?>>لسه مجاش</option>
        </select>
      </div>
      <a class="btn btn-primary btn-sm" href="register.php?<?= e($qs(['export' => 1])) ?>">تحميل Excel</a>
      <a class="btn btn-ghost btn-sm" href="register.php?<?= e($qs()) ?>" onclick="window.print();return false;">طباعة السجل</a>
    </form>
  </div>
  <div class="panel-body">
    <div class="stats">
      <div class="stat-card accent"><div class="label">إجمالي الزيارات</div><div class="value"><?= ar_digits($total) ?> <small>زيارة</small></div></div>
      <div class="stat-card"><div class="label">كشف</div><div class="value"><?= ar_digits($checks) ?> <small>زيارة</small></div></div>
      <div class="stat-card"><div class="label">متابعة</div><div class="value"><?= ar_digits($follows) ?> <small>زيارة</small></div></div>
      <div class="stat-card"><div class="label">حضر / لم يحضر</div><div class="value"><?= ar_digits($came) ?> <small>منهم <?= ar_digits($missed) ?> لم يحضر</small></div></div>
      <div class="stat-card"><div class="label">عدد المرضى</div><div class="value"><?= ar_digits(count($patients)) ?> <small>مريض</small></div></div>
    </div>
  </div>
  <div class="panel-body tight">
    <?php if (!$rows): ?>
      <div class="empty"><span class="big">📋</span>مفيش زيارات في الشهر ده</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>المريض</th><th>النوع</th><th>التاريخ</th><th>الوقت</th><th>الحضور</th><th>إجراءات</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $a): ?>
            <?php $att = attendance_of($a); ?>
            <tr>
              <td><div class="cell-name"><?= e($a['name']) ?></div><div class="cell-sub" dir="ltr"><?= e($a['phone']) ?></div></td>
              <td><?= e($a['service_name'] ?: '—') ?></td>
              <td class="nowrap"><?= e(fmt_date_short($a['appt_date'])) ?></td>
              <td class="nowrap"><?= fmt_time($a['appt_time']) ?></td>
              <td><span class="badge <?= e($att[2]) ?>"><?= e($att[1]) ?></span></td>
              <td>
                <div class="actions">
                  <form method="post" action="register.php" style="display:flex;gap:.3rem;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <input type="hidden" name="m" value="<?= e($month) ?>">
                    <input type="hidden" name="service" value="<?= $serviceFilter ?: '' ?>">
                    <input type="hidden" name="attend" value="<?= e($attendFilter) ?>">
                    <?php if ($a['status'] !== 'done'): ?>
                      <button class="icon-btn" name="action" value="done">حضر</button>
                    <?php endif; ?>
                    <?php if ($a['status'] !== 'noshow'): ?>
                      <button class="icon-btn" name="action" value="noshow">لم يحضر</button>
                    <?php endif; ?>
                    <?php if (in_array($a['status'], ['done', 'noshow'], true)): ?>
                      <button class="icon-btn" name="action" value="undo">تراجع</button>
                    <?php endif; ?>
                  </form>
                  <a class="icon-btn" href="appointments.php?edit=<?= (int) $a['id'] ?>" style="text-decoration:none;">تفاصيل</a>
                  <?php $wa = wa_appointment_link($a); if ($wa): ?><a class="icon-btn wa" href="<?= e($wa) ?>" target="_blank" rel="noopener">واتساب</a><?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php admin_footer(); ?>
