<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: admin.php');
    exit();
}

// Handle appointment status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        header("Location: manage_appointments.php?error=Invalid request.");
        exit();
    }
    
    $appointment_id = (int)($_POST['appointment_id'] ?? 0);
    $new_status = sanitizeInput($_POST['status'] ?? '');
    
    if ($appointment_id > 0 && in_array($new_status, ['Scheduled', 'Confirmed', 'Completed', 'Cancelled', 'No Show'])) {
        if (updateAppointmentStatus($appointment_id, $new_status)) {
            logActivity('appointment_status_updated', "ID: $appointment_id, Status: $new_status");
            header("Location: manage_appointments.php?success=Status updated.");
            exit();
        }
    }
}

// Get filter parameters
$status_filter = sanitizeInput($_GET['status'] ?? '');
$date_filter = sanitizeInput($_GET['date'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

// Build query
$query = "SELECT * FROM appointments WHERE 1=1";
$params = [];
$types = "";

if (!empty($status_filter)) { $query .= " AND status = ?"; $params[] = $status_filter; $types .= "s"; }
if (!empty($date_filter)) { $query .= " AND appointment_date = ?"; $params[] = $date_filter; $types .= "s"; }
if (!empty($search)) {
    $query .= " AND (donor_name LIKE ? OR donor_phone LIKE ? OR location LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
    $types .= "sss";
}
$query .= " ORDER BY appointment_date DESC, appointment_time DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$appointments = $stmt->get_result();

$stats = getAppointmentStats();
$csrf_token = generateCSRFToken();

$pageTitle = "Manage Appointments";
include 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Header Area -->
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-12 gap-8">
        <div>
            <h1 class="text-4xl font-black font-display text-secondary dark:text-white tracking-tight">Donation Schedule</h1>
            <p class="text-gray-500 font-medium">Coordinate and track upcoming blood donations.</p>
        </div>
        
        <div class="flex flex-wrap items-center gap-4">
            <div class="glass dark:bg-gray-800/50 px-6 py-4 rounded-3xl border border-white/20 shadow-xl flex items-center space-x-6">
                <div class="text-center">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Today</p>
                    <p class="text-xl font-black text-primary"><?= $stats['today'] ?></p>
                </div>
                <div class="w-px h-8 bg-gray-200 dark:bg-white/10"></div>
                <div class="text-center">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Upcoming</p>
                    <p class="text-xl font-black text-secondary dark:text-white"><?= $stats['upcoming'] ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="glass dark:bg-gray-900/50 p-6 rounded-[2rem] border border-white/20 shadow-2xl mb-12">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="relative group">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search donors..." 
                       class="w-full pl-12 pr-4 py-4 bg-white/50 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
            </div>
            
            <select name="status" class="w-full px-6 py-4 bg-white/50 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold appearance-none">
                <option value="">All Statuses</option>
                <?php foreach(['Scheduled', 'Confirmed', 'Completed', 'Cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>

            <input type="date" name="date" value="<?= $date_filter ?>" 
                   class="w-full px-6 py-4 bg-white/50 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">

            <button type="submit" class="w-full py-4 bg-secondary text-white rounded-2xl font-black shadow-xl hover:bg-black transition-all">
                Apply Filters
            </button>
        </form>
    </div>

    <!-- Main Table -->
    <div class="glass dark:bg-gray-900/50 rounded-[2.5rem] border border-white/20 shadow-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/50 dark:bg-white/5">
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Donor</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Blood Type</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Schedule</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Location</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest">Status</th>
                        <th class="px-8 py-6 text-xs font-black text-gray-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    <?php if ($appointments->num_rows === 0): ?>
                        <tr><td colspan="6" class="px-8 py-20 text-center text-gray-500 font-bold">No appointments found.</td></tr>
                    <?php else: ?>
                        <?php while ($appt = $appointments->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/5 transition-all group">
                                <td class="px-8 py-6">
                                    <p class="font-black text-secondary dark:text-white leading-tight"><?= htmlspecialchars($appt['donor_name']) ?></p>
                                    <p class="text-xs text-gray-500 font-bold uppercase tracking-widest"><?= $appt['donor_phone'] ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="inline-flex items-center px-3 py-1 bg-primary/10 text-primary rounded-lg font-black text-xs">
                                        <?= $appt['blood_type'] ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="text-sm font-bold text-secondary dark:text-white"><?= date('M j, Y', strtotime($appt['appointment_date'])) ?></p>
                                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= date('h:i A', strtotime($appt['appointment_time'])) ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex items-center space-x-2 text-gray-500 text-sm font-medium">
                                        <i class="fas fa-map-marker-alt text-primary/50"></i>
                                        <span><?= htmlspecialchars($appt['location']) ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <?php 
                                        $s = $appt['status'];
                                        $col = $s==='Completed' ? 'green' : ($s==='Cancelled' ? 'red' : ($s==='Confirmed' ? 'blue' : 'gray'));
                                    ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-<?= $col ?>-500/10 text-<?= $col ?>-500 border border-<?= $col ?>-500/20">
                                        <?= $s ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <form method="POST" class="inline-flex items-center">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
                                        <input type="hidden" name="update_status" value="1">
                                        <select name="status" onchange="this.form.submit()" 
                                                class="bg-gray-100 dark:bg-gray-800 border-none rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-primary cursor-pointer transition-all">
                                            <option value="">Update Status</option>
                                            <option value="Confirmed">Confirm</option>
                                            <option value="Completed">Complete</option>
                                            <option value="Cancelled">Cancel</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
