import { describe, expect, test } from 'bun:test';
import cult from '../../webSyS/assets/js/cult.js';

function fakeWrap(children = []) {
    return {
        listeners: {},
        addEventListener(type, fn) { (this.listeners[type] ||= []).push(fn); },
        dispatch(type, event) { (this.listeners[type] || []).forEach(fn => fn({ type, ...event })); },
        contains(node) { return node === this || children.includes(node); },
    };
}

describe('cult.closeOnFocusOut', () => {
    test('closes the menu when keyboard focus moves to an element outside the select', () => {
        const wrap = fakeWrap();
        const calls = [];

        cult.closeOnFocusOut(wrap, open => calls.push(open));
        wrap.dispatch('focusout', { relatedTarget: { id: 'mensaje' } });

        expect(calls).toEqual([false]);
    });

    test('keeps the menu open while focus moves between the trigger and its options', () => {
        const option = { id: 'option' };
        const wrap = fakeWrap([option]);
        const calls = [];

        cult.closeOnFocusOut(wrap, open => calls.push(open));
        wrap.dispatch('focusout', { relatedTarget: option });

        expect(calls).toEqual([]);
    });

    test('ignores focus loss with no destination (window blur, click on the menu scrollbar)', () => {
        const wrap = fakeWrap();
        const calls = [];

        cult.closeOnFocusOut(wrap, open => calls.push(open));
        wrap.dispatch('focusout', { relatedTarget: null });

        expect(calls).toEqual([]);
    });
});
