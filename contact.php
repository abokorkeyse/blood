<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

$pageTitle = "Contact Us";
$contact_data = [
    'name' => '',
    'email' => '',
    'subject' => '',
    'message' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contact_data = [
        'name' => sanitizeInput($_POST['name'] ?? ''),
        'email' => sanitizeInput($_POST['email'] ?? ''),
        'subject' => sanitizeInput($_POST['subject'] ?? ''),
        'message' => sanitizeInput($_POST['message'] ?? '')
    ];

    $errors = [];

    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    }

    if ($contact_data['name'] === '') {
        $errors[] = 'Name is required.';
    }

    if (!filter_var($contact_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if ($contact_data['subject'] === '') {
        $errors[] = 'Subject is required.';
    }

    if ($contact_data['message'] === '') {
        $errors[] = 'Message is required.';
    }

    if (empty($errors)) {
        $conn->query("CREATE TABLE IF NOT EXISTS `contact_messages` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(150) NOT NULL,
            `subject` VARCHAR(200) NOT NULL,
            `message` TEXT NOT NULL,
            `ip_address` VARCHAR(45) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_email` (`email`),
            INDEX `idx_created_at` (`created_at`)
        )");

        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $contact_data['name'], $contact_data['email'], $contact_data['subject'], $contact_data['message'], $ip_address);

        if ($stmt->execute()) {
            $body = "New BloodSave contact message\n\n"
                . "Name: {$contact_data['name']}\n"
                . "Email: {$contact_data['email']}\n"
                . "Subject: {$contact_data['subject']}\n\n"
                . $contact_data['message'];
            @sendEmail(getContactEmail() ?: SMTP_USERNAME, 'BloodSave Contact: ' . $contact_data['subject'], nl2br(htmlspecialchars($body)));

            $success_msg = 'Fariintaada waa la helay. Waan kula soo xiriiri doonaa.';
            $contact_data = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
        } else {
            $errors[] = 'Could not save your message. Please try again.';
        }
    }

    if (!empty($errors)) {
        $error_msg = implode(' ', $errors);
    }
}

$csrf_token = generateCSRFToken();
include 'includes/header.php';
?>

<section class="py-20 relative overflow-hidden">
    <div class="max-w-7xl mx-auto px-6 relative z-10">
        <div class="text-center max-w-3xl mx-auto mb-20">
            <h1 class="text-5xl lg:text-6xl font-bold font-display mb-6">Nala <span class="text-primary">Soo Xidhiidh</span></h1>
            <p class="text-xl text-gray-500 dark:text-gray-400">Su'aal ma qabtaa? Mise waxaad u baahantahay caawimo? Kooxdayada ayaa had iyo jeer diyaar kuu ah.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <!-- Contact Info Cards -->
            <div class="lg:col-span-1 space-y-8">
                <div class="glass p-8 rounded-[32px] border-none shadow-xl hover-card">
                    <div class="w-14 h-14 bg-primary/10 rounded-2xl flex items-center justify-center mb-6">
                        <i class="fas fa-envelope text-primary text-2xl"></i>
                    </div>
                    <h4 class="text-xl font-bold mb-2">Email-ka</h4>
                    <p class="text-gray-500 text-sm mb-4">Wixii su'aalo ah nagala soo xidhiidh halkan.</p>
                    <a href="mailto:abokor.gg97@gmail.com" class="text-primary font-bold hover:underline">abokor.gg97@gmail.com</a>
                </div>

                <div class="glass p-8 rounded-[32px] border-none shadow-xl hover-card">
                    <div class="w-14 h-14 bg-secondary/10 rounded-2xl flex items-center justify-center mb-6">
                        <i class="fas fa-phone text-secondary dark:text-white text-2xl"></i>
                    </div>
                    <h4 class="text-xl font-bold mb-2">Telefoonka</h4>
                    <p class="text-gray-500 text-sm mb-4">Waan kuu jawaabaynaa 24/7.</p>
                    <a href="tel:+252633009299" class="text-secondary dark:text-white font-bold hover:underline">+252 633009299</a>
                </div>

                <div class="glass p-8 rounded-[32px] border-none shadow-xl hover-card">
                    <div class="w-14 h-14 bg-green-100 dark:bg-green-900/20 rounded-2xl flex items-center justify-center mb-6">
                        <i class="fab fa-whatsapp text-green-500 text-2xl"></i>
                    </div>
                    <h4 class="text-xl font-bold mb-2">WhatsApp</h4>
                    <p class="text-gray-500 text-sm mb-4">Si degdeg ah noogu soo dir fariin.</p>
                    <a href="https://wa.me/252633009299" class="text-green-500 font-bold hover:underline">Chat with us</a>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="lg:col-span-2">
                <div class="glass dark:bg-gray-900/50 p-10 lg:p-16 rounded-[48px] shadow-2xl border-white/20">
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

                    <form action="contact.php" method="POST" class="space-y-8">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Magacaaga</label>
                                <input type="text" name="name" required value="<?= htmlspecialchars($contact_data['name']) ?>" placeholder="Magaca oo buuxa" class="w-full px-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary outline-none transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Email-kaaga</label>
                                <input type="email" name="email" required value="<?= htmlspecialchars($contact_data['email']) ?>" placeholder="example@email.com" class="w-full px-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary outline-none transition-all">
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Mawduuca</label>
                            <input type="text" name="subject" required value="<?= htmlspecialchars($contact_data['subject']) ?>" placeholder="Sideen kuu caawinaa?" class="w-full px-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary outline-none transition-all">
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Fariintaada</label>
                            <textarea rows="6" name="message" required placeholder="Halkan ku qor fariintaada..." class="w-full px-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary outline-none transition-all"><?= htmlspecialchars($contact_data['message']) ?></textarea>
                        </div>

                        <button type="submit" class="w-full py-5 bg-primary text-white text-xl font-bold rounded-[24px] shadow-2xl shadow-primary/30 hover:scale-[1.02] active:scale-95 transition-all duration-300 btn-premium">
                            Dir Fariinta
                            <i class="fas fa-paper-plane ml-3"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
