<?php
// The pictures image mode can show: the files in /opt/led_strips/images.
// Previews come from images/thumbs/<file name>.png, made by
// tools/make_thumbnails.py in led_strips.
const IMAGE_EXTENSIONS = ['gif', 'png', 'jpg', 'jpeg'];   // the same list as make_thumbnails.py

function led_images(): array {
    $names = [];
    foreach (@scandir(LED_DIR . '/images') ?: [] as $name) {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (in_array($extension, IMAGE_EXTENSIONS, true) && is_file(LED_DIR . '/images/' . $name)) {
            $names[] = $name;
        }
    }
    natcasesort($names);
    return array_values($names);
}

// The picture config.json points at (its file name), or null if it's not one of ours.
function current_image(array $config): ?string {
    $path = $config['image_path'] ?? '';
    if (!is_string($path) || !preg_match('#^(\./)?images/([^/]+)$#', $path, $match)) {
        return null;
    }
    return in_array($match[2], led_images(), true) ? $match[2] : null;
}

// A name the user sent, if it's one of the pictures; null otherwise.
function checked_image($name): ?string {
    return is_string($name) && in_array($name, led_images(), true) ? $name : null;
}
