<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

$csrf_token = generateCSRFToken();

// Handle emergency request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        header("Location: emergency.php?error=Invalid request. Please try again.");
        exit();
    }
    
    $data = [
        'requester_name' => sanitizeInput($_POST['requester_name'] ?? ''),
        'requester_phone' => sanitizeInput($_POST['requester_phone'] ?? ''),
        'patient_name' => sanitizeInput($_POST['patient_name'] ?? ''),
        'blood_type' => sanitizeInput($_POST['blood_type'] ?? ''),
        'units_needed' => (int)($_POST['units_needed'] ?? 1),
        'hospital' => sanitizeInput($_POST['hospital'] ?? ''),
        'urgency' => sanitizeInput($_POST['urgency'] ?? 'Medium'),
        'notes' => sanitizeInput($_POST['notes'] ?? '')
    ];
    
    $errors = validateEmergencyRequest($data);
    
    if (!empty($errors)) {
        $errorMessage = implode(', ', $errors);
        header("Location: emergency.php?error=" . urlencode($errorMessage));
        exit();
    }
    
    $data['requester_phone'] = formatPhone($data['requester_phone']);
    
    if (createEmergencyRequest($data)) {
        sendNotification('emergency_request', [
            'blood_type' => $data['blood_type'],
            'urgency' => $data['urgency'],
            'hospital' => $data['hospital']
        ]);
        
        header("Location: emergency.php?success=Emergency request submitted successfully! We will contact you shortly.");
        exit();
    } else {
        header("Location: emergency.php?error=Failed to submit emergency request. Please try again.");
        exit();
    }
}

// Get available donors for each blood type
$bloodTypeStats = getBloodTypeStats();
$stats = [];
while ($row = $bloodTypeStats->fetch_assoc()) {
    $stats[$row['blood_type']] = $row['active_donors'];
}
?>

<?php
$pageTitle = "Emergency Blood Request";
include 'includes/header.php';

