<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';
if (!isLoggedIn() && !approvedHospital()) {
    require __DIR__ . '/blood.php';
    exit;
}

// Get search parameters
$search_query = sanitizeInput($_GET['q'] ?? '');
$blood_type = sanitizeInput($_GET['blood_type'] ?? '');
$city = sanitizeInput($_GET['city'] ?? '');
$neighborhood = sanitizeInput($_GET['neighborhood'] ?? '');
$gender = sanitizeInput($_GET['gender'] ?? '');
$age_min = (int)($_GET['age_min'] ?? 0);
$age_max = (int)($_GET['age_max'] ?? 100);
$availability = sanitizeInput($_GET['availability'] ?? '');
$sort_by = sanitizeInput($_GET['sort_by'] ?? 'name');
$radius = (float)($_GET['radius'] ?? 10); // km
$user_lat = (float)($_GET['lat'] ?? 0);
$user_lng = (float)($_GET['lng'] ?? 0);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get search results
$search_results = advancedDonorSearch([
    'query' => $search_query,
    'blood_type' => $blood_type,
    'city' => $city,
    'neighborhood' => $neighborhood,
    'gender' => $gender,
    'age_min' => $age_min,
    'age_max' => $age_max,
    'availability' => $availability,
    'sort_by' => $sort_by,
    'radius' => $radius,
    'user_lat' => $user_lat,
    'user_lng' => $user_lng,
    'limit' => $per_page,
    'offset' => $offset
]);

$donors = $search_results['donors'];
$total_count = $search_results['total'];
$total_pages = ceil($total_count / $per_page);

// Get filter options for dropdowns
$cities = getUniqueCities();
$neighborhoods = getUniqueNeighborhoods($city);

