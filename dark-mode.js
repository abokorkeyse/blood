// Dark Mode functionality
class DarkMode {
    constructor() {
        this.darkMode = false;
        this.init();
    }

    init() {
        // Check for saved theme preference or default to system preference
        const savedTheme = localStorage.getItem('theme');
        const legacyTheme = localStorage.getItem('darkMode');
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        if (savedTheme === 'dark' || (!savedTheme && legacyTheme === 'true') || (!savedTheme && !legacyTheme && systemPrefersDark)) {
            this.enableDarkMode();
        } else {
            this.disableDarkMode();
        }

        // Listen for system theme changes
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (!localStorage.getItem('theme')) {
                if (e.matches) {
                    this.enableDarkMode();
                } else {
                    this.disableDarkMode();
                }
            }
        });
    }

    enableDarkMode() {
        this.darkMode = true;
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
        localStorage.setItem('darkMode', 'true');
        this.updateToggleButton();
    }

    disableDarkMode() {
        this.darkMode = false;
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
        localStorage.setItem('darkMode', 'false');
        this.updateToggleButton();
    }

    toggle() {
        if (this.darkMode) {
            this.disableDarkMode();
        } else {
            this.enableDarkMode();
        }
    }

    updateToggleButton() {
        const toggleBtn = document.getElementById('dark-mode-toggle');
        if (toggleBtn) {
            const icon = toggleBtn.querySelector('i');
            if (this.darkMode) {
                icon.className = 'fas fa-sun';
                toggleBtn.setAttribute('title', 'Switch to Light Mode');
            } else {
                icon.className = 'fas fa-moon';
                toggleBtn.setAttribute('title', 'Switch to Dark Mode');
            }
        }
    }
}

// Initialize dark mode when DOM is loaded
function initializeDarkMode() {
    window.darkMode = new DarkMode();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeDarkMode);
} else {
    initializeDarkMode();
}

// Global function to toggle dark mode
function toggleDarkMode() {
    if (!window.darkMode) {
        initializeDarkMode();
    }
    window.darkMode.toggle();
}
