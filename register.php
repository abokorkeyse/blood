<?php
$pageTitle = "Donor Registration";
include 'includes/header.php';
?>

<section class="min-h-screen py-20 relative overflow-hidden">
    <!-- Background Decor -->
    <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-primary/5 rounded-full blur-[120px] -mr-64 -mt-64"></div>
    <div class="absolute bottom-0 left-0 w-[500px] h-[500px] bg-secondary/5 rounded-full blur-[120px] -ml-64 -mb-64"></div>

    <div class="max-w-4xl mx-auto px-6 relative z-10">
        <!-- Header -->
        <div class="text-center mb-16">
            <div class="w-20 h-20 bg-primary/10 rounded-3xl flex items-center justify-center mx-auto mb-6 rotate-12">
                <i class="fas fa-user-plus text-primary text-3xl -rotate-12"></i>
            </div>
            <h1 class="text-4xl lg:text-5xl font-bold font-display mb-4 text-secondary dark:text-white">Isku diwaangeli Deeq-bixiye</h1>
            <p class="text-gray-500 dark:text-gray-400 max-w-lg mx-auto">
                Ku soo biir bulshadayada badbaadayaasha nolosha. Macluumaadkaaga waa mid ammaan ah oo qarsoodi ah.
            </p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="glass border-green-500/20 bg-green-500/5 p-6 rounded-3xl mb-10 flex items-center space-x-4 animate-fade-in">
                <div class="w-12 h-12 rounded-full bg-green-500 flex items-center justify-center text-white flex-shrink-0">
                    <i class="fas fa-check"></i>
                </div>
                <div>
                    <h4 class="font-bold text-green-700 dark:text-green-400">Diiwaangelintu way guulaysatay!</h4>
                    <p class="text-sm text-green-600/80 dark:text-green-400/80"><?= htmlspecialchars($_GET['success']) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="glass border-red-500/20 bg-red-500/5 p-6 rounded-3xl mb-10 flex items-center space-x-4 animate-fade-in">
                <div class="w-12 h-12 rounded-full bg-red-500 flex items-center justify-center text-white flex-shrink-0">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div>
                    <h4 class="font-bold text-red-700 dark:text-red-400">Khalad ayaa dhacay</h4>
                    <p class="text-sm text-red-600/80 dark:text-red-400/80"><?= htmlspecialchars($_GET['error']) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Registration Form -->
        <form action="save_donor.php" method="POST" class="space-y-8" id="registrationForm">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

            <!-- Step 1: Personal Info -->
            <div class="glass dark:bg-gray-900/50 p-8 lg:p-12 rounded-[40px] shadow-2xl border-white/20">
                <div class="flex items-center space-x-4 mb-10">
                    <div class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center font-bold">1</div>
                    <h3 class="text-2xl font-bold font-display">Macluumaadka Shakhsiga</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Magaca oo Buuxa</label>
                        <div class="relative group">
                            <i class="fas fa-user absolute left-5 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <input type="text" name="name" required placeholder="Tusaale: Ahmed Ali" 
                                   class="w-full pl-12 pr-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary transition-all duration-300 outline-none">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Telefoonka</label>
                        <div class="relative group">
                            <i class="fas fa-phone absolute left-5 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <input type="tel" name="phone" required placeholder="+252 63 XXXXXXX" 
                                   class="w-full pl-12 pr-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary transition-all duration-300 outline-none">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Da'da</label>
                        <div class="relative group">
                            <i class="fas fa-calendar-day absolute left-5 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <input type="number" name="age" min="16" max="80" placeholder="18-65" 
                                   class="w-full pl-12 pr-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary transition-all duration-300 outline-none">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Ginsiga (Gender)</label>
                        <div class="relative group">
                            <i class="fas fa-venus-mars absolute left-5 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <select name="gender" class="w-full pl-12 pr-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary transition-all duration-300 outline-none appearance-none">
                                <option value="">Dooro Ginsiga</option>
                                <option value="Male">Lab (Male)</option>
                                <option value="Female">Dhedig (Female)</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-5 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2: Location & Blood -->
            <div class="glass dark:bg-gray-900/50 p-8 lg:p-12 rounded-[40px] shadow-2xl border-white/20">
                <div class="flex items-center space-x-4 mb-10">
                    <div class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center font-bold">2</div>
                    <h3 class="text-2xl font-bold font-display">Goobta & Nooca Dhiigga</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Magaalada</label>
                        <div class="relative group">
                            <i class="fas fa-map-marker-alt absolute left-5 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <input type="text" name="city" required placeholder="Tusaale: Hargeisa" 
                                   class="w-full pl-12 pr-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary transition-all duration-300 outline-none">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Xaafadda</label>
                        <div class="relative group">
                            <i class="fas fa-home absolute left-5 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <input type="text" name="neighborhood" required placeholder="Tusaale: Koodbuur" 
                                   class="w-full pl-12 pr-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary transition-all duration-300 outline-none">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Nooca Dhiigga (Blood Type)</label>
                        <div class="relative group">
                            <i class="fas fa-tint absolute left-5 top-1/2 -translate-y-1/2 text-primary group-focus-within:animate-bounce transition-colors"></i>
                            <select name="blood_type" required class="w-full pl-12 pr-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary transition-all duration-300 outline-none appearance-none font-bold text-primary">
                                <option value="">Dooro Nooca Dhiigga</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-5 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label for="lastDonation" class="text-sm font-bold text-gray-700 dark:text-gray-300 ml-1">Deeqdii u dambaysay <span class="font-normal">(ikhtiyaari)</span></label>
                        <div class="relative group">
                            <i class="fas fa-clock-rotate-left absolute left-5 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-primary transition-colors"></i>
                            <input type="date" name="last_donation_date" id="lastDonation" max="<?= date('Y-m-d') ?>"
                                   class="w-full pl-12 pr-6 py-4 rounded-2xl bg-gray-100 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary transition-all duration-300 outline-none disabled:opacity-50 disabled:cursor-not-allowed">
                        </div>
                        <label class="flex items-center gap-2 text-sm cursor-pointer py-1">
                            <input type="checkbox" id="neverDonated" name="never_donated" value="1" class="w-4 h-4 accent-red-600">
                            Weligay dhiig ma bixin
                        </label>
                    </div>
                </div>
            </div>

            <div class="p-4 border rounded-lg">
                <label><input type="checkbox" name="share_map" value="1" id="shareMap"> Waxaan oggolahay in goobtayda qiyaasta ah iyo nooca dhiiggayga lagu muujiyo khariidadda dadweynaha.</label>
                <input type="hidden" name="map_lat" id="mapLat">
                <input type="hidden" name="map_lng" id="mapLng">
                <p role="status" id="mapMessage"></p>
            </div>
            <script>
            const neverDonated = document.getElementById('neverDonated');
            const lastDonation = document.getElementById('lastDonation');
            function syncDonationDate() {
                lastDonation.disabled = neverDonated.checked;
            }
            neverDonated.addEventListener('change', syncDonationDate);
            window.addEventListener('pageshow', syncDonationDate);
            syncDonationDate();
            document.getElementById('shareMap').onchange = function () {
                const msg = document.getElementById('mapMessage');
                const lat = document.getElementById('mapLat'), lng = document.getElementById('mapLng');
                lat.value = lng.value = msg.textContent = '';
                if (!this.checked) return;
                const fail = () => {
                    this.checked = false;
                    msg.textContent = 'Goobta lama helin. Waad isdiiwaangelin kartaa GPS la’aan.';
                };
                if (!navigator.geolocation) return fail();
                msg.textContent = 'Goobta ayaa la raadinayaa...';
                navigator.geolocation.getCurrentPosition(({coords}) => {
                    if (!this.checked) return;
                    lat.value = coords.latitude.toFixed(2);
                    lng.value = coords.longitude.toFixed(2);
                    msg.textContent = 'Goobta qiyaasta ah waa diyaar.';
                },fail,{timeout:10000});
            };
            </script>
            <!-- Submit -->
            <p class="text-sm leading-6">
                Markaad isdiiwaangeliso, qof kasta oo booqda bogga Raadi Dhiig wuxuu arki karaa magacaaga,
                telefoonkaaga, magaaladaada, xaafaddaada iyo nooca dhiiggaaga.
                <a href="privacy.php" class="text-primary underline">Siyaasadda asturnaanta</a>
            </p>
            <div class="flex flex-col items-center space-y-6">
                <button type="submit" class="w-full md:w-auto px-12 py-5 bg-primary text-white text-xl font-bold rounded-[30px] shadow-2xl shadow-primary/30 hover:scale-105 active:scale-95 transition-all duration-300 flex items-center justify-center group btn-premium">
                    Isku diwaangeli hadda
                    <i class="fas fa-heart ml-3 group-hover:scale-125 transition-transform"></i>
                </button>
                <p class="text-sm text-gray-500">Adoo is diwaangelinaya, waxaad aqbalaysaa Shuruudahayada.</p>
            </div>
        </form>

        <div class="mt-16 text-center">
            <a href="index.php" class="text-secondary dark:text-gray-400 hover:text-primary font-bold transition-colors inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Ku noqo Hoyga
            </a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
