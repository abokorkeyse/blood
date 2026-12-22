<?php
require_once 'db.php';
require_once 'includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$private = isLoggedIn() || approvedHospital() !== null;
$pageTitle = "Find Donors";
include 'includes/header.php';

$search = validateBloodType($_GET['blood_type'] ?? '') ?: '';
if (!$private) {
    $stmt = $conn->prepare("SELECT city,blood_type,COUNT(*) AS total FROM donors
        WHERE status='Active' AND (?='' OR blood_type=?) GROUP BY city,blood_type ORDER BY city,blood_type");
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
} elseif ($search !== '') {
    $stmt = $conn->prepare("SELECT name, phone, city, neighborhood, blood_type FROM donors WHERE status = 'Active' AND blood_type = ? ORDER BY name");
    $stmt->bind_param("s", $search);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT name, phone, city, neighborhood, blood_type FROM donors WHERE status = 'Active' ORDER BY blood_type, name");
}

$blood_types = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];
$colors = [
    "A+" => "bg-red-500", "A-" => "bg-red-600",
    "B+" => "bg-blue-500", "B-" => "bg-blue-600",
    "AB+" => "bg-purple-500", "AB-" => "bg-purple-600",
    "O+" => "bg-green-500", "O-" => "bg-green-600"
];
?>

