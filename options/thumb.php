<?php
// GET ?name=<file name>: a picture's preview for the Options page (the picture
// itself if it has no preview yet). Only ever sends files from the images folder.
require __DIR__ . '/../lib.php';
require __DIR__ . '/images.php';
session_write_close();

$name = checked_image($_GET['name'] ?? null);
if ($name === null) {
    http_response_code(404);
    exit;
}
$file = LED_DIR . '/images/thumbs/' . $name . '.png';
$type = 'image/png';
if (!is_file($file)) {
    $file = LED_DIR . '/images/' . $name;
    $types = ['gif' => 'image/gif', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];
    $type = $types[strtolower(pathinfo($name, PATHINFO_EXTENSION))];
}
header('Content-Type: ' . $type);
header('Content-Length: ' . filesize($file));
header('Cache-Control: max-age=3600');
readfile($file);
