<?php
// POST settings[<name>]=<value> (one or more): change music settings in config.json.
// POST defaults=1: put every setting on the Options page back to its default.
require __DIR__ . '/../lib.php';
require __DIR__ . '/music_settings.php';
require_action();

$changes = $_POST['settings'] ?? [];
if (!empty($_POST['defaults'])) {
    $changes = array_intersect_key(music_setting_defaults(), MUSIC_SETTINGS);
}
if (!is_array($changes) || !$changes) {
    http_response_code(400);
    exit;
}

// Check everything before changing anything.
$checked = [];
foreach ($changes as $name => $value) {
    $limits = MUSIC_SETTINGS[$name] ?? null;
    $number = filter_var($value, FILTER_VALIDATE_FLOAT);
    if ($limits === null || $number === false || $number < $limits['min'] || $number > $limits['max']) {
        http_response_code(400);
        exit;
    }
    $checked[$name] = (string)$number;
}

$ok = true;
foreach ($checked as $name => $number) {
    $ok = run_command([LED_DIR . '/set_config.py', $name, $number]) && $ok;
}
finish($ok);
