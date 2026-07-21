<?php
$dir = __DIR__ . '/../assets/videos/uploads/';
if (!is_dir($dir)) { echo "Uploads dir missing: $dir\n"; exit(1); }
$files = scandir($dir);
foreach ($files as $f) {
    if ($f === '.' || $f === '..') continue;
    $path = $dir . $f;
    $size = is_file($path) ? filesize($path) : 0;
    echo $f . "\t" . $size . "\n";
}
