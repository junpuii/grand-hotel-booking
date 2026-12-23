<?php
declare(strict_types=1);

/**
 * Mau cau hinh ket noi MySQL cho moi truong deploy that.
 * Copy / chinh sua gia tri nay vao config/database.php (khong commit mat khau that len GitHub).
 */
return [
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'dbname'  => 'hotel_db',
    'user'    => 'your_db_user',
    'pass'    => 'your_db_password',
    'charset' => 'utf8mb4',
];
