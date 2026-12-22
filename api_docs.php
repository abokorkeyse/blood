<?php
require_once __DIR__ . '/config.php';
$apiBase = htmlspecialchars(rtrim(APP_URL, '/'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BloodSave API Documentation</title>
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-core.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen transition-colors duration-300">
    <!-- Navigation -->
    <nav class="bg-primary shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <i class="fas fa-heartbeat text-white text-2xl mr-3"></i>
                    <h1 class="text-white text-xl font-bold">BloodSave API</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                        <i class="fas fa-home mr-1"></i> Home
                    </a>
                    <a href="admin.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                        <i class="fas fa-shield-alt mr-1"></i> Admin
                    </a>
                    <button id="dark-mode-toggle" onclick="toggleDarkMode()" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center" title="Switch to Dark Mode">
                        <i class="fas fa-moon"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="bg-gradient-to-br from-primary to-primary-dark text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">BloodSave Mobile API</h1>
                <p class="text-xl opacity-90 mb-6">RESTful API for mobile app integration</p>
                <div class="flex justify-center space-x-4">
                    <span class="bg-white bg-opacity-20 px-4 py-2 rounded-full text-sm">Version 3.0.0</span>
                    <span class="bg-white bg-opacity-20 px-4 py-2 rounded-full text-sm">JSON REST API</span>
                    <span class="bg-white bg-opacity-20 px-4 py-2 rounded-full text-sm">Mobile Ready</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid lg:grid-cols-4 gap-8">
            <!-- Sidebar Navigation -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 sticky top-24">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">API Reference</h3>
                    <nav class="space-y-2">
                        <a href="#overview" class="block text-primary hover:text-primary-dark transition duration-200">Overview</a>
                        <a href="#authentication" class="block text-primary hover:text-primary-dark transition duration-200">Authentication</a>
                        <a href="#donors" class="block text-primary hover:text-primary-dark transition duration-200">Donors</a>
                        <a href="#appointments" class="block text-primary hover:text-primary-dark transition duration-200">Appointments</a>
                        <a href="#emergency" class="block text-primary hover:text-primary-dark transition duration-200">Emergency</a>
                        <a href="#inventory" class="block text-primary hover:text-primary-dark transition duration-200">Inventory</a>
                        <a href="#notifications" class="block text-primary hover:text-primary-dark transition duration-200">Notifications</a>
                        <a href="#search" class="block text-primary hover:text-primary-dark transition duration-200">Search</a>
                        <a href="#examples" class="block text-primary hover:text-primary-dark transition duration-200">Examples</a>
                        <a href="#errors" class="block text-primary hover:text-primary-dark transition duration-200">Error Codes</a>
                    </nav>
                </div>
            </div>

            <!-- Main Documentation -->
            <div class="lg:col-span-3">
                <!-- Overview -->
                <section id="overview" class="mb-12">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Overview</h2>
                        <p class="text-gray-600 dark:text-gray-300 mb-4">
                            The BloodSave API provides RESTful endpoints for mobile applications to interact with the blood donation platform. 
                            It supports donor registration, appointment booking, emergency requests, and inventory management.
                        </p>
                        
                        <div class="grid md:grid-cols-2 gap-4 mb-6">
                            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Base URL</h4>
                                <code class="text-primary"><?= $apiBase ?>/api</code>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Response Format</h4>
                                <code class="text-primary">JSON</code>
                            </div>
                        </div>

                        <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Standard Response Format</h4>
                        <pre><code class="language-json">{
  "success": true,
  "timestamp": "2024-01-15T10:30:00+00:00",
  "data": {
    // Response data here
  }
}</code></pre>
                    </div>
                </section>

                <!-- Authentication -->
                <section id="authentication" class="mb-12">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Authentication</h2>
                        <p class="text-gray-600 dark:text-gray-300 mb-4">
                            Some endpoints require API key authentication for admin operations. Include your API key in the request header.
                        </p>
                        
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Header Authentication</h4>
                        <pre><code class="language-http">X-API-Key: your_api_key_here</code></pre>

                        <h4 class="font-semibold text-gray-800 dark:text-white mb-2 mt-4">Query Parameter Authentication</h4>
                        <pre><code class="language-http">GET /api/inventory?api_key=your_api_key_here</code></pre>

                        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded-lg p-4 mt-4">
                            <p class="text-yellow-800 dark:text-yellow-300">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                <strong>Note:</strong> Admin operations require API key authentication. Contact the administrator to obtain an API key.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Donors Endpoints -->
                <section id="donors" class="mb-12">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Donors</h2>
                        
                        <!-- List Donors -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">List Donors</h3>
                            <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg mb-2">
                                <code class="text-green-600">GET /api/donors</code>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300 mb-2">Retrieve a list of active donors with optional filtering.</p>
                            
                            <h4 class="font-medium text-gray-800 dark:text-white mb-1">Query Parameters:</h4>
                            <ul class="list-disc list-inside text-gray-600 dark:text-gray-300 mb-2">
                                <li><code>blood_type</code> - Filter by blood type (A+, A-, B+, B-, AB+, AB-, O+, O-)</li>
                                <li><code>city</code> - Filter by city</li>
                                <li><code>status</code> - Filter by status (default: Active)</li>
                                <li><code>limit</code> - Number of results (max 100, default 50)</li>
                                <li><code>offset</code> - Pagination offset (default 0)</li>
                            </ul>
                            
                            <h4 class="font-medium text-gray-800 dark:text-white mb-1">Example Response:</h4>
                            <pre><code class="language-json">{
  "success": true,
  "timestamp": "2024-01-15T10:30:00+00:00",
  "data": {
    "donors": [
      {
        "id": 1,
        "name": "Ahmed Hassan",
        "phone": "+252611234567",
        "city": "Mogadishu",
        "neighborhood": "Hamar Weyne",
        "blood_type": "O+",
        "age": 28,
        "gender": "Male",
        "status": "Active",
        "created_at": "2024-01-10T08:15:00+00:00"
      }
    ],
    "pagination": {
      "limit": 50,
      "offset": 0,
      "has_more": false
    }
  }
}</code></pre>
                        </div>

                        <!-- Register Donor -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Register Donor</h3>
                            <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg mb-2">
                                <code class="text-blue-600">POST /api/donors</code>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300 mb-2">Register a new blood donor.</p>
                            
                            <h4 class="font-medium text-gray-800 dark:text-white mb-1">Request Body:</h4>
                            <pre><code class="language-json">{
  "name": "Ahmed Hassan",
  "phone": "+252611234567",
  "city": "Mogadishu",
  "neighborhood": "Hamar Weyne",
  "blood_type": "O+",
  "age": 28,
  "gender": "Male",
  "emergency_contact": "+252612345678",
  "emergency_contact_name": "Fatima Hassan"
}</code></pre>
                        </div>

                        <!-- Get Donor -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Get Donor Details</h3>
                            <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg mb-2">
                                <code class="text-green-600">GET /api/donors/{id}</code>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300">Retrieve details for a specific donor.</p>
                        </div>
                    </div>
                </section>

                <!-- Appointments Endpoints -->
                <section id="appointments" class="mb-12">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Appointments</h2>
                        
                        <!-- Book Appointment -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Book Appointment</h3>
                            <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg mb-2">
                                <code class="text-blue-600">POST /api/appointments</code>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300 mb-2">Book a new blood donation appointment.</p>
                            
                            <h4 class="font-medium text-gray-800 dark:text-white mb-1">Request Body:</h4>
                            <pre><code class="language-json">{
  "donor_name": "Ahmed Hassan",
  "donor_phone": "+252611234567",
  "donor_email": "ahmed@example.com",
  "blood_type": "O+",
  "appointment_date": "2024-01-20",
  "appointment_time": "10:00",
  "location": "Medina Hospital",
  "notes": "First time donor"
}</code></pre>
                        </div>

                        <!-- List Appointments -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">List Appointments</h3>
                            <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg mb-2">
                                <code class="text-green-600">GET /api/appointments</code>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300 mb-2">Retrieve appointments with optional filtering.</p>
                            
                            <h4 class="font-medium text-gray-800 dark:text-white mb-1">Query Parameters:</h4>
                            <ul class="list-disc list-inside text-gray-600 dark:text-gray-300">
                                <li><code>donor_phone</code> - Filter by donor phone number</li>
                                <li><code>status</code> - Filter by status</li>
                                <li><code>date</code> - Filter by appointment date</li>
                                <li><code>limit</code> - Number of results (max 50, default 20)</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Emergency Endpoints -->
                <section id="emergency" class="mb-12">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Emergency Requests</h2>
                        
                        <!-- Submit Emergency Request -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Submit Emergency Request</h3>
                            <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg mb-2">
                                <code class="text-blue-600">POST /api/emergency</code>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300 mb-2">Submit an emergency blood request.</p>
                            
                            <h4 class="font-medium text-gray-800 dark:text-white mb-1">Request Body:</h4>
                            <pre><code class="language-json">{
  "requester_name": "Dr. Mohamed Ali",
  "requester_phone": "+252611234567",
  "patient_name": "Amina Ahmed",
  "blood_type": "O+",
  "units_needed": 2,
  "hospital": "Medina Hospital",
  "urgency": "Critical",
  "notes": "Emergency surgery required"
}</code></pre>
                        </div>

                        <!-- List Emergency Requests -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">List Emergency Requests</h3>
                            <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg mb-2">
                                <code class="text-green-600">GET /api/emergency</code>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300">Retrieve emergency requests with availability information.</p>
                        </div>
                    </div>
                </section>

                <!-- Search -->
                <section id="search" class="mb-12">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Search</h2>
                        
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Universal Search</h3>
                            <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg mb-2">
                                <code class="text-green-600">GET /api/search</code>
                            </div>
                            <p class="text-gray-600 dark:text-gray-300 mb-2">Search across donors, appointments, and emergency requests.</p>
                            
                            <h4 class="font-medium text-gray-800 dark:text-white mb-1">Query Parameters:</h4>
                            <ul class="list-disc list-inside text-gray-600 dark:text-gray-300">
                                <li><code>q</code> - Search query (required)</li>
                                <li><code>type</code> - Search type: donors, appointments, emergency (default: donors)</li>
                                <li><code>limit</code> - Number of results (max 50, default 20)</li>
                            </ul>
                            
                            <h4 class="font-medium text-gray-800 dark:text-white mb-1">Example:</h4>
                            <pre><code class="language-http">GET /api/search?q=Ahmed&type=donors&limit=10</code></pre>
                        </div>
                    </div>
                </section>

                <!-- Examples -->
                <section id="examples" class="mb-12">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Code Examples</h2>
                        
                        <!-- JavaScript Example -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">JavaScript (Fetch API)</h3>
                            <pre><code class="language-javascript">// Register a new donor
const registerDonor = async (donorData) => {
  try {
    const response = await fetch('<?= $apiBase ?>/api/donors', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(donorData)
    });
    
    const result = await response.json();
    
    if (result.success) {
      console.log('Donor registered:', result.data);
    } else {
      console.error('Registration failed:', result.data.error);
    }
  } catch (error) {
    console.error('Network error:', error);
  }
};

// Book an appointment
const bookAppointment = async (appointmentData) => {
  const response = await fetch('<?= $apiBase ?>/api/appointments', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(appointmentData)
  });
  
  return await response.json();
};</code></pre>
                        </div>

                        <!-- cURL Example -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">cURL</h3>
                            <pre><code class="language-bash"># Register a donor
