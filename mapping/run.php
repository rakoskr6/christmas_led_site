<?php
// POST job=photo|scan|build|apply: start that mapper job. POST job=cancel: stop the running one.
// The jobs stop the lights while they run and start them again afterwards (led-mapper@.service).
require __DIR__ . '/map_lib.php';
require_action();

$job = $_POST['job'] ?? '';
$running = map_running_job();
if ($job === 'cancel') {
    if ($running === null) {
        finish(true);
    }
    // Allowed for www-data by /etc/sudoers.d/led-strips
    finish(run_command(['sudo', '-n', '/usr/bin/systemctl', 'stop', "led-mapper@$running.service"]));
}
if (!in_array($job, MAP_JOBS, true)) {
    http_response_code(400);
    exit;
}
if ($running !== null) {
    http_response_code(409);    // one job at a time
    exit;
}
finish(run_command(['sudo', '-n', '/usr/bin/systemctl', 'start', "led-mapper@$job.service"]));
