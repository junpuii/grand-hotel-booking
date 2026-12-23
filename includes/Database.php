<?php
declare(strict_types=1);

class Database
{
    private static ?Database $instance = null;
    private ?PDO $pdo = null;
    private array $config;

    public function __construct(?array $config = null)
    {
        if ($config === null) {
            $configPath = dirname(__DIR__) . '/config/database.php';
            if (file_exists($configPath)) {
                $config = require $configPath;
            } else {
                $config = [
                    'host'    => '127.0.0.1',
                    'port'    => 3306,
                    'dbname'  => 'hotel_db',
                    'user'    => 'root',
                    'pass'    => '',
                    'charset' => 'utf8mb4'
                ];
            }
        }

        $this->config = $config;

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'] ?? 3306,
            $config['dbname'],
            $config['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . ($config['charset'] ?? 'utf8mb4')
        ];

        try {
            $this->pdo = new PDO($dsn, $config['user'], $config['pass'], $options);
        } catch (PDOException $e) {

            $this->renderConnectionError($e->getMessage(), $config['dbname']);
            exit;
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $result = $this->run($sql, $params)->fetch();
        return $result !== false ? $result : null;
    }

    public function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->run($sql, $params);
        return $stmt->rowCount() >= 0;
    }

    public function insertId(): int
    {
        return (int)$this->pdo->lastInsertId();
    }

    public function rowCount(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    private function renderConnectionError(string $errorMsg, string $dbName): void
    {
        error_log('[Database] Connection failed (' . $dbName . '): ' . $errorMsg);
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['REQUEST_URI'] ?? ''));
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
        $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $isApiRequest = str_contains($scriptName, '/api/')
            || str_contains($accept, 'application/json')
            || str_contains($contentType, 'application/json')
            || $xhr === 'xmlhttprequest';

        if ($isApiRequest) {
            if (!headers_sent()) {
                http_response_code(503);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'success' => false,
                'message' => 'Hệ thống cơ sở dữ liệu tạm thời không khả dụng. Vui lòng thử lại sau.',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $safeDbName = htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8');
        if (!headers_sent()) {
            http_response_code(503);
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chưa Khởi Động MySQL hoặc Chưa Import CSDL</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background: #0b1a2c; color: #fff; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; box-sizing: border-box; }
        .box { background: #fff; color: #1e293b; max-width: 650px; width: 100%; border-radius: 12px; padding: 32px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); border-top: 6px solid #d8ac34; }
        h1 { color: #0b1a2c; margin-top: 0; font-size: 22px; display: flex; align-items: center; gap: 10px; }
        p { line-height: 1.6; font-size: 14.5px; color: #475569; }
        .steps { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px 22px; margin: 20px 0; font-size: 14px; line-height: 1.8; color: #1e293b; }
        .error-detail { background: #fee2e2; border-left: 4px solid #ef4444; color: #991b1b; padding: 10px 14px; border-radius: 4px; font-family: monospace; font-size: 13px; margin: 15px 0; word-break: break-all; }
        .btn-reload { display: inline-block; background: #d8ac34; color: #0b1a2c; font-weight: 700; padding: 12px 24px; border-radius: 6px; text-decoration: none; margin-top: 10px; transition: 0.2s; }
        .btn-reload:hover { background: #c2992b; }
    </style>
</head>
<body>
    <div class="box">
        <h1>⚠️ Thông Báo Kết Nối CSDL ({$safeDbName})</h1>
        <p>Hệ thống không thể kết nối tới máy chủ MySQL. Bạn vui lòng kiểm tra 2 bước sau trên XAMPP:</p>
        <div class="steps">
            <strong>1. Mở XAMPP Control Panel:</strong> Bấm nút <strong>Start</strong> tại <em>MySQL</em> và <em>Apache</em>.<br>
            <strong>2. Nạp Cơ Sở Dữ Liệu:</strong> Truy cập <a href="http://localhost/phpmyadmin/" target="_blank" rel="noopener noreferrer" style="color: #2563eb;">phpMyAdmin</a> &rarr; chọn tab <strong>Import</strong> &rarr; chọn file <code>database/hotel_db.sql</code> &rarr; bấm <strong>Import</strong>.<br>
            <strong>3. File cấu hình:</strong> Kiểm tra file <code>config/database.php</code>.
        </div>
        <div class="error-detail">Không thể kết nối tới máy chủ cơ sở dữ liệu. Vui lòng kiểm tra log hệ thống để biết thêm chi tiết.</div>
        <a href="javascript:location.reload();" class="btn-reload">🔄 Thử Kết Nối Lại</a>
    </div>
</body>
</html>
HTML;
    }
}

function db(): Database
{
    return Database::getInstance();
}
