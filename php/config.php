<?php
/* إعدادات الاتصال بقاعدة البيانات — عدّل القيم دي حسب السيرفر */
define('DB_HOST', 'localhost');
define('DB_NAME', 'dentist_clinic');
define('DB_USER', 'root');
define('DB_PASS', '');

/* بيانات دخول لوحة التحكم الافتراضية (بتتعمل أول مرة بس، وبعدها تتغير من الإعدادات) */
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');

define('CLINIC_TZ', 'Africa/Cairo');

date_default_timezone_set(CLINIC_TZ);
mb_internal_encoding('UTF-8');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
