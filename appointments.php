<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

$csrf_token = generateCSRFToken();

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        header("Location: appointments.php?error=Invalid request. Please try again.");
        exit();
    }
    
    $data = [
        'donor_name' => sanitizeInput($_POST['donor_name'] ?? ''),
        'donor_phone' => sanitizeInput($_POST['donor_phone'] ?? ''),
        'donor_email' => sanitizeInput($_POST['donor_email'] ?? ''),
        'blood_type' => sanitizeInput($_POST['blood_type'] ?? ''),
        'appointment_date' => sanitizeInput($_POST['appointment_date'] ?? ''),
        'appointment_time' => sanitizeInput($_POST['appointment_time'] ?? ''),
        'location' => sanitizeInput($_POST['location'] ?? ''),
        'notes' => sanitizeInput($_POST['notes'] ?? '')
    ];
    
    $errors = validateAppointmentData($data);
    
    if (!empty($errors)) {
        $errorMessage = implode(', ', $errors);
        header("Location: appointments.php?error=" . urlencode($errorMessage));
        exit();
    }
    
    $data['donor_phone'] = formatPhone($data['donor_phone']);
    
    if (createAppointment($data)) {
        sendNotification('appointment_booked', [
            'donor_name' => $data['donor_name'],
            'appointment_date' => $data['appointment_date'],
            'appointment_time' => $data['appointment_time']
        ]);
        
        header("Location: appointments.php?success=Appointment booked successfully! You will receive a confirmation shortly.");
        exit();
    } else {
        header("Location: appointments.php?error=Failed to book appointment. Please try again.");
        exit();
    }
}

// Get available time slots
$available_slots = getAvailableTimeSlots();
$upcoming_appointments = getUpcomingAppointments(5);

$pageTitle = "Schedule Donation";
include 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="grid lg:grid-cols-2 gap-16 items-center">
        <!-- Text Content -->
        <div class="space-y-8">
            <div class="inline-flex items-center space-x-2 bg-red-600/10 text-red-600 px-4 py-2 rounded-full text-xs font-black uppercase tracking-widest animate-pulse">
                <i class="fas fa-calendar-check"></i>
                <span>Available Slots Today</span>
            </div>
            
            <h1 class="text-5xl md:text-7xl font-black font-display text-secondary dark:text-white leading-[1.1] tracking-tighter">
                Save a Life <br>
                <span class="text-primary">In 15 Minutes.</span>
            </h1>
            
            <p class="text-xl text-gray-500 dark:text-gray-400 font-medium leading-relaxed max-w-xl">
                Your donation can save up to three lives. Schedule your appointment today and be a hero in your community.
            </p>

            <div class="grid grid-cols-2 gap-6">
                <div class="glass dark:bg-gray-800/50 p-6 rounded-3xl border border-white/20 shadow-xl">
                    <div class="w-12 h-12 bg-blue-500/10 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fas fa-clock text-blue-500 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-bold dark:text-white mb-1">Fast Process</h3>
                    <p class="text-sm text-gray-500">Takes less than 20 mins</p>
                </div>
                <div class="glass dark:bg-gray-800/50 p-6 rounded-3xl border border-white/20 shadow-xl">
                    <div class="w-12 h-12 bg-green-500/10 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fas fa-shield-alt text-green-500 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-bold dark:text-white mb-1">Safe & Clean</h3>
                    <p class="text-sm text-gray-500">Certified procedures</p>
                </div>
            </div>

            <!-- Testimonial / Trust -->
            <div class="flex items-center space-x-4 pt-4 border-t border-gray-100 dark:border-white/10">
                <div class="flex -space-x-3">
                    <img src="https://i.pravatar.cc/100?u=1" class="w-12 h-12 rounded-full border-4 border-white dark:border-gray-900 object-cover">
                    <img src="https://i.pravatar.cc/100?u=2" class="w-12 h-12 rounded-full border-4 border-white dark:border-gray-900 object-cover">
                    <img src="https://i.pravatar.cc/100?u=3" class="w-12 h-12 rounded-full border-4 border-white dark:border-gray-900 object-cover">
                </div>
                <div>
                    <p class="text-sm font-bold dark:text-white">Joined by 2,000+ donors</p>
                    <div class="flex text-yellow-400 text-xs">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Appointment Form -->
        <div class="relative">
            <div class="absolute -top-10 -right-10 w-64 h-64 bg-red-600/10 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-10 -left-10 w-64 h-64 bg-blue-600/10 rounded-full blur-3xl"></div>
            
            <div class="relative glass dark:bg-gray-900/50 p-8 md:p-10 rounded-[2.5rem] border border-white/20 shadow-2xl">
                <div class="mb-10 text-center">
                    <h2 class="text-3xl font-black text-secondary dark:text-white">Book Slot</h2>
                    <p class="text-gray-500 text-sm font-medium">Select your preferred time and location</p>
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

                <form action="appointments.php" method="POST" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Full Name</label>
                        <div class="relative group">
                            <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <input type="text" name="donor_name" required 
                                   class="w-full pl-12 pr-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-medium"
                                   placeholder="John Doe">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Blood Type</label>
                            <div class="relative group">
                                <i class="fas fa-tint absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                                <select name="blood_type" required 
                                        class="w-full pl-12 pr-10 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold appearance-none">
                                    <option value="">Select</option>
                                    <?php foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bt): ?>
                                        <option value="<?= $bt ?>"><?= $bt ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Phone</label>
                            <div class="relative group">
                                <i class="fas fa-phone absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                                <input type="tel" name="donor_phone" required 
                                       class="w-full pl-12 pr-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-medium"
                                       placeholder="+252">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Preferred Location</label>
                        <div class="relative group">
                            <i class="fas fa-hospital absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <select name="location" required 
                                    class="w-full pl-12 pr-10 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-medium appearance-none">
                                <option value="Main Bank">Main Blood Bank (Hargeisa)</option>
                                <option value="Medina">Medina Hospital</option>
                                <option value="Banadir">Banadir Hospital</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Date</label>
                            <input type="date" name="appointment_date" min="<?= date('Y-m-d') ?>" required 
                                   class="w-full px-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Time Slot</label>
                            <select name="appointment_time" required 
                                    class="w-full px-4 py-4 bg-gray-100 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-primary transition-all font-bold appearance-none">
                                <?php foreach ($available_slots as $slot): ?>
                                    <option value="<?= $slot ?>"><?= $slot ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" name="book_appointment" 
                            class="w-full py-5 bg-primary text-white text-xl font-black rounded-3xl shadow-2xl shadow-primary/30 hover:scale-[1.02] active:scale-95 transition-all btn-premium flex items-center justify-center space-x-3">
                        <i class="fas fa-check-circle"></i>
                        <span>Confirm Booking</span>
                    </button>
                    
                    <p class="text-[10px] text-center text-gray-400 font-bold uppercase tracking-widest">
                        By booking you agree to our donor safety guidelines.
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
