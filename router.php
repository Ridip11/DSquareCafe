<?php
declare(strict_types=1);

$public = realpath(__DIR__ . '/public');
$path = rawurldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/'
);

if ($path === '/') {
    $path = '/index.php';
}

$file = realpath($public . $path);

if (
    preg_match('#(?:^|/)\.#', $path) ||
    $file === false ||
    !str_starts_with($file, $public . DIRECTORY_SEPARATOR) ||
    !is_file($file)
) {
    http_response_code(404);
    echo '404 Not Found';
    return true;
}

return false;
