<?php
// Route all requests through here
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path = ltrim($path, '/');

// Route to appropriate PHP file
if ($path == '' || $path == '/') {
    require __DIR__ . '/../index.php';
} elseif (strpos($path, 'user/') === 0 || strpos($path, 'admin/') === 0) {
    $file = __DIR__ . '/../' . $path;
    if (file_exists($file)) {
        require $file;
    } else {
        http_response_code(404);
        echo "404 - Page not found";
    }
} else {
    http_response_code(404);
    echo "404 - Not found";
}