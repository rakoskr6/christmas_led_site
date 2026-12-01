<?php
// The settings the Options page can change, with the range the server accepts.
// Each is a setting in /opt/led_strips/config.json; see setup/README.md there
// ("Music mode") for what they do. 'percent' ones are shown x100.
const MUSIC_SETTINGS = [
    'global_brightness' => ['label' => 'Overall brightness', 'min' => 0.05, 'max' => 1.0, 'step' => 0.05,
                            'unit' => 'percent', 'hint' => 'All modes.'],
    'kick_sensitivity'  => ['label' => 'Kick threshold', 'min' => 1.1, 'max' => 3.0, 'step' => 0.1,
                            'unit' => 'x', 'hint' => 'Lower catches more kicks; raise it if bass notes flash too.'],
    'kick_decay_s'      => ['label' => 'Kick flash length', 'min' => 0.05, 'max' => 0.6, 'step' => 0.01,
                            'unit' => 's', 'hint' => 'How long each kick\'s flash takes to fade.'],
    'level_weight'      => ['label' => 'Bass glow between kicks', 'min' => 0.0, 'max' => 1.0, 'step' => 0.05,
                            'unit' => 'percent', 'hint' => '0 = only kicks light up.'],
    'release_s'         => ['label' => 'Glow fade time', 'min' => 0.05, 'max' => 1.0, 'step' => 0.05,
                            'unit' => 's', 'hint' => 'Longer is smoother, shorter is choppier.'],
    'gamma'             => ['label' => 'Contrast', 'min' => 1.0, 'max' => 3.5, 'step' => 0.1,
                            'unit' => '', 'hint' => 'Higher makes the in-between darker, so beats stand out.'],
    'min_brightness'    => ['label' => 'Never darker than', 'min' => 0.0, 'max' => 0.3, 'step' => 0.01,
                            'unit' => 'percent', 'hint' => 'Keeps the tree glowing in quiet parts.'],
];

// Current values: config.json, falling back to config.example.json for settings
// it doesn't have yet.
function music_setting_values(): array {
    $values = [];
    foreach (['config.example.json', 'config.json'] as $file) {
        $data = json_decode((string)@file_get_contents(LED_DIR . '/' . $file), true);
        if (is_array($data)) {
            $values = array_merge($values, $data);
        }
    }
    return $values;
}

// The defaults from config.example.json.
function music_setting_defaults(): array {
    $data = json_decode((string)@file_get_contents(LED_DIR . '/config.example.json'), true);
    return is_array($data) ? $data : [];
}
