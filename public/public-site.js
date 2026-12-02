import { initPublicSlider } from './public-sliders.js?v=017';

(() => {
    // Service Worker registration
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/public-sw.js', {scope: '/'}).catch(() => {});
    }

    // PWA Install prompt
    let prompt;
    const button = document.getElementById('install-app');
    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault(); prompt = event; if (button) button.hidden = false;
    });
    button?.addEventListener('click', async () => {
        if (!prompt) return;
        await prompt.prompt(); prompt = null; button.hidden = true;
    });
    window.addEventListener('appinstalled', () => {if (button) button.hidden = true;});

    // Native modal dialog provides inert background and keyboard focus containment.
    const menuBtn = document.getElementById('mobileMenuBtn');
    const drawer = document.getElementById('mobileDrawer');
    let bodyOverflow = '';
    if (menuBtn && drawer) {
        menuBtn.addEventListener('click', () => {
            bodyOverflow = document.body.style.overflow;
            drawer.showModal();
            menuBtn.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
        });
        document.getElementById('closeMobileDrawer')?.addEventListener('click', () => drawer.close());
        drawer.addEventListener('close', () => {
            menuBtn.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = bodyOverflow;
            menuBtn.focus({preventScroll: true});
        });
        drawer.querySelectorAll('a').forEach(link => link.addEventListener('click', () => drawer.close()));
        window.matchMedia('(min-width: 1280px)').addEventListener('change', event => {
            if (event.matches && drawer.open) drawer.close();
        });
    }

    // Only a local display preference is persisted; no account or service calls.
    const themeButtons = document.querySelectorAll('[data-public-theme]');
    const reflectTheme = theme => {
        themeButtons.forEach(control => control.setAttribute('aria-pressed', String(theme === 'light')));
    };
    reflectTheme(document.documentElement.dataset.theme);
    window.addEventListener('afiidah:theme', event => reflectTheme(event.detail));
    themeButtons.forEach(control => control.addEventListener('click', () => {
        const theme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
        window.AfiidahTheme.set(theme);
    }));
    const initSliders = () => document.querySelectorAll('[data-af-slider]').forEach(slider => initPublicSlider(slider));

    // Soft Scroll Reveal Observer
    const initReveals = () => {
        const reveals = document.querySelectorAll('.reveal-init');
        if (!reveals.length) return;

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            reveals.forEach(el => el.classList.add('reveal-active'));
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('reveal-active');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        reveals.forEach(el => observer.observe(el));
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initSliders();
            initReveals();
        });
    } else {
        initSliders();
        initReveals();
    }
})();
