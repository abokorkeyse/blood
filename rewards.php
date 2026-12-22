<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Get donor rewards data
$donor_phone = sanitizeInput($_GET['phone'] ?? '');
$donor_data = null;
$donor_rewards = null;
$donor_badges = [];
$leaderboard = getRewardsLeaderboard(10);
$recent_achievements = getRecentAchievements(5);

if (!empty($donor_phone)) {
    $donor_data = getDonorByPhone($donor_phone);
    if ($donor_data) {
        $donor_rewards = getDonorRewards($donor_data['id']);
        $donor_badges = getDonorBadges($donor_data['id']);
    }
}

$pageTitle = "Donor Rewards";
include 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Hero Section -->
    <div class="relative overflow-hidden glass dark:bg-gray-900/50 rounded-[3rem] p-12 md:p-20 border border-white/20 shadow-2xl mb-16">
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-red-600/10 rounded-full blur-3xl"></div>
        
        <div class="relative z-10 text-center max-w-3xl mx-auto">
            <div class="inline-flex items-center space-x-2 bg-yellow-400/10 text-yellow-500 px-4 py-2 rounded-full text-xs font-black uppercase tracking-widest mb-8">
                <i class="fas fa-trophy"></i>
                <span>Heroes Program</span>
            </div>
            <h1 class="text-5xl md:text-7xl font-black font-display text-secondary dark:text-white leading-[1.1] tracking-tighter mb-8">
                Every Drop <br>
                <span class="text-primary">Earns You Honor.</span>
            </h1>
            <p class="text-xl text-gray-500 dark:text-gray-400 font-medium leading-relaxed mb-12">
                Join our rewards program and get recognized for your life-saving commitment. Points, badges, and real impact.
            </p>

            <?php if (empty($donor_phone)): ?>
                <form method="GET" class="max-w-md mx-auto relative group">
                    <input type="tel" name="phone" placeholder="Enter phone to check status..." required
                           class="w-full pl-6 pr-32 py-5 bg-white dark:bg-gray-800 border-none rounded-3xl focus:ring-2 focus:ring-primary shadow-2xl font-bold text-lg">
                    <button type="submit" class="absolute right-2 top-2 bottom-2 px-6 bg-primary text-white rounded-2xl font-black text-sm hover:bg-black transition-all">
                        CHECK
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($donor_phone) && $donor_data): ?>
        <!-- User Dashboard -->
        <div class="grid lg:grid-cols-3 gap-8 mb-16">
            <!-- Profile Card -->
            <div class="lg:col-span-1 glass dark:bg-gray-800/50 p-8 rounded-[2.5rem] border border-white/20 shadow-xl text-center">
                <div class="relative inline-block mb-6">
                    <div class="w-32 h-32 bg-primary rounded-full flex items-center justify-center text-white text-4xl font-black shadow-2xl border-4 border-white dark:border-gray-700">
                        <?= strtoupper(substr($donor_data['name'], 0, 1)) ?>
                    </div>
                    <div class="absolute -bottom-2 -right-2 w-12 h-12 bg-yellow-400 rounded-full flex items-center justify-center text-white border-4 border-white dark:border-gray-800 shadow-xl">
                        <i class="fas fa-star text-lg"></i>
                    </div>
                </div>
                <h2 class="text-3xl font-black text-secondary dark:text-white"><?= htmlspecialchars($donor_data['name']) ?></h2>
                <p class="text-gray-500 font-bold uppercase tracking-widest text-xs mt-1">Level <?= $donor_rewards['level'] ?> • <?= $donor_rewards['level_name'] ?></p>
                
                <div class="mt-8 grid grid-cols-2 gap-4">
                    <div class="p-4 bg-gray-100 dark:bg-gray-700/50 rounded-2xl">
                        <p class="text-2xl font-black text-primary"><?= $donor_rewards['total_points'] ?></p>
                        <p class="text-[10px] font-black text-gray-400 uppercase">Points</p>
                    </div>
                    <div class="p-4 bg-gray-100 dark:bg-gray-700/50 rounded-2xl">
                        <p class="text-2xl font-black text-secondary dark:text-white"><?= $donor_rewards['total_donations'] ?></p>
                        <p class="text-[10px] font-black text-gray-400 uppercase">Donations</p>
                    </div>
                </div>
            </div>

            <!-- Badges -->
            <div class="lg:col-span-2 glass dark:bg-gray-800/50 p-8 rounded-[2.5rem] border border-white/20 shadow-xl">
                <h3 class="text-2xl font-black text-secondary dark:text-white mb-8">Achievements</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    <?php if (empty($donor_badges)): ?>
                        <div class="col-span-full py-12 text-center text-gray-400 font-bold italic">No badges earned yet. Complete a donation to start!</div>
                    <?php else: ?>
                        <?php foreach ($donor_badges as $badge): ?>
                            <div class="text-center group">
                                <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-yellow-300 to-yellow-600 rounded-2xl flex items-center justify-center text-white text-3xl shadow-xl transform group-hover:rotate-12 transition-all">
                                    <i class="<?= $badge['icon'] ?>"></i>
                                </div>
                                <h4 class="font-black text-xs text-secondary dark:text-white uppercase"><?= $badge['name'] ?></h4>
                                <p class="text-[10px] text-gray-400 font-bold"><?= timeAgo($badge['earned_at']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Leaderboard -->
    <div class="grid lg:grid-cols-3 gap-12">
        <div class="lg:col-span-2">
            <h3 class="text-3xl font-black text-secondary dark:text-white mb-10 px-2">Global Leaderboard</h3>
            <div class="glass dark:bg-gray-900/50 rounded-[2.5rem] border border-white/20 shadow-2xl overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        <?php 
                        $rank = 1;
                        while($l = $leaderboard->fetch_assoc()): 
                            $isTop = $rank <= 3;
                            $rankColor = $rank === 1 ? 'text-yellow-500' : ($rank === 2 ? 'text-gray-400' : ($rank === 3 ? 'text-orange-500' : 'text-gray-300'));
                        ?>
                            <tr class="hover:bg-white/5 transition-all group">
                                <td class="px-8 py-6 w-20">
                                    <span class="text-2xl font-black <?= $rankColor ?>">#<?= $rank ?></span>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex items-center space-x-4">
                                        <div class="w-12 h-12 bg-gray-100 dark:bg-gray-800 rounded-xl flex items-center justify-center font-black text-secondary dark:text-white">
                                            <?= strtoupper(substr($l['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-secondary dark:text-white"><?= htmlspecialchars($l['name']) ?></h4>
                                            <p class="text-[10px] font-black text-primary uppercase tracking-widest"><?= $l['blood_type'] ?> Type</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <p class="text-xl font-black text-secondary dark:text-white"><?= number_format($l['total_points']) ?></p>
                                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Points</p>
                                </td>
                            </tr>
                        <?php $rank++; endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-8">
            <h3 class="text-3xl font-black text-secondary dark:text-white px-2">Recent Hall of Fame</h3>
            <?php while($a = $recent_achievements->fetch_assoc()): ?>
                <div class="glass dark:bg-gray-800/50 p-6 rounded-3xl border border-white/20 shadow-xl flex items-center space-x-4">
                    <div class="w-12 h-12 bg-yellow-400/10 text-yellow-500 rounded-2xl flex items-center justify-center">
                        <i class="<?= $a['badge_icon'] ?>"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-secondary dark:text-white leading-tight"><?= htmlspecialchars($a['donor_name']) ?></h4>
                        <p class="text-xs text-gray-500 font-medium">Earned <span class="text-primary font-bold"><?= $a['badge_name'] ?></span></p>
                    </div>
                </div>
            <?php endwhile; ?>
            
            <div class="p-8 bg-primary rounded-[2.5rem] text-white shadow-2xl relative overflow-hidden group">
                <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/10 rounded-full blur-3xl group-hover:scale-150 transition-all duration-700"></div>
                <h4 class="text-xl font-black mb-4">Want to be a hero?</h4>
                <p class="text-sm font-medium opacity-80 leading-relaxed mb-6">Start your donation journey today and join the elite ranks of our life-saving community.</p>
                <a href="register.php" class="inline-flex items-center space-x-2 bg-white text-primary px-6 py-3 rounded-2xl font-black text-sm hover:bg-black hover:text-white transition-all">
                    <span>GET STARTED</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
