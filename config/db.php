<?php
/**
 * GRAND HOTEL - Ket noi CSDL MySQL (PDO)
 * DB: hotel_db | host 127.0.0.1 | user root | pass '' (mac dinh XAMPP)
 * Ghi chu: doi mat khau trong config/database.php neu MySQL co mat khau.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'hotel_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function getDB() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $configPath = __DIR__ . '/database.php';
    $cfg = file_exists($configPath) ? require $configPath : [
        'host'    => DB_HOST,
        'port'    => DB_PORT,
        'dbname'  => DB_NAME,
        'user'    => DB_USER,
        'pass'    => DB_PASS,
        'charset' => 'utf8mb4',
    ];
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['host'] ?? DB_HOST,
        $cfg['port'] ?? DB_PORT,
        $cfg['dbname'] ?? DB_NAME,
        $cfg['charset'] ?? 'utf8mb4'
    );
    try {
        $pdo = new PDO($dsn, $cfg['user'] ?? DB_USER, $cfg['pass'] ?? DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('[config/db.php] Database connection failed: ' . $e->getMessage());
        jsonOut([
            'success' => false,
            'message' => 'Hệ thống cơ sở dữ liệu tạm thời không khả dụng. Vui lòng thử lại sau.',
        ], 503);
    }
    return $pdo;
}

/** Tra JSON chuan cho API (khong bao gio lo thong tin loi chi tiet). */
function jsonOut($data, $code = 200) {
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Doc payload JSON hoac form POST. */
function readPayload() {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json) && !empty($json)) {
        return $json;
    }
    return $_POST;
}
