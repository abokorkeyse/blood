<?php
require_once 'db.php';
$groups = array_fill_keys(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], 0);
$rows = $conn->query("SELECT blood_type, COUNT(*) AS donors FROM donors WHERE status='Active' GROUP BY blood_type");
while ($row = $rows->fetch_assoc()) {
    if (isset($groups[$row['blood_type']])) $groups[$row['blood_type']] = (int)$row['donors'];
}
$requests = (int)$conn->query("SELECT COUNT(*) FROM emergency_requests WHERE status IN ('Pending','In Progress')")->fetch_row()[0];
$cities = (int)$conn->query("SELECT COUNT(DISTINCT city) FROM donors WHERE status='Active'")->fetch_row()[0];
$pageTitle = "Home";
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="relative flex items-center overflow-hidden py-10">
    <div class="max-w-7xl mx-auto px-6 relative z-10 w-full">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
            <div class="space-y-8">
                <div class="inline-flex items-center space-x-2 bg-primary/10 border border-primary/20 px-4 py-2 rounded-full text-primary font-semibold text-sm animate-bounce-slow">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-primary"></span>
                    </span>
                    <span><?= array_sum($groups) ?> <?= __("donors") ?></span>
                </div>
                
                <h1 class="text-5xl lg:text-7xl font-display font-extrabold leading-[1.1] text-secondary dark:text-white">
                    <?= __("hero_title") ?>
                </h1>
                
                <p class="text-lg text-gray-600 dark:text-gray-400 max-w-xl leading-relaxed">
                    <?= __("hero_subtitle") ?>
                </p>
                
                <div class="flex flex-col sm:flex-row flex-wrap gap-4 pt-4">
                    <a href="register.php" class="bg-primary text-white px-8 py-4 rounded-2xl text-lg font-bold shadow-2xl shadow-primary/30 hover:scale-105 active:scale-95 transition-all duration-300 flex items-center justify-center group btn-premium">
                        <?= __("be_donor") ?> 
                        <i class="fas fa-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                    </a>
                    <a href="blood.php" class="glass px-8 py-4 rounded-2xl text-lg font-bold hover:bg-gray-100 dark:hover:bg-gray-800 transition-all duration-300 flex items-center justify-center">
                        <?= __("get_blood") ?>
                    </a>
                    <button type="button" data-install class="bg-secondary text-white dark:bg-white dark:text-secondary px-8 py-4 rounded-2xl text-lg font-bold flex items-center justify-center">
                        <?= $lang === 'en' ? 'Install app' : 'Rakib app-ka' ?>
                        <i class="fas fa-download ml-2"></i>
                    </button>
                </div>

                
                <a class="inline-flex items-center gap-2 text-primary font-bold" href="emergency.php">
                    <i class="fas fa-ambulance"></i> Codso dhiig degdeg ah
                </a>
            </div>
            <section aria-labelledby="groups" class="border-t-4 border-primary py-6">
                <h2 id="groups" class="font-bold text-2xl mb-2">Raadi dhiig bixiye</h2>
                <p class="mb-6 text-gray-600 dark:text-gray-300">Dhiig bixiyeyaasha firfircoon ee nooc kasta</p>
                <div class="grid grid-cols-2 gap-3">
                    <?php foreach ($groups as $type => $count): ?>
                        <a href="blood.php?blood_type=<?= urlencode($type) ?>" class="flex items-center justify-between rounded-lg border border-gray-200 dark:border-gray-700 p-4 hover:border-primary focus:ring-2 focus:ring-primary">
                            <strong class="text-xl text-primary dark:text-red-400"><?= $type ?></strong>
                            <span><?= $count ?> <i class="fas fa-chevron-right text-xs ml-2 text-gray-400"></i></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="flex gap-5 flex-wrap mt-5">
                    <a href="map.php" class="font-bold"><i class="fas fa-map-location-dot text-primary mr-2"></i>Khariidadda</a>
                    <a href="portal.php" class="font-bold"><i class="fas fa-hospital text-primary mr-2"></i>Isbitaallada</a>
                </div>
                <a href="advanced_search.php" class="inline-block mt-6 font-bold underline">Dhiigga magaalooyinka</a>
            </section>
        </div>
    </div>
