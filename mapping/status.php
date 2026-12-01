<?php
// GET: what the mapper is doing, the latest scan's summary and which photos exist, as JSON.
require __DIR__ . '/map_lib.php';
session_write_close();

$running = map_running_job();
$status = map_read_json(MAP_DIR . '/status.json');
if ($status && ($status['state'] ?? '') === 'running' && $running === null) {
    // The job died without saying so (killed, or an error before it could write)
    $status['state'] = 'failed';
    $status['message'] = 'The job stopped unexpectedly. See: journalctl -u led-mapper@' . ($status['job'] ?? '*');
}
$images = [];
foreach (['framing', 'preview'] as $name) {
    $mtime = @filemtime(map_image_path($name));
    $images[$name] = $mtime ?: null;
}

header('Content-Type: application/json');
header('Cache-Control: no-store');
echo json_encode([
    'running' => $running,
    'status' => $status,
    'summary' => map_read_json(MAP_DIR . '/latest/summary.json'),
    'images' => $images,
    'settings' => map_settings(),
    'lights' => led_status(),
]);
