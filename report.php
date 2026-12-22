<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: admin.php');
    exit();
}

$pageTitle = "Donor Reports";
include 'includes/header.php';

// Fetch summary statistics
$total_donors = $conn->query("SELECT COUNT(*) as total FROM donors")->fetch_assoc()['total'];
$active_donors = $conn->query("SELECT COUNT(*) as total FROM donors WHERE status = 'Active'")->fetch_assoc()['total'];
$urgent_requests = $conn->query("SELECT COUNT(*) as total FROM emergency_requests WHERE status = 'Pending'")->fetch_assoc()['total'];

// Blood type distribution for chart
$city = trim((string)($_GET['city'] ?? ''));
$cities = $conn->query("SELECT DISTINCT city FROM donors ORDER BY city")->fetch_all(MYSQLI_ASSOC);
$stmt = $conn->prepare("SELECT blood_type, COUNT(*) as count FROM donors WHERE (? = '' OR city = ?) GROUP BY blood_type ORDER BY blood_type");
$stmt->bind_param('ss', $city, $city);
$stmt->execute();
$blood_dist = $stmt->get_result();
$chart_labels = [];
$chart_data = [];
while($row = $blood_dist->fetch_assoc()) {
    $chart_labels[] = $row['blood_type'];
    $chart_data[] = $row['count'];
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-12 gap-6">
        <div>
            <h1 class="text-4xl font-black font-display text-secondary dark:text-white tracking-tight">System Analytics</h1>
            <p class="text-gray-500 font-medium">Donor registrations and emergency requests.</p>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-6 py-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-white/10 rounded-2xl font-bold text-sm flex items-center space-x-2 hover:bg-gray-50 transition-all">
                <i class="fas fa-print"></i>
                <span>Export PDF</span>
            </button>
            <button onclick="location.reload()" class="px-6 py-3 bg-primary text-white rounded-2xl font-bold text-sm shadow-lg shadow-primary/20 hover:scale-105 transition-all">
                <i class="fas fa-sync-alt mr-2"></i> Refresh Data
            </button>
        </div>
    </div>

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
        <div class="glass dark:bg-gray-800/50 p-8 rounded-[2rem] border border-white/20 shadow-xl relative overflow-hidden group">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-primary/10 rounded-full blur-2xl group-hover:bg-primary/20 transition-all"></div>
            <div class="relative z-10">
                <div class="w-14 h-14 bg-primary/10 rounded-2xl flex items-center justify-center mb-6">
                    <i class="fas fa-users text-primary text-2xl"></i>
                </div>
                <h3 class="text-gray-500 font-bold uppercase tracking-widest text-xs mb-2">Total Registered</h3>
                <div class="text-4xl font-black text-secondary dark:text-white"><?= number_format($total_donors) ?></div>
                <div class="mt-4 flex items-center text-green-500 text-sm font-bold">
                    <i class="fas fa-arrow-up mr-1"></i> <?= (int)$conn->query("SELECT COUNT(*) FROM donors WHERE created_at >= CURDATE() - INTERVAL 6 DAY")->fetch_row()[0] ?> in the past 7 days
                </div>
            </div>
        </div>

        <div class="glass dark:bg-gray-800/50 p-8 rounded-[2rem] border border-white/20 shadow-xl relative overflow-hidden group">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-green-500/10 rounded-full blur-2xl group-hover:bg-green-500/20 transition-all"></div>
            <div class="relative z-10">
                <div class="w-14 h-14 bg-green-500/10 rounded-2xl flex items-center justify-center mb-6">
                    <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                </div>
                <h3 class="text-gray-500 font-bold uppercase tracking-widest text-xs mb-2">Active Donors</h3>
                <div class="text-4xl font-black text-secondary dark:text-white"><?= number_format($active_donors) ?></div>
                <div class="mt-4 flex items-center text-gray-400 text-sm font-bold">
                    Active registrations
                </div>
            </div>
        </div>

        <div class="glass dark:bg-gray-800/50 p-8 rounded-[2rem] border border-white/20 shadow-xl relative overflow-hidden group">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-red-500/10 rounded-full blur-2xl group-hover:bg-red-500/20 transition-all"></div>
            <div class="relative z-10">
                <div class="w-14 h-14 bg-red-500/10 rounded-2xl flex items-center justify-center mb-6">
                    <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                </div>
                <h3 class="text-gray-500 font-bold uppercase tracking-widest text-xs mb-2">Pending Requests</h3>
                <div class="text-4xl font-black text-secondary dark:text-white"><?= number_format($urgent_requests) ?></div>
                <div class="mt-4 flex items-center text-red-500 text-sm font-bold">
                    Emergency requests
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Section -->
    <div class="grid lg:grid-cols-3 gap-8">
        <!-- Chart -->
        <div class="lg:col-span-2 glass dark:bg-gray-800/50 p-8 rounded-[2.5rem] border border-white/20 shadow-2xl">
            <div class="flex items-center justify-between mb-8">
                <h2 class="text-2xl font-black text-secondary dark:text-white">Blood Distribution</h2>
                <form method="get">
                    <select name="city" aria-label="City" onchange="this.form.submit()" class="max-w-40 bg-gray-100 dark:bg-gray-700 rounded-lg px-3 py-2 text-sm">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $option): ?>
                            <option <?= $option['city'] === $city ? 'selected' : '' ?>><?= htmlspecialchars($option['city']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="h-[400px] w-full">
                <canvas id="bloodChart"></canvas>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="glass dark:bg-gray-800/50 p-8 rounded-[2.5rem] border border-white/20 shadow-2xl">
            <h2 class="text-2xl font-black text-secondary dark:text-white mb-8">Latest Donors</h2>
            <div class="space-y-6">
                <?php
                $recent_donors = $conn->query("SELECT * FROM donors ORDER BY id DESC LIMIT 5");
                while($donor = $recent_donors->fetch_assoc()):
                ?>
                <div class="flex items-center space-x-4 p-4 rounded-2xl hover:bg-white/5 transition-all group">
                    <div class="w-12 h-12 bg-gray-100 dark:bg-gray-700 rounded-xl flex items-center justify-center font-black text-primary group-hover:scale-110 transition-all">
                        <?= htmlspecialchars($donor['blood_type']) ?>
                    </div>
                    <div class="flex-1">
                        <h4 class="font-bold text-secondary dark:text-white leading-tight"><?= htmlspecialchars($donor['name']) ?></h4>
                        <p class="text-xs text-gray-500 font-medium"><?= htmlspecialchars($donor['city']) ?> • <?= htmlspecialchars($donor['created_at']) ?></p>
                    </div>

                </div>
                <?php endwhile; ?>
            </div>
            <a href="activity.php" class="block text-center w-full mt-8 py-4 border-2 border-dashed border-gray-200 dark:border-white/10 rounded-2xl text-sm font-bold text-gray-500 hover:border-primary hover:text-primary transition-all">
                View All Activity
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('bloodChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Donors',
                data: <?= json_encode($chart_data) ?>,
                backgroundColor: '#D90429',
                borderRadius: 12,
                barThickness: 32,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: { font: { weight: 'bold' } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { weight: 'bold' } }
                }
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
