<?php
require_once __DIR__ . '/../config.php';

function db()
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<div style="font-family:sans-serif;direction:rtl;padding:2rem">';
        echo '<h3>مش قادر أوصل لقاعدة البيانات</h3>';
        echo '<p>اتأكد إنك عملت استيراد ملف <code>database.sql</code> وعدّلت بيانات الاتصال في <code>config.php</code>.</p>';
        echo '</div>';
        exit;
    }
    return $pdo;
}