curl -X POST <?= $apiBase ?>/api/donors \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Ahmed Hassan",
    "phone": "+252611234567",
    "city": "Mogadishu",
    "neighborhood": "Hamar Weyne",
    "blood_type": "O+",
    "age": 28,
    "gender": "Male"
  }'

# Get inventory status (requires API key)
curl -X GET "<?= $apiBase ?>/api/inventory" \
  -H "X-API-Key: your_api_key_here"</code></pre>
                        </div>
                    </div>
                </section>

                <!-- Error Codes -->
                <section id="errors" class="mb-12">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Error Codes</h2>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Code</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Description</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">200</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">OK</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-300">Request successful</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">201</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">Created</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-300">Resource created successfully</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">400</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">Bad Request</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-300">Invalid request data or validation failed</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">401</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">Unauthorized</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-300">Invalid or missing API key</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">404</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">Not Found</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-300">Resource not found</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">405</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">Method Not Allowed</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-300">HTTP method not supported for endpoint</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">500</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">Internal Server Error</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-300">Server error occurred</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            <h4 class="font-medium text-gray-800 dark:text-white mb-2">Error Response Format:</h4>
                            <pre><code class="language-json">{
  "success": false,
  "error": true,
  "timestamp": "2024-01-15T10:30:00+00:00",
  "data": {
    "error": "Validation failed",
    "details": [
      "Phone number is required",
      "Blood type must be valid"
    ]
  }
}</code></pre>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h3 class="text-lg font-semibold mb-4 flex items-center justify-center">
                    <i class="fas fa-heartbeat mr-2 text-primary"></i>
                    BloodSave API
                </h3>
                <p class="text-gray-300 mb-4">Empowering mobile applications to save lives through blood donation</p>
                <div class="flex justify-center space-x-6 text-sm">
                    <a href="<?= $apiBase ?>/api" class="text-gray-300 hover:text-white transition duration-200">API Endpoint</a>
                    <a href="<?= $apiBase ?>/api/health" class="text-gray-300 hover:text-white transition duration-200">Health Check</a>
                    <a href="mailto:abokor.gg97@gmail.com" class="text-gray-300 hover:text-white transition duration-200">Support</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Dark mode toggle
        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            const isDark = document.documentElement.classList.contains('dark');
            localStorage.setItem('darkMode', isDark);
            
            const toggle = document.getElementById('dark-mode-toggle');
            const icon = toggle.querySelector('i');
            icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        }

        // Initialize dark mode
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('darkMode');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            
            if (savedTheme === 'true' || (!savedTheme && prefersDark)) {
                document.documentElement.classList.add('dark');
                const toggle = document.getElementById('dark-mode-toggle');
                const icon = toggle.querySelector('i');
                icon.className = 'fas fa-sun';
            }
        });

        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // API Testing functionality
        async function testApiEndpoint(endpoint, method = 'GET', data = null) {
            try {
                const options = {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                    }
                };
                
                if (data) {
                    options.body = JSON.stringify(data);
                }
                
                const response = await fetch(`api${endpoint}`, options);
                const result = await response.json();
                
                console.log('API Response:', result);
                return result;
            } catch (error) {
                console.error('API Error:', error);
                return { error: error.message };
            }
        }

        // Make testApiEndpoint available globally for testing
        window.testApiEndpoint = testApiEndpoint;
    </script>
</body>
</html>
