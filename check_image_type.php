<?php
$file = __DIR__ . '/ticket_bg.png';
echo "Checking file: $file\n";

if (!file_exists($file)) {
    echo "File does not exist.\n";
    exit;
}

$info = getimagesize($file);
if ($info) {
    echo "MIME Type: " . $info['mime'] . "\n";
    echo "Width: " . $info[0] . "\n";
    echo "Height: " . $info[1] . "\n";

    $type = $info[2];
    echo "Image Type Constant: $type\n";

    switch ($type) {
        case IMAGETYPE_GIF:
            echo "Detected as GIF\n";
            break;
        case IMAGETYPE_JPEG:
            echo "Detected as JPEG\n";
            break;
        case IMAGETYPE_PNG:
            echo "Detected as PNG\n";
            break;
        default:
            echo "Detected as Type $type (Unknown/Other)\n";
            break;
    }
}
else {
    echo "getimagesize failed. Not a valid image?\n";
}
