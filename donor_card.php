<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';
requireLogin();

// Fail-safe language inclusion
if (file_exists('includes/languages.php')) {
    require_once 'includes/languages.php';
} else {
    if (!function_exists('__')) {
        function __($key) { return $key; }
    }
}

$id = (int)($_GET['id'] ?? 0);
$donor = getDonorById($id);

if (!$donor) {
    die("Donor not found.");
}

$pageTitle = "Donor Card - " . $donor['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800&family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; }
        .font-display { font-family: 'Poppins', sans-serif; }
        .card-container {
            width: 500px;
            height: 300px;
            background: linear-gradient(135deg, #D90429 0%, #8D0801 100%);
            border-radius: 24px;
            position: relative;
            overflow: hidden;
            color: white;
            box-shadow: 0 25px 50px -12px rgba(217, 4, 41, 0.5);
            margin: 100px auto;
        }
        .card-glass {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .chip {
            width: 45px;
            height: 35px;
            background: linear-gradient(135deg, #ffd700 0%, #b8860b 100%);
            border-radius: 6px;
        }
        @media print {
            body { background: white; margin: 0; }
            .no-print { display: none; }
            .card-container { margin: 0; box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
</head>
<body class="flex flex-col items-center justify-center min-h-screen">

    <div class="card-container">
        <div class="card-glass"></div>
        
        <!-- Decoration -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>

        <div class="relative z-10 p-8 h-full flex flex-col justify-between">
            <!-- Top Section -->
            <div class="flex justify-between items-start">
                <div>
                    <div class="flex items-center space-x-2 mb-1">
                        <i class="fas fa-drop text-2xl"></i>
                        <span class="text-xl font-display font-black tracking-tight text-white">Blood<span class="text-white/70">Save</span></span>
                    </div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-white/60">Official Donor Identity</p>
                </div>
                <div class="w-16 h-16 bg-white/10 backdrop-blur-md rounded-2xl flex items-center justify-center border border-white/20">
                    <span class="text-2xl font-black"><?= $donor['blood_type'] ?></span>
                </div>
            </div>

            <!-- Middle Section -->
            <div class="flex items-end space-x-6">
                <div class="w-24 h-24 bg-white/20 rounded-2xl border-2 border-white/30 flex items-center justify-center overflow-hidden">
                    <i class="fas fa-user text-4xl text-white/40"></i>
                </div>
                <div class="flex-1">
                    <h2 class="text-2xl font-black font-display tracking-tight leading-none mb-1"><?= strtoupper($donor['name']) ?></h2>
                    <p class="text-xs font-bold text-white/70 mb-4">DONOR ID: #BS-<?= str_pad($donor['id'], 5, '0', STR_PAD_LEFT) ?></p>
                    <div class="flex space-x-4">
                        <div>
                            <p class="text-[8px] font-black text-white/50 uppercase">Issue Date</p>
                            <p class="text-[10px] font-bold"><?= date('M Y') ?></p>
                        </div>
                        <div>
                            <p class="text-[8px] font-black text-white/50 uppercase">Location</p>
                            <p class="text-[10px] font-bold"><?= htmlspecialchars($donor['city']) ?></p>
                        </div>
                        <div>
                            <p class="text-[8px] font-black text-white/50 uppercase">Last Donation</p>
                            <?php 
                                $last_donation = $donor['last_donation_date'] ?? null;
                                if ($last_donation) {
                                    $is_today = ($last_donation === date('Y-m-d'));
                                    $three_months_ago = date('Y-m-d', strtotime('-3 months'));
                                    $is_eligible = ($last_donation <= $three_months_ago);
                                    
                                    if ($is_today) {
                                        echo '<p class="text-[10px] font-bold text-yellow-300">Donated Today!</p>';
                                    } elseif ($is_eligible) {
                                        echo '<p class="text-[10px] font-bold text-green-300">Ready (Active)</p>';
                                    } else {
                                        // Show the date if they are in the recovery period (less than 3 months ago)
                                        echo '<p class="text-[10px] font-bold">' . date('d M Y', strtotime($last_donation)) . '</p>';
                                    }
                                } else {
                                    echo '<p class="text-[10px] font-bold text-green-300">Ready (New)</p>';
                                }
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Section -->
            <div class="flex justify-between items-center pt-4 border-t border-white/10">
                <div class="flex items-center space-x-4">
                    <div class="chip"></div>
                    <div class="text-[10px] font-black text-white/40">GENUINE DONOR CARD</div>
                </div>
                <!-- QR Code -->
                <?php
                    // Create the full URL dynamically based on the current domain
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                    $card_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
                    $qr_data = urlencode($card_url);
                ?>
                <div class="bg-white p-1 rounded-lg shadow-xl shadow-black/20 transform rotate-2">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=<?= $qr_data ?>&color=000000&bgcolor=ffffff&margin=1" alt="QR" class="w-12 h-12">
                </div>
            </div>
        </div>
    </div>

    <div class="no-print mt-10 flex flex-wrap justify-center gap-4">
        <!-- WhatsApp Share Button -->
        <?php
            // Create the full URL dynamically based on the current domain
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $card_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
            $wa_message = urlencode("Hello " . strtoupper($donor['name']) . ",\nHere is your official BloodSave Donor Card. Thank you for being a hero and saving lives!\n\nView it here: " . $card_url);
            // Clean phone number (remove spaces, ensure country code)
            $phone = preg_replace('/[^0-9+]/', '', $donor['phone']);
        ?>
        <a href="https://wa.me/<?= str_replace('+', '', $phone) ?>?text=<?= $wa_message ?>" target="_blank" class="px-8 py-4 bg-green-500 text-white font-black rounded-2xl shadow-xl hover:scale-105 transition-all flex items-center">
            <i class="fab fa-whatsapp text-xl mr-2"></i> WHATSAPP SHARE
        </a>
        
        <button onclick="window.print()" class="px-8 py-4 bg-primary text-white font-black rounded-2xl shadow-xl hover:scale-105 transition-all flex items-center">
            <i class="fas fa-print mr-2"></i> PRINT CARD
        </button>
        <button onclick="window.close()" class="px-8 py-4 bg-gray-200 text-gray-700 font-black rounded-2xl hover:bg-gray-300 transition-all">
            CLOSE
        </button>
    </div>

</body>
</html>
