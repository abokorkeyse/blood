<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: admin.php');
    exit();
}

// Get activity log
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
$user_filter = isset($_GET['user']) ? (int)$_GET['user'] : null;
$activities = getActivityLog($limit, $user_filter);

// Get all admin users for filter
$stmt = $conn->prepare("SELECT id, username, full_name FROM admin_users ORDER BY full_name");
$stmt->execute();
$admin_users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Activity Log";
include 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-12 gap-6">
        <div>
            <h1 class="text-4xl font-black font-display text-secondary dark:text-white tracking-tight">System Audit</h1>
            <p class="text-gray-500 font-medium">Monitoring all administrative actions across the platform.</p>
        </div>
        <div class="flex items-center space-x-3">
            <form action="activity.php" method="GET" class="flex items-center space-x-2">
                <select name="user" class="bg-white dark:bg-gray-800 border-none rounded-xl px-4 py-3 text-sm font-bold shadow-sm focus:ring-2 focus:ring-primary">
                    <option value="">All Users</option>
                    <?php foreach ($admin_users as $user): ?>
                        <option value="<?= $user['id'] ?>" <?= $user_filter == $user['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($user['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="px-6 py-3 bg-primary text-white rounded-xl font-bold text-sm shadow-lg shadow-primary/20 hover:scale-105 transition-all">
                    Filter
                </button>
            </form>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
        <div class="glass dark:bg-gray-800/50 p-6 rounded-3xl border border-white/20 shadow-xl flex items-center space-x-4">
            <div class="w-12 h-12 bg-blue-500/10 rounded-xl flex items-center justify-center text-blue-500">
                <i class="fas fa-list-ul text-xl"></i>
            </div>
            <div>
                <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest">Total Events</h4>
                <p class="text-2xl font-black text-secondary dark:text-white"><?= count($activities) ?></p>
            </div>
        </div>
        <div class="glass dark:bg-gray-800/50 p-6 rounded-3xl border border-white/20 shadow-xl flex items-center space-x-4">
            <div class="w-12 h-12 bg-green-500/10 rounded-xl flex items-center justify-center text-green-500">
                <i class="fas fa-user-shield text-xl"></i>
            </div>
            <div>
                <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest">Active Admins</h4>
                <p class="text-2xl font-black text-secondary dark:text-white"><?= count($admin_users) ?></p>
            </div>
        </div>
        <div class="glass dark:bg-gray-800/50 p-6 rounded-3xl border border-white/20 shadow-xl flex items-center space-x-4">
            <div class="w-12 h-12 bg-red-500/10 rounded-xl flex items-center justify-center text-red-500">
                <i class="fas fa-calendar-day text-xl"></i>
            </div>
            <div>
                <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest">Today's Log</h4>
                <p class="text-2xl font-black text-secondary dark:text-white">
                    <?php 
                        $today_count = $conn->query("SELECT COUNT(*) FROM activity_log WHERE DATE(created_at) = CURDATE()")->fetch_row()[0];
                        echo $today_count;
                    ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Activity Timeline/Table -->
    <div class="glass dark:bg-gray-900/50 rounded-[2.5rem] border border-white/20 shadow-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/50 dark:bg-white/5">
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">User</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Action</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Details</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">IP Address</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest text-right">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    <?php if (empty($activities)): ?>
                        <tr>
                            <td colspan="5" class="px-8 py-12 text-center text-gray-500 font-bold">No activity found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($activities as $activity): ?>
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/5 transition-colors group">
                                <td class="px-8 py-6">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-10 h-10 bg-primary/10 rounded-full flex items-center justify-center text-primary font-black text-sm">
                                            <?= strtoupper(substr($activity['full_name'] ?? 'S', 0, 1)) ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-secondary dark:text-white"><?= htmlspecialchars($activity['full_name'] ?? 'System') ?></p>
                                            <p class="text-xs text-gray-500"><?= htmlspecialchars($activity['username'] ?? 'automated') ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <?php 
                                        $action = strtolower($activity['action']);
                                        $color = 'gray';
                                        if (strpos($action, 'create') !== false) $color = 'green';
                                        if (strpos($action, 'update') !== false) $color = 'blue';
                                        if (strpos($action, 'delete') !== false) $color = 'red';
                                        if (strpos($action, 'login') !== false) $color = 'purple';
                                    ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter bg-<?= $color ?>-500/10 text-<?= $color ?>-500 border border-<?= $color ?>-500/20">
                                        <?= htmlspecialchars($activity['action']) ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="text-sm text-gray-500 dark:text-gray-400 font-medium max-w-xs truncate" title="<?= htmlspecialchars($activity['details']) ?>">
                                        <?= htmlspecialchars($activity['details']) ?>
                                    </p>
                                </td>
                                <td class="px-8 py-6">
                                    <code class="text-xs font-mono text-gray-400 bg-gray-100 dark:bg-white/5 px-2 py-1 rounded-md"><?= $activity['ip_address'] ?></code>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <p class="text-sm font-bold text-secondary dark:text-white"><?= date('M j, Y', strtotime($activity['created_at'])) ?></p>
                                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= date('h:i A', strtotime($activity['created_at'])) ?></p>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>