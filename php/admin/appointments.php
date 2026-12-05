<?php
require_once __DIR__ . '/_auth.php';

$statuses = status_list();
$back = $_POST['back'] ?? ($_GET['back'] ?? 'appointments.php');

/* ---------- إجراءات ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_check()) {
        flash_ok('الصفحة انتهت صلاحيتها، جرّب تاني.');
        redirect('appointments.php');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'];
    $appt = find_appointment($id);

    if ($appt) {
        if ($action === 'delete') {
            $st = db()->prepare('DELETE FROM appointments WHERE id = ?');
            $st->execute([$id]);
            flash_ok('تم حذف الموعد ' . $appt['code']);
        } elseif (in_array($action, ['confirm', 'done', 'cancel', 'pending'], true)) {
            $map = ['confirm' => 'confirmed', 'done' => 'done', 'cancel' => 'cancelled', 'pending' => 'pending'];
            $st = db()->prepare('UPDATE appointments SET status = ? WHERE id = ?');
            $st->execute([$map[$action], $id]);
            flash_ok('تم تحديث حالة الموعد ' . $appt['code']);
        }
    }
    redirect(strpos($back, 'index.php') === 0 ? $back : 'appointments.php');
}

/* ---------- حفظ (إضافة أو تعديل) ---------- */
$formError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    if (!csrf_check()) {
        $formError = 'الصفحة انتهت صلاحيتها، جرّب تاني.';
    } else {
        $editId = (int) ($_POST['edit_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = normalize_phone($_POST['phone'] ?? '');
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $date = (string) ($_POST['date'] ?? '');
        $time = (string) ($_POST['time'] ?? '');
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $status = $_POST['status'] ?? 'pending';
        $service = get_service($serviceId);

        if (mb_strlen($name) < 3) {
            $formError = 'اكتب اسم المريض.';
        } elseif (!phone_valid($phone)) {
            $formError = 'رقم الموبايل مش صحيح.';
        } elseif (!$service) {
            $formError = 'اختار الخدمة.';
        } elseif (!in_array($time, slots_for($date, $serviceId, $editId), true)) {
            $formError = 'الوقت ده مش متاح، اختار وقت تاني.';
        } else {
            if ($editId) {
                $st = db()->prepare('UPDATE appointments SET name = ?, phone = ?, service_id = ?, appt_date = ?, appt_time = ?, duration = ?, notes = ?, status = ? WHERE id = ?');
                $st->execute([$name, $phone, $serviceId, $date, $time, (int) $service['duration'], $notes, $status, $editId]);
                flash_ok('تم حفظ التعديلات');
            } else {
                $res = add_appointment([
                    'name' => $name, 'phone' => $phone, 'service_id' => $serviceId,
                    'date' => $date, 'time' => $time, 'notes' => $notes, 'status' => $status,
                ], $err);
                if (!$res) {
                    $formError = $err;
                } else {
                    flash_ok('تم حجز الموعد ' . $res['code']);
                }
            }
            if (!$formError) {
                redirect('appointments.php');
            }
        }
    }
}

/* ---------- نموذج الإضافة/التعديل ---------- */
$editing = null;
if (!empty($_GET['edit'])) {
    $editing = find_appointment((int) $_GET['edit']);
}
$showForm = $editing || !empty($_GET['new']) || $formError;

$services = all_services(true);
$f = [
    'name'       => $_POST['name'] ?? ($editing['name'] ?? ''),
    'phone'      => $_POST['phone'] ?? ($editing['phone'] ?? ''),
    'service_id' => (int) ($_POST['service_id'] ?? ($editing['service_id'] ?? ($services[0]['id'] ?? 0))),
    'date'       => $_POST['date'] ?? ($editing['appt_date'] ?? next_open_date()),
    'time'       => $_POST['time'] ?? ($editing['appt_time'] ?? ''),
    'notes'      => $_POST['notes'] ?? ($editing['notes'] ?? ''),
    'status'     => $_POST['status'] ?? ($editing['status'] ?? 'confirmed'),
];

/* ---------- الفلتر ---------- */
$range = $_GET['range'] ?? 'today';
$statusFilter = $_GET['status'] ?? '';
$q = trim((string) ($_GET['q'] ?? ''));
$today = date('Y-m-d');

$where = [];
$params = [];
if ($range === 'today') {
    $where[] = 'a.appt_date = ?';
    $params[] = $today;
} elseif ($range === 'tomorrow') {
    $where[] = 'a.appt_date = ?';
    $params[] = date('Y-m-d', strtotime('+1 day'));
} elseif ($range === 'week') {
    $where[] = 'a.appt_date BETWEEN ? AND ?';
    $params[] = $today;
    $params[] = date('Y-m-d', strtotime('+7 day'));
}
if ($statusFilter && isset($statuses[$statusFilter])) {
    $where[] = 'a.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $where[] = '(a.name LIKE ? OR a.phone LIKE ? OR a.code LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$rows = appointments_query($where, $params);

admin_header('المواعيد', 'appointments');

if ($formError) {
    echo '<div class="login-error show" style="margin-bottom:1rem;">' . e($formError) . '</div>';
}
?>

<?php if ($showForm): ?>
<div class="panel">
  <div class="panel-head">
    <h2><?= $editing ? 'تعديل الموعد ' . e($editing['code']) : 'حجز موعد يدوي' ?></h2>
    <?php $waEdit = $editing ? wa_appointment_link($editing) : ''; ?>
    <?php if ($waEdit): ?><a class="btn btn-ghost btn-sm" href="<?= e($waEdit) ?>" target="_blank" rel="noopener">واتساب المريض</a><?php endif; ?>
    <a class="btn btn-ghost btn-sm" href="appointments.php">إغلاق</a>
  </div>
  <div class="panel-body">
    <form method="post" action="appointments.php" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="save" value="1">
      <input type="hidden" name="edit_id" value="<?= (int) ($editing['id'] ?? 0) ?>">
      <div class="field">
        <label>اسم المريض</label>
        <input class="input" name="name" value="<?= e($f['name']) ?>" placeholder="الاسم بالكامل">
      </div>
      <div class="field">
        <label>رقم الموبايل</label>
        <input class="input" name="phone" value="<?= e($f['phone']) ?>" inputmode="tel" placeholder="01xxxxxxxxx">
      </div>
      <div class="field">
        <label>الخدمة</label>
        <select class="select" name="service_id">
          <?php foreach ($services as $srv): ?>
            <option value="<?= (int) $srv['id'] ?>"<?= (int) $srv['id'] === $f['service_id'] ? ' selected' : '' ?>>
              <?= e($srv['name']) ?> — <?= ar_digits($srv['duration']) ?> د
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>الحالة</label>
        <select class="select" name="status">
          <?php foreach ($statuses as $k => $label): ?>
            <option value="<?= e($k) ?>"<?= $k === $f['status'] ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>اليوم</label>
        <input class="input" type="date" name="date" value="<?= e($f['date']) ?>" min="<?= date('Y-m-d') ?>">
      </div>
      <div class="field">
        <label>الوقت</label>
        <select class="select" name="time">
          <?php
          $slots = slots_for($f['date'], $f['service_id'], (int) ($editing['id'] ?? 0));
          if ($f['time'] && !in_array($f['time'], $slots, true)) {
              array_unshift($slots, $f['time']);
          }
          if (!$slots) {
              echo '<option value="">مفيش أوقات متاحة</option>';
          }
          foreach ($slots as $t) {
              echo '<option value="' . e($t) . '"' . ($t === $f['time'] ? ' selected' : '') . '>' . fmt_time($t) . '</option>';
          }
          ?>
        </select>
      </div>
      <div class="field full">
        <label>ملاحظات</label>
        <textarea class="textarea" name="notes"><?= e($f['notes']) ?></textarea>
      </div>
      <div class="full" style="display:flex;gap:.6rem;">
        <button class="btn btn-primary" type="submit"><?= $editing ? 'حفظ التعديلات' : 'حجز الموعد' ?></button>
        <a class="btn btn-ghost" href="appointments.php">إلغاء</a>
      </div>
    </form>
    <p class="hint" style="margin-top:.8rem;">لو غيّرت اليوم أو الخدمة، احفظ وبعدين افتح التعديل تاني لاختيار وقت مناسب من الأوقات المتاحة.</p>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head">
    <h2>كل المواعيد</h2>
    <form class="filters" method="get" action="appointments.php">
      <div class="seg">
        <?php foreach (['today' => 'النهاردة', 'tomorrow' => 'بكرة', 'week' => '٧ أيام', 'all' => 'الكل'] as $k => $label): ?>
          <a href="appointments.php?range=<?= e($k) ?>&status=<?= e($statusFilter) ?>&q=<?= e(urlencode($q)) ?>" style="text-decoration:none;">
            <button type="button" class="<?= $range === $k ? 'active' : '' ?>"><?= e($label) ?></button>
          </a>
        <?php endforeach; ?>
      </div>
      <div class="field">
        <select class="select" name="status" onchange="this.form.submit()">
          <option value="">كل الحالات</option>
          <?php foreach ($statuses as $k => $label): ?>
            <option value="<?= e($k) ?>"<?= $statusFilter === $k ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث بالاسم أو الرقم أو الكود">
      </div>
      <input type="hidden" name="range" value="<?= e($range) ?>">
      <button class="btn btn-ghost btn-sm" type="submit">بحث</button>
    </form>
  </div>
  <div class="panel-body tight">
    <?php if (!$rows): ?>
      <div class="empty"><span class="big">🗓</span>مفيش مواعيد مطابقة للفلتر ده</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>الكود</th><th>المريض</th><th>الخدمة</th><th>اليوم</th><th>الوقت</th><th>الحالة</th><th>إجراءات</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $a): ?>
            <tr>
              <td dir="ltr"><strong><?= e($a['code']) ?></strong></td>
              <td><div class="cell-name"><?= e($a['name']) ?></div><div class="cell-sub" dir="ltr"><?= e($a['phone']) ?></div></td>
              <td><?= e($a['service_name'] ?: '—') ?></td>
              <td class="nowrap"><?= e(fmt_date_short($a['appt_date'])) ?></td>
              <td class="nowrap"><?= fmt_time($a['appt_time']) ?></td>
              <td><span class="badge <?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
              <td>
                <div class="actions">
                  <form method="post" action="appointments.php" style="display:flex;gap:.3rem;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <?php if ($a['status'] === 'pending'): ?>
                      <button class="icon-btn" name="action" value="confirm">تأكيد</button>
                    <?php endif; ?>
                    <?php if ($a['status'] !== 'done' && $a['status'] !== 'cancelled'): ?>
                      <button class="icon-btn" name="action" value="done">تم</button>
                    <?php endif; ?>
                    <?php if ($a['status'] !== 'cancelled'): ?>
                      <button class="icon-btn" name="action" value="cancel">إلغاء</button>
                    <?php endif; ?>
                  </form>
                  <a class="icon-btn" href="appointments.php?edit=<?= (int) $a['id'] ?>" style="text-decoration:none;">تعديل</a>
                  <?php $wa = wa_appointment_link($a); if ($wa): ?><a class="icon-btn wa" href="<?= e($wa) ?>" target="_blank" rel="noopener">واتساب</a><?php endif; ?>
                  <form method="post" action="appointments.php" onsubmit="return confirm('هتحذف الموعد نهائيًا. متأكد؟');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <button class="icon-btn del" name="action" value="delete">حذف</button>
                  </form>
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
