<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: admin.php');
    exit();
}

$success_message = '';
$error_message = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    requireCsrf();
    $settings = [
        'site_name' => sanitizeInput($_POST['site_name'] ?? ''),
        'site_description' => sanitizeInput($_POST['site_description'] ?? ''),
        'contact_email' => sanitizeInput($_POST['contact_email'] ?? ''),
        'contact_phone' => sanitizeInput($_POST['contact_phone'] ?? ''),
        'emergency_contact' => sanitizeInput($_POST['emergency_contact'] ?? ''),
        'maintenance_mode' => isset($_POST['maintenance_mode']) ? 'true' : 'false',
        'donor_registration_enabled' => isset($_POST['donor_registration_enabled']) ? 'true' : 'false',
        'emergency_requests_enabled' => isset($_POST['emergency_requests_enabled']) ? 'true' : 'false',
        'session_timeout_minutes' => (int)($_POST['session_timeout_minutes'] ?? 30),
        'max_donors_per_page' => (int)($_POST['max_donors_per_page'] ?? 50),
        'notification_email' => sanitizeInput($_POST['notification_email'] ?? ''),
        'smtp_host' => sanitizeInput($_POST['smtp_host'] ?? ''),
        'smtp_port' => (int)($_POST['smtp_port'] ?? 587),
        'smtp_username' => sanitizeInput($_POST['smtp_username'] ?? ''),
        'smtp_password' => $_POST['smtp_password'] ?? '',
        'smtp_encryption' => sanitizeInput($_POST['smtp_encryption'] ?? 'tls')
    ];
    
    // Update settings logic
    $updated_count = 0;
    foreach ($settings as $key => $value) {
        $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()");
        $stmt->bind_param("sss", $key, $value, $value);
        if ($stmt->execute()) $updated_count++;
    }
    
    if ($updated_count > 0) $success_message = 'System settings updated successfully!';
    else $error_message = 'No changes were saved.';
}

// Get current settings as array
$current_settings = [];
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $current_settings[$row['setting_key']] = $row['setting_value'];
}

$pageTitle = "System Settings";
include 'includes/header.php';
?>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Header -->
    <div class="mb-12">
        <h1 class="text-4xl font-black font-display text-secondary dark:text-white tracking-tight">System Configuration</h1>
        <p class="text-gray-500 font-medium">Global settings for the BloodSave platform.</p>
    </div>

    <!-- Feedback -->
    <?php if ($success_message): ?>
        <div class="mb-8 p-4 bg-green-500/10 border border-green-500/20 rounded-2xl flex items-center space-x-3 text-green-600 dark:text-green-400">
            <i class="fas fa-check-circle text-xl"></i>
            <p class="font-semibold"><?= $success_message ?></p>
        </div>
    <?php endif; ?>

    <form action="settings.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
        <div class="grid lg:grid-cols-3 gap-12">
            <!-- Sidebar Navigation -->
            <div class="lg:col-span-1 space-y-6">
                <div class="glass dark:bg-gray-800/50 p-6 rounded-3xl border border-white/20 shadow-xl">
                    <nav class="space-y-1">
                        <a href="#general" class="flex items-center space-x-3 p-4 bg-primary text-white rounded-2xl font-bold transition-all shadow-lg shadow-primary/20">
                            <i class="fas fa-cog"></i>
                            <span>General</span>
                        </a>
                        <a href="#emergency" class="flex items-center space-x-3 p-4 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-white/5 rounded-2xl font-bold transition-all">
                            <i class="fas fa-ambulance"></i>
                            <span>Emergency & Portal</span>
                        </a>
                        <a href="#email" class="flex items-center space-x-3 p-4 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-white/5 rounded-2xl font-bold transition-all">
                            <i class="fas fa-envelope"></i>
                            <span>Email & Notifications</span>
                        </a>
                    </nav>
                </div>

                <div class="p-8 bg-secondary rounded-3xl text-white shadow-2xl relative overflow-hidden">
                    <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>
                    <h3 class="text-xl font-black mb-4">Maintenance</h3>
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold opacity-80 uppercase tracking-widest">System Online</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="maintenance_mode" class="sr-only peer" <?= ($current_settings['maintenance_mode'] ?? 'false') === 'true' ? 'checked' : '' ?>>
                            <div class="w-14 h-7 bg-white/20 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-primary"></div>
                        </label>
                    </div>
                    <p class="mt-4 text-xs font-medium opacity-60">Enable this to restrict access to the system during updates.</p>
                </div>
            </div>

            <!-- Content Area -->
            <div class="lg:col-span-2 space-y-12">
                <!-- General Settings -->
                <section id="general" class="glass dark:bg-gray-900/50 p-10 rounded-[2.5rem] border border-white/20 shadow-2xl">
                    <div class="flex items-center space-x-4 mb-10">
                        <div class="w-12 h-12 bg-blue-500/10 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-globe text-blue-500 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-black text-secondary dark:text-white">General Info</h3>
                            <p class="text-gray-500 text-sm font-medium">Public branding and contact details.</p>
                        </div>
                    </div>

                    <div class="space-y-8">
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Platform Name</label>
                            <input type="text" name="site_name" value="<?= htmlspecialchars($current_settings['site_name'] ?? 'BloodSave') ?>" required 
                                   class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        </div>

                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Platform Description</label>
                            <textarea name="site_description" rows="3" 
                                      class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold"><?= htmlspecialchars($current_settings['site_description'] ?? '') ?></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-8">
                            <div class="space-y-2">
                                <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Contact Email</label>
                                <input type="email" name="contact_email" value="<?= htmlspecialchars($current_settings['contact_email'] ?? '') ?>" 
                                       class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Contact Phone</label>
                                <input type="tel" name="contact_phone" value="<?= htmlspecialchars($current_settings['contact_phone'] ?? '') ?>" 
                                       class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Email/SMTP Settings -->
                <section id="email" class="glass dark:bg-gray-900/50 p-10 rounded-[2.5rem] border border-white/20 shadow-2xl">
                    <div class="flex items-center space-x-4 mb-10">
                        <div class="w-12 h-12 bg-purple-500/10 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-server text-purple-500 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-black text-secondary dark:text-white">Email Server</h3>
                            <p class="text-gray-500 text-sm font-medium">Configure SMTP for outgoing notifications.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-8 mb-8">
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">SMTP Host</label>
                            <input type="text" name="smtp_host" value="<?= htmlspecialchars($current_settings['smtp_host'] ?? '') ?>" 
                                   class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold" placeholder="smtp.gmail.com">
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">SMTP Port</label>
                            <input type="number" name="smtp_port" value="<?= (int)($current_settings['smtp_port'] ?? 587) ?>" 
                                   class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Username</label>
                            <input type="text" name="smtp_username" value="<?= htmlspecialchars($current_settings['smtp_username'] ?? '') ?>" 
                                   class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Password</label>
                            <input type="password" name="smtp_password" value="<?= htmlspecialchars($current_settings['smtp_password'] ?? '') ?>" 
                                   class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        </div>
                    </div>
                </section>

                <div class="sticky bottom-8 flex justify-end">
                    <button type="submit" name="update_settings" 
                            class="px-12 py-5 bg-primary text-white text-xl font-black rounded-3xl shadow-2xl shadow-primary/30 hover:scale-105 active:scale-95 transition-all btn-premium flex items-center space-x-3">
                        <i class="fas fa-save"></i>
                        <span>Apply Changes</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
