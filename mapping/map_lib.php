<?php
// Shared by the Mapping page's endpoints. The mapping itself is done by
// /opt/led_strips/tools/map_leds.py, run as the systemd jobs led-mapper@<job>.service
// (see /opt/led_strips/setup/led-mapper@.service). They write their progress and
// photos to MAP_DIR, and read their settings from MAP_SETTINGS, which we write.
require_once __DIR__ . '/../lib.php';

// The environment can point these elsewhere, for trying the page out (php -S)
define('MAP_DIR', getenv('LED_MAP_DIR') ?: '/var/lib/led-map');
define('MAP_SETTINGS', getenv('LED_MAP_SETTINGS') ?: LED_DIR . '/map_settings.json');
const MAP_JOBS = ['photo', 'scan', 'build', 'apply'];
const MAP_LEVEL_DEFAULT = 120;      // LIT_LEVEL in map_leds.py
const MAP_LEVEL_MAX = 254;

// Which job is running right now, or null.
function map_running_job(): ?string {
    $units = array_map(fn($job) => "led-mapper@$job.service", MAP_JOBS);
    exec('systemctl is-active ' . implode(' ', array_map('escapeshellarg', $units)), $states);
    foreach (MAP_JOBS as $i => $job) {
        if (in_array($states[$i] ?? '', ['active', 'activating', 'deactivating'], true)) {
            return $job;
        }
    }
    return null;
}

function map_read_json(string $path): ?array {
    $text = @file_get_contents($path);
    $data = $text === false ? null : json_decode($text, true);
    return is_array($data) ? $data : null;
}

// The settings the scan uses, with defaults filled in (map_leds.py checks them again).
function map_settings(): array {
    $saved = map_read_json(MAP_SETTINGS) ?? [];
    return [
        'level' => $saved['level'] ?? MAP_LEVEL_DEFAULT,
        'exposure' => $saved['exposure'] ?? null,
        'hidden' => $saved['hidden'] ?? 'guess',
    ];
}

// Path of one of the photos the page shows, by name.
function map_image_path(string $name): ?string {
    $paths = [
        'framing' => MAP_DIR . '/framing.jpg',
        'preview' => MAP_DIR . '/latest/map_preview.jpg',
        'overview' => MAP_DIR . '/latest/overview.jpg',
    ];
    return $paths[$name] ?? null;
}
