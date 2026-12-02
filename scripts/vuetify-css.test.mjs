import { test } from 'node:test';
import assert from 'node:assert/strict';
import { selectUtilities } from './vuetify-css.mjs';

test('keeps used and conditional responsive/RTL utilities, base and internal component styles', () => {
    const css = '@layer vuetify-core.base{body{margin:0}}@layer vuetify-utilities.helpers{.d-flex{display:flex}.unused{float:left}@media(min-width:600px){.v-locale--is-rtl .ms-sm-4,.v-locale--is-ltr .me-sm-4{margin:16px}}.v-sr-only{position:absolute}}';
    const result = selectUtilities(css, '<div class="d-flex" :class="{ \'ms-sm-4\': active }">');
    assert.match(result, /body\{margin:0\}/);
    assert.match(result, /d-flex/);
    assert.match(result, /@media\(min-width:600px\)/);
    assert.match(result, /v-locale--is-rtl .ms-sm-4/);
    assert.match(result, /v-sr-only/);
    assert.doesNotMatch(result, /unused|me-sm-4/);
});

test('retains classes synthesized by Vuetify grid, shape and color props', () => {
    const css = '@layer vuetify-utilities.helpers{.align-sm-center{align-items:center}.rounded-lg{border-radius:8px}.elevation-0{box-shadow:none}.order-md-2{order:2}.pa-16{padding:64px}}@layer vuetify-utilities.theme-foreground{.text-primary{color:red}}';
    const out = selectUtilities(css, '<v-row align-sm="center"><v-card rounded="lg" elevation="0" /></v-row>');
    for (const name of ['align-sm-center', 'rounded-lg', 'elevation-0', 'order-md-2', 'text-primary']) assert.ok(out.includes(name));
    assert.doesNotMatch(out, /pa-16/);
});
