import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../resources/js/theme/bootstrap.js', import.meta.url), 'utf8');
function boot({saved, legacy, dark = true, storageThrows = false, writeThrows = false} = {}) {
    const events = new Map(), classes = new Set(), storage = new Map();
    if (saved !== undefined) storage.set('afiidah-theme', saved);
    if (legacy !== undefined) storage.set('afiidah-public-theme', legacy);
    const root = {dataset: {}, style: {}, classList: {add: name => classes.add(name), remove: name => classes.delete(name)}};
    const meta = {}, frames = [], changes = [];
    const media = {matches: dark, addEventListener: (_, handler) => events.set('media', handler)};
    const window = {matchMedia: () => media, addEventListener: (event, handler) => events.set(event, handler), dispatchEvent: event => changes.push(event.detail)};
    runInNewContext(source, {
        document: {documentElement: root, querySelector: () => meta}, window,
        getComputedStyle: () => ({backgroundColor: root.dataset.theme === 'light' ? 'rgb(245, 243, 238)' : 'rgb(2, 9, 13)'}),
        localStorage: {getItem: key => {if (storageThrows) throw Error('private'); return storage.get(key);}, setItem: (key, value) => {if (writeThrows) throw Error('quota'); storage.set(key, value);}},
        requestAnimationFrame: fn => frames.push(fn), CustomEvent: class { constructor(_, options) {this.detail = options.detail;} },
    });
    return {root, meta, classes, storage, window, media, events, frames, changes};
}

for (const dark of [true, false]) test(`saved light is applied synchronously before modules regardless of system ${dark ? 'dark' : 'light'}`, () => {
    const f = boot({saved: 'light', dark});
    assert.equal(f.root.dataset.theme, 'light');
    assert.equal(f.root.style.colorScheme, 'light');
    assert.equal(f.meta.content, 'rgb(245, 243, 238)');
    assert.equal(f.classes.has('no-transition'), true);
    f.events.get('load')(); f.frames.shift()();
    assert.equal(f.classes.has('no-transition'), true);
    f.frames.shift()(); assert.equal(f.classes.has('no-transition'), false);
});

test('legacy public choice migrates; a valid canonical preference takes precedence', () => {
    const legacy = boot({legacy: 'light'});
    assert.equal(legacy.root.dataset.theme, 'light');
    assert.equal(legacy.storage.get('afiidah-theme'), 'light');
    assert.equal(boot({saved: 'dark', legacy: 'light'}).root.dataset.theme, 'dark');
    assert.equal(boot({legacy: 'light', writeThrows: true}).root.dataset.theme, 'light');
});

test('missing, invalid or blocked storage uses system preference and tracks it until a choice is made', () => {
    for (const options of [{}, {saved: 'invalid'}, {storageThrows: true}]) {
        const f = boot({...options, dark: false});
        assert.equal(f.root.dataset.theme, 'light');
        f.media.matches = true; f.events.get('media')();
        assert.equal(f.root.dataset.theme, 'dark');
        f.window.AfiidahTheme.set('light');
        f.events.get('media')(); assert.equal(f.root.dataset.theme, 'light');
    }
});

test('toggle persists the same key and synchronizes html, browser chrome and runtime listeners even if writes fail', () => {
    for (const writeThrows of [false, true]) {
        const f = boot({saved: 'dark', writeThrows});
        f.window.AfiidahTheme.set('light');
        assert.equal(f.root.style.colorScheme, 'light');
        assert.equal(f.meta.content, 'rgb(245, 243, 238)');
        assert.equal(f.changes.at(-1), 'light');
        if (!writeThrows) assert.equal(f.storage.get('afiidah-theme'), 'light');
        f.window.AfiidahTheme.set('invalid'); assert.equal(f.root.dataset.theme, 'light');
    }
});
