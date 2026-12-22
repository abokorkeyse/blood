<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Handle login logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (isLoggedIn()) {
        header('Location: admin.php', true, 303);
        exit();
    }
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $_SESSION['login_error'] = 'Foomkii hore ma shaqaynayo. Fadlan halkan mar kale ka gal.';
    } elseif (loginUser(sanitizeInput($_POST['username'] ?? ''), $_POST['password'] ?? '')) {
        header('Location: admin.php', true, 303);
        exit();
    } else {
        $_SESSION['login_error'] = 'Invalid credentials.';
    }
}

// Handle logout
if (isset($_POST['logout'])) {
    requireCsrf();
    logoutUser();
    header('Location: admin.php');
    exit();
}

// Include header (Handles translations)
include 'includes/header.php';

try {
    $login_error = $_SESSION['login_error'] ?? '';
    unset($_SESSION['login_error']);

    // Filter logic
    $search = sanitizeInput($_GET['search'] ?? '');
    $blood_type_filter = sanitizeInput($_GET['blood_type'] ?? '');
    $status_filter = sanitizeInput($_GET['status'] ?? '');

    $is_logged_in = isLoggedIn();
    $pageTitle = $is_logged_in ? __("dashboard") : __("login");

    if ($is_logged_in) {
        $valid_blood_types = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dispose_inventory'])) {
            if (validateCSRFToken($_POST['csrf_token'] ?? '')) {
                markBloodAsExpired((int)$_POST['inventory_id']);
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dispose_all_expired'])) {
            if (validateCSRFToken($_POST['csrf_token'] ?? '')) {
                $expired = getExpiringBlood(0);
                while ($expired && ($expired_item = $expired->fetch_assoc())) {
                    if (($expired_item['expiry_date'] ?? '') < date('Y-m-d')) {
                        markBloodAsExpired((int)$expired_item['id']);
                    }
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_blood_type'])) {
            if (validateCSRFToken($_POST['csrf_token'] ?? '')) {
                $id = (int)($_POST['donor_id'] ?? 0);
                $new_blood_type = sanitizeInput($_POST['new_blood_type'] ?? '');
                if (validateBloodType($new_blood_type)) {
                    $stmt = $conn->prepare("UPDATE donors SET blood_type = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->bind_param("si", $new_blood_type, $id);
                    $stmt->execute();
                }
            }
        }

        // Handle delete action
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_donor'])) {
            if (validateCSRFToken($_POST['csrf_token'] ?? '')) {
                $id = (int)$_POST['donor_id'];
                $donor = getDonorById($id);
                $stmt = $conn->prepare("DELETE FROM donors WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                }
            }
        }

        // Fetch Donors
        $query = "SELECT * FROM donors WHERE 1=1";
        $params = [];
        $types = "";

        if (!empty($search)) {
            $query .= " AND (name LIKE ? OR phone LIKE ? OR city LIKE ?)";
            $search_param = "%$search%";
            $params = array_merge($params, [$search_param, $search_param, $search_param]);
            $types .= "sss";
        }
        if (!empty($blood_type_filter)) {
            $query .= " AND blood_type = ?";
            $params[] = $blood_type_filter;
            $types .= "s";
        }
        if (!empty($status_filter)) {
            $query .= " AND status = ?";
            $params[] = $status_filter;
            $types .= "s";
        }
        $query .= " ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        // Get Analytics & Inventory
        $stats = getDetailedStats();
        $inventory = getBloodInventory();

        $invalid_donor_count = 0;
        $invalid_result = $conn->query("SELECT COUNT(*) as total FROM donors WHERE blood_type NOT IN ('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-')");
        if ($invalid_result) {
            $invalid_donor_count = (int)$invalid_result->fetch_assoc()['total'];
        }

        $using_default_password = false;
        if (!empty($_SESSION['admin_id'])) {
            $stmt = $conn->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['admin_id']);
            $stmt->execute();
            $admin_user = $stmt->get_result()->fetch_assoc();
            $using_default_password = $admin_user && password_verify('admin123', $admin_user['password_hash']);
        }
    }
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 min-h-[70vh]">
    <?php if (!$is_logged_in): ?>
        <!-- LOGIN UI -->
        <div class="flex items-center justify-center py-20">
            <div class="w-full max-w-md">
                <div class="text-center mb-10">
                    <div class="w-20 h-20 bg-primary/10 rounded-3xl flex items-center justify-center mx-auto mb-6 rotate-12">
                        <i class="fas fa-shield-halved text-primary text-3xl"></i>
                    </div>
                    <h2 class="text-4xl font-black text-secondary dark:text-white tracking-tight"><?= __("admin") ?></h2>
                    <p class="text-gray-500 font-medium"><?= __("login") ?> Authorized Access Only</p>
                </div>

                <?php if ($login_error): ?>
                    <div class="glass border-red-500/20 bg-red-500/5 p-4 rounded-2xl flex items-center space-x-3 mb-6">
                        <i class="fas fa-exclamation-circle text-red-500"></i>
                        <span class="text-sm font-bold text-red-600"><?= $login_error ?></span>
                    </div>
                <?php endif; ?>

                <form id="admin-login" action="admin.php" method="POST" class="glass p-8 rounded-[2.5rem] border border-white/20 shadow-2xl space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="login" value="1">
                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Username</label>
                        <input type="text" name="username" required class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary font-bold">
                    </div>
                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Password</label>
                        <input type="password" name="password" required class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary font-bold">
                    </div>
                    <button type="submit" class="w-full py-5 bg-primary text-white font-black rounded-3xl shadow-xl shadow-primary/20 hover:scale-[1.02] active:scale-95 transition-all">
                        <?= __("login") ?> Securely
                    </button>
                </form>
                <script>
                    const loginForm = document.getElementById('admin-login');
                    const loginButton = loginForm.querySelector('button[type="submit"]');
                    loginForm.addEventListener('submit', event => {
                        if (loginButton.disabled) event.preventDefault();
                        loginButton.disabled = true;
                    });
                    window.addEventListener('pageshow', () => { loginButton.disabled = false; });
                </script>
            </div>
        </div>
    <?php else: ?>
        <!-- FULL PROFESSIONAL DASHBOARD -->
        <div class="space-y-8">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <h1 class="text-3xl font-black text-secondary dark:text-white tracking-tight"><?= __("dashboard") ?></h1>
                    <p class="text-gray-500 text-sm font-medium italic">Welcome Back, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="portal.php" class="px-5 py-3 rounded-lg bg-secondary text-white font-bold"><i class="fas fa-chart-pie mr-2"></i> Dashboard Pro</a>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <button name="logout" class="font-bold text-primary"><i class="fas fa-sign-out-alt"></i> Ka bax</button>
                    </form>
                    <a href="profile.php" class="px-6 py-3 glass text-secondary dark:text-white text-sm font-black rounded-xl shadow-lg hover:bg-primary hover:text-white transition-all flex items-center">
                        <i class="fas fa-user-shield mr-2"></i> PROFILE
                    </a>
                    <a href="register.php" class="px-6 py-3 bg-primary text-white text-sm font-black rounded-xl shadow-lg hover:scale-105 transition-all flex items-center">
                        <i class="fas fa-plus mr-2"></i> <?= strtoupper(__("register")) ?>
                    </a>
                    <a href="map.php" class="px-6 py-3 glass text-secondary dark:text-white text-sm font-black rounded-xl shadow-lg hover:bg-primary hover:text-white transition-all flex items-center">
                        <i class="fas fa-map-marked-alt mr-2"></i> <?= strtoupper(__("map")) ?>
                    </a>
                </div>
            </div>

            <nav aria-label="Admin" class="flex flex-wrap gap-x-6 gap-y-4 py-4 border-y border-gray-200 dark:border-gray-700">
                <?php foreach (['inventory' => 'boxes-stacked', 'manage_appointments' => 'calendar-check', 'notifications' => 'bell', 'report' => 'chart-column', 'activity' => 'clock', 'settings' => 'gear'] as $page => $icon): ?>
                    <a class="text-sm font-bold hover:text-primary" href="<?= $page ?>.php">
                        <i class="fas fa-<?= $icon ?> text-primary mr-2"></i>
                        <?= $page === 'activity' ? ($lang === 'so' ? 'Taariikhda' : 'Activity') : __(['manage_appointments'=>'appointments', 'report'=>'reports'][$page] ?? $page) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php if ($invalid_donor_count > 0): ?>
                <div class="p-5 rounded-2xl bg-yellow-500/10 border border-yellow-500/20 text-yellow-700 dark:text-yellow-300 font-bold">
                    <i class="fas fa-triangle-exclamation mr-2"></i>
                    <?= $invalid_donor_count ?> donor record(s) have invalid blood type values. Use the row dropdown to correct each value.
                </div>
            <?php endif; ?>

            <?php if (!empty($using_default_password)): ?>
                <div class="p-5 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-700 dark:text-red-300 font-bold flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <span><i class="fas fa-lock mr-2"></i> The admin account is still using the default password. Change it now.</span>
                    <a href="profile.php" class="px-4 py-2 bg-red-500 text-white rounded-xl text-xs font-black text-center">CHANGE PASSWORD</a>
                </div>
            <?php endif; ?>

            <!-- Expiry Alerts & Analytics -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Alerts Card (Scrollable) -->
                <div class="glass p-6 rounded-[2rem] border-red-500/20 bg-red-500/5 shadow-xl flex flex-col h-[350px]">
                    <h3 class="text-lg font-black text-secondary dark:text-white mb-4 flex items-center">
                        <i class="fas fa-clock text-red-500 mr-2"></i> <?= __("expiry") ?> Alerts
                    </h3>
                    <form method="POST" class="mb-4">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <button type="submit" name="dispose_all_expired" onclick="return confirm('Dispose all expired inventory batches?')" class="w-full py-2 bg-red-500 text-white rounded-xl text-[10px] font-black hover:bg-red-600 transition-all">
                            DISPOSE ALL EXPIRED
                        </button>
                    </form>
                    <div class="space-y-3 overflow-y-auto pr-2 custom-scrollbar flex-1">
                        <?php 
                        $alerts = 0;
                        if ($inventory) {
                            while($item = $inventory->fetch_assoc()) {
                                if($item['days_to_expiry'] !== null && $item['days_to_expiry'] <= 7) {
                                    $alerts++;
                                    echo '<div class="flex items-center justify-between p-3 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-red-100 dark:border-red-900/30">
                                            <div class="flex items-center space-x-3">
                                                <span class="w-8 h-8 text-xs bg-primary text-white rounded-lg flex items-center justify-center font-black">'.htmlspecialchars($item['blood_type']).'</span>
                                                <div><p class="text-xs font-bold text-secondary dark:text-white">Batch #'.(int)$item['id'].'</p><p class="text-[9px] font-black text-red-500 uppercase">'.($item['days_to_expiry'] < 0 ? 'Expired' : $item['days_to_expiry'].' Days left').'</p></div>
                                            </div>
                                            <form method="POST" '.($item['days_to_expiry'] < 0 ? '' : 'hidden').'>
                                                <input type="hidden" name="csrf_token" value="'.htmlspecialchars(generateCSRFToken()).'">
                                                <input type="hidden" name="inventory_id" value="'.(int)$item['id'].'">
                                                <button type="submit" name="dispose_inventory" onclick="return confirm(\'Dispose this inventory batch?\')" class="text-[10px] font-black text-primary hover:underline px-2 py-1">DISPOSE</button>
                                            </form>
                                          </div>';
                                }
                            }
                        }
                        if($alerts === 0) echo '<p class="text-center text-sm text-gray-400 font-bold py-4">No stock near expiry.</p>';
                        ?>
                    </div>
                </div>

                <!-- Analytics Card -->
                <div class="glass p-6 rounded-[2rem] border border-white/20 shadow-xl flex flex-col h-[350px]">
                    <h3 class="text-lg font-black text-secondary dark:text-white mb-4 flex items-center">
                        <i class="fas fa-chart-line text-primary mr-2"></i> <?= $lang === "so" ? "Diiwaangelinta bilaha" : "Monthly registrations" ?>
                    </h3>
                    <div class="flex-1 relative">
                        <canvas id="analyticsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="glass dark:bg-gray-900/50 p-6 rounded-[2rem] border border-white/20 shadow-2xl">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="<?= __("search") ?>..." class="px-6 py-3 bg-white dark:bg-gray-800 border-none rounded-xl focus:ring-2 focus:ring-primary font-bold">
                    <select name="blood_type" class="px-6 py-3 bg-white dark:bg-gray-800 border-none rounded-xl focus:ring-2 focus:ring-primary font-black text-primary">
                        <option value=""><?= __("blood_type") ?></option>
                        <?php foreach(["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"] as $bt): ?>
                            <option value="<?= $bt ?>" <?= $blood_type_filter===$bt?'selected':'' ?>><?= $bt ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="px-6 py-3 bg-white dark:bg-gray-800 border-none rounded-xl focus:ring-2 focus:ring-primary font-bold">
                        <option value=""><?= __("status") ?></option>
                        <option value="Active" <?= $status_filter==='Active'?'selected':'' ?>><?= __("active") ?></option>
                        <option value="Inactive" <?= $status_filter==='Inactive'?'selected':'' ?>><?= __("inactive") ?></option>
                    </select>
                    <button type="submit" class="bg-secondary text-white font-black rounded-xl hover:bg-black transition-all"><?= __("search") ?></button>
                </form>
            </div>

            <!-- Table -->
            <div class="glass dark:bg-gray-900/50 rounded-[2.5rem] border border-white/20 shadow-2xl overflow-hidden flex flex-col max-h-[500px]">
                <div class="overflow-y-auto custom-scrollbar">
                    <table class="w-full text-left relative">
                        <thead class="sticky top-0 z-10">
                            <tr class="bg-gray-50/95 dark:bg-gray-800/95 backdrop-blur-md shadow-sm">
                                <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= __("name") ?></th>
                                <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= __("location") ?></th>
                                <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= __("phone") ?></th>
                                <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center"><?= __("blood_type") ?></th>
                                <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= __("status") ?></th>
                                <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right"><?= __("action") ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            <?php if ($result): while($row = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-white/5 transition-all group">
                                    <td class="px-8 py-4">
                                        <div class="flex items-center space-x-4">
                                            <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center text-primary font-black"><?= substr($row['name'], 0, 1) ?></div>
                                            <div>
                                                <h4 class="text-sm font-black text-secondary dark:text-white leading-tight"><?= htmlspecialchars($row['name']) ?></h4>
                                                <p class="text-[9px] font-black text-gray-400 uppercase"><?= $row['gender'] ?? 'N/A' ?>, <?= $row['age'] ?? 'N/A' ?> yrs</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-4">
                                        <p class="text-xs font-bold text-secondary dark:text-white"><?= htmlspecialchars($row['city']) ?></p>
                                        <p class="text-[10px] text-gray-500 font-medium"><?= htmlspecialchars($row['neighborhood'] ?? '') ?></p>
                                    </td>
                                    <td class="px-8 py-4 text-xs font-black text-primary"><?= htmlspecialchars($row['phone']) ?></td>
                                    <td class="px-8 py-4 text-center">
                                        <?php if (validateBloodType($row['blood_type'])): ?>
                                            <span class="w-8 h-8 text-xs bg-primary text-white rounded-lg inline-flex items-center justify-center font-black"><?= htmlspecialchars($row['blood_type']) ?></span>
                                        <?php else: ?>
                                            <form method="POST" class="flex items-center justify-center gap-2">
                                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                                <input type="hidden" name="donor_id" value="<?= (int)$row['id'] ?>">
                                                <select name="new_blood_type" class="text-xs bg-yellow-50 text-yellow-700 rounded-lg px-2 py-1 font-black">
                                                    <option value="">Invalid: <?= htmlspecialchars($row['blood_type']) ?></option>
                                                    <?php foreach($valid_blood_types as $bt): ?>
                                                        <option value="<?= $bt ?>"><?= $bt ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" name="fix_blood_type" class="text-[10px] bg-yellow-500 text-white px-2 py-1 rounded-lg font-black">FIX</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-8 py-4">
                                        <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase <?= ($row['status'] ?? 'Active')==='Active'?'bg-green-500/10 text-green-500':'bg-red-500/10 text-red-500' ?>">
                                            <?= __($row['status']==='Active'?'active':'inactive') ?>
                                        </span>
                                    </td>
                                    <td class="px-8 py-4 text-right">
                                        <div class="flex items-center justify-end space-x-2">
                                            <a href="portal.php?page=history&amp;donor=<?= (int)$row['id'] ?>" title="Taariikhda iyo diiwaangelinta deeqda" class="w-8 h-8 glass rounded-lg flex items-center justify-center text-primary"><i class="fas fa-hand-holding-medical"></i></a>
                                            <a href="donor_card.php?id=<?= $row['id'] ?>" target="_blank" title="View Donor Card" class="w-8 h-8 glass rounded-lg flex items-center justify-center text-yellow-500 hover:bg-yellow-500 hover:text-white transition-all"><i class="fas fa-id-card text-[10px]"></i></a>
                                            <form method="POST" onsubmit="return confirm('Delete donor?');" class="inline" title="Delete Donor">
                                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                                <input type="hidden" name="donor_id" value="<?= $row['id'] ?>">
                                                <button type="submit" name="delete_donor" class="w-8 h-8 glass rounded-lg flex items-center justify-center text-red-500 hover:bg-red-500 hover:text-white transition-all"><i class="fas fa-trash text-[10px]"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="text-center pt-10">
                <a href="?logout=1" class="text-gray-500 hover:text-primary font-black uppercase tracking-widest text-xs underline decoration-2 underline-offset-8">Logout Securely</a>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const ctx = document.getElementById('analyticsChart').getContext('2d');
            const donationData = <?= json_encode($stats['monthly_donations'] ?? []) ?>;
            
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: donationData.map(d => d.month),
                    datasets: [{
                        label: 'Registrations',
                        data: donationData.map(d => d.count),
                        backgroundColor: '#D90429',
                        borderRadius: 10,
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        </script>
    <?php endif; ?>
</div>

<?php 
} catch (\Throwable $e) {
    http_response_code(500);
    error_log('Admin request failed: ' . get_class($e));
    echo '<p role="alert">Codsiga lama dhammeystirin. Fadlan isku day mar kale.</p>';
}
?>

<?php include 'includes/footer.php'; ?>
