function googleToken(script, action) {
    return new Promise((resolve, reject) => {
        const execute = () => {
            const api = window.grecaptcha;
            if (!api?.ready) {
                reject();
                return;
            }
            api.ready(() => api.execute(script.dataset.cmsRecaptchaKey, { action }).then(resolve, reject));
        };
        if (window.grecaptcha) execute();
        else {
            script.addEventListener('load', execute, { once: true });
            script.addEventListener('error', reject, { once: true });
        }
    });
}

export async function prepareCaptcha(form) {
    const field = form.querySelector('[data-cms-recaptcha]');
    if (!field) return true;

    const local = form.elements.namedItem('captcha_response');
    field.value = '';
    if (local?.value.trim()) return true;

    const script = form.querySelector('[data-cms-recaptcha-key]');
    if (script && window.dbcmsConsent?.allows('external')) {
        let timeout;
        try {
            const deadline = new Promise((_, reject) => { timeout = setTimeout(reject, 4000); });
            const token = await Promise.race([googleToken(script, field.dataset.cmsRecaptcha), deadline]);
            if (token && window.dbcmsConsent?.allows('external') && field.isConnected) {
                field.value = token;
                return true;
            }
        } catch {
            // Let the visitor use the local challenge when Google does not respond.
        } finally {
            clearTimeout(timeout);
        }
    }

    if (local) {
        local.required = true;
        local.reportValidity();
        local.focus();
    }
    return false;
}

export function installNativeCaptcha() {
    const pending = new WeakSet();
    const resuming = new WeakSet();
    document.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || form.matches('[data-cms-form]') || resuming.has(form)
            || !form.querySelector('[data-cms-recaptcha]')) return;

        event.preventDefault();
        if (pending.has(form)) return;

        pending.add(form);
        try {
            if (await prepareCaptcha(form)) {
                resuming.add(form);
                try {
                    form.requestSubmit(event.submitter ?? undefined);
                } finally {
                    resuming.delete(form);
                }
            }
        } finally {
            pending.delete(form);
        }
    });
}
