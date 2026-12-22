<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: admin.php');
    exit();
}

$csrf_token = generateCSRFToken();

// Handle sending notifications
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notification'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        header("Location: notifications.php?error=Invalid request.");
        exit();
    }
    
    $data = [
        'type' => sanitizeInput($_POST['notification_type'] ?? ''),
        'blood_types' => $_POST['blood_types'] ?? [],
        'message' => sanitizeInput($_POST['message'] ?? ''),
        'urgency' => sanitizeInput($_POST['urgency'] ?? 'Normal'),
        'send_sms' => isset($_POST['send_sms']),
        'send_email' => isset($_POST['send_email'])
    ];
    
    $result = sendBulkNotification($data);
    
    if ($result['success']) {
        logActivity('bulk_notification_sent', "Type: {$data['type']}, Count: {$result['count']}");
        header("Location: notifications.php?success=Sent to {$result['count']} donors.");
        exit();
    }
}

$history = getNotificationHistory(20);
$stats = getNotificationStats();

$pageTitle = "Broadcast System";
include 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Header Area -->
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-12 gap-8">
        <div>
            <h1 class="text-4xl font-black font-display text-secondary dark:text-white tracking-tight">Broadcast Center</h1>
            <p class="text-gray-500 font-medium">Send emergency alerts and community updates.</p>
        </div>
        
        <div class="flex flex-wrap items-center gap-4">
            <div class="glass dark:bg-gray-800/50 px-6 py-4 rounded-3xl border border-white/20 shadow-xl flex items-center space-x-6">
                <div class="text-center">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Delivered</p>
                    <p class="text-xl font-black text-green-500"><?= $stats['delivered'] ?></p>
                </div>
                <div class="w-px h-8 bg-gray-200 dark:bg-white/10"></div>
                <div class="text-center">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Sent Today</p>
                    <p class="text-xl font-black text-primary"><?= $stats['today'] ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-12">
        <!-- Composer -->
        <div class="glass dark:bg-gray-900/50 p-10 rounded-[2.5rem] border border-white/20 shadow-2xl">
            <div class="mb-10 flex items-center justify-between">
                <h3 class="text-2xl font-black text-secondary dark:text-white">Compose Message</h3>
                <div class="flex space-x-2">
                    <button type="button" class="w-8 h-8 rounded-full bg-red-500/10 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all"><i class="fas fa-bolt"></i></button>
                    <button type="button" class="w-8 h-8 rounded-full bg-blue-500/10 text-blue-500 flex items-center justify-center hover:bg-blue-500 hover:text-white transition-all"><i class="fas fa-calendar"></i></button>
                </div>
            </div>

            <form action="notifications.php" method="POST" class="space-y-8">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="space-y-2">
                    <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Notification Type</label>
                    <select name="notification_type" required class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        <option value="emergency_request">Emergency Blood Request</option>
                        <option value="appointment_reminder">Appointment Reminder</option>
                        <option value="donation_drive">Community Drive</option>
                    </select>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Target Blood Types</label>
                    <div class="grid grid-cols-4 gap-3">
                        <?php foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bt): ?>
                            <label class="relative cursor-pointer group">
                                <input type="checkbox" name="blood_types[]" value="<?= $bt ?>" class="sr-only peer">
                                <div class="w-full py-3 bg-gray-100 dark:bg-gray-800 rounded-xl text-center font-black text-xs peer-checked:bg-primary peer-checked:text-white transition-all">
                                    <?= $bt ?>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Urgency</label>
                    <div class="flex space-x-4">
                        <?php foreach(['Normal', 'High', 'Critical'] as $u): ?>
                            <label class="flex-1 cursor-pointer">
                                <input type="radio" name="urgency" value="<?= $u ?>" <?= $u==='Normal'?'checked':'' ?> class="sr-only peer">
                                <div class="w-full py-3 text-center rounded-xl border-2 border-gray-100 dark:border-white/5 font-bold text-xs peer-checked:border-primary peer-checked:text-primary transition-all">
                                    <?= $u ?>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Message Body</label>
                    <textarea name="message" rows="4" required class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold" placeholder="Write your message here..."></textarea>
                </div>

                <div class="flex items-center space-x-8">
                    <label class="flex items-center space-x-3 cursor-pointer group">
                        <input type="checkbox" name="send_sms" checked class="w-5 h-5 rounded border-gray-300 text-primary focus:ring-primary">
                        <span class="text-sm font-bold text-gray-500 group-hover:text-secondary transition-colors">SMS Alert</span>
                    </label>
                    <label class="flex items-center space-x-3 cursor-pointer group">
                        <input type="checkbox" name="send_email" class="w-5 h-5 rounded border-gray-300 text-primary focus:ring-primary">
                        <span class="text-sm font-bold text-gray-500 group-hover:text-secondary transition-colors">Email Blast</span>
                    </label>
                </div>

                <button type="submit" name="send_notification" class="w-full py-5 bg-primary text-white text-xl font-black rounded-3xl shadow-2xl shadow-primary/30 hover:scale-[1.02] active:scale-95 transition-all btn-premium">
                    Broadcast Now
                </button>
            </form>
        </div>

        <!-- History -->
        <div class="space-y-8">
            <h3 class="text-2xl font-black text-secondary dark:text-white px-2">Recent Broadcasts</h3>
            <div class="space-y-4">
                <?php if ($history->num_rows === 0): ?>
                    <div class="p-8 text-center text-gray-400 font-bold border-2 border-dashed border-gray-100 rounded-[2rem]">No history found.</div>
                <?php else: ?>
                    <?php while ($row = $history->fetch_assoc()): ?>
                        <div class="glass dark:bg-gray-800/50 p-6 rounded-3xl border border-white/20 shadow-xl group hover:scale-[1.01] transition-all">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center text-primary">
                                        <i class="fas fa-broadcast-tower"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-black text-secondary dark:text-white leading-tight"><?= ucfirst(str_replace('_', ' ', $row['type'])) ?></h4>
                                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= timeAgo($row['created_at']) ?></p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-black px-2 py-1 bg-red-500/10 text-red-500 rounded-lg"><?= $row['urgency'] ?></span>
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400 font-medium line-clamp-2"><?= htmlspecialchars($row['message']) ?></p>
                            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-white/5 flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <span class="text-[10px] font-black text-gray-400"><i class="fas fa-users mr-1"></i> <?= $row['recipient_count'] ?> recipients</span>
                                    <span class="text-[10px] font-black text-gray-400"><i class="fas fa-tint mr-1"></i> <?= $row['blood_types'] ?: 'ALL' ?></span>
                                </div>
                                <div class="flex space-x-2">
                                    <?php if($row['sms_sent']): ?><i class="fas fa-sms text-green-500 text-xs"></i><?php endif; ?>
                                    <?php if($row['email_sent']): ?><i class="fas fa-envelope text-blue-500 text-xs"></i><?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
            <button class="w-full py-4 text-sm font-black text-gray-400 uppercase tracking-widest hover:text-primary transition-colors">View All Archive</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
