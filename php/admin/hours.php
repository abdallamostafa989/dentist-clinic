<?php
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_hours') {
    if (!csrf_check()) {
        flash_ok('الصفحة انتهت صلاحيتها، جرّب تاني.');
        redirect('hours.php');
    }
    $st = db()->prepare('UPDATE hours SET is_open = ?, open_time = ?, close_time = ? WHERE day = ?');
    for ($d = 0; $d < 7; $d++) {
        $open = isset($_POST['open'][$d]) ? 1 : 0;
        $from = $_POST['from'][$d] ?? '10:00';
        $to = $_POST['to'][$d] ?? '18:00';
        $st->execute([$open, $from, $to, $d]);
    }
    save_setting('slot_minutes', (string) max(10, (int) ($_POST['slot_minutes'] ?? 30)));
    flash_ok('تم حفظ ساعات العمل');
    redirect('hours.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_closed') {
    if (!csrf_check()) {
        flash_ok('الصفحة انتهت صلاحيتها، جرّب تاني.');
        redirect('hours.php');
    }
    $d = $_POST['closed_date'] ?? '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        $st = db()->prepare('INSERT IGNORE INTO closed_dates (d) VALUES (?)');
        $st->execute([$d]);
        flash_ok('تم إضافة يوم الإغلاق');
    }
    redirect('hours.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'del_closed') {
    if (!csrf_check()) {
        flash_ok('الصفحة انتهت صلاحيتها، جرّب تاني.');
        redirect('hours.php');
    }
    $st = db()->prepare('DELETE FROM closed_dates WHERE d = ?');
    $st->execute([$_POST['d'] ?? '']);
    flash_ok('تم حذف يوم الإغلاق');
    redirect('hours.php');
}

$hours = hours_all();
$closed = db()->query('SELECT d FROM closed_dates ORDER BY d')->fetchAll();
$slot = slot_minutes();

admin_header('ساعات العمل', 'hours');
?>
<div class="panel">
  <div class="panel-head">
    <h2>ساعات العمل الأسبوعية</h2>
  </div>
  <div class="panel-body">
    <form method="post" action="hours.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_hours">
      <?php for ($d = 0; $d < 7; $d++): ?>
        <?php $h = $hours[$d] ?? ['is_open' => 0, 'open_time' => '10:00:00', 'close_time' => '18:00:00']; ?>
        <div class="row-line">
          <span class="day-name"><?= e(day_name($d)) ?></span>
          <div class="day-controls">
            <label class="switch">
              <input type="checkbox" name="open[<?= $d ?>]" <?= (int) $h['is_open'] === 1 ? 'checked' : '' ?>>
              <span class="track"></span>
            </label>
            <input class="time-input" type="time" name="from[<?= $d ?>]" value="<?= e(substr($h['open_time'], 0, 5)) ?>">
            <span class="hint">إلى</span>
            <input class="time-input" type="time" name="to[<?= $d ?>]" value="<?= e(substr($h['close_time'], 0, 5)) ?>">
          </div>
        </div>
      <?php endfor; ?>

      <div class="row-line">
        <span class="day-name">مدة الموعد</span>
        <div class="day-controls">
          <select class="select" name="slot_minutes" style="width:auto;padding:.5rem .8rem;">
            <?php foreach ([15, 30, 45, 60] as $m): ?>
              <option value="<?= $m ?>"<?= $m === $slot ? ' selected' : '' ?>><?= ar_digits($m) ?> دقيقة</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div style="margin-top:1rem;">
        <button class="btn btn-primary" type="submit">حفظ ساعات العمل</button>
      </div>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2>أيام إجازة / إغلاق</h2></div>
  <div class="panel-body">
    <p class="hint" style="margin-bottom:.8rem;">أي يوم تضيفه هنا بيتقفل في الحجز الأونلاين تلقائيًا.</p>
    <form class="filters" method="post" action="hours.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_closed">
      <div class="field">
        <input class="input" type="date" name="closed_date" min="<?= date('Y-m-d') ?>">
      </div>
      <button class="btn btn-ghost btn-sm" type="submit">أضف يوم إغلاق</button>
    </form>
    <div class="chips">
      <?php if (!$closed): ?>
        <span class="hint">مفيش أيام إغلاق مضافة.</span>
      <?php endif; ?>
      <?php foreach ($closed as $c): ?>
        <span class="chip">
          <?= e(fmt_date($c['d'])) ?>
          <form method="post" action="hours.php" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="del_closed">
            <input type="hidden" name="d" value="<?= e($c['d']) ?>">
            <button aria-label="حذف">✕</button>
          </form>
        </span>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php admin_footer(); ?>
