<?php
// POST image=<file name>: show that picture (switches to the picture).
// POST show=picture or show=patterns: switch between the picture and the colour patterns.
require __DIR__ . '/../lib.php';
require __DIR__ . '/images.php';
require_action();

if (isset($_POST['image'])) {
    $name = checked_image($_POST['image']);
    if ($name === null) {
        http_response_code(400);
        exit;
    }
    finish(run_command([LED_DIR . '/set_config.py', 'image_path', './images/' . $name])
           && run_command([LED_DIR . '/set_config.py', 'load_image', 'true']));
}

$show = $_POST['show'] ?? '';
if ($show !== 'picture' && $show !== 'patterns') {
    http_response_code(400);
    exit;
}
finish(run_command([LED_DIR . '/set_config.py', 'load_image', $show === 'picture' ? 'true' : 'false']));
