<?php
// GET name=framing|preview|overview: one of the mapper's photos.
require __DIR__ . '/map_lib.php';
session_write_close();

$path = map_image_path((string)($_GET['name'] ?? ''));
if ($path === null || !is_readable($path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($path));
header('Cache-Control: no-cache');
readfile($path);
