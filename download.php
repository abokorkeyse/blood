<?php
require_once __DIR__ . '/includes/apk.php';
$files = bloodApkFiles();
$apkUrl = 'download_apk.php';
$apkSize = $files ? round(array_sum(array_map('filesize', $files)) / 1048576, 1) . ' MB' : 'APK diyaar ma aha';
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BloodSave | Rakib app-ka</title>
    <?php require __DIR__ . '/includes/pwa.php'; ?>
    <style>
        :root {
            --red: #d90429;
            --ink: #17213a;
            --muted: #667085;
            --bg: #f8fafc;
            --card: #ffffff;
            --line: #e5e7eb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: radial-gradient(circle at top left, #ffe3e8 0, transparent 36%), var(--bg);
            color: var(--ink);
            min-height: 100vh;
        }

        .wrap {
            width: min(1040px, calc(100% - 32px));
            margin: 0 auto;
            padding: 42px 0;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 42px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            font-size: 22px;
        }

        .logo {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: var(--red);
            color: #fff;
            font-size: 24px;
        }

        .home {
            color: var(--red);
            text-decoration: none;
            font-weight: 700;
        }

        .hero {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 360px;
            gap: 28px;
            align-items: stretch;
        }

        .panel {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid var(--line);
            border-radius: 28px;
            box-shadow: 0 24px 70px rgba(23, 33, 58, 0.12);
            padding: 34px;
        }

        h1 {
            margin: 0;
            font-size: clamp(34px, 6vw, 62px);
            line-height: 1;
            letter-spacing: 0;
        }

        .lead {
            margin: 18px 0 0;
            max-width: 680px;
            color: var(--muted);
            font-size: 18px;
            line-height: 1.6;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 28px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 52px;
            padding: 0 22px;
            border-radius: 999px;
            font-weight: 800;
            text-decoration: none;
        }

        .primary {
            color: #fff;
            background: var(--red);
            box-shadow: 0 12px 24px rgba(217, 4, 41, 0.28);
        }

        .secondary {
            color: var(--red);
            border: 1px solid rgba(217, 4, 41, 0.3);
            background: #fff;
        }

        .phone-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 420px;
            background: linear-gradient(180deg, #d90429, #9b001d);
            color: #fff;
            overflow: hidden;
            position: relative;
        }

        .phone-card::after {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            right: -70px;
            top: -50px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.16);
        }

        .apk-meta {
            position: relative;
            z-index: 1;
        }

        .apk-meta strong {
            display: block;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .apk-meta span {
            display: block;
            color: rgba(255, 255, 255, 0.82);
            line-height: 1.6;
        }

        .steps {
            margin-top: 28px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .step {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 18px;
        }

        .step b {
            display: block;
            color: var(--red);
            margin-bottom: 8px;
        }

        .step p {
            margin: 0;
            color: var(--muted);
            line-height: 1.5;
        }

        .note {
            margin-top: 22px;
            padding: 16px 18px;
            border-radius: 18px;
            background: #fff4f6;
            border: 1px solid #ffd1da;
            color: #7a0017;
            line-height: 1.5;
        }

        footer {
            margin-top: 34px;
            color: var(--muted);
            font-size: 14px;
            text-align: center;
        }

        @media (max-width: 820px) {
            .hero,
            .steps {
                grid-template-columns: 1fr;
            }

            .top {
                align-items: flex-start;
                flex-direction: column;
            }

            .panel {
                padding: 24px;
                border-radius: 22px;
            }

            .phone-card {
                min-height: 260px;
            }
        }
    </style>
</head>
<body>
    <main class="wrap">
        <header class="top">
            <div class="brand">
                <div class="logo">♥</div>
                <span>BloodSave</span>
            </div>
            <a class="home" href="index.php">Back to website</a>
        </header>

        <section class="hero">
            <div class="panel">
                <h1>Rakib BloodSave</h1>
                <p class="lead">
                    Ku rakib telefoonkaaga ama kombiyuutarkaaga si aad u raadiso dhiig-bixiye,
                    u dirto codsi degdeg ah, una qabsato ballan dhiig-bixin.
                </p>

                <div class="actions">
                    <button type="button" class="btn primary" style="cursor:pointer;border:0" data-install>Rakib app-ka</button>
                    <?php if ($files): ?>
                    <a class="btn secondary" href="<?php echo htmlspecialchars($apkUrl, ENT_QUOTES); ?>">
                        Download Android APK
                    </a>
                    <?php endif; ?>
                    <a class="btn secondary" href="api/health">API Status</a>
                </div>

                <div class="note">
                    Rakibidda browser-ka uma baahna APK. Tilmaamaha hoose waxay u gaar yihiin APK-ga Android.
                </div>

                <div class="steps">
                    <div class="step">
                        <b>1. Download</b>
                        <p>Taabo badhanka Download Android APK.</p>
                    </div>
                    <div class="step">
                        <b>2. Allow</b>
                        <p>Haddii Android ku weydiiyo, u ogolow browser-ka inuu install sameeyo.</p>
                    </div>
                    <div class="step">
                        <b>3. Install</b>
                        <p>Fur file-ka APK-ga kadib taabo Install.</p>
                    </div>
                </div>
            </div>

            <aside class="panel phone-card">
                <div class="apk-meta">
                    <strong>BloodSave APK</strong>
                    <span>Version: 3.0.0</span>
                    <span>Size: <?php echo htmlspecialchars($apkSize, ENT_QUOTES); ?></span>
                    <span>Developer: Abokor Tech</span>
                </div>
                <div class="apk-meta">
                    <strong>Support</strong>
                    <span>abokor445@hotmail.com</span>
                    <a href="index.php">BloodSave</a>
                </div>
            </aside>
        </section>

        <footer>
            © <?php echo date('Y'); ?> BloodSave by Abokor Tech. All rights reserved.
        </footer>
    </main>
</body>
</html>
