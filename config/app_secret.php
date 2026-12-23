<?php
declare(strict_types=1);

$envSecret = getenv('APP_SECRET');
if (is_string($envSecret) && strlen($envSecret) >= 32) {
    return $envSecret;
}

$localKeyFile = __DIR__ . '/.app_secret.key';
if (is_file($localKeyFile)) {
    $stored = trim((string)@file_get_contents($localKeyFile));
    if (strlen($stored) >= 32) {
        return $stored;
    }
}

$generated = bin2hex(random_bytes(32));
@file_put_contents($localKeyFile, $generated, LOCK_EX);
@chmod($localKeyFile, 0600);
return $generated;
