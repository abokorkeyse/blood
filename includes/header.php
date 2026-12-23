<?php
require_once __DIR__ . '/../config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$assetScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

if (($phpPosition = strpos($assetScript, '.php')) !== false) {
    $assetScript = substr($assetScript, 0, $phpPosition + 4);
}

$assetPath = dirname($assetScript);
$assetPath = ($assetPath === '/' || $assetPath === '\\' || $assetPath === '.') ? '' : $assetPath;
$assetBase = $assetPath;
$darkModeVersion = @filemtime(__DIR__ . '/../dark-mode.js') ?: time();
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <?php require __DIR__ . '/pwa.php'; ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . " - BloodSave v3.0" : "BloodSave - Donate Blood, Save Lives (v3.0)"; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#E60026',
                        'primary-dark': '#A3001B',
                        'primary-light': '#FF2E4D',
                        secondary: '#0F172A',
                        accent: '#38BDF8',
                        'dark-surface': '#0B0F19'
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        display: ['Outfit', 'sans-serif'],
                    },
                    boxShadow: {
                        'glow': '0 0 25px rgba(230, 0, 38, 0.4)',
                        'glow-lg': '0 0 40px rgba(230, 0, 38, 0.5)',
                        'glass': '0 20px 40px -15px rgba(0, 0, 0, 0.07)',
                    }
                }
            }
        }
    </script>
    <script>
        (function () {
            function applyTheme(theme) {
                const isDark = theme === 'dark' || (theme === null && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', isDark);
            }

            const storedTheme = localStorage.getItem('theme');
            const legacyTheme = localStorage.getItem('darkMode');
            applyTheme(storedTheme || (legacyTheme === 'true' ? 'dark' : legacyTheme === 'false' ? 'light' : null));

            window.toggleDarkMode = window.toggleDarkMode || function () {
                const nextTheme = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
                localStorage.setItem('theme', nextTheme);
                localStorage.setItem('darkMode', nextTheme === 'dark' ? 'true' : 'false');
                applyTheme(nextTheme);
            };
        })();
    </script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= htmlspecialchars($assetBase) ?>/assets/css/v2.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Dark Mode Script -->
    <script src="<?= htmlspecialchars($assetBase) ?>/dark-mode.js?v=<?= (int)$darkModeVersion ?>" defer></script>
</head>
<body class="bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100 transition-colors duration-500">
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once 'includes/functions.php';
    
    // Fail-safe language inclusion
    if (file_exists('includes/languages.php')) {
        require_once 'includes/languages.php';
    } else {
        // Fallback function if file is missing on server
        if (!function_exists('__')) {
            function __($key) { return $key; }
        }
        $lang = 'en';
    }
    ?>

    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 transition-all duration-300 px-4 py-4" id="mainNav">
        <div class="max-w-7xl mx-auto">
            <div class="glass dark:bg-gray-900/80 rounded-2xl px-3 sm:px-6 py-3 flex justify-between items-center">
                <!-- Logo -->
                <a href="index.php" class="flex items-center space-x-2 group">
                    <div class="relative">
                        <i class="fas fa-drop text-primary text-3xl blood-drop animate-pulse-soft"></i>
                        <i class="fas fa-heart text-white text-[10px] absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2"></i>
                    </div>
                    <span class="text-xl sm:text-2xl font-display font-bold text-secondary dark:text-white">
                        Blood<span class="text-primary">Save</span>
                        <span class="hidden sm:inline text-[10px] align-top ml-1 font-normal text-primary">v3.0</span>
                    </span>
                </a>

                <!-- Desktop Menu -->
                <div class="hidden xl:flex items-center space-x-1">
                    <a href="index.php" class="px-4 py-2 rounded-xl text-sm font-medium hover:bg-primary/10 hover:text-primary transition-all duration-300 flex items-center">
                        <i class="fas fa-home-alt mr-2 opacity-70"></i> <?= __('home') ?>
                    </a>
                    <a href="register.php" class="px-4 py-2 rounded-xl text-sm font-medium hover:bg-primary/10 hover:text-primary transition-all duration-300 flex items-center">
                        <i class="fas fa-user-plus mr-2 opacity-70"></i> <?= __('register') ?>
                    </a>
                    <a href="blood.php" class="px-4 py-2 rounded-xl text-sm font-medium hover:bg-primary/10 hover:text-primary transition-all duration-300 flex items-center">
                        <i class="fas fa-tint mr-2 opacity-70"></i> <?= __('find_blood') ?>
                    </a>
                    <div class="relative group">
                        <button class="px-4 py-2 rounded-xl text-sm font-medium hover:bg-primary/10 hover:text-primary transition-all duration-300 flex items-center">
                            Explore <i class="fas fa-chevron-down ml-2 text-[10px] group-hover:rotate-180 transition-transform duration-300"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-56 glass dark:bg-gray-800 rounded-2xl shadow-2xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 p-2 border border-white/20">
                            <a href="rewards.php" class="flex items-center px-4 py-3 rounded-xl text-sm hover:bg-primary hover:text-white transition-all duration-200">
                                <i class="fas fa-trophy mr-3"></i> <?= __('rewards') ?>
                            </a>
                            <a href="appointments.php" class="flex items-center px-4 py-3 rounded-xl text-sm hover:bg-primary hover:text-white transition-all duration-200">
                                <i class="fas fa-calendar-check mr-3"></i> <?= __('appointments') ?>
                            </a>
                            <a href="emergency.php" class="flex items-center px-4 py-3 rounded-xl text-sm hover:bg-primary hover:text-white transition-all duration-200">
                                <i class="fas fa-ambulance mr-3 text-red-500 group-hover:text-white"></i> <?= __('emergency') ?>
                            </a>
                            <div class="h-[1px] bg-gray-200 dark:bg-gray-700 my-2 mx-2"></div>
                            <a href="about.php" class="flex items-center px-4 py-3 rounded-xl text-sm hover:bg-gray-100 dark:hover:bg-gray-700 transition-all duration-200">
                                <i class="fas fa-info-circle mr-3"></i> <?= __('about') ?>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Right Actions -->
                <div class="flex items-center space-x-3">
                    <!-- Language Switcher -->
                    <div class="hidden sm:flex items-center bg-gray-100 dark:bg-white/5 rounded-xl p-1">
                        <a href="?lang=so" class="px-3 py-1 rounded-lg text-[10px] font-black transition-all <?= $lang === 'so' ? 'bg-primary text-white shadow-lg' : 'text-gray-500 hover:text-primary' ?>">SO</a>
                        <a href="?lang=en" class="px-3 py-1 rounded-lg text-[10px] font-black transition-all <?= $lang === 'en' ? 'bg-primary text-white shadow-lg' : 'text-gray-500 hover:text-primary' ?>">EN</a>
                    </div>

                    <button id="dark-mode-toggle" onclick="toggleDarkMode()" class="w-10 h-10 rounded-xl glass flex items-center justify-center hover:bg-primary/10 hover:text-primary transition-all duration-300">
                        <i class="fas fa-moon"></i>
                    </button>
                    <a href="admin.php" class="hidden sm:flex items-center bg-secondary dark:bg-white dark:text-secondary text-white px-5 py-2.5 rounded-xl text-sm font-semibold btn-premium shadow-lg shadow-secondary/20">
                        <i class="fas fa-shield-halved mr-2"></i> <?= __('admin') ?>
                    </a>
                    <button aria-label="Menu" aria-expanded="false" aria-controls="mobile-menu" class="xl:hidden w-10 h-10 rounded-xl glass flex items-center justify-center" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars-staggered"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="xl:hidden hidden absolute top-full left-4 right-4 mt-2" id="mobile-menu" style="max-height:calc(100dvh - 108px);overflow-y:auto">
            <div class="glass dark:bg-gray-900 rounded-3xl p-6 shadow-2xl border border-white/20">
                <div class="space-y-4">
                    <a href="index.php" class="flex items-center space-x-3 p-3 rounded-2xl hover:bg-primary/10 hover:text-primary transition-all">
                        <i class="fas fa-home"></i> <span><?= __('home') ?></span>
                    </a>
                    <a href="register.php" class="flex items-center space-x-3 p-3 rounded-2xl hover:bg-primary/10 hover:text-primary transition-all">
                        <i class="fas fa-user-plus"></i> <span><?= __('register') ?></span>
                    </a>
                    <a href="blood.php" class="flex items-center space-x-3 p-3 rounded-2xl hover:bg-primary/10 hover:text-primary transition-all">
                        <i class="fas fa-tint"></i> <span><?= __('find_blood') ?></span>
                    </a>
                    <div class="flex justify-around sm:hidden">
                        <a href="?lang=so" class="p-3">Soomaali</a>
                        <a href="?lang=en" class="p-3">English</a>
                    </div>
                    <a href="emergency.php" class="flex items-center space-x-3 p-3 rounded-2xl bg-red-50 dark:bg-red-950/30 text-red-600 font-bold">
                        <i class="fas fa-ambulance"></i> <span><?= __('emergency') ?></span>
                    </a>
                    <a href="admin.php" class="flex items-center space-x-3 p-3 rounded-2xl bg-secondary text-white">
                        <i class="fas fa-lock"></i> <span><?= __('admin') ?></span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
            document.querySelector('[aria-controls="mobile-menu"]').setAttribute('aria-expanded', String(!menu.classList.contains('hidden')));
        }

        // Scroll listener for nav
        window.addEventListener('scroll', () => {
            const nav = document.getElementById('mainNav');
            if (window.scrollY > 20) {
                nav.classList.add('py-2');
            } else {
                nav.classList.remove('py-2');
            }
        });
    </script>
    
    <div class="pt-28"> <!-- Spacer for fixed nav -->
