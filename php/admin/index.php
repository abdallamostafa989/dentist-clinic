<?php
require_once __DIR__ . '/_auth.php';

$today = date('Y-m-d');
$todayRows = appointments_query(['a.appt_date = ?', "a.status <> 'cancelled'"], [$today]);
$pendingRows = appointments_query(["a.status = 'pending'", 'a.appt_date >= ?'], [$today]);
$upcomingCount = (int) db()->query("SELECT COUNT(*) FROM appointments WHERE appt_date > CURDATE() AND status <> 'cancelled'")->fetchColumn();
$patientsCount = (int) db()->query('SELECT COUNT(DISTINCT phone) FROM appointments')->fetchColumn();

$week = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $st = db()->prepare("SELECT COUNT(*) FROM appointments WHERE appt_date = ? AND status <> 'cancelled'");
    $st->execute([$d]);
    $week[] = ['date' => $d, 'count' => (int) $st->fetchColumn()];
}
$maxWeek = max(1, max(array_column($week, 'count')));

admin_header('لوحة التحكم', 'dashboard');
?>
<div class="stats">
  <div class="stat-card accent">
    <div class="label">مواعيد النهاردة</div>
    <div class="value"><?= ar_digits(count($todayRows)) ?> <small>موعد</small></div>
  </div>
  <div class="stat-card">
    <div class="label">محتاجة تأكيد</div>
    <div class="value"><?= ar_digits(count($pendingRows)) ?> <small>حجز</small></div>
  </div>
  <div class="stat-card">
    <div class="label">مواعيد جاية</div>
    <div class="value"><?= ar_digits($upcomingCount) ?> <small>موعد</small></div>
  </div>
  <div class="stat-card">
    <div class="label">إجمالي المرضى</div>
    <div class="value"><?= ar_digits($patientsCount) ?> <small>مريض</small></div>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <div class="panel-head">
      <h2>مواعيد النهاردة</h2>
      <a class="btn btn-ghost btn-sm" href="appointments.php">كل المواعيد</a>
    </div>
    <div class="panel-body tight">
      <?php if (!$todayRows): ?>
        <div class="empty"><span class="big">🗓</span>مفيش مواعيد النهاردة</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data">
            <thead><tr><th>الوقت</th><th>المريض</th><th>الخدمة</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($todayRows as $a): ?>
              <tr>
                <td class="nowrap"><strong><?= fmt_time($a['appt_time']) ?></strong></td>
                <td><div class="cell-name"><?= e($a['name']) ?></div><div class="cell-sub" dir="ltr"><?= e($a['phone']) ?></div></td>
                <td><?= e($a['service_name'] ?: '—') ?></td>
                <td><span class="badge <?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
                <td>
                  <form method="post" action="appointments.php" style="display:flex;gap:.3rem;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <input type="hidden" name="back" value="index.php">
                    <?php if ($a['status'] === 'pending'): ?>
                      <button class="icon-btn" name="action" value="confirm">تأكيد</button>
                    <?php endif; ?>
                    <?php if ($a['status'] !== 'done'): ?>
                      <button class="icon-btn" name="action" value="done">تم</button>
                    <?php endif; ?>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>حجوزات آخر ٧ أيام</h2></div>
    <div class="panel-body">
      <div class="chart">
        <?php foreach ($week as $d): ?>
          <div class="bar-wrap">
            <span class="bar-val"><?= ar_digits($d['count']) ?></span>
            <div class="bar<?= $d['date'] === $today ? ' hi' : '' ?>" style="height:<?= max(4, (int) round($d['count'] / $maxWeek * 100)) ?>%"></div>
            <span class="bar-label"><?= e(mb_substr(day_name(date('w', strtotime($d['date']))), 0, 6)) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h2>محتاجة تأكيد</h2>
    <span class="hint"><?= count($pendingRows) ? ar_digits(count($pendingRows)) . ' حجز محتاج تأكيد' : 'كله متأكد' ?></span>
  </div>
  <div class="panel-body tight">
    <?php if (!$pendingRows): ?>
      <div class="empty"><span class="big">✓</span>مفيش حجوزات محتاجة تأكيد</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>الكود</th><th>المريض</th><th>الخدمة</th><th>الموعد</th><th></th></tr></thead>
          <tbody>
          <?php foreach (array_slice($pendingRows, 0, 8) as $a): ?>
            <tr>
              <td dir="ltr"><?= e($a['code']) ?></td>
              <td><div class="cell-name"><?= e($a['name']) ?></div><div class="cell-sub" dir="ltr"><?= e($a['phone']) ?></div></td>
              <td><?= e($a['service_name'] ?: '—') ?></td>
              <td class="nowrap"><?= e(fmt_date_short($a['appt_date'])) ?> — <?= fmt_time($a['appt_time']) ?></td>
              <td>
                <form method="post" action="appointments.php" style="display:flex;gap:.3rem;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                  <input type="hidden" name="back" value="index.php">
                  <button class="icon-btn" name="action" value="confirm">تأكيد</button>
                  <button class="icon-btn del" name="action" value="cancel">إلغاء</button>
                </form>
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
