    </div> <!-- End of content spacer -->

    <!-- Footer -->
    <footer class="bg-secondary text-white pt-20 pb-10 mt-20 relative overflow-hidden">
        <!-- Background Decoration -->
        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-transparent via-primary to-transparent opacity-50"></div>
        <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-primary/10 rounded-full blur-3xl"></div>
        
        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-16">
                <!-- Branding -->
                <div class="col-span-1 md:col-span-1">
                    <div class="flex items-center space-x-2 mb-6">
                        <i class="fas fa-drop text-primary text-2xl"></i>
                        <span class="text-2xl font-display font-bold tracking-tight">Blood<span class="text-primary">Save</span></span>
                    </div>
                    <p class="text-gray-400 text-sm leading-relaxed mb-6">
                        Leading the digital transformation of blood donation. Connecting heroes with those in need through advanced technology and community.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center hover:bg-primary transition-all duration-300">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center hover:bg-primary transition-all duration-300">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center hover:bg-primary transition-all duration-300">
                            <i class="fab fa-instagram"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h4 class="text-lg font-bold mb-6 font-display">Navigation</h4>
                    <ul class="space-y-4">
                        <li><a href="index.php" class="text-gray-400 hover:text-primary hover:translate-x-2 transition-all duration-300 inline-block">Home</a></li>
                        <li><a href="register.php" class="text-gray-400 hover:text-primary hover:translate-x-2 transition-all duration-300 inline-block">Become a Donor</a></li>
                        <li><a href="blood.php" class="text-gray-400 hover:text-primary hover:translate-x-2 transition-all duration-300 inline-block">Request Blood</a></li>
                        <li><a href="emergency.php" class="text-gray-400 hover:text-primary hover:translate-x-2 transition-all duration-300 inline-block text-red-400">Emergency Support</a></li>
                    </ul>
                </div>

                <!-- Resources -->
                <div>
                    <h4 class="text-lg font-bold mb-6 font-display">Resources</h4>
                    <ul class="space-y-4">
                        <li><a href="about.php" class="text-gray-400 hover:text-primary hover:translate-x-2 transition-all duration-300 inline-block">About Us</a></li>
                        <li><a href="rewards.php" class="text-gray-400 hover:text-primary hover:translate-x-2 transition-all duration-300 inline-block">Donor Rewards</a></li>
                        <li><a href="api_docs.php" class="text-gray-400 hover:text-primary hover:translate-x-2 transition-all duration-300 inline-block">API Documentation</a></li>
                        <li><a href="privacy.php" class="text-gray-400 hover:text-primary hover:translate-x-2 transition-all duration-300 inline-block">Privacy Policy</a></li>
                    </ul>
                </div>

                <!-- Contact -->
                <div>
                    <h4 class="text-lg font-bold mb-6 font-display">Contact Us</h4>
                    <div class="space-y-4">
                        <div class="flex items-start space-x-3 text-gray-400">
                            <i class="fas fa-envelope mt-1 text-primary"></i>
                            <span>abokor.gg97@gmail.com</span>
                        </div>
                        <div class="flex items-start space-x-3 text-gray-400">
                            <i class="fas fa-phone mt-1 text-primary"></i>
                            <span>+252 633009299</span>
                        </div>
                        <div class="flex items-start space-x-3 text-gray-400">
                            <i class="fas fa-location-dot mt-1 text-primary"></i>
                            <span>Hargeisa, Somaliland</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div class="pt-8 border-t border-white/5 flex flex-col md:flex-row justify-between items-center text-sm text-gray-500">
                <p>&copy; <?php echo date('Y'); ?> BloodSave. Designed with <i class="fas fa-heart text-primary mx-1"></i> by Abokorkeyse</p>
                <div class="flex space-x-6 mt-4 md:mt-0">
                    <a href="admin.php" class="hover:text-white transition-colors">Admin Access</a>
                    <a href="#" class="hover:text-white transition-colors">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Global Scripts -->
    <script>
        // Counter animation for stats
        function animateCounter(el) {
            const target = parseInt(el.getAttribute('data-target'));
            let count = 0;
            const speed = 2000 / target;
            
            const updateCount = () => {
                if (count < target) {
                    count++;
                    el.innerText = count;
                    setTimeout(updateCount, speed);
                } else {
                    el.innerText = target;
                }
            };
            updateCount();
        }

        // Intersection Observer for animations
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade-in-up');
                    if (entry.target.hasAttribute('data-target')) {
                        animateCounter(entry.target);
                    }
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));
    </script>
</body>
</html>
