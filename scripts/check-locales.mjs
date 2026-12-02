// Fails the build when the three UI languages do not have exactly the same keys,
// or when a value is empty. "Every string in ar, en and fr" is enforced here.
import { readFileSync } from 'node:fs';

const LOCALES = ['ar', 'en', 'fr'];

const flatten = (obj, prefix = '') =>
    Object.entries(obj).flatMap(([k, v]) =>
        v && typeof v === 'object' ? flatten(v, `${prefix}${k}.`) : [[`${prefix}${k}`, v]],
    );

const maps = Object.fromEntries(
    LOCALES.map((l) => [l, new Map(flatten(JSON.parse(readFileSync(`resources/js/locales/${l}.json`, 'utf8'))))]),
);

let problems = 0;
const all = new Set(LOCALES.flatMap((l) => [...maps[l].keys()]));

for (const key of [...all].sort()) {
    for (const l of LOCALES) {
        const value = maps[l].get(key);
        if (value === undefined) {
            console.error(`missing  [${l}] ${key}`);
            problems++;
        } else if (String(value).trim() === '') {
            console.error(`empty    [${l}] ${key}`);
            problems++;
        }
    }
}

if (problems) {
    console.error(`\n${problems} locale problem(s).`);
    process.exit(1);
}
console.log(`locales ok: ${all.size} keys in ${LOCALES.join(', ')}`);
