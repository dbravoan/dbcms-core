import assert from 'node:assert/strict';
import test from 'node:test';
import registerForms from '../../resources/js/forms.js';

test('a contact request waits for the token and is sent only once', async () => {
    const sent = [];
    const hiddenToken = { value: '', dataset: { cmsRecaptcha: 'submit' }, isConnected: true };
    const script = { dataset: { cmsRecaptchaKey: 'key' } };
    const form = Object.assign(new EventTarget(), {
        dataset: { cmsForm: 'contact', formId: '1' },
        action: '/forms/contact/submit',
        elements: { namedItem: () => ({ value: '' }) },
        querySelectorAll: () => [],
        querySelector(selector) {
            if (selector === '[data-cms-recaptcha]') return hiddenToken;
            if (selector === '[data-cms-recaptcha-key]') return script;
            return null;
        },
        setAttribute() {},
        removeAttribute() {},
    });
    let issueToken;
    const token = new Promise(resolve => { issueToken = resolve; });
    globalThis.document = Object.assign(new EventTarget(), {
        documentElement: { hasAttribute: () => false },
        querySelectorAll: () => [form],
    });
    globalThis.window = Object.assign(new EventTarget(), {
        dbcmsConsent: { allows: () => true },
        grecaptcha: { ready: fn => fn(), execute: () => token },
    });
    globalThis.FormData = class {};
    globalThis.fetch = async () => {
        sent.push(hiddenToken.value);
        return { ok: true, json: async () => ({ success: true, submission_id: 1 }) };
    };
    registerForms();

    form.dispatchEvent(new Event('submit', { cancelable: true }));
    form.dispatchEvent(new Event('submit', { cancelable: true }));
    assert.deepEqual(sent, []);
    issueToken('captcha-token');
    await new Promise(resolve => setImmediate(resolve));
    assert.deepEqual(sent, ['captcha-token']);
});
