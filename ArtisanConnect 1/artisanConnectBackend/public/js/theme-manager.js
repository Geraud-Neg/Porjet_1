/**
 * ThemeManager - Handles Light/Dark mode for ArtisanConnect
 */
const ThemeManager = {
    init() {
        const savedTheme = localStorage.getItem('theme') || 'light';
        this.setTheme(savedTheme);
    },

    toggle() {
        const currentTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        this.setTheme(newTheme);
    },

    setTheme(theme) {
        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        localStorage.setItem('theme', theme);
        this.updateIcons();
    },

    updateIcons() {
        const sunIcons = document.querySelectorAll('.theme-sun-icon');
        const moonIcons = document.querySelectorAll('.theme-moon-icon');
        const isDark = document.documentElement.classList.contains('dark');

        sunIcons.forEach(icon => {
            if (isDark) icon.classList.remove('hidden');
            else icon.classList.add('hidden');
        });

        moonIcons.forEach(icon => {
            if (isDark) icon.classList.add('hidden');
            else icon.classList.remove('hidden');
        });
    }
};

// Initialize on load
document.addEventListener('DOMContentLoaded', () => ThemeManager.init());
