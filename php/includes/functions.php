<?php
require_once __DIR__ . '/db.php';

/* ---------- أدوات عامة ---------- */
function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function ar_digits($s)
{
    return strtr((string) $s, [
        '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤',
        '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩',
    ]);
}

function money($n)
{
    return ar_digits(number_format((float) $n, 0, '.', ','));
}

function to_min($t)
{
    $p = explode(':', (string) $t);
    return ((int) $p[0]) * 60 + (int) ($p[1] ?? 0);
}

function min_to_time($m)
{
    return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
}

function fmt_time($t)
{
    $m = to_min($t);
    $h = intdiv($m, 60);
    $mm = $m % 60;
    $suffix = $h < 12 ? 'ص' : 'م';
    $hh = $h % 12;
    if ($hh === 0) {
        $hh = 12;
    }
    return ar_digits($hh) . ':' . ar_digits(sprintf('%02d', $mm)) . ' ' . $suffix;
}

function fmt_date($iso)
{
    $days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    $ts = strtotime($iso);
    return $days[(int) date('w', $ts)] . ' ' . ar_digits(date('j', $ts)) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . ar_digits(date('Y', $ts));
}

function fmt_date_short($iso)
{
    $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    $ts = strtotime($iso);
    return ar_digits(date('j', $ts)) . ' ' . $months[(int) date('n', $ts) - 1];
}

function day_name($idx)
{
    $days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    return $days[(int) $idx] ?? '';
}

function status_list()
{
    return [
        'pending'   => 'قيد التأكيد',
        'confirmed' => 'مؤكد',
        'done'      => 'تم',
        'cancelled' => 'ملغي',
        'noshow'    => 'لم يحضر',
    ];
}

function status_label($s)
{
    $all = status_list();
    return $all[$s] ?? $all['pending'];
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/* ---------- الإعدادات ---------- */
function settings_all()
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT skey, svalue FROM settings') as $r) {
            $cache[$r['skey']] = $r['svalue'];
        }
    }
    return $cache;
}

function setting($key, $default = '')
{
    $all = settings_all();
    return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
}

function save_setting($key, $value)
{
    $st = db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)');
    $st->execute([$key, $value]);
}

/* ---------- الخدمات ---------- */
function all_services($activeOnly = true)
{
    $sql = 'SELECT * FROM services' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY sort, id';
    return db()->query($sql)->fetchAll();
}

function get_service($id)
{
    $st = db()->prepare('SELECT * FROM services WHERE id = ?');
    $st->execute([(int) $id]);
    $row = $st->fetch();
    return $row ?: null;
}

/* ---------- ساعات العمل ---------- */
function hours_all()
{
    $out = [];
    foreach (db()->query('SELECT * FROM hours ORDER BY day') as $r) {
        $out[(int) $r['day']] = $r;
    }
    return $out;
}

function is_closed_date($date)
{
    $st = db()->prepare('SELECT 1 FROM closed_dates WHERE d = ?');
    $st->execute([$date]);
    return (bool) $st->fetchColumn();
}

function slot_minutes()
{
    $v = (int) setting('slot_minutes', '30');
    return $v > 0 ? $v : 30;
}

/* ---------- الحجز ---------- */
function normalize_phone($phone)
{
    $p = preg_replace('/[^0-9+]/', '', (string) $phone);
    $p = preg_replace('/^\+?20/', '0', $p);
    return $p;
}

function phone_valid($phone)
{
    return (bool) preg_match('/^01[0125][0-9]{8}$/', normalize_phone($phone));
}

function busy_ranges($date, $ignoreId = 0)
{
    $st = db()->prepare("SELECT appt_time, duration FROM appointments WHERE appt_date = ? AND status <> 'cancelled' AND id <> ?");
    $st->execute([$date, (int) $ignoreId]);
    $out = [];
    foreach ($st as $r) {
        $start = to_min($r['appt_time']);
        $out[] = [$start, $start + (int) $r['duration']];
    }
    return $out;
}

function slots_for($date, $serviceId, $ignoreId = 0)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
        return [];
    }
    if (is_closed_date($date)) {
        return [];
    }
    $hours = hours_all();
    $day = (int) date('w', strtotime($date));
    if (empty($hours[$day]) || !(int) $hours[$day]['is_open']) {
        return [];
    }
    $service = get_service($serviceId);
    $duration = $service ? (int) $service['duration'] : slot_minutes();
    $step = slot_minutes();
    $open = to_min($hours[$day]['open_time']);
    $close = to_min($hours[$day]['close_time']);
    $busy = busy_ranges($date, $ignoreId);
    $isToday = ($date === date('Y-m-d'));
    $nowMin = ((int) date('G')) * 60 + ((int) date('i'));

    $out = [];
    for ($t = $open; $t + $duration <= $close; $t += $step) {
        if ($isToday && $t <= $nowMin + 15) {
            continue;
        }
        $conflict = false;
        foreach ($busy as $b) {
            if ($t < $b[1] && $b[0] < $t + $duration) {
                $conflict = true;
                break;
            }
        }
        if (!$conflict) {
            $out[] = min_to_time($t);
        }
    }
    return $out;
}

