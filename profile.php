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

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            $stmt = $conn->prepare("UPDATE admin_users SET full_name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssi", $full_name, $email, $phone, $_SESSION['admin_id']);
            
            if ($stmt->execute()) {
                $_SESSION['admin_name'] = $full_name;
                $success_message = 'Profile updated successfully!';
            } else {
                $error_message = 'Error updating profile.';
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        $stmt = $conn->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['admin_id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if (!password_verify($current_password, $user['password_hash'])) {
            $error_message = 'Current password is incorrect.';
        } elseif (strlen($new_password) < 6) {
            $error_message = 'New password must be at least 6 characters.';
        } elseif ($new_password !== $confirm_password) {
            $error_message = 'New passwords do not match.';
        } else {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin_users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $password_hash, $_SESSION['admin_id']);
            if ($stmt->execute()) $success_message = 'Password changed successfully!';
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM admin_users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$pageTitle = "My Profile";
include 'includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Breadcrumb -->
    <div class="mb-10 flex items-center space-x-2 text-sm font-bold text-gray-400 uppercase tracking-widest">
        <a href="admin.php" class="hover:text-primary transition-colors">Admin Dashboard</a>
        <i class="fas fa-chevron-right text-[10px]"></i>
        <span class="text-secondary dark:text-white">Profile Settings</span>
    </div>

    <!-- Feedback -->
    <?php if ($success_message): ?>
        <div class="mb-8 p-4 bg-green-500/10 border border-green-500/20 rounded-2xl flex items-center space-x-3 text-green-600 dark:text-green-400">
            <i class="fas fa-check-circle text-xl"></i>
            <p class="font-semibold"><?= $success_message ?></p>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="mb-8 p-4 bg-red-500/10 border border-red-500/20 rounded-2xl flex items-center space-x-3 text-red-600 dark:text-red-400">
            <i class="fas fa-exclamation-triangle text-xl"></i>
            <p class="font-semibold"><?= $error_message ?></p>
        </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-3 gap-12">
        <!-- Sidebar Navigation -->
        <div class="lg:col-span-1 space-y-4">
            <div class="glass dark:bg-gray-800/50 p-8 rounded-[2rem] border border-white/20 shadow-xl text-center">
                <div class="relative inline-block mb-6">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($user_data['full_name']) ?>&background=D90429&color=fff&size=128" 
                         class="w-32 h-32 rounded-full border-4 border-white dark:border-gray-700 shadow-2xl">
                    <button class="absolute bottom-1 right-1 w-10 h-10 bg-primary text-white rounded-full flex items-center justify-center border-4 border-white dark:border-gray-900 hover:scale-110 transition-all">
                        <i class="fas fa-camera text-sm"></i>
                    </button>
                </div>
                <h2 class="text-2xl font-black text-secondary dark:text-white"><?= htmlspecialchars($user_data['full_name']) ?></h2>
                <p class="text-gray-500 font-bold text-xs uppercase tracking-widest mt-1">Administrator</p>
            </div>
            
            <nav class="space-y-2">
                <button class="w-full flex items-center space-x-4 p-5 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/5 font-bold text-primary shadow-lg shadow-gray-200/50 dark:shadow-none transition-all">
                    <i class="fas fa-user-circle text-xl"></i>
                    <span>General Info</span>
                </button>
                <button class="w-full flex items-center space-x-4 p-5 bg-transparent dark:text-gray-400 font-bold hover:bg-gray-50 dark:hover:bg-white/5 rounded-2xl transition-all">
                    <i class="fas fa-shield-alt text-xl"></i>
                    <span>Security & Login</span>
                </button>
            </nav>
        </div>

        <!-- Forms -->
        <div class="lg:col-span-2 space-y-12">
            <!-- Profile Info -->
            <div class="glass dark:bg-gray-900/50 p-10 rounded-[2.5rem] border border-white/20 shadow-2xl">
                <div class="mb-10">
                    <h3 class="text-2xl font-black text-secondary dark:text-white">Account Details</h3>
                    <p class="text-gray-500 text-sm font-medium">Update your public profile information.</p>
                </div>

                <form action="profile.php" method="POST" class="space-y-8">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="grid grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Full Name</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($user_data['full_name']) ?>" required 
                                   class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Admin ID</label>
                            <input type="text" value="#AD-<?= $user_data['id'] ?>" disabled 
                                   class="w-full px-6 py-4 bg-gray-200 dark:bg-gray-700/50 border-none rounded-2xl font-black text-gray-500 cursor-not-allowed">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Email Address</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user_data['email']) ?>" required 
                               class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Phone Number</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($user_data['phone']) ?>" required 
                               class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                    </div>

                    <button type="submit" name="update_profile" 
                            class="w-full py-5 bg-secondary text-white text-lg font-black rounded-3xl shadow-2xl hover:bg-black transition-all btn-premium">
                        Save Changes
                    </button>
                </form>
            </div>

            <!-- Security Info -->
            <div class="glass dark:bg-gray-900/50 p-10 rounded-[2.5rem] border border-white/20 shadow-2xl">
                <div class="mb-10">
                    <h3 class="text-2xl font-black text-secondary dark:text-white">Password & Security</h3>
                    <p class="text-gray-500 text-sm font-medium">Keep your account secure with a strong password.</p>
                </div>

                <form action="profile.php" method="POST" class="space-y-8">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Current Password</label>
                        <input type="password" name="current_password" required 
                               class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                    </div>

                    <div class="grid grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">New Password</label>
                            <input type="password" name="new_password" required 
                                   class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-400 uppercase tracking-widest ml-1">Confirm New</label>
                            <input type="password" name="confirm_password" required 
                                   class="w-full px-6 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        </div>
                    </div>

                    <button type="submit" name="change_password" 
                            class="w-full py-5 bg-primary text-white text-lg font-black rounded-3xl shadow-2xl shadow-primary/30 hover:scale-[1.02] active:scale-95 transition-all btn-premium">
                        Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
