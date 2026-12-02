// Syntax proof only. This deliberately does not claim to replace Vite or browser verification.
import fs from 'node:fs';
import path from 'node:path';
import { parse, compileScript, compileTemplate } from '@vue/compiler-sfc';
let count = 0;
function walk(dir) {
    for (const name of fs.readdirSync(dir)) {
        const file = path.join(dir, name);
        if (fs.statSync(file).isDirectory()) { walk(file); continue; }
        if (!file.endsWith('.vue')) continue;
        const { descriptor, errors } = parse(fs.readFileSync(file, 'utf8'), { filename: file });
        if (errors.length) throw errors;
        const script = compileScript(descriptor, { id: file });
        if (descriptor.template) {
            const result = compileTemplate({ source: descriptor.template.content, filename: file, id: file, compilerOptions: { bindingMetadata: script.bindings } });
            if (result.errors.length) throw result.errors;
        }
        count++;
    }
}
walk('resources/js');
console.log(`Vue SFC syntax: ${count} files compiled (not a production build)`);
