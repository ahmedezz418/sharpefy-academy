import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import postcss from 'postcss';
import { initDoorOfLight } from '../public/door-of-light.js';

class Target {
    handlers = new Map();
    attributes = new Set();
    dataset = {};
    values = new Map();
    style = {setProperty: (k, v) => this.values.set(k, v), removeProperty: k => this.values.delete(k)};
    addEventListener(name, fn) { this.handlers.set(name, [...(this.handlers.get(name) ?? []), fn]); }
    emit(name, event = {}) { for (const fn of this.handlers.get(name) ?? []) fn(event); }
    setAttribute(name) { this.attributes.add(name); }
    removeAttribute(name) { this.attributes.delete(name); }
    toggleAttribute(name, on) { if (on) this.attributes.add(name); else this.attributes.delete(name); }
    hasAttribute(name) { return this.attributes.has(name); }
}
function fixture({reduced = false, hidden = false, fine = true, observation = true} = {}) {
    const hero = new Target(), win = new Target(), doc = new Target(), motion = new Target(), pointer = new Target();
    motion.matches = reduced; pointer.matches = fine; doc.hidden = hidden;
    win.matchMedia = query => query.includes('reduced') ? motion : pointer;
    let callback, serial = 0, observations = 0;
    const frames = new Map();
    let rect = {top: 0, left: 0, width: 1000, height: 800};
    hero.getBoundingClientRect = () => rect;
    win.requestAnimationFrame = fn => { frames.set(++serial, fn); return serial; };
    win.cancelAnimationFrame = id => frames.delete(id);
    if (observation) win.IntersectionObserver = class {
        constructor(fn) { callback = fn; }
        observe() { observations++; }
    };
    const env = {window: win, document: doc};
    initDoorOfLight(hero, env);
    return {hero, win, doc, motion, pointer, frames, env,
        visible: value => callback([{isIntersecting: value}]),
        flush: () => { const pending = [...frames.values()]; frames.clear(); pending.forEach(fn => fn()); },
        rect: value => { rect = {...rect, ...value}; },
        get observations() { return observations; },
    };
}

test('entrance starts only on visibility, ends once, and does not replay on bfcache restoration', () => {
    const f = fixture();
    assert.equal(f.hero.hasAttribute('data-running'), false);
    assert.equal(f.hero.hasAttribute('data-entering'), false);
    f.visible(true);
    assert.equal(f.hero.hasAttribute('data-running'), true);
    assert.equal(f.hero.hasAttribute('data-entering'), true);
    f.hero.emit('animationend', {animationName: 'door-light'});
    assert.equal(f.hero.hasAttribute('data-entering'), true);
    f.hero.emit('animationend', {animationName: 'door-copy-in'});
    assert.equal(f.hero.hasAttribute('data-entering'), false);
    f.visible(false); f.visible(true); f.win.emit('pageshow');
    assert.equal(f.hero.hasAttribute('data-entering'), false);
    initDoorOfLight(f.hero, f.env);
    assert.equal(f.observations, 1);
});

test('offscreen and hidden tabs pause animations, cancel work and ignore pointer/scroll', () => {
    const f = fixture();
    f.visible(true);
    assert.equal(f.frames.size, 1);
    f.visible(false);
    assert.equal(f.frames.size, 0);
    assert.equal(f.hero.hasAttribute('data-running'), false);
    f.win.emit('scroll'); f.hero.emit('pointermove', {clientX: 1, clientY: 1});
    assert.equal(f.frames.size, 0);
    f.visible(true); f.doc.hidden = true; f.doc.emit('visibilitychange');
    assert.equal(f.hero.hasAttribute('data-running'), false);
    assert.equal(f.frames.size, 0);
    f.doc.hidden = false; f.doc.emit('visibilitychange');
    assert.equal(f.hero.hasAttribute('data-running'), true);
    assert.equal(f.frames.size, 1);
});

test('initially hidden documents do not arm an entrance until visible', () => {
    const f = fixture({hidden: true}); f.visible(true);
    assert.equal(f.hero.hasAttribute('data-entering'), false);
    f.doc.hidden = false; f.doc.emit('visibilitychange');
    assert.equal(f.hero.hasAttribute('data-entering'), true);
});

test('an interrupted entrance keeps its CSS timeline and resumes without rearming', () => {
    const f = fixture(); f.visible(true); f.flush();
    f.doc.hidden = true; f.doc.emit('visibilitychange');
    assert.equal(f.hero.hasAttribute('data-entering'), true);
    assert.equal(f.hero.hasAttribute('data-running'), false);
    f.doc.hidden = false; f.doc.emit('visibilitychange');
    assert.equal(f.hero.hasAttribute('data-entering'), true);
    assert.equal(f.hero.hasAttribute('data-running'), true);
    f.visible(false); f.win.emit('pageshow');
    assert.equal(f.hero.hasAttribute('data-running'), false);
    assert.equal(f.frames.size, 0);
    f.visible(true); f.hero.emit('animationend', {animationName: 'door-copy-in'});
    assert.equal(f.hero.hasAttribute('data-entering'), false);
});

