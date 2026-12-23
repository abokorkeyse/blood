<?php $pwaRoot = htmlspecialchars($assetBase ?? '.', ENT_QUOTES, 'UTF-8'); ?>
<link rel="manifest" href="<?= $pwaRoot ?>/manifest.webmanifest">
<link rel="apple-touch-icon" href="<?= $pwaRoot ?>/assets/pwa/icon-180.png">
<link rel="icon" href="<?= $pwaRoot ?>/assets/pwa/icon-192.png" type="image/png">
<meta name="theme-color" content="#c81036">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="BloodSave">
<script src="<?= $pwaRoot ?>/install.js"></script>
