import fs from 'node:fs';
import path from 'node:path';
import postcss from 'postcss';

// Keep Vuetify's reset/base/components/transitions. Trim only utility selectors;
// responsive rules, direction wrappers and declaration order are preserved.
export function selectUtilities(css, source) {
    const tokens = new Set(source.match(/[a-zA-Z][\w-]*/g) ?? []);
    const tree = postcss.parse(css);
    tree.walkRules(rule => {
        let parent = rule.parent;
        let utility = false;
        while (parent) {
            if (parent.type === 'atrule' && parent.name === 'layer' && /^vuetify-utilities\.(helpers|typography|theme-background|theme-foreground)$/.test(parent.params)) utility = true;
            parent = parent.parent;
        }
        if (!utility) return;
        const keep = rule.selectors.filter(selector => {
            const classes = [...selector.matchAll(/\.([a-zA-Z][\w-]*)/g)].map(match => match[1]);
            const names = classes.filter(name => !name.startsWith('v-'));
            // Vuetify grid/shape/color props synthesize these class names at runtime.
            return names.length === 0 || names.some(name => tokens.has(name) || /^(align|justify|order|rounded|border|elevation|position|text|bg)-/.test(name));
        });
        if (keep.length) rule.selectors = keep;
        else rule.remove();
    });
    tree.walkAtRules(at => { if (at.nodes?.length === 0) at.remove(); });
    return tree.toString();
}

function sources(dir) {
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap(item => {
        const file = path.join(dir, item.name);
        return item.isDirectory() ? sources(file) : /\.(vue|js|mjs|css)$/.test(file) ? [fs.readFileSync(file, 'utf8')] : [];
    });
}

export function selectiveVuetify() {
    let source;
    return {
        name: 'afiidah-selective-vuetify', enforce: 'pre', apply: 'build',
        buildStart() {
            // Include internal component class literals as well as our conditional class strings.
            source = [...sources('resources/js'), ...sources('resources/css'), ...sources('node_modules/vuetify/lib/components')].join('\n');
        },
        transform(code, id) {
            if (id.replaceAll('\\', '/').split('?')[0].endsWith('/vuetify/lib/styles/main.css')) {
                return { code: selectUtilities(code, source), map: null };
            }
        },
    };
}
