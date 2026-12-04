<?php
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash_ok('الصفحة انتهت صلاحيتها، جرّب تاني.');
        redirect('services.php');
    }
    if (($_POST['action'] ?? '') === 'delete') {
        $st = db()->prepare('DELETE FROM services WHERE id = ?');
        $st->execute([(int) ($_POST['id'] ?? 0)]);
        flash_ok('تم حذف الخدمة');
        redirect('services.php');
    }
    if (($_POST['action'] ?? '') === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $price = (float) ($_POST['price'] ?? 0);
        $duration = max(15, (int) ($_POST['duration'] ?? 30));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $active = isset($_POST['active']) ? 1 : 0;
        if (mb_strlen($name) < 2) {
            flash_ok('اكتب اسم الخدمة');
            redirect('services.php');
        }
        if ($id) {
            $st = db()->prepare('UPDATE services SET name = ?, price = ?, duration = ?, description = ?, active = ? WHERE id = ?');
            $st->execute([$name, $price, $duration, $desc, $active, $id]);
            flash_ok('تم تعديل الخدمة');
        } else {
            $st = db()->prepare('INSERT INTO services (name, price, duration, description, active) VALUES (?, ?, ?, ?, ?)');
            $st->execute([$name, $price, $duration, $desc, $active]);
            flash_ok('تمت إضافة الخدمة');
        }
        redirect('services.php');
    }
}

$editing = null;
if (!empty($_GET['edit'])) {
    $editing = get_service((int) $_GET['edit']);
}
$services = all_services(false);
$currency = setting('currency', 'ج.م');

admin_header('الخدمات والأسعار', 'services');
?>
<div class="panel">
  <div class="panel-head"><h2><?= $editing ? 'تعديل الخدمة' : 'إضافة خدمة' ?></h2></div>
  <div class="panel-body">
    <form method="post" action="services.php" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
      <div class="field full">
        <label>اسم الخدمة</label>
        <input class="input" name="name" value="<?= e($editing['name'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label>السعر (<?= e($currency) ?>)</label>
        <input class="input" name="price" type="number" min="0" step="10" value="<?= e($editing['price'] ?? '') ?>">
      </div>
      <div class="field">
        <label>المدة بالدقايق</label>
        <input class="input" name="duration" type="number" min="15" step="15" value="<?= e($editing['duration'] ?? 30) ?>">
      </div>
      <div class="field full">
        <label>وصف مختصر</label>
        <textarea class="textarea" name="description"><?= e($editing['description'] ?? '') ?></textarea>
      </div>
      <div class="field full">
        <label style="display:flex;align-items:center;gap:.6rem;">
          <input type="checkbox" name="active" <?= (!isset($editing['active']) || (int) $editing['active'] === 1) ? 'checked' : '' ?>>
          ظاهرة للمرضى في الموقع
        </label>
      </div>
      <div class="full" style="display:flex;gap:.6rem;">
        <button class="btn btn-primary" type="submit"><?= $editing ? 'حفظ التعديلات' : 'إضافة الخدمة' ?></button>
        <?php if ($editing): ?>
          <a class="btn btn-ghost" href="services.php">إلغاء</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2>كل الخدمات</h2></div>
  <div class="panel-body tight">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>الخدمة</th><th>السعر</th><th>المدة</th><th>الحالة</th><th>إجراءات</th></tr></thead>
        <tbody>
        <?php foreach ($services as $srv): ?>
          <tr>
            <td><div class="cell-name"><?= e($srv['name']) ?></div><div class="cell-sub"><?= e($srv['description']) ?></div></td>
            <td class="nowrap"><?= money($srv['price']) ?> <?= e($currency) ?></td>
            <td class="nowrap"><?= ar_digits($srv['duration']) ?> دقيقة</td>
            <td><?= (int) $srv['active'] === 1 ? '<span class="badge confirmed">ظاهرة</span>' : '<span class="badge cancelled">مخفية</span>' ?></td>
            <td>
              <div class="actions">
                <a class="icon-btn" href="services.php?edit=<?= (int) $srv['id'] ?>" style="text-decoration:none;">تعديل</a>
                <form method="post" action="services.php" onsubmit="return confirm('هتحذف الخدمة من القائمة. متأكد؟');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $srv['id'] ?>">
                  <button class="icon-btn del">حذف</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php admin_footer(); ?>
