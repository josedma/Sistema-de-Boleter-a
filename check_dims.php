<?php
$file = __DIR__ . '/includes/ticket_bg.png';
if (file_exists($file)) {
    list($width, $height) = getimagesize($file);
    echo "WIDTH: $width\nHEIGHT: $height\n";
}
else {
    echo "File not found.\n";
}