test('reduced motion during a partial entrance cannot replay unfinished phases', () => {
    const f = fixture(); f.visible(true);
    f.motion.matches = true; f.motion.emit('change');
    assert.equal(f.hero.hasAttribute('data-entering'), false);
    f.doc.hidden = true; f.doc.emit('visibilitychange');
    f.motion.matches = false; f.motion.emit('change');
    assert.equal(f.hero.hasAttribute('data-running'), false);
    f.doc.hidden = false; f.doc.emit('visibilitychange');
    assert.equal(f.hero.hasAttribute('data-running'), true);
    assert.equal(f.hero.hasAttribute('data-entering'), false);
});

test('reduced motion at load is fully static and remains final when preference changes', () => {
    const f = fixture({reduced: true}); f.visible(true); f.win.emit('scroll');
    assert.equal(f.hero.hasAttribute('data-running'), false);
    assert.equal(f.hero.hasAttribute('data-motion'), false);
    assert.equal(f.hero.hasAttribute('data-entering'), false);
    assert.equal(f.frames.size, 0);
    f.motion.matches = false; f.motion.emit('change');
    assert.equal(f.hero.hasAttribute('data-running'), true);
    assert.equal(f.hero.hasAttribute('data-entering'), false);
});

test('live reduced motion cancels queued frames and clears parallax/entrance', () => {
    const f = fixture(); f.visible(true); f.flush();
    assert.equal(f.hero.values.size, 3);
    f.win.emit('scroll'); f.motion.matches = true; f.motion.emit('change');
    assert.equal(f.frames.size, 0);
    assert.equal(f.hero.values.size, 0);
    assert.equal(f.hero.hasAttribute('data-entering'), false);
    assert.equal(f.hero.hasAttribute('data-running'), false);
});

test('desktop pointer parallax is bounded, frame-coalesced and settles on leave', () => {
    const f = fixture(); f.visible(true);
    for (let i = 0; i < 10; i++) f.hero.emit('pointermove', {pointerType: 'mouse', clientX: 50000, clientY: -5000});
    assert.equal(f.frames.size, 1); f.flush();
    assert.equal(f.hero.values.get('--door-x'), '5.00px');
    assert.equal(f.hero.values.get('--door-y'), '-4.00px');
    assert.equal(f.frames.size, 0, 'No perpetual animation-frame loop');
    f.hero.emit('pointerleave'); f.flush();
    assert.equal(f.hero.values.get('--door-x'), '0.00px');
    f.pointer.matches = false; f.pointer.emit('change'); f.flush();
    f.hero.emit('pointermove', {pointerType: 'touch', clientX: 1, clientY: 1});
    assert.equal(f.frames.size, 0);
});

test('mobile scroll grows light gently without sensors and clamps out-of-range geometry', () => {
    const f = fixture({fine: false}); f.visible(true); f.flush();
    f.rect({top: -400}); f.win.emit('scroll'); f.flush();
    assert.equal(f.hero.values.get('--door-growth'), '1.022');
    assert.equal(f.hero.values.get('--door-y'), '-5.00px');
    f.rect({top: -9000}); f.win.emit('scroll'); f.flush();
    assert.equal(f.hero.values.get('--door-growth'), '1.045');
    f.rect({top: 100}); f.win.emit('resize'); f.flush();
    assert.equal(f.hero.values.get('--door-growth'), '1.000');
    assert.equal([...f.win.handlers.keys()].some(k => /orientation|motion/.test(k)), false);
});

test('missing visibility API or hero leaves the CSS-only final state intact', () => {
    const f = fixture({observation: false});
    assert.equal(f.hero.attributes.size, 0);
    assert.equal(f.hero.handlers.size, 0);
    assert.equal(f.hero.values.size, 0);
    assert.doesNotThrow(() => initDoorOfLight(null));
});

test('hero CSS parses and standalone source budgets stay within the spec', () => {
    const css = readFileSync(new URL('../resources/css/door-of-light.css', import.meta.url));
    const js = readFileSync(new URL('../public/door-of-light.js', import.meta.url));
    assert.doesNotThrow(() => postcss.parse(css.toString()));
    assert.ok(gzipSync(js).length < 6 * 1024);
    assert.ok(gzipSync(css).length < 12 * 1024);
});
