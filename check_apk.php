<?php
$paths = [
    'downloads/bloodsave.apk' => __DIR__ . '/downloads/bloodsave.apk',
    'downloads/bloodsave.dat' => __DIR__ . '/downloads/bloodsave.dat',
    'downloads/bloodsave.bin' => __DIR__ . '/downloads/bloodsave.bin',
    'downloads/downloads/bloodsave.apk' => __DIR__ . '/downloads/downloads/bloodsave.apk',
    'bloodsave.apk' => __DIR__ . '/bloodsave.apk',
    'bloodsave.dat' => __DIR__ . '/bloodsave.dat',
    'app-release.apk' => __DIR__ . '/app-release.apk',
];

header('Content-Type: text/plain; charset=utf-8');
echo "BloodSave APK check\n";
echo "===================\n\n";

foreach ($paths as $label => $path) {
    if (file_exists($path)) {
        echo "FOUND: {$label}\n";
        echo "Size: " . round(filesize($path) / 1024 / 1024, 1) . " MB\n";
        echo "Readable: " . (is_readable($path) ? 'yes' : 'no') . "\n";
        echo "\nDownload link:\n";
        echo "https://www.abokor.shop/blood/download_apk.php\n";
        exit;
    }
}

$parts = glob(__DIR__ . '/downloads/bloodsave.part*') ?: [];
sort($parts, SORT_NATURAL);
if (!empty($parts)) {
    $total = 0;
    foreach ($parts as $part) {
        $total += filesize($part);
    }
    echo "FOUND: split APK parts\n";
    echo "Parts: " . count($parts) . "\n";
    echo "Total size: " . round($total / 1024 / 1024, 1) . " MB\n";
    echo "\nDownload link:\n";
    echo "https://www.abokor.shop/blood/download_apk.php\n";
    exit;
}

echo "NOT FOUND\n\n";
echo "Please upload all bloodsave.partXX files to:\n";
echo "/abokor.shop/htdocs/blood/downloads/\n";
