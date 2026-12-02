// Standalone home-only decoration: no account data, sensors, network or animation library.
export function initDoorOfLight(hero, env = {}) {
    if (!hero || hero.dataset.doorReady) return;
    const win = env.window ?? window;
    const doc = env.document ?? document;
    const motion = win.matchMedia('(prefers-reduced-motion: reduce)');
    const pointer = win.matchMedia('(hover: hover) and (pointer: fine)');
    const Observer = env.IntersectionObserver ?? win.IntersectionObserver;
    // Without visibility observation, keep the fully lit static illustration.
    if (!Observer) return;
    hero.dataset.doorReady = 'true';
    let visible = false, entered = false, frame = 0, x = 0, y = 0;
    const reset = () => {
        x = y = 0;
        for (const key of ['--door-x', '--door-y', '--door-growth']) hero.style.removeProperty(key);
    };
    const paint = () => {
        frame = 0;
        if (!visible || doc.hidden || motion.matches) return;
        const rect = hero.getBoundingClientRect();
        const progress = Math.min(1, Math.max(0, -rect.top / Math.max(1, rect.height)));
        hero.style.setProperty('--door-x', `${x.toFixed(2)}px`);
        hero.style.setProperty('--door-y', `${(y - progress * 10).toFixed(2)}px`);
        hero.style.setProperty('--door-growth', (1 + progress * .045).toFixed(3));
    };
    const schedule = () => {
        if (visible && !doc.hidden && !motion.matches && !frame) frame = win.requestAnimationFrame(paint);
    };
    const sync = () => {
        const running = visible && !doc.hidden && !motion.matches;
        hero.toggleAttribute('data-running', running);
        hero.toggleAttribute('data-motion', !motion.matches);
        if (motion.matches) {
            hero.removeAttribute('data-entering');
            entered = true;
            reset();
        }
        if (!running && frame) { win.cancelAnimationFrame(frame); frame = 0; }
        if (running && !entered) {
            entered = true;
            hero.setAttribute('data-entering', '');
        }
        if (running) schedule();
    };
    const observer = new Observer(entries => {
        visible = entries.some(entry => entry.isIntersecting);
        sync();
    }, {threshold: 0});
    observer.observe(hero);
    hero.addEventListener('animationend', event => {
        if (event.animationName === 'door-copy-in') hero.removeAttribute('data-entering');
    });
    doc.addEventListener('visibilitychange', sync);
    motion.addEventListener('change', sync);
    pointer.addEventListener('change', () => { reset(); schedule(); });
    win.addEventListener('scroll', schedule, {passive: true});
    win.addEventListener('resize', schedule, {passive: true});
    hero.addEventListener('pointermove', event => {
        if (!pointer.matches || event.pointerType === 'touch' || motion.matches || !visible || doc.hidden) return;
        const rect = hero.getBoundingClientRect();
        x = Math.max(-5, Math.min(5, ((event.clientX - rect.left) / Math.max(1, rect.width) - .5) * 10));
        y = Math.max(-4, Math.min(4, ((event.clientY - rect.top) / Math.max(1, rect.height) - .5) * 8));
        schedule();
    }, {passive: true});
    hero.addEventListener('pointerleave', () => { x = y = 0; schedule(); });
    // Restoring a bfcache page recalculates visibility/motion without replaying the entrance.
    win.addEventListener('pageshow', sync);
    sync();
}

if (typeof document !== 'undefined') document.querySelectorAll('[data-door-hero]').forEach(hero => initDoorOfLight(hero));
