/* Classic synchronous head script: do not defer or bundle this bootstrap. */
(() => {
    const root = document.documentElement;
    const key = 'afiidah-theme';
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    let saved;
    try {
        saved = localStorage.getItem(key);
        if (saved !== 'light' && saved !== 'dark') {
            saved = localStorage.getItem('afiidah-public-theme');
            if (saved === 'light' || saved === 'dark') localStorage.setItem(key, saved);
        }
    } catch {}
    const apply = theme => {
        root.dataset.theme = theme;
        root.style.colorScheme = theme;
        document.querySelector('meta[name="theme-color"]').content = getComputedStyle(root).backgroundColor;
        window.dispatchEvent(new CustomEvent('afiidah:theme', {detail: theme}));
    };
    root.classList.add('no-transition');
    apply(saved === 'light' || saved === 'dark' ? saved : 'dark');
    window.AfiidahTheme = {
        set(theme) {
            if (theme !== 'light' && theme !== 'dark') return;
            saved = theme;
            try { localStorage.setItem(key, theme); } catch {}
            apply(theme);
        },
    };
    media.addEventListener('change', () => {
        if (saved !== 'light' && saved !== 'dark') apply(media.matches ? 'dark' : 'light');
    });
    window.addEventListener('load', () => requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('no-transition'))), {once: true});
})();
