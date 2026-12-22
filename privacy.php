<?php
$pageTitle = "Privacy Policy";
include 'includes/header.php';
?>

<section class="py-20">
    <div class="max-w-4xl mx-auto px-6">
        <div class="mb-12">
            <h1 class="text-4xl lg:text-5xl font-black font-display text-secondary dark:text-white mb-4">Privacy Policy</h1>
            <p class="text-gray-500 dark:text-gray-400 font-medium">How BloodSave handles donor and contact information.</p>
        </div>

        <div class="glass dark:bg-gray-900/50 rounded-[2rem] p-8 lg:p-12 border border-white/20 shadow-xl space-y-8">
            <div>
                <h2 class="text-xl font-black text-secondary dark:text-white mb-3">Information We Collect</h2>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    BloodSave collects information needed to connect blood donors with people requesting help, including name,
                    phone number, city, neighborhood, blood type, and optional health or emergency contact details provided by donors.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-black text-secondary dark:text-white mb-3">How We Use Information</h2>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    We use this information to manage donor registration, search availability, emergency requests, appointments,
                    inventory coordination, and administrative follow-up. Anyone can see active donors' names, phone numbers,
                    cities, neighborhoods and blood types in the public directory. Contact us to request removal.
                    The map shows approximate
                    donor locations only when sharing is enabled at registration.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-black text-secondary dark:text-white mb-3">Data Protection</h2>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Access to admin pages is restricted, and forms use server-side validation and CSRF protection where sensitive
                    changes are made. Donor information should only be used for legitimate blood donation and emergency support.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-black text-secondary dark:text-white mb-3">Contact</h2>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    For privacy questions or data update requests, contact BloodSave through the contact page or by phone.
                </p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
