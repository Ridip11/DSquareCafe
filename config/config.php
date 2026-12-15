<?php
/**
 * NEW IN 2026 RESTORATION.
 *
 * Replaces the hardcoded credentials in the original
 * assets/backend/db_connect.php. Values come from real environment
 * variables first, then from a git-ignored .env file in the project root.
 */
declare(strict_types=1);

return (static function (): array {
    $fileValues = [];
    $envFile = dirname(__DIR__) . '/.env';
    if (is_readable($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
            }
            $fileValues[$key] = $value;
        }
    }

    $get = static function (string $key, ?string $default = null) use ($fileValues): ?string {
        $env = getenv($key);
        if ($env !== false) {
            return $env;
        }
        return $fileValues[$key] ?? $default;
    };

    return [
        'env'   => $get('APP_ENV', 'production'),
        'debug' => filter_var($get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'db' => [
            'host'     => $get('DB_HOST', '127.0.0.1'),
            'port'     => (int) $get('DB_PORT', '3306'),
            'name'     => $get('DB_NAME', 'dsquare'),
            'user'     => $get('DB_USER', 'dsquare_app'),
            'password' => $get('DB_PASS', ''),
            'socket'   => $get('DB_SOCKET'),
        ],
        'cafe' => [
            'name'    => "D'Square Cafe",
            'city'    => 'Bhaktapur, Nepal',
            'phone'   => $get('CAFE_PHONE', '+977 1-0000000'),
            'email'   => $get('CAFE_EMAIL', 'hello@dsquarecafe.example'),
        ],
    ];
})();
