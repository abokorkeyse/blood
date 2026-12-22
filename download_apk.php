<?php
$apkCandidates = [
    __DIR__ . '/downloads/bloodsave.apk',
    __DIR__ . '/downloads/bloodsave.dat',
    __DIR__ . '/downloads/bloodsave.bin',
    __DIR__ . '/downloads/downloads/bloodsave.apk',
    __DIR__ . '/bloodsave.apk',
    __DIR__ . '/bloodsave.dat',
    __DIR__ . '/app-release.apk',
    dirname(__DIR__) . '/downloads/bloodsave.apk',
    dirname(__DIR__) . '/downloads/bloodsave.dat',
    dirname(__DIR__) . '/bloodsave.apk',
];
$apkPath = null;
foreach ($apkCandidates as $candidate) {
    if (file_exists($candidate) && is_readable($candidate)) {
        $apkPath = $candidate;
        break;
    }
}
$partPattern = __DIR__ . '/downloads/bloodsave.part*';
$apkParts = glob($partPattern) ?: [];
sort($apkParts, SORT_NATURAL);
$downloadName = 'BloodSave-Android-v3.0.0.apk';

if ($apkPath === null && empty($apkParts)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "BloodSave APK file not found.\n\n";
    echo "Upload this local file:\n";
    echo "C:\\Users\\abokor keyse\\Desktop\\bloodsave_parts\\bloodsave.part01 ...\n\n";
    echo "To this server path:\n";
    echo "/abokor.shop/htdocs/blood/downloads/\n\n";
    echo "The final URL should be:\n";
    echo "https://www.abokor.shop/blood/download_apk.php\n";
    exit;
}

$contentLength = 0;
if ($apkPath !== null) {
    $contentLength = filesize($apkPath);
} else {
    foreach ($apkParts as $part) {
        $contentLength += filesize($part);
    }
}

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: application/vnd.android.package-archive');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Transfer-Encoding: binary');
header('Content-Length: ' . $contentLength);
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
header('X-Content-Type-Options: nosniff');

if ($apkPath !== null) {
    $apkParts = [$apkPath];
}

foreach ($apkParts as $part) {
    $handle = fopen($part, 'rb');
    if ($handle === false) {
        continue;
    }
    while (!feof($handle)) {
        echo fread($handle, 1024 * 1024);
        flush();
    }
    fclose($handle);
}
exit;
