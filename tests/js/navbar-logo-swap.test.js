import { describe, expect, test } from 'bun:test';
import { readFileSync } from 'node:fs';

// includes/nav.php wraps each navbar-brand logo <img> in a <picture> (for the
// webp/png fallback), so it is a grandchild of .navbar-brand, not a direct
// child. A `.navbar-brand > .navbar-brand-sticky`-style selector never
// matches that markup, so the scrolled (.is-fixed) logo swap silently fails
// and the white logo stays on screen over the white scrolled nav background.
const STYLESHEETS = [
    'webSyS/assets/css/sys_style.css',
    'webSyS/assets/css/sys_style.min.css',
];

describe('navbar logo swap selectors match the <picture>-wrapped markup', () => {
    for (const file of STYLESHEETS) {
        test(file, () => {
            const css = readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
            const directChildMatches = css.match(/\.navbar-brand\s*>\s*\.navbar-brand-(sticky|transparent)/g) || [];
            expect(directChildMatches).toEqual([]);
        });
    }
});
