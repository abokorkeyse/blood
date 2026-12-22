<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: admin.php');
    exit();
}

// Include header (Handles translations)
include 'includes/header.php';

$csrf_token = generateCSRFToken();

// Handle inventory updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_inventory'])) {
    if (validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $data = [
            'blood_type' => sanitizeInput($_POST['blood_type'] ?? ''),
            'units_received' => (int)($_POST['units_received'] ?? 0),
            'units_used' => (int)($_POST['units_used'] ?? 0),
            'expiry_date' => sanitizeInput($_POST['expiry_date'] ?? ''),
            'location' => sanitizeInput($_POST['location'] ?? ''),
            'notes' => sanitizeInput($_POST['notes'] ?? '')
        ];
        
        $errors = validateInventoryData($data);

        if (empty($errors) && updateBloodInventory($data)) {
            $success_msg = "Inventory updated successfully!";
        } else {
            $error_msg = !empty($errors) ? implode(', ', $errors) : "Inventory update failed. Please try again.";
        }
    } else {
        $error_msg = "Invalid request. Please try again.";
    }
}

// Get inventory data
$inventory_list = getBloodInventory();
$totals = array_column(getCurrentInventory()->fetch_all(MYSQLI_ASSOC), 'total_units', 'blood_type');
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-8 mb-12">
        <div>
            <h1 class="text-4xl font-black text-secondary dark:text-white tracking-tight"><?= __("inventory") ?></h1>
            <p class="text-gray-500 font-medium italic">Monitor blood stocks and expiry dates.</p>
        </div>
        <button onclick="document.getElementById('addInventoryModal').classList.remove('hidden')" class="px-8 py-4 bg-primary text-white font-black rounded-2xl shadow-xl hover:scale-105 transition-all flex items-center">
            <i class="fas fa-plus mr-2"></i> ADD STOCK
        </button>
    </div>

    <?php if (!empty($success_msg)): ?>
        <div class="mb-8 px-6 py-4 rounded-2xl bg-green-500/10 text-green-700 dark:text-green-300 font-bold">
            <?= htmlspecialchars($success_msg) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="mb-8 px-6 py-4 rounded-2xl bg-red-500/10 text-red-700 dark:text-red-300 font-bold">
            <?= htmlspecialchars($error_msg) ?>
        </div>
    <?php endif; ?>

    <!-- Inventory Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
        <?php 
        $types = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];
        foreach($types as $type): 
            $total = (int)($totals[$type] ?? 0);
        ?>
        <div class="glass p-6 rounded-3xl border border-white/20 shadow-xl flex items-center justify-between">
            <div>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1"><?= $type ?></p>
                <h3 class="text-2xl font-black text-secondary dark:text-white"><?= $total ?> Units</h3>
            </div>
            <div class="w-12 h-12 bg-primary/10 rounded-2xl flex items-center justify-center text-primary font-black">
                <?= $type ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Inventory Table -->
    <div class="glass dark:bg-gray-900/50 rounded-[2.5rem] border border-white/20 shadow-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-gray-50/50 dark:bg-white/5">
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Blood Type</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Units Available</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Location</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest"><?= __("expiry") ?></th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    <?php while($item = $inventory_list->fetch_assoc()): 
                        $is_near_expiry = $item['days_to_expiry'] <= 7;
                        $is_expired = $item['days_to_expiry'] < 0;
                    ?>
                        <tr class="hover:bg-white/5 transition-all group">
                            <td class="px-8 py-6">
                                <span class="w-10 h-10 bg-primary text-white rounded-xl flex items-center justify-center font-black"><?= htmlspecialchars($item['blood_type']) ?></span>
                            </td>
                            <td class="px-8 py-6 font-black text-secondary dark:text-white"><?= (int)$item['units_available'] ?> Units</td>
                            <td class="px-8 py-6 font-bold text-gray-500"><?= htmlspecialchars($item['location'] ?? '') ?></td>
                            <td class="px-8 py-6">
                                <p class="text-sm font-black <?= $is_near_expiry ? 'text-red-500' : 'text-secondary dark:text-white' ?>">
                                    <?= $item['expiry_date'] ? date('M j, Y', strtotime($item['expiry_date'])) : 'Unknown' ?>
                                </p>
                                <p class="text-[10px] font-black uppercase text-gray-400"><?= $item['days_to_expiry'] >= 0 && $item['expiry_date'] ? $item['days_to_expiry'].' Days Remaining' : '' ?></p>
                            </td>
                            <td class="px-8 py-6 text-right">
                                <?php if(!$item['expiry_date']): ?>
                                    Check expiry date
                                <?php elseif($is_expired): ?>
                                    <span class="px-3 py-1 bg-red-500 text-white text-[10px] font-black rounded-full uppercase">Expired</span>
                                <?php elseif($is_near_expiry): ?>
                                    <span class="px-3 py-1 bg-yellow-500 text-white text-[10px] font-black rounded-full uppercase">Near Expiry</span>
                                <?php else: ?>
                                    <span class="px-3 py-1 bg-green-500/10 text-green-500 text-[10px] font-black rounded-full uppercase">Healthy</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Inventory Modal -->
<div id="addInventoryModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4 backdrop-blur-md bg-secondary/80">
    <div class="glass dark:bg-gray-900 w-full max-w-lg rounded-[3rem] p-10 border border-white/20 shadow-2xl">
        <div class="flex justify-between items-center mb-10">
            <h3 class="text-3xl font-black text-secondary dark:text-white">Add Stock</h3>
            <button onclick="document.getElementById('addInventoryModal').classList.add('hidden')" class="w-10 h-10 glass rounded-xl flex items-center justify-center hover:bg-red-500 hover:text-white transition-all"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="grid grid-cols-2 gap-4">
                <select name="blood_type" class="px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl font-black text-primary">
                    <?php foreach($types as $t) echo "<option value='$t'>$t</option>"; ?>
                </select>
                <input type="number" name="units_received" placeholder="Units" required class="px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl font-bold">
            </div>
            <div class="space-y-2">
                <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Expiry Date</label>
                <input type="date" name="expiry_date" required class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl font-bold text-primary">
            </div>
            <input type="text" name="location" placeholder="Storage Location" required class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl font-bold">
            <button type="submit" name="update_inventory" class="w-full py-5 bg-primary text-white font-black rounded-3xl shadow-xl hover:scale-[1.02] transition-all uppercase">Save Inventory</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
