import test from 'node:test';
import assert from 'node:assert/strict';
import { initPublicSlider } from '../public/public-sliders.js';

// Deterministic event/geometry fixtures: test the shipped controller, not a second state machine.
class Element {
    listeners = new Map();
    attributes = new Map();
    disabled = false;
    dataset = {};
    removeAttribute(name) { this.attributes.delete(name); }
    addEventListener(name, handler) { this.listeners.set(name, [...(this.listeners.get(name) ?? []), handler]); }
    emit(name, detail = {}) { for (const handler of this.listeners.get(name) ?? []) handler({target: this, ...detail}); }
    setAttribute(name, value) { this.attributes.set(name, value); }
    contains(element) { return element === this; }
}
function fixture({rtl = false, count = 4, reduced = false, hidden = false, canHover = true} = {}) {
    const slider = new Element(), track = new Element(), previous = new Element(), next = new Element();
    const doc = new Element(), motion = new Element();
    doc.documentElement = {dir: rtl ? 'rtl' : 'ltr'};
    doc.hidden = hidden;
    motion.matches = reduced;
    let clock = 0, identifier = 0, offset = 0;
    const timers = new Map(), movements = [];
    track.clientWidth = 200;
    track.scrollWidth = Math.max(200, count * 110 - 10);
    track.getBoundingClientRect = () => ({left: 0, right: 200});
    track.children = Array.from({length: count}, (_, i) => ({
        matches: () => true,
        getBoundingClientRect: () => {
            const left = (rtl ? 100 - i * 110 : i * 110) - offset;
            return {left, right: left + 100};
        },
    }));
    track.scrollBy = request => {
        movements.push(request);
        const maximum = track.scrollWidth - track.clientWidth;
        offset = rtl ? Math.max(-maximum, Math.min(0, offset + request.left)) : Math.min(maximum, Math.max(0, offset + request.left));
        track.emit('scroll');
    };
    const elements = {'[data-af-slider-track]': track, '[data-af-slider-prev]': previous, '[data-af-slider-next]': next};
    slider.querySelector = key => elements[key];
    slider.contains = element => Object.values(elements).includes(element);
    initPublicSlider(slider, {document: doc, motion, canHover, now: () => clock, setTimeout: (fn, delay) => { timers.set(++identifier, {fn, at: clock + delay}); return identifier; }, clearTimeout: id => timers.delete(id)});
    const tick = milliseconds => {
        const end = clock + milliseconds;
        while (true) {
            const entry = [...timers].sort((a, b) => a[1].at - b[1].at)[0];
            if (!entry || entry[1].at > end) break;
            clock = entry[1].at; timers.delete(entry[0]); entry[1].fn();
        }
        clock = end;
    };
    return {slider, track, previous, next, doc, motion, movements, tick, timers, get offset() { return offset; }};
}

for (const rtl of [false, true]) test(`autoplay advances at 5 seconds and loops in ${rtl ? 'RTL' : 'LTR'}`, () => {
    const f = fixture({rtl});
    f.tick(4999); assert.equal(f.movements.length, 0);
    f.tick(1); assert.equal(f.movements.length, 1);
    assert.equal(Math.sign(f.movements[0].left), rtl ? -1 : 1);
    f.tick(15000); assert.equal(f.offset, 0);
});

test('hover, focus and hidden tab pause, then restart a full interval', () => {
    const f = fixture();
    for (const [pause, resume] of [['mouseenter', 'mouseleave'], ['focusin', 'focusout']]) {
        f.slider.emit(pause); f.tick(6000); assert.equal(f.movements.length, 0);
        f.slider.emit(resume, {relatedTarget: null}); f.tick(4999); assert.equal(f.movements.length, 0);
        f.tick(1); f.movements.length = 0;
    }
    f.doc.hidden = true; f.doc.emit('visibilitychange'); f.tick(10000); assert.equal(f.movements.length, 0);
    f.doc.hidden = false; f.doc.emit('visibilitychange'); f.tick(5000); assert.equal(f.movements.length, 1);
});

for (const event of ['pointerdown', 'touchstart', 'wheel', 'keydown', 'click']) test(`${event} resumes automatically after eight quiet seconds`, () => {
    const f = fixture();
    f.slider.emit(event, {key: 'ArrowRight'});
    if (event === 'pointerdown' || event === 'touchstart') {
        f.tick(20000); assert.equal(f.movements.length, 0);
        f.doc.emit(event === 'pointerdown' ? 'pointerup' : 'touchend');
    }
    f.tick(7999); assert.equal(f.movements.length, 0);
    f.tick(1); assert.equal(f.movements.length, 1);
    f.tick(5000); assert.equal(f.movements.length, 2);
});

for (const rtl of [false, true]) test(`manual arrows navigate and loop in ${rtl ? 'RTL' : 'LTR'}`, () => {
    const f = fixture({rtl});
    f.previous.emit('click'); assert.equal(Math.sign(f.offset), rtl ? -1 : 1);
    f.next.emit('click'); assert.equal(f.offset, 0);
    f.tick(7999); assert.equal(f.movements.length, 2);
    f.tick(1); assert.equal(f.movements.length, 3);
});

test('repeated interaction restarts the quiet period; focus and hover still prevent resume', () => {
    const f = fixture();
    f.slider.emit('wheel'); f.tick(7000); f.slider.emit('wheel');
    f.tick(7999); assert.equal(f.movements.length, 0);
    f.slider.emit('focusin'); f.tick(20000); assert.equal(f.movements.length, 0);
    f.slider.emit('focusout', {relatedTarget: f.next}); f.tick(20000); assert.equal(f.movements.length, 0);
    f.slider.emit('focusout', {relatedTarget: null}); f.slider.emit('mouseenter');
    f.tick(20000); assert.equal(f.movements.length, 0);
    f.slider.emit('mouseleave'); f.tick(5000); assert.equal(f.movements.length, 1);
});

