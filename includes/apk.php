<?php
function bloodApkFiles(): array
{
    $root = dirname(__DIR__);
    foreach (["$root/downloads", "$root/downloads/downloads", $root] as $folder) {
        foreach (['bloodsave.apk', 'bloodsave.dat', 'bloodsave.bin', 'app-release.apk'] as $name) {
            $file = "$folder/$name";
            if (is_file($file) && is_readable($file) && filesize($file) > 0) {
                return [$file];
            }
        }
        // The packaged Android 3.0.0 release has exactly 13 chunks.
        $parts = glob("$folder/bloodsave.part*") ?: [];
        if (count($parts) !== 13) continue;
        foreach ($parts as $i => $file) {
            if (basename($file) !== sprintf('bloodsave.part%02d', $i + 1)
                || !is_readable($file) || filesize($file) !== ($i < 12 ? 4194304 : 2176847)) {
                continue 2;
            }
        }
        return $parts;
    }
    return [];
}