// Generate CSRF token if not already in session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Get available donors for each blood type
$bloodTypeStats = getBloodTypeStats();
$stats = [];
while ($row = $bloodTypeStats->fetch_assoc()) {
    $stats[$row['blood_type']] = $row['active_donors'];
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Hero Section -->
    <div class="relative rounded-3xl overflow-hidden mb-12 py-16 px-8 text-center bg-gradient-to-br from-red-600 to-red-900 shadow-2xl">
        <div class="absolute inset-0 bg-black/20"></div>
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-10"></div>
        
        <div class="relative z-10">
            <div class="w-20 h-20 bg-white/20 backdrop-blur-xl rounded-2xl flex items-center justify-center mx-auto mb-6 rotate-12 animate-pulse-soft">
                <i class="fas fa-ambulance text-white text-4xl"></i>
            </div>
            <h1 class="text-4xl md:text-6xl font-black font-display text-white mb-4 tracking-tight">Emergency Request</h1>
            <p class="text-xl text-white/80 max-w-2xl mx-auto font-medium">Critical blood need? Fill out the form below or call our emergency line immediately.</p>
            
            <div class="mt-8 inline-flex items-center bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl px-6 py-4">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center">
                        <i class="fas fa-phone-alt text-red-600 text-xl"></i>
                    </div>
                    <div class="text-left">
                        <p class="text-xs text-white/60 font-bold uppercase tracking-wider">Emergency Hotline</p>
                        <p class="text-2xl font-black text-white">+252 633009299</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-8">
        <!-- Form Section -->
        <div class="lg:col-span-2">
            <div class="glass dark:bg-gray-900/50 rounded-3xl p-8 shadow-xl border border-white/20 h-full">
                <div class="flex items-center space-x-4 mb-8">
                    <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-xl flex items-center justify-center">
                        <i class="fas fa-notes-medical text-red-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-secondary dark:text-white">Request Details</h2>
                        <p class="text-gray-500 dark:text-gray-400 text-sm">Please provide accurate information for immediate response.</p>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="mb-8 p-4 bg-green-500/10 border border-green-500/20 rounded-2xl flex items-center space-x-3 text-green-600 dark:text-green-400">
                        <i class="fas fa-check-circle text-xl"></i>
                        <p class="font-semibold"><?= htmlspecialchars($_GET['success']) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="mb-8 p-4 bg-red-500/10 border border-red-500/20 rounded-2xl flex items-center space-x-3 text-red-600 dark:text-red-400">
                        <i class="fas fa-exclamation-triangle text-xl"></i>
                        <p class="font-semibold"><?= htmlspecialchars($_GET['error']) ?></p>
                    </div>
                <?php endif; ?>

                <form action="emergency.php" method="POST" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Requester Name</label>
                            <div class="relative group">
                                <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-600 transition-colors"></i>
                                <input type="text" name="requester_name" required 
                                       class="w-full pl-12 pr-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-red-600 transition-all font-medium"
                                       placeholder="Enter your name">
                            </div>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Phone Number</label>
                            <div class="relative group">
                                <i class="fas fa-phone absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-600 transition-colors"></i>
                                <input type="tel" name="requester_phone" id="requester_phone" required 
                                       class="w-full pl-12 pr-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-red-600 transition-all font-medium"
                                       placeholder="+252 6XXXXXXX">
                            </div>
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Patient Name</label>
                            <div class="relative group">
                                <i class="fas fa-user-injured absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-600 transition-colors"></i>
                                <input type="text" name="patient_name" required 
                                       class="w-full pl-12 pr-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-red-600 transition-all font-medium"
                                       placeholder="Patient's name">
                            </div>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Blood Type Needed</label>
                            <div class="relative group">
                                <i class="fas fa-tint absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-600 transition-colors"></i>
                                <select name="blood_type" required 
                                        class="w-full pl-12 pr-10 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-red-600 transition-all font-bold appearance-none">
                                    <option value="">Select Type</option>
                                    <?php foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bt): ?>
                                        <option value="<?= $bt ?>"><?= $bt ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                            </div>
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Units Needed</label>
                            <div class="relative group">
                                <i class="fas fa-vial absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-600 transition-colors"></i>
                                <input type="number" name="units_needed" min="1" max="10" value="1" required 
                                       class="w-full pl-12 pr-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-red-600 transition-all font-medium">
                            </div>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Urgency Level</label>
                            <div class="relative group">
                                <i class="fas fa-triangle-exclamation absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-600 transition-colors"></i>
                                <select name="urgency" required 
                                        class="w-full pl-12 pr-10 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-red-600 transition-all font-bold appearance-none">
                                    <option value="Medium">Medium</option>
                                    <option value="High">High</option>
                                    <option value="Critical">Critical</option>
                                    <option value="Low">Low</option>
                                </select>
                                <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Hospital / Clinic</label>
                        <div class="relative group">
                            <i class="fas fa-hospital absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-600 transition-colors"></i>
                            <input type="text" name="hospital" required 
                                   class="w-full pl-12 pr-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-red-600 transition-all font-medium"
                                   placeholder="Enter hospital name">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Additional Notes</label>
                        <textarea name="notes" rows="3"
                                  class="w-full p-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-red-600 transition-all font-medium"
                                  placeholder="Any other details (ward number, specific instructions)..."></textarea>
                    </div>

                    <button type="submit" 
                            class="w-full py-5 bg-red-600 text-white text-xl font-black rounded-3xl shadow-2xl shadow-red-600/30 hover:scale-[1.02] active:scale-95 transition-all btn-premium flex items-center justify-center space-x-3">
                        <i class="fas fa-ambulance"></i>
                        <span>Submit Urgent Request</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Sidebar Section -->
        <div class="space-y-8">
            <!-- Blood Availability -->
            <div class="glass dark:bg-gray-900/50 rounded-3xl p-6 shadow-xl border border-white/20">
                <h3 class="text-xl font-bold text-secondary dark:text-white mb-6 flex items-center">
                    <i class="fas fa-chart-pie text-red-600 mr-3"></i>
                    Live Availability
                </h3>
                
                <div class="grid grid-cols-2 gap-4">
                    <?php
                    $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                    foreach ($bloodTypes as $type):
                        $count = $stats[$type] ?? 0;
                        $isAvailable = $count > 0;
                    ?>
                        <div class="p-4 rounded-2xl border <?= $isAvailable ? 'border-green-500/20 bg-green-500/5' : 'border-red-500/20 bg-red-500/5' ?> transition-all hover:scale-105">
                            <div class="flex justify-between items-start mb-2">
                                <span class="w-8 h-8 rounded-lg bg-secondary dark:bg-white text-white dark:text-secondary flex items-center justify-center font-bold text-xs"><?= $type ?></span>
                                <i class="fas <?= $isAvailable ? 'fa-check-circle text-green-500' : 'fa-times-circle text-red-500' ?> text-sm"></i>
                            </div>
                            <p class="text-xl font-black dark:text-white"><?= $count ?></p>
                            <p class="text-[10px] uppercase font-bold text-gray-500">Donors</p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Important Info -->
            <div class="bg-secondary rounded-3xl p-6 shadow-xl text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10">
                    <i class="fas fa-info-circle text-6xl"></i>
                </div>
                <h3 class="text-lg font-bold mb-4 flex items-center">
                    <i class="fas fa-shield-halved mr-2 text-primary"></i>
                    Process Info
                </h3>
                <ul class="space-y-4 text-sm font-medium text-gray-300">
                    <li class="flex items-start">
                        <i class="fas fa-clock mt-1 mr-3 text-primary"></i>
                        <span>Requests are processed within <span class="text-white font-bold">15-30 minutes</span> by our team.</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-user-check mt-1 mr-3 text-primary"></i>
                        <span>We manually verify each request to ensure data accuracy.</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-bell mt-1 mr-3 text-primary"></i>
                        <span>Local donors receive <span class="text-white font-bold">instant alerts</span> via SMS and App.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    // Phone formatting
    const phoneInput = document.getElementById('requester_phone');
    phoneInput.addEventListener('input', (e) => {
        let val = e.target.value.replace(/\D/g, '');
        if (val.length > 0 && !val.startsWith('252')) {
            val = '252' + val;
        }
        if (val.length > 12) val = val.substring(0, 12);
        e.target.value = val ? '+' + val : '';
    });
</script>

<?php include 'includes/footer.php'; ?>

</html> 