</section>

<!-- Stats Grid -->
<section class="py-20 bg-white dark:bg-gray-900/50 relative overflow-hidden">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="glass dark:bg-gray-800/80 p-8 rounded-3xl hover-card text-center border-none shadow-xl shadow-gray-200/50 dark:shadow-none">
                <div class="w-16 h-16 bg-primary/10 rounded-2xl flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-users text-primary text-2xl"></i>
                </div>
                <h3 class="text-4xl font-bold mb-2 font-display" id="donorCount"><?= array_sum($groups) ?></h3>
                <p class="text-gray-500 text-sm font-medium uppercase tracking-wider">Deeq-bixiyayaal</p>
            </div>
            
            <div class="glass dark:bg-gray-800/80 p-8 rounded-3xl hover-card text-center border-none shadow-xl shadow-gray-200/50 dark:shadow-none">
                <div class="w-16 h-16 bg-blue-500/10 rounded-2xl flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-tint text-blue-500 text-2xl"></i>
                </div>
                <h3 class="text-4xl font-bold mb-2 font-display"><?= count(array_filter($groups)) ?></h3>
                <p class="text-gray-500 text-sm font-medium uppercase tracking-wider">Noocyada Dhiigga</p>
            </div>
            
            <div class="glass dark:bg-gray-800/80 p-8 rounded-3xl hover-card text-center border-none shadow-xl shadow-gray-200/50 dark:shadow-none">
                <div class="w-16 h-16 bg-green-500/10 rounded-2xl flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-heart text-green-500 text-2xl"></i>
                </div>
                <h3 class="text-4xl font-bold mb-2 font-display" id="openRequests"><?= $requests ?></h3>
                <p class="text-gray-500 text-sm font-medium uppercase tracking-wider">Codsiyada furan</p>
            </div>
            
            <div class="glass dark:bg-gray-800/80 p-8 rounded-3xl hover-card text-center border-none shadow-xl shadow-gray-200/50 dark:shadow-none">
                <div class="w-16 h-16 bg-orange-500/10 rounded-2xl flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-hospital text-orange-500 text-2xl"></i>
                </div>
                <h3 class="text-4xl font-bold mb-2 font-display"><?= $cities ?></h3>
                <p class="text-gray-500 text-sm font-medium uppercase tracking-wider">Magaalooyinka</p>
            </div>
        </div>
    </div>
</section>

