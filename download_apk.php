<?php
require_once __DIR__ . '/includes/apk.php';
$apkParts = bloodApkFiles();
if (!$apkParts) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('BloodSave APK diyaar ma aha.');
}
$downloadName = 'BloodSave-Android-v3.0.0.apk';
$contentLength = array_sum(array_map('filesize', $apkParts));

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

if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;

foreach ($apkParts as $part) {
    $handle = fopen($part, 'rb');
    if ($handle === false) {
        exit;
    }
    while (!feof($handle)) {
        echo fread($handle, 1024 * 1024);
        flush();
    }
    fclose($handle);
}
exit;
