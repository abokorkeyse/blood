<?php
$pageTitle = "About Us";
include 'includes/header.php';
?>

<section class="py-20 relative overflow-hidden">
    <!-- Decorative Elements -->
    <div class="absolute top-20 right-0 w-96 h-96 bg-primary/5 rounded-full blur-[100px] -mr-48"></div>
    <div class="absolute bottom-20 left-0 w-96 h-96 bg-secondary/5 rounded-full blur-[100px] -ml-48"></div>

    <div class="max-w-7xl mx-auto px-6 relative z-10">
        <!-- Hero Section -->
        <div class="text-center max-w-3xl mx-auto mb-20">
            <h1 class="text-5xl lg:text-6xl font-bold font-display mb-6">Hadafkayaga <span class="text-primary">& Hiigsigeena</span></h1>
            <p class="text-xl text-gray-500 dark:text-gray-400 leading-relaxed">
                BloodSave waa madal tignoolajiyadeed oo loogu talagalay in lagu fududeeyo xidhiidhka ka dhexeeya dadka dhiigga u baahan iyo kuwa deeqayaasha ah.
            </p>
        </div>

        <!-- Vision/Mission Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 mb-24">
            <div class="glass p-10 rounded-[40px] border-none shadow-2xl group hover:bg-primary/5 transition-all duration-500">
                <div class="w-16 h-16 bg-primary/10 rounded-2xl flex items-center justify-center mb-8 group-hover:rotate-12 transition-transform">
                    <i class="fas fa-eye text-primary text-3xl"></i>
                </div>
                <h3 class="text-3xl font-bold mb-6 font-display">Hiigsigeena (Vision)</h3>
                <p class="text-gray-600 dark:text-gray-400 leading-relaxed text-lg">
                    Inaan noqono madal kowaad ee badbaadinta nolosha ee Geeska Afrika, annagoo adeegsanayna tignoolajiyada casriga ah si dhibic kasta oo dhiig ahi u gaadho qofka u baahan wakhtiga ku habboon.
                </p>
            </div>

            <div class="glass p-10 rounded-[40px] border-none shadow-2xl group hover:bg-secondary/5 transition-all duration-500">
                <div class="w-16 h-16 bg-secondary/10 rounded-2xl flex items-center justify-center mb-8 group-hover:rotate-12 transition-transform">
                    <i class="fas fa-bullseye text-secondary dark:text-white text-3xl"></i>
                </div>
                <h3 class="text-3xl font-bold mb-6 font-display">Hadafkayaga (Mission)</h3>
                <p class="text-gray-600 dark:text-gray-400 leading-relaxed text-lg">
                    Hadafkayagu waa inaan dhisno bulsho is-caawisa oo ku xidhan tignoolajiyada, halkaas oo raadinta dhiiggu aanay noqon caqabad nolosha qofka halis gelisa.
                </p>
            </div>
        </div>

        <!-- Values -->
        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold font-display mb-12">Qiimaha aan aaminsanahay</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="space-y-4">
                    <div class="w-20 h-20 bg-red-100 dark:bg-red-900/20 rounded-full flex items-center justify-center mx-auto shadow-inner">
                        <i class="fas fa-shield-heart text-red-500 text-3xl"></i>
                    </div>
                    <h4 class="text-xl font-bold">Aaminaad</h4>
                    <p class="text-sm text-gray-500">Macluumaadkaaga waa mid ammaan ah.</p>
                </div>
                <div class="space-y-4">
                    <div class="w-20 h-20 bg-blue-100 dark:bg-blue-900/20 rounded-full flex items-center justify-center mx-auto shadow-inner">
                        <i class="fas fa-bolt text-blue-500 text-3xl"></i>
                    </div>
                    <h4 class="text-xl font-bold">Dhaqsiyo</h4>
                    <p class="text-sm text-gray-500">Gargaar degdeg ah oo 24/7 ah.</p>
                </div>
                <div class="space-y-4">
                    <div class="w-20 h-20 bg-green-100 dark:bg-green-900/20 rounded-full flex items-center justify-center mx-auto shadow-inner">
                        <i class="fas fa-users text-green-500 text-3xl"></i>
                    </div>
                    <h4 class="text-xl font-bold">Bulsho</h4>
                    <p class="text-sm text-gray-500">Isku xidhka dadka is caawinaya.</p>
                </div>
                <div class="space-y-4">
                    <div class="w-20 h-20 bg-purple-100 dark:bg-purple-900/20 rounded-full flex items-center justify-center mx-auto shadow-inner">
                        <i class="fas fa-lightbulb text-purple-500 text-3xl"></i>
                    </div>
                    <h4 class="text-xl font-bold">Cusub</h4>
                    <p class="text-sm text-gray-500">Mar walba horumar cusub.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
