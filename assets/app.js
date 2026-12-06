import './bootstrap.js';
import './styles/app.css';

function updateThemeIcon(theme) {
    const icon = document.getElementById('themeIcon');
    if (!icon) {
        return;
    }
    icon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
}

function initEventHubUI() {
    const html = document.documentElement;
    const savedTheme = localStorage.getItem('eh-theme') || 'light';
    html.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);

    const toggleBtn = document.getElementById('themeToggle');
    if (toggleBtn && !toggleBtn.dataset.bound) {
        toggleBtn.dataset.bound = '1';
        toggleBtn.addEventListener('click', () => {
            const current = html.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-bs-theme', next);
            localStorage.setItem('eh-theme', next);
            updateThemeIcon(next);
        });
    }

    const backToTop = document.getElementById('backToTop');
    if (backToTop && !backToTop.dataset.bound) {
        backToTop.dataset.bound = '1';
        window.addEventListener('scroll', () => {
            backToTop.classList.toggle('show', window.scrollY > 300);
        });
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
}

document.addEventListener('DOMContentLoaded', initEventHubUI);
document.addEventListener('turbo:load', initEventHubUI);