<!-- Features / Religious Benefits -->
<section class="py-24 relative">
    <div class="max-w-7xl mx-auto px-6">
        <div class="text-center max-w-3xl mx-auto mb-20">
            <h2 class="text-4xl font-bold mb-6 font-display">Maxaad u Deeqaysaa Dhiiggaaga?</h2>
            <p class="text-gray-600 dark:text-gray-400">Deeqda dhiiggu waa falkii binu-aadannimo ee ugu sarreeyay ee qof u qaban karo qof kale.</p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
            <!-- Religious Side -->
            <div class="space-y-8">
                <div class="flex items-center space-x-4 mb-4">
                    <div class="w-12 h-1 bg-primary rounded-full"></div>
                    <h3 class="text-2xl font-bold font-display">Faa'iidooyinka Diinta</h3>
                </div>
                
                <div class="glass dark:bg-gray-800/50 p-8 rounded-[32px] border-l-8 border-primary relative overflow-hidden group hover:bg-primary/5 transition-all duration-500">
                    <i class="fas fa-quote-right absolute top-8 right-8 text-primary/10 text-6xl group-hover:scale-110 transition-transform"></i>
                    <p class="text-xl font-medium leading-relaxed mb-6 italic text-secondary dark:text-white">
                        "Qofkii badbaadiya nafta qof, wuxuu la mid yahay inuu badbaadiyay aadanaha oo dhan."
                    </p>
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full bg-primary/20 flex items-center justify-center">
                            <i class="fas fa-book-quran text-primary"></i>
                        </div>
                        <span class="font-bold text-sm text-primary uppercase tracking-widest">Suuratul Al-Maa'idah, 32</span>
                    </div>
                </div>

                <div class="glass dark:bg-gray-800/50 p-8 rounded-[32px] border-l-8 border-secondary dark:border-white/20 relative overflow-hidden group hover:bg-gray-100 dark:hover:bg-white/5 transition-all duration-500">
                    <p class="text-xl font-medium leading-relaxed mb-6 italic text-secondary dark:text-white">
                        “Allaah wuxuu gargaar u yahay addoonka ilaa uu isagu gargaar u yahay walaalkiis.”
                    </p>
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full bg-secondary/20 dark:bg-white/10 flex items-center justify-center">
                            <i class="fas fa-mosque text-secondary dark:text-white"></i>
                        </div>
                        <span class="font-bold text-sm text-gray-500 uppercase tracking-widest">Xadiis - Saxiix Muslim</span>
                    </div>
                </div>
            </div>

            <!-- Health Side -->
            <div class="space-y-8">
                <div class="flex items-center space-x-4 mb-4">
                    <div class="w-12 h-1 bg-green-500 rounded-full"></div>
                    <h3 class="text-2xl font-bold font-display">Faa’iidooyinka Caafimaadka</h3>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="glass dark:bg-gray-800/80 p-6 rounded-3xl hover-card border-none">
                        <i class="fas fa-heart-pulse text-3xl text-red-500 mb-4"></i>
                        <h4 class="font-bold mb-2">Caafimaadka Wadnaha</h4>
                        <p class="text-sm text-gray-500 leading-relaxed">Waxay yareysaa khatarta cudurka wadnaha iyo stroke-ka.</p>
                    </div>
                    <div class="glass dark:bg-gray-800/80 p-6 rounded-3xl hover-card border-none">
                        <i class="fas fa-vial text-3xl text-blue-500 mb-4"></i>
                        <h4 class="font-bold mb-2">Unugyo Cusub</h4>
                        <p class="text-sm text-gray-500 leading-relaxed">Waxay kicisaa soo saarista unugyada dhiigga ee cusub.</p>
                    </div>
                    <div class="glass dark:bg-gray-800/80 p-6 rounded-3xl hover-card border-none">
                        <i class="fas fa-stethoscope text-3xl text-green-500 mb-4"></i>
                        <h4 class="font-bold mb-2">Baaritaan Bilaash ah</h4>
                        <p class="text-sm text-gray-500 leading-relaxed">Waxaad helaysaa baaritaan caafimaad oo dhamaystiran.</p>
                    </div>
                    <div class="glass dark:bg-gray-800/80 p-6 rounded-3xl hover-card border-none">
                        <i class="fas fa-dna text-3xl text-purple-500 mb-4"></i>
                        <h4 class="font-bold mb-2">Nadiifinta Jidhka</h4>
                        <p class="text-sm text-gray-500 leading-relaxed">Waxay caawisaa in jidhku iska saaro xad-dhaafka birta.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-20">
    <div class="max-w-5xl mx-auto px-6">
        <div class="bg-gradient-to-br from-secondary to-primary-dark rounded-[48px] p-12 lg:p-20 text-center relative overflow-hidden shadow-3xl shadow-primary/20">
            <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-10"></div>
            <div class="relative z-10 space-y-8">
                <h2 class="text-4xl lg:text-6xl font-bold text-white font-display">Ma diyaarsantahay inaad badbaadiso nolol?</h2>
                <p class="text-white/70 text-lg max-w-2xl mx-auto">
                    Daqiiqado yar oo aad bixiso waxay qof kale siin karaan sanado nolosha ah. Maanta is diwaangeli.
                </p>
                <div class="flex flex-col sm:flex-row gap-6 justify-center pt-4">
                    <a href="register.php" class="bg-white text-secondary px-10 py-5 rounded-2xl text-xl font-bold hover:scale-105 active:scale-95 transition-all shadow-xl">
                        Register Now
                    </a>
                    <a href="contact.php" class="bg-white/10 text-white border border-white/20 backdrop-blur-md px-10 py-5 rounded-2xl text-xl font-bold hover:bg-white/20 transition-all">
                        Contact Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
