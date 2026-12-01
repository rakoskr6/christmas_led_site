<?php
// POST level=1-254, exposure=<number> or empty (automatic), hidden=guess|dark:
// change the mapper's settings. Any of the three may be left out.
require __DIR__ . '/map_lib.php';
require_action();

$settings = map_settings();
if (isset($_POST['level'])) {
    $level = filter_var($_POST['level'], FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1, 'max_range' => MAP_LEVEL_MAX]]);
    if ($level === false) {
        http_response_code(400);
        exit;
    }
    $settings['level'] = $level;
}
if (isset($_POST['exposure'])) {
    $exposure = trim((string)$_POST['exposure']);
    if ($exposure === '') {
        $settings['exposure'] = null;
    } else {
        $number = filter_var($exposure, FILTER_VALIDATE_FLOAT);
        if ($number === false || $number <= 0 || $number > 100000) {
            http_response_code(400);
            exit;
        }
        $settings['exposure'] = $number;
    }
}
if (isset($_POST['hidden'])) {
    if (!in_array($_POST['hidden'], ['guess', 'dark'], true)) {
        http_response_code(400);
        exit;
    }
    $settings['hidden'] = $_POST['hidden'];
}
// The file is made by install-website.sh (www-data can write it, not create it)
$ok = @file_put_contents(MAP_SETTINGS, json_encode($settings) . "\n", LOCK_EX) !== false;
if (!$ok) {
    error_log('led site: cannot write ' . MAP_SETTINGS);
}
finish($ok);