<section class="py-12 relative">
    <div class="max-w-7xl mx-auto px-6">
        <!-- Header & Filter -->
        <div class="mb-12">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                <div class="max-w-2xl">
                    <h1 class="text-4xl lg:text-5xl font-bold font-display mb-4">Tusaha <span class="text-primary">Deeq-bixiyayaasha</span></h1>
                    <p class="text-gray-500 dark:text-gray-400">Si fudud u raadso oo ula xidhiidh deeq-bixiyayaasha diyaar u ah inay ku caawiyaan.</p>
                </div>
                
                <div class="glass p-3 rounded-2xl flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-widest text-gray-400 px-3">Filter:</span>
                    <a href="blood.php" class="px-4 py-2 rounded-xl text-sm font-bold transition-all <?= $search == '' ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'hover:bg-gray-100 dark:hover:bg-gray-800' ?>">All</a>
                    <?php foreach ($blood_types as $type): ?>
                        <a href="blood.php?blood_type=<?= urlencode($type) ?>" 
                           class="px-4 py-2 rounded-xl text-sm font-bold transition-all <?= $search == $type ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'hover:bg-gray-100 dark:hover:bg-gray-800' ?>">
                            <?= $type ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Donor Stats / Quick View -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-4 mb-16">
            <?php foreach ($blood_types as $type): 
                $count_query = $conn->prepare("SELECT COUNT(*) as count FROM donors WHERE status = 'Active' AND blood_type = ?");
                $count_query->bind_param("s", $type);
                $count_query->execute();
                $count = $count_query->get_result()->fetch_assoc()['count'];
                $color = $colors[$type];
            ?>
                <div class="glass p-4 rounded-3xl text-center group hover:border-primary/50 transition-all cursor-pointer" onclick="window.location.href='blood.php?blood_type=<?= urlencode($type) ?>'">
                    <div class="w-10 h-10 <?= $color ?> rounded-full flex items-center justify-center mx-auto mb-3 shadow-lg group-hover:scale-110 transition-transform">
                        <span class="text-white text-xs font-bold"><?= $type ?></span>
                    </div>
                    <div class="text-xl font-bold font-display"><?= $count ?></div>
                    <div class="text-[10px] text-gray-400 uppercase font-bold tracking-tighter">Donors</div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Results Grid -->
        <?php if (!$private): ?>
            <div class="flex flex-wrap gap-6 mb-6 font-bold">
                <a class="text-primary" href="emergency.php">Codso dhiig degdeg ah</a>
                <a href="portal.php">Gelitaanka isbitaallada</a>
            </div>
            <?php if (!$result->num_rows): ?><p>Hadda lama helin deeq-bixiyeyaal.</p><?php endif; ?>
            <?php while ($group = $result->fetch_assoc()): ?>
                <div class="flex justify-between gap-3 border-b py-4">
                    <span><?= htmlspecialchars($group['city']) ?></span>
                    <strong><?= htmlspecialchars($group['blood_type']) ?> · <?= (int)$group['total'] ?></strong>
                </div>
            <?php endwhile; ?>
        <?php elseif ($result->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php while($row = $result->fetch_assoc()): 
                    $btype = $row["blood_type"];
                    $bcolor = $colors[$btype] ?? "bg-gray-500";
                ?>
                    <div class="glass dark:bg-gray-900/50 p-6 rounded-[32px] hover-card border-white/20 group relative overflow-hidden">
                        <!-- Blood Type Badge Floating -->
                        <div class="absolute top-6 right-6 w-14 h-14 <?= $bcolor ?> rounded-2xl flex flex-col items-center justify-center shadow-lg shadow-black/10 group-hover:rotate-12 transition-transform">
                            <span class="text-white text-lg font-black leading-none"><?= htmlspecialchars($btype) ?></span>
                            <i class="fas fa-drop text-white/50 text-[10px] mt-1"></i>
                        </div>

                        <div class="flex items-start space-x-4">
                            <div class="w-16 h-16 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center overflow-hidden flex-shrink-0">
                                <i class="fas fa-user mx-auto" aria-hidden="true"></i>
                            </div>
                            <div class="pr-12">
                                <h3 class="text-xl font-bold text-secondary dark:text-white line-clamp-1 group-hover:text-primary transition-colors">
                                    <?= htmlspecialchars($row["name"]) ?>
                                </h3>
                                <div class="flex items-center text-xs text-gray-400 mt-1">
                                    <i class="fas fa-map-marker-alt mr-1 text-primary"></i>
                                    <?= htmlspecialchars($row["city"]) ?>, <?= htmlspecialchars($row["neighborhood"]) ?>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 pt-6 border-t border-gray-100 dark:border-gray-800 grid grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider">Magaalada</p>
                                <p class="text-sm font-semibold"><?= htmlspecialchars($row["city"]) ?></p>
                            </div>
                            <div class="space-y-1">
                                <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider">Xaafadda</p>
                                <p class="text-sm font-semibold"><?= htmlspecialchars($row["neighborhood"]) ?></p>
                            </div>
                        </div>

                        <div class="mt-6 flex gap-3">
                            <a href="tel:<?= htmlspecialchars($row["phone"]) ?>" 
                               class="flex-1 bg-secondary text-white py-3 rounded-2xl text-sm font-bold flex items-center justify-center hover:bg-primary transition-all shadow-lg shadow-secondary/10">
                                <i class="fas fa-phone-alt mr-2"></i> Wac
                            </a>
                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $row["phone"]) ?>"
                               class="w-12 h-12 rounded-2xl bg-green-500/10 text-green-600 flex items-center justify-center hover:bg-green-500 hover:text-white transition-all">
                                <i class="fab fa-whatsapp text-xl"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <div class="mt-16 glass p-6 rounded-3xl text-center max-w-sm mx-auto border-none">
                <p class="text-sm text-gray-500">
                    Waxaan helnay <span class="text-primary font-bold"><?= $result->num_rows ?></span> deeq-bixiyayaal.
                </p>
            </div>
        <?php else: ?>
            <div class="text-center py-20 glass rounded-[40px] border-none">
                <div class="w-24 h-24 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-search text-gray-300 text-4xl"></i>
                </div>
                <h3 class="text-2xl font-bold mb-2">Lama helin wax natiijo ah</h3>
                <p class="text-gray-500 max-w-sm mx-auto mb-8">Ma jiro deeq-bixiye laga helay nooca dhiigga aad raadinayso hadda.</p>
                <a href="register.php" class="bg-primary text-white px-8 py-4 rounded-2xl font-bold hover:scale-105 transition-all inline-block">
                    Noqo Deeq-bixiyihii ugu horeeyay
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
<?php $conn->close(); ?>
