import { describe, expect, test } from 'bun:test';
import { readFileSync } from 'node:fs';

// Swiper and AOS load from a CDN right before </body> without `defer`, so
// they block HTML parsing at the exact point most of the page is already
// built — pure render-blocking cost with no benefit over deferring them.
const THIRD_PARTY_CDN_HOSTS = ['cdn.jsdelivr.net', 'unpkg.com'];

function thirdPartyScriptTags(file) {
    const html = readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
    return [...html.matchAll(/<script[^>]*>/g)]
        .map(match => match[0])
        .filter(tag => THIRD_PARTY_CDN_HOSTS.some(host => tag.includes(host)))
        .filter(tag => !/\btype="module"/.test(tag)); // module scripts already defer by default
}

describe('third-party CDN scripts carry defer', () => {
    test('webSyS/includes/script.php', () => {
        const tags = thirdPartyScriptTags('webSyS/includes/script.php');
        expect(tags.length).toBeGreaterThan(0);
        expect(tags.filter(tag => !/\bdefer\b/.test(tag))).toEqual([]);
    });
});