function next_open_date($from = null)
{
    $ts = strtotime($from ?: date('Y-m-d'));
    for ($i = 0; $i < 60; $i++) {
        $d = date('Y-m-d', $ts + $i * 86400);
        $hours = hours_all();
        $day = (int) date('w', strtotime($d));
        if (!empty($hours[$day]) && (int) $hours[$day]['is_open'] && !is_closed_date($d)) {
            return $d;
        }
    }
    return date('Y-m-d');
}

function add_appointment($data, &$error = null)
{
    $name = trim((string) ($data['name'] ?? ''));
    $phone = normalize_phone($data['phone'] ?? '');
    $date = (string) ($data['date'] ?? '');
    $time = (string) ($data['time'] ?? '');
    $serviceId = (int) ($data['service_id'] ?? 0);
    $notes = trim((string) ($data['notes'] ?? ''));

    if (mb_strlen($name) < 3) {
        $error = 'اكتب اسم المريض بالكامل.';
        return null;
    }
    if (!phone_valid($phone)) {
        $error = 'رقم الموبايل مش صحيح.';
        return null;
    }
    $service = get_service($serviceId);
    if (!$service) {
        $error = 'الخدمة غير متاحة.';
        return null;
    }
    if (!in_array($time, slots_for($date, $serviceId), true)) {
        $error = 'الوقت ده مش متاح، اختار وقت تاني.';
        return null;
    }

    $st = db()->prepare('INSERT INTO appointments (name, phone, service_id, appt_date, appt_time, duration, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $st->execute([$name, $phone, $serviceId, $date, $time, (int) $service['duration'], $notes, $data['status'] ?? 'pending']);
    $id = (int) db()->lastInsertId();
    $code = 'SC-' . (1000 + $id);
    $up = db()->prepare('UPDATE appointments SET code = ? WHERE id = ?');
    $up->execute([$code, $id]);

    return ['id' => $id, 'code' => $code];
}

function find_appointment($id)
{
    $st = db()->prepare('SELECT * FROM appointments WHERE id = ?');
    $st->execute([(int) $id]);
    $row = $st->fetch();
    return $row ?: null;
}

function appointments_query($where = [], $params = [], $order = 'a.appt_date ASC, a.appt_time ASC', $limit = 500)
{
    $sql = 'SELECT a.*, s.name AS service_name FROM appointments a LEFT JOIN services s ON s.id = a.service_id';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit;
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/* ---------- الأمان ---------- */
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check()
{
    return isset($_POST['csrf']) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/* ---------- الأدمن ---------- */
function ensure_admin()
{
    $count = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($count === 0) {
        $st = db()->prepare('INSERT INTO admins (username, password_hash, name) VALUES (?, ?, ?)');
        $st->execute([ADMIN_USER, password_hash(ADMIN_PASS, PASSWORD_DEFAULT), 'مدير العيادة']);
    }
}

function current_admin()
{
    return $_SESSION['admin'] ?? null;
}

function require_admin()
{
    if (!current_admin()) {
        redirect('login.php');
    }
}

/* ---------- واتساب ---------- */
function wa_number($phone)
{
    $d = preg_replace('/\D+/', '', (string) $phone);
    if ($d === '') {
        return '';
    }
    if (strpos($d, '00') === 0) {
        $d = substr($d, 2);
    }
    if ($d[0] === '0') {
        $d = '20' . substr($d, 1);
    }
    return $d;
}

function wa_appointment_link(array $a)
{
    $num = wa_number($a['phone'] ?? '');
    if ($num === '') {
        return '';
    }
    $clinic = setting('clinic_name', 'العيادة');
    $msg = 'مرحباً ' . ($a['name'] ?? '') . '،' . "\n"
        . 'موعدك في ' . $clinic . ' يوم ' . fmt_date($a['appt_date'] ?? '') . ' الساعة ' . fmt_time($a['appt_time'] ?? '') . '.' . "\n"
        . 'كود الحجز: ' . ($a['code'] ?? '') . "\n"
        . 'لو محتاج تغيّر الموعد أو تأكده، ابعتلنا هنا.';
    return 'https://wa.me/' . $num . '?text=' . rawurlencode($msg);
}
