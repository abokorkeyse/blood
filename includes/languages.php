<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set default language to Somali
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'so';
}

// Language Switcher logic
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    if (in_array($lang, ['so', 'en'])) {
        $_SESSION['lang'] = $lang;
        // Redirect back to remove the lang param
        $current_url = strtok($_SERVER["REQUEST_URI"], '?');
        header("Location: $current_url");
        exit();
    }
}

$lang = $_SESSION['lang'];

$translations = [
    'en' => [
        'home' => 'Home',
        'register' => 'Register',
        'find_blood' => 'Find Blood',
        'about' => 'About Us',
        'contact' => 'Contact',
        'admin' => 'Admin',
        'login' => 'Login',
        'logout' => 'Logout',
        'welcome' => 'Welcome to BloodSave',
        'hero_title' => 'Donate Blood, Save Lives',
        'hero_subtitle' => 'Your small contribution can save a hero.',
        'be_donor' => 'Become a Donor',
        'get_blood' => 'Get Blood Now',
        'blood_type' => 'Blood Type',
        'location' => 'Location',
        'search' => 'Search',
        'dashboard' => 'Dashboard',
        'donors' => 'Donors',
        'inventory' => 'Inventory',
        'appointments' => 'Appointments',
        'notifications' => 'Notifications',
        'reports' => 'Reports',
        'settings' => 'Settings',
        'name' => 'Name',
        'phone' => 'Phone',
        'city' => 'City',
        'status' => 'Status',
        'action' => 'Action',
        'save_changes' => 'Save Changes',
        'cancel' => 'Cancel',
        'delete' => 'Delete',
        'edit' => 'Edit',
        'active' => 'Active',
        'inactive' => 'Inactive',
        'emergency' => 'Emergency',
        'rewards' => 'Rewards',
        'expiry' => 'Expiry Date',
        'analytics' => 'Live Analytics',
        'map' => 'Donor Map',
        'card' => 'Donor Card'
    ],
    'so' => [
        'home' => 'Hoyga',
        'register' => 'Isku Diwaangali',
        'find_blood' => 'Raadi Dhiig',
        'about' => 'Nagu Saabsan',
        'contact' => 'Nala Soo Xiriir',
        'admin' => 'Maamulka',
        'login' => 'Soo Gal',
        'logout' => 'Ka Bax',
        'welcome' => 'Ku Soo Dhawaaw BloodSave',
        'hero_title' => 'Dhiig bixi, Naf badbaadi',
        'hero_subtitle' => 'Qaaraankaaga yar wuxuu badbaadin karaa halyeey.',
        'be_donor' => 'Noqo Dhiig Bixiye',
        'get_blood' => 'Dhiig Dalbo',
        'blood_type' => 'Nooca Dhiigga',
        'location' => 'Goobta',
        'search' => 'Raadi',
        'dashboard' => 'Dashboard',
        'donors' => 'Dhiig Bixiyeyaasha',
        'inventory' => 'Kaydka Dhiigga',
        'appointments' => 'Ballamaha',
        'notifications' => 'Ogeysiisyada',
        'reports' => 'Warbixinnada',
        'settings' => 'Habeeynta',
        'name' => 'Magaca',
        'phone' => 'Telefoonka',
        'city' => 'Magaalada',
        'status' => 'Xaaladda',
        'action' => 'Ficilka',
        'save_changes' => 'Keydi Isbedelka',
        'cancel' => 'Jooji',
        'delete' => 'Tirtir',
        'edit' => 'Wax ka badal',
        'active' => 'Shaqaynaya',
        'inactive' => 'Hakad',
        'emergency' => 'Gurmad Degdeg ah',
        'rewards' => 'Abaalmarinada',
        'expiry' => 'Taariikhda Dhicitaanka',
        'analytics' => 'Xogta Tooska ah',
        'map' => 'Khariidadda',
        'card' => 'Kaarka Donor-ka'
    ]
];

function __($key) {
    global $translations, $lang;
    return $translations[$lang][$key] ?? $key;
}
?>
