/** One scroll-snap controller; geometry avoids browser-specific RTL scrollLeft models. */
export function initPublicSlider(slider, env = {}) {
    const doc = env.document ?? document;
    const motion = env.motion ?? window.matchMedia('(prefers-reduced-motion: reduce)');
    const later = env.setTimeout ?? setTimeout;
    const cancel = env.clearTimeout ?? clearTimeout;
    const now = env.now ?? Date.now;
    const canHover = env.canHover ?? window.matchMedia('(hover: hover)').matches;
    const track = slider.querySelector('[data-af-slider-track]');
    const previous = slider.querySelector('[data-af-slider-prev]');
    const next = slider.querySelector('[data-af-slider-next]');
    if (!track) return;
    const cards = [...track.children].filter(card => card.matches('.af-slider-card, [data-program-card]'));
    const rtl = doc.documentElement.dir === 'rtl';
    let hovered = false, focused = false, touching = false, timer, revealTimer, automaticUntil = 0, resumeAt = 0;
    const canScroll = () => cards.length > 1 && track.scrollWidth > track.clientWidth + 2;
    // Touch keeps native momentum and vertical page scrolling. Mouse/pen drag
    // starts only after a threshold so ordinary course links still behave normally.
    let drag = null, suppressClick = false;
    const finishDrag = event => {
        if (!drag || (event?.pointerId !== undefined && event.pointerId !== drag.id)) return;
        const {id, active} = drag;
        drag = null;
        track.removeAttribute('data-dragging');
        if (track.hasPointerCapture?.(id)) track.releasePointerCapture(id);
        if (active) { suppressClick = true; touching = false; interact(); }
    };
    track.addEventListener('pointerdown', event => {
        suppressClick = false;
        if (event.pointerType === 'touch') { track.removeAttribute('data-pointer-scroll'); return; }
        if (event.button !== 0 || event.isPrimary === false || !canScroll()) return;
        if (event.target.closest?.('button, input, select, textarea, [contenteditable]')) return;
        drag = {id: event.pointerId, origin: event.clientX, last: event.clientX, active: false};
    });
    doc.addEventListener('pointermove', event => {
        if (!drag || event.pointerId !== drag.id) return;
        if (!drag.active && Math.abs(event.clientX - drag.origin) < 6) return;
        if (!drag.active) {
            drag.active = true;
            track.setAttribute('data-dragging', '');
            track.setAttribute('data-pointer-scroll', '');
            track.setPointerCapture?.(drag.id);
        }
        event.preventDefault();
        track.scrollBy({left: drag.last - event.clientX, behavior: 'instant'});
        drag.last = event.clientX;
        interact();
    }, {passive: false});
    for (const name of ['pointerup', 'pointercancel']) doc.addEventListener(name, finishDrag);
    track.addEventListener('lostpointercapture', finishDrag);
    track.addEventListener('dragstart', event => event.preventDefault());
    track.addEventListener('click', event => {
        if (suppressClick && event.detail !== 0) {
            event.preventDefault();
            event.stopImmediatePropagation();
            suppressClick = false;
        }
    }, true);
    const update = () => {
        if (previous) previous.disabled = !canScroll();
        if (next) next.disabled = !canScroll();
    };
    const schedule = () => {
        cancel(timer);
        update();
        if (!motion.matches && !hovered && !focused && !touching && !doc.hidden && canScroll()) {
            timer = later(() => { move(1); schedule(); }, Math.max(5000, resumeAt - now()));
        }
    };
    const interact = () => {
        automaticUntil = 0; resumeAt = now() + 8000;
        slider.setAttribute('data-slider-interacting', '');
        cancel(revealTimer);
        revealTimer = later(() => slider.removeAttribute('data-slider-interacting'), 8000);
        schedule();
    };
    const move = direction => {
        if (!canScroll()) return;
        const bounds = track.getBoundingClientRect();
        const edge = rect => rtl ? rect.right : rect.left;
        const nearest = cards.reduce((best, card, index) => Math.abs(edge(card.getBoundingClientRect()) - edge(bounds)) < Math.abs(edge(cards[best].getBoundingClientRect()) - edge(bounds)) ? index : best, 0);
        const first = cards[0].getBoundingClientRect(), last = cards.at(-1).getBoundingClientRect();
        const atStart = rtl ? first.right <= bounds.right + 5 : first.left >= bounds.left - 5;
        const atEnd = rtl ? last.left >= bounds.left - 5 : last.right <= bounds.right + 5;
        const index = direction > 0 ? (atEnd ? 0 : Math.min(cards.length - 1, nearest + 1)) : (atStart ? cards.length - 1 : Math.max(0, nearest - 1));
        const target = cards[index].getBoundingClientRect();
        automaticUntil = now() + 1200;
        track.scrollBy({left: rtl ? target.right - bounds.right + 4 : target.left - bounds.left - 4, behavior: motion.matches ? 'auto' : 'smooth'});
    };
    previous?.addEventListener('click', () => { interact(); move(-1); });
    next?.addEventListener('click', () => { interact(); move(1); });
    slider.addEventListener('mouseenter', () => { hovered = canHover; schedule(); });
    slider.addEventListener('mouseleave', () => { hovered = false; schedule(); });
    slider.addEventListener('focusin', () => { focused = true; schedule(); });
    slider.addEventListener('focusout', event => { focused = slider.contains(event.relatedTarget); schedule(); });
    // Manual interaction gets eight quiet seconds; hover/focus/hidden/reduced motion still take precedence.
    for (const event of ['pointerdown', 'touchstart']) slider.addEventListener(event, () => { touching = true; interact(); }, {passive: true});
    for (const event of ['pointerup', 'pointercancel', 'touchend', 'touchcancel']) doc.addEventListener(event, () => {
        if (touching) { touching = false; interact(); }
    }, {passive: true});
    slider.addEventListener('wheel', interact, {passive: true});
    for (const name of ['keydown', 'keyup']) slider.addEventListener(name, event => {
        if (['ArrowLeft', 'ArrowRight', 'Home', 'End', 'PageUp', 'PageDown', ' ', 'Enter'].includes(event.key)) interact();
    });
    slider.addEventListener('click', interact);
    track.addEventListener('scroll', () => { if (now() > automaticUntil) interact(); }, {passive: true});
    doc.addEventListener('visibilitychange', () => { if (doc.hidden) finishDrag(); schedule(); });
    motion.addEventListener('change', schedule);
    const Observer = env.ResizeObserver ?? globalThis.ResizeObserver;
    if (Observer) new Observer(schedule).observe(track);
    schedule();
}