test('reduced motion at load and live preference changes forbid autoplay; manual arrows remain instant', () => {
    const f = fixture({reduced: true});
    f.tick(20000); assert.equal(f.movements.length, 0);
    f.next.emit('click'); assert.equal(f.movements[0].behavior, 'auto');
    f.tick(20000); assert.equal(f.movements.length, 1);
    f.motion.matches = false; f.motion.emit('change'); f.tick(5000); assert.equal(f.movements.length, 2);
    f.motion.matches = true; f.motion.emit('change'); f.tick(20000); assert.equal(f.movements.length, 2);
    f.slider.emit('wheel'); f.tick(20000); assert.equal(f.movements.length, 2);
});

test('empty, single and non-overflowing sliders have no timers and disabled arrows', () => {
    for (const count of [0, 1]) {
        const f = fixture({count});
        assert.equal(f.timers.size, 0); assert.equal(f.next.disabled, true); assert.equal(f.previous.disabled, true);
    }
    const f = fixture();
    f.track.scrollWidth = f.track.clientWidth;
    f.doc.emit('visibilitychange');
    assert.equal(f.timers.size, 0); assert.equal(f.next.disabled, true);
});

test('manual scrolling resets the quiet period; programmatic scroll does not postpone autoplay', () => {
    const f = fixture();
    f.tick(6500); f.track.emit('scroll'); f.tick(7000); f.track.emit('scroll');
    f.tick(7999); assert.equal(f.movements.length, 1);
    f.tick(1); assert.equal(f.movements.length, 2);
    f.tick(5000); assert.equal(f.movements.length, 3);
});

test('interaction paused by a hidden tab resumes only when the tab becomes visible', () => {
    const f = fixture();
    f.slider.emit('wheel'); f.doc.hidden = true; f.doc.emit('visibilitychange');
    f.tick(20000); assert.equal(f.movements.length, 0);
    f.doc.hidden = false; f.doc.emit('visibilitychange'); f.tick(5000); assert.equal(f.movements.length, 1);
});

test('touch-generated hover cannot permanently pause autoplay and arrows reveal for interaction', () => {
    const f = fixture({canHover: false});
    f.slider.emit('mouseenter'); f.slider.emit('touchstart'); f.doc.emit('touchend');
    assert.equal(f.slider.attributes.has('data-slider-interacting'), true);
    f.tick(8000); assert.equal(f.movements.length, 1);
    assert.equal(f.slider.attributes.has('data-slider-interacting'), false);
});

for (const rtl of [false, true]) test(`mouse dragging moves the actual track in ${rtl ? 'RTL' : 'LTR'} and suppresses only its click`, () => {
    const f = fixture({rtl});
    const start = rtl ? 40 : 180, end = rtl ? 140 : 80;
    f.track.emit('pointerdown', {pointerId: 1, pointerType: 'mouse', button: 0, clientX: start});
    let prevented = false;
    f.doc.emit('pointermove', {pointerId: 1, clientX: end, preventDefault: () => { prevented = true; }});
    assert.equal(prevented, true);
    assert.equal(f.offset, rtl ? -100 : 100);
    assert.equal(f.track.attributes.has('data-dragging'), true);
    f.doc.emit('pointerup', {pointerId: 1});
    assert.equal(f.track.attributes.has('data-dragging'), false);
    let suppressed = 0;
    f.track.emit('click', {detail: 1, preventDefault: () => suppressed++, stopImmediatePropagation() {}});
    assert.equal(suppressed, 1);
    f.track.emit('click', {detail: 0, preventDefault: () => suppressed++});
    assert.equal(suppressed, 1);
});

test('small pointer movement preserves clicks and touch keeps native scrolling', () => {
    const f = fixture();
    f.track.emit('pointerdown', {pointerId: 1, pointerType: 'mouse', button: 0, clientX: 100});
    f.doc.emit('pointermove', {pointerId: 1, clientX: 97, preventDefault: () => assert.fail('tiny movement must not be captured')});
    f.doc.emit('pointerup', {pointerId: 1});
    f.track.emit('click', {detail: 1, preventDefault: () => assert.fail('normal click must work')});
    f.track.emit('pointerdown', {pointerId: 2, pointerType: 'touch', button: 0, clientX: 100});
    f.doc.emit('pointermove', {pointerId: 2, clientX: 20, preventDefault: () => assert.fail('native touch scrolling must remain enabled')});
    assert.equal(f.movements.length, 0);
});

test('pointer cancellation releases dragging and unrelated pointers cannot move the track', () => {
    const f = fixture();
    f.track.emit('pointerdown', {pointerId: 1, pointerType: 'mouse', button: 0, clientX: 180});
    f.doc.emit('pointermove', {pointerId: 2, clientX: 20, preventDefault: () => assert.fail('unrelated pointer')});
    assert.equal(f.movements.length, 0);
    f.doc.emit('pointermove', {pointerId: 1, clientX: 80, preventDefault() {}});
    f.doc.emit('pointercancel', {pointerId: 1});
    assert.equal(f.track.attributes.has('data-dragging'), false);
    f.doc.emit('pointermove', {pointerId: 1, clientX: 20, preventDefault: () => assert.fail('cancelled pointer')});
    assert.equal(f.movements.length, 1);
});