$csrf_token = generateCSRFToken();
$assetProtocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$assetHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$assetScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (($phpPosition = strpos($assetScript, '.php')) !== false) {
    $assetScript = substr($assetScript, 0, $phpPosition + 4);
}
$assetPath = dirname($assetScript);
$assetPath = ($assetPath === '/' || $assetPath === '\\' || $assetPath === '.') ? '' : $assetPath;
$assetBase = $assetProtocol . '://' . $assetHost . $assetPath;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BloodSave - Advanced Donor Search</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#FB8500',
                        'primary-dark': '#E07E00',
                        'primary-light': '#FFB366'
                    }
                }
            }
        }
    </script>
    <script src="<?= htmlspecialchars($assetBase) ?>/dark-mode.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen transition-colors duration-300">
    <!-- Navigation -->
    <nav class="bg-primary shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <i class="fas fa-heartbeat text-white text-2xl mr-3"></i>
                    <h1 class="text-white text-xl font-bold">BloodSave</h1>
                </div>
                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-4">
                        <a href="index.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-home mr-1"></i> Home
                        </a>
                        <a href="about.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-info-circle mr-1"></i> About
                        </a>
                        <a href="blood.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-tint mr-1"></i> Blood
                        </a>
                        <a href="advanced_search.php" class="bg-white text-primary px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-search-plus mr-1"></i> Advanced Search
                        </a>
                        <a href="register.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-user-plus mr-1"></i> Registration
                        </a>
                        <a href="appointments.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-calendar-alt mr-1"></i> Appointments
                        </a>
                        <a href="rewards.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-trophy mr-1"></i> Rewards
                        </a>
                        <a href="emergency.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-ambulance mr-1"></i> Emergency
                        </a>
                        <a href="admin.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-shield-alt mr-1"></i> Admin
                        </a>
                        <!-- Dark Mode Toggle -->
                        <button id="dark-mode-toggle" onclick="toggleDarkMode()" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center" title="Switch to Dark Mode">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>
                <!-- Mobile menu button -->
                <div class="md:hidden">
                    <button type="button" class="text-white hover:text-primary-light focus:outline-none focus:text-primary-light" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="bg-gradient-to-br from-primary to-primary-dark text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <div class="mb-6">
                    <i class="fas fa-search-plus text-6xl mb-4 animate-pulse"></i>
                </div>
                <h1 class="text-4xl md:text-5xl font-bold mb-4">Advanced Donor Search</h1>
                <p class="text-xl opacity-90">Find blood donors with precision using location, filters, and smart search</p>
            </div>
        </div>
    </div>

    <!-- Search Filters -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 mb-8 transition-colors duration-300">
            <form method="GET" class="space-y-6">
                <!-- Location & Geolocation -->
                <div class="grid lg:grid-cols-2 gap-8">
                    <!-- Location Search -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center">
                            <i class="fas fa-map-marker-alt text-primary mr-2"></i>
                            Location Search
                        </h3>
                        
                        <!-- Current Location Button -->
                        <div class="flex items-center space-x-4">
                            <button type="button" id="get-location" 
                                    class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition duration-150 ease-in-out flex items-center">
                                <i class="fas fa-crosshairs mr-2"></i>
                                Use My Location
                            </button>
                            <span id="location-status" class="text-sm text-gray-500 dark:text-gray-400"></span>
                        </div>

                        <!-- Manual Location Input -->
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="city" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fas fa-city mr-1"></i> City
                                </label>
                                <select name="city" id="city" onchange="updateNeighborhoods()"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                                    <option value="">All Cities</option>
                                    <?php foreach ($cities as $city_option): ?>
                                        <option value="<?= htmlspecialchars($city_option) ?>" <?= $city === $city_option ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($city_option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label for="neighborhood" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fas fa-map-marker-alt mr-1"></i> Neighborhood
                                </label>
                                <select name="neighborhood" id="neighborhood"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                                    <option value="">All Neighborhoods</option>
                                    <?php foreach ($neighborhoods as $neighborhood_option): ?>
                                        <option value="<?= htmlspecialchars($neighborhood_option) ?>" <?= $neighborhood === $neighborhood_option ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($neighborhood_option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Radius Selector -->
                        <div>
                            <label for="radius" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-circle-notch mr-1"></i> Search Radius: <span id="radius-value"><?= $radius ?></span> km
                            </label>
                            <input type="range" name="radius" id="radius" min="1" max="50" step="1" value="<?= $radius ?>"
                                   class="block w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer dark:bg-gray-700"
                                   oninput="document.getElementById('radius-value').textContent = this.value">
                        </div>

                        <!-- Hidden coordinates -->
                        <input type="hidden" name="lat" id="lat" value="<?= $user_lat ?>">
                        <input type="hidden" name="lng" id="lng" value="<?= $user_lng ?>">
                    </div>

                    <!-- Mini Map -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center">
                            <i class="fas fa-map text-primary mr-2"></i>
                            Search Area Map
                        </h3>
                        <div id="search-map" class="h-64 rounded-lg border border-gray-300 dark:border-gray-600"></div>
                    </div>
                </div>

                <!-- Search & Filters -->
                <div class="grid lg:grid-cols-2 gap-8">
                    <!-- Basic Search -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center">
                            <i class="fas fa-search text-primary mr-2"></i>
                            Search & Filters
                        </h3>
                        
                        <div>
                            <label for="q" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-keyboard mr-1"></i> Search Query
                            </label>
                            <input type="text" name="q" id="q" value="<?= htmlspecialchars($search_query) ?>"
                                   placeholder="Search by name, phone, or keywords..."
                                   class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="blood_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fas fa-tint mr-1"></i> Blood Type
                                </label>
                                <select name="blood_type" id="blood_type"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                                    <option value="">All Blood Types</option>
                                    <option value="A+" <?= $blood_type === 'A+' ? 'selected' : '' ?>>A+</option>
                                    <option value="A-" <?= $blood_type === 'A-' ? 'selected' : '' ?>>A-</option>
                                    <option value="B+" <?= $blood_type === 'B+' ? 'selected' : '' ?>>B+</option>
                                    <option value="B-" <?= $blood_type === 'B-' ? 'selected' : '' ?>>B-</option>
                                    <option value="AB+" <?= $blood_type === 'AB+' ? 'selected' : '' ?>>AB+</option>
                                    <option value="AB-" <?= $blood_type === 'AB-' ? 'selected' : '' ?>>AB-</option>
                                    <option value="O+" <?= $blood_type === 'O+' ? 'selected' : '' ?>>O+</option>
                                    <option value="O-" <?= $blood_type === 'O-' ? 'selected' : '' ?>>O-</option>
                                </select>
                            </div>
                            
                            <div>
                                <label for="gender" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fas fa-venus-mars mr-1"></i> Gender
                                </label>
                                <select name="gender" id="gender"
                                        class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                                    <option value="">All Genders</option>
                                    <option value="Male" <?= $gender === 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= $gender === 'Female' ? 'selected' : '' ?>>Female</option>
                                    <option value="Other" <?= $gender === 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="age_min" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fas fa-calendar-alt mr-1"></i> Min Age
                                </label>
                                <input type="number" name="age_min" id="age_min" value="<?= $age_min ?: '' ?>" min="16" max="80"
                                       class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                            </div>
                            
                            <div>
                                <label for="age_max" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fas fa-calendar-alt mr-1"></i> Max Age
                                </label>
                                <input type="number" name="age_max" id="age_max" value="<?= $age_max !== 100 ? $age_max : '' ?>" min="16" max="80"
                                       class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                            </div>
                        </div>
                    </div>

                    <!-- Advanced Options -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center">
                            <i class="fas fa-cogs text-primary mr-2"></i>
                            Advanced Options
                        </h3>

                        <div>
                            <label for="availability" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-clock mr-1"></i> Availability Status
                            </label>
                            <select name="availability" id="availability"
                                    class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                                <option value="">All Donors</option>
                                <option value="Active" <?= $availability === 'Active' ? 'selected' : '' ?>>Active Only</option>
                                <option value="recent_donors" <?= $availability === 'recent_donors' ? 'selected' : '' ?>>Recent Donors (Last 30 days)</option>
                                <option value="frequent_donors" <?= $availability === 'frequent_donors' ? 'selected' : '' ?>>Frequent Donors (3+ donations)</option>
                            </select>
                        </div>

                        <div>
                            <label for="sort_by" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-sort mr-1"></i> Sort Results By
                            </label>
                            <select name="sort_by" id="sort_by"
                                    class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary dark:bg-gray-700 dark:text-white transition duration-200">
                                <option value="name" <?= $sort_by === 'name' ? 'selected' : '' ?>>Name (A-Z)</option>
                                <option value="distance" <?= $sort_by === 'distance' ? 'selected' : '' ?>>Distance (Nearest First)</option>
                                <option value="blood_type" <?= $sort_by === 'blood_type' ? 'selected' : '' ?>>Blood Type</option>
                                <option value="age" <?= $sort_by === 'age' ? 'selected' : '' ?>>Age</option>
                                <option value="recent" <?= $sort_by === 'recent' ? 'selected' : '' ?>>Recently Registered</option>
                            </select>
                        </div>

                        <!-- Quick Filters -->
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                            <h4 class="font-medium text-gray-800 dark:text-white mb-3">Quick Filters</h4>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" onclick="setBloodType('O-')" 
                                        class="px-3 py-1 text-sm bg-red-100 text-red-800 rounded-full hover:bg-red-200 transition duration-200">
                                    Universal Donor (O-)
                                </button>
                                <button type="button" onclick="setBloodType('AB+')" 
                                        class="px-3 py-1 text-sm bg-blue-100 text-blue-800 rounded-full hover:bg-blue-200 transition duration-200">
                                    Universal Receiver (AB+)
                                </button>
                                <button type="button" onclick="setRadius(5)" 
                                        class="px-3 py-1 text-sm bg-green-100 text-green-800 rounded-full hover:bg-green-200 transition duration-200">
                                    Nearby (5km)
                                </button>
                                <button type="button" onclick="clearFilters()" 
                                        class="px-3 py-1 text-sm bg-gray-100 text-gray-800 rounded-full hover:bg-gray-200 transition duration-200">
                                    Clear All
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search Buttons -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200 dark:border-gray-600">
                    <button type="submit" 
                            class="flex-1 bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition duration-150 ease-in-out flex items-center justify-center">
                        <i class="fas fa-search mr-2"></i>
                        Search Donors
                    </button>
                    <a href="advanced_search.php" 
                       class="flex-1 sm:flex-none bg-gray-500 text-white px-6 py-3 rounded-md hover:bg-gray-600 transition duration-150 ease-in-out flex items-center justify-center">
                        <i class="fas fa-undo mr-2"></i>
                        Reset Filters
                    </a>
                </div>
            </form>
        </div>

        <!-- Search Results -->
        <?php if (!empty($_GET)): ?>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg transition-colors duration-300">
                <!-- Results Header -->
                <div class="px-6 py-4 bg-primary text-white rounded-t-lg">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <i class="fas fa-search-plus text-2xl mr-3"></i>
                            <div>
                                <h2 class="text-xl font-bold">Search Results</h2>
                                <p class="text-primary-light">Found <?= $total_count ?> donor<?= $total_count !== 1 ? 's' : '' ?> matching your criteria</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-primary-light">Page <?= $page ?> of <?= $total_pages ?></div>
                        </div>
                    </div>
                </div>

                <?php if ($donors && $donors->num_rows > 0): ?>
                    <!-- Results Grid -->
                    <div class="p-6">
                        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php while ($donor = $donors->fetch_assoc()): ?>
                                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-6 border border-gray-200 dark:border-gray-600 hover:shadow-lg transition-all duration-300 transform hover:scale-105">
                                    <div class="flex items-center justify-between mb-4">
                                        <div class="w-12 h-12 bg-primary rounded-full flex items-center justify-center text-white font-bold text-lg">
                                            <?= htmlspecialchars(strtoupper(substr($donor['name'], 0, 2))) ?>
                                        </div>
                                        <div class="text-right">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?= getBloodTypeColor($donor['blood_type']) ?> text-white">
                                                <i class="fas fa-tint mr-1"></i>
                                                <?= htmlspecialchars($donor['blood_type']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="space-y-2">
                                        <h3 class="font-semibold text-gray-800 dark:text-white text-lg">
                                            <?= htmlspecialchars($donor['name']) ?>
                                        </h3>
                                        
                                        <div class="text-sm text-gray-600 dark:text-gray-300 space-y-1">
                                            <div class="flex items-center">
                                                <i class="fas fa-map-marker-alt text-primary mr-2 w-4"></i>
                                                <?= htmlspecialchars($donor['city']) ?>, <?= htmlspecialchars($donor['neighborhood']) ?>
                                            </div>
                                            
                                            <?php if (isset($donor['distance'])): ?>
                                                <div class="flex items-center">
                                                    <i class="fas fa-route text-primary mr-2 w-4"></i>
                                                    <?= number_format($donor['distance'], 1) ?> km away
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="flex items-center">
                                                <i class="fas fa-birthday-cake text-primary mr-2 w-4"></i>
                                                <?= $donor['age'] ? htmlspecialchars($donor['age']) . ' years old' : 'Age not specified' ?>
                                            </div>
                                            
                                            <?php if (!empty($donor['gender'])): ?>
                                                <div class="flex items-center">
                                                    <i class="fas fa-venus-mars text-primary mr-2 w-4"></i>
                                                    <?= htmlspecialchars($donor['gender']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="pt-4 border-t border-gray-200 dark:border-gray-600">
                                            <a href="tel:<?= htmlspecialchars($donor['phone']) ?>" 
                                               class="w-full bg-primary text-white px-4 py-2 rounded-md hover:bg-primary-dark transition duration-150 ease-in-out flex items-center justify-center text-sm">
                                                <i class="fas fa-phone mr-2"></i>
                                                Call Now
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="mt-8 flex justify-center">
                                <nav class="flex space-x-2">
                                    <?php if ($page > 1): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                                           class="px-3 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-300 dark:hover:bg-gray-500 transition duration-150">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                                           class="px-3 py-2 <?= $i === $page ? 'bg-primary text-white' : 'bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-500' ?> rounded-md transition duration-150">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                                           class="px-3 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-300 dark:hover:bg-gray-500 transition duration-150">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    <?php endif; ?>
                                </nav>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- No Results -->
                    <div class="p-12 text-center">
                        <div class="mb-6">
                            <i class="fas fa-search text-6xl text-gray-300 dark:text-gray-600"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-4">No Donors Found</h3>
                        <p class="text-gray-600 dark:text-gray-300 mb-6">
                            We couldn't find any donors matching your search criteria. Try adjusting your filters or expanding your search area.
                        </p>
                        <div class="space-y-2 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>Suggestions:</strong></p>
                            <ul class="list-disc list-inside space-y-1">
                                <li>Increase the search radius</li>
                                <li>Try different blood type compatibility</li>
                                <li>Remove some filters to broaden the search</li>
                                <li>Search in nearby cities</li>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-lg font-semibold mb-4 flex items-center">
                        <i class="fas fa-heartbeat mr-2 text-primary"></i>
                        BloodSave
                    </h3>
                    <p class="text-gray-300">Advanced search technology connecting donors with those in need.</p>
                </div>
                <div>
                    <h4 class="text-lg font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="register.php" class="text-gray-300 hover:text-white transition duration-200">Register as Donor</a></li>
                        <li><a href="blood.php" class="text-gray-300 hover:text-white transition duration-200">Find Donors</a></li>
                        <li><a href="emergency.php" class="text-gray-300 hover:text-white transition duration-200">Emergency Request</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-semibold mb-4">Contact</h4>
                    <div class="space-y-2 text-gray-300">
                        <p class="flex items-center">
                            <i class="fas fa-envelope mr-2"></i>
                            abokor.gg97@gmail.com
                        </p>
                        <p class="flex items-center">
                            <i class="fas fa-phone mr-2"></i>
                            +252 633009299
                        </p>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-8 text-center">
                <p>&copy; 2025 abokorkeyse. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        let map;
        let searchCircle;
        let markers = [];

        // Initialize map
        function initMap() {
            // Default to Mogadishu coordinates
            const defaultLat = 2.0469;
            const defaultLng = 45.3182;
            
            const lat = parseFloat(document.getElementById('lat').value) || defaultLat;
            const lng = parseFloat(document.getElementById('lng').value) || defaultLng;
            
            map = L.map('search-map').setView([lat, lng], 11);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);
            
            updateSearchArea();
        }

        // Update search area on map
        function updateSearchArea() {
            const lat = parseFloat(document.getElementById('lat').value);
            const lng = parseFloat(document.getElementById('lng').value);
            const radius = parseFloat(document.getElementById('radius').value) * 1000; // Convert to meters
            
            if (lat && lng) {
                // Remove existing circle
                if (searchCircle) {
                    map.removeLayer(searchCircle);
                }
                
                // Add new circle
                searchCircle = L.circle([lat, lng], {
                    color: '#FB8500',
                    fillColor: '#FFB366',
                    fillOpacity: 0.2,
                    radius: radius
                }).addTo(map);
                
                // Center map on search area
                map.setView([lat, lng], 11);
            }
        }

        // Get user's location
        document.getElementById('get-location').addEventListener('click', function() {
            const statusEl = document.getElementById('location-status');
            statusEl.textContent = 'Getting location...';
            
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    document.getElementById('lat').value = lat;
                    document.getElementById('lng').value = lng;
                    
                    statusEl.textContent = 'Location found!';
                    statusEl.className = 'text-sm text-green-600';
                    
                    updateSearchArea();
                    
                    // Reverse geocode to get city name
                    reverseGeocode(lat, lng);
                    
                }, function(error) {
                    statusEl.textContent = 'Location access denied';
                    statusEl.className = 'text-sm text-red-600';
                });
            } else {
                statusEl.textContent = 'Geolocation not supported';
                statusEl.className = 'text-sm text-red-600';
            }
        });

        // Reverse geocoding (simplified)
        async function reverseGeocode(lat, lng) {
            try {
                const response = await fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`);
                const data = await response.json();
                
                if (data && data.address) {
                    const city = data.address.city || data.address.town || data.address.village || '';
                    if (city) {
                        document.getElementById('city').value = city;
                        updateNeighborhoods();
                    }
                }
            } catch (error) {
                console.log('Reverse geocoding failed:', error);
            }
        }

        // Update neighborhoods based on selected city
        async function updateNeighborhoods() {
            const city = document.getElementById('city').value;
            const neighborhoodSelect = document.getElementById('neighborhood');
            
            // Clear current options
            neighborhoodSelect.innerHTML = '<option value="">All Neighborhoods</option>';
            
            if (city) {
                try {
                    const response = await fetch(`get_neighborhoods.php?city=${encodeURIComponent(city)}`);
                    const neighborhoods = await response.json();
                    
                    neighborhoods.forEach(neighborhood => {
                        const option = document.createElement('option');
                        option.value = neighborhood;
                        option.textContent = neighborhood;
                        neighborhoodSelect.appendChild(option);
                    });
                } catch (error) {
                    console.log('Failed to load neighborhoods:', error);
                }
            }
        }

        // Quick filter functions
        function setBloodType(type) {
            document.getElementById('blood_type').value = type;
        }

        function setRadius(km) {
            document.getElementById('radius').value = km;
            document.getElementById('radius-value').textContent = km;
            updateSearchArea();
        }

        function clearFilters() {
            document.getElementById('q').value = '';
            document.getElementById('blood_type').value = '';
            document.getElementById('city').value = '';
            document.getElementById('neighborhood').value = '';
            document.getElementById('gender').value = '';
            document.getElementById('age_min').value = '';
            document.getElementById('age_max').value = '';
            document.getElementById('availability').value = '';
            document.getElementById('sort_by').value = 'name';
            document.getElementById('radius').value = 10;
            document.getElementById('radius-value').textContent = 10;
            document.getElementById('lat').value = '';
            document.getElementById('lng').value = '';
            updateSearchArea();
        }

        // Mobile menu toggle
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobile-menu');
            if (mobileMenu) {
                mobileMenu.classList.toggle('hidden');
            }
        }

        // Initialize everything when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            
            // Update search area when radius changes
            document.getElementById('radius').addEventListener('input', updateSearchArea);
        });
    </script>
</body>
</html>
