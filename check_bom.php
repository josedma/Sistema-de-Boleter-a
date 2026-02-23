<?php
// Script to detect BOM (Byte Order Mark) in PHP files
// Recursively searches from current directory

$dir = __DIR__;
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

echo "Scanning for BOM in $dir...\n";

foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
            echo "BOM FOUND: " . $file->getPathname() . "\n";
        }
    }
}
echo "Scan complete.\n";
