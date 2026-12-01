import { describe, expect, test } from 'bun:test';
import cult from '../../webSyS/assets/js/cult.js';

function fakeForm() {
    return {
        listeners: {},
        addEventListener(type, fn) { (this.listeners[type] ||= []).push(fn); },
        dispatch(type) { (this.listeners[type] || []).forEach(fn => fn({ type })); },
    };
}

describe('cult.syncOnFormReset', () => {
    test('re-syncs the visible value after the form is reset', () => {
        const form = fakeForm();
        const deferred = [];
        let syncs = 0;

        cult.syncOnFormReset({ form }, () => { syncs += 1; }, fn => deferred.push(fn));
        form.dispatch('reset');

        // The reset event fires before the browser restores the native value,
        // so the sync has to wait for the next task.
        expect(syncs).toBe(0);
        expect(deferred.length).toBe(1);

        deferred[0]();
        expect(syncs).toBe(1);
    });

    test('ignores other form events', () => {
        const form = fakeForm();
        const deferred = [];

        cult.syncOnFormReset({ form }, () => {}, fn => deferred.push(fn));
        form.dispatch('submit');

        expect(deferred.length).toBe(0);
    });

    test('does nothing for a select outside a form', () => {
        expect(() => cult.syncOnFormReset({ form: null }, () => {}, () => {})).not.toThrow();
    });
});
