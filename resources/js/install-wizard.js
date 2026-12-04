const steps = [
    { id: 'site', label: 'Sitio' },
    { id: 'admin', label: 'Administrador' },
    { id: 'controller', label: 'Titular' },
    { id: 'privacy', label: 'Privacidad' },
];

export function installationErrorStep(errors = []) {
    const group = key => {
        key = key.replace(/^company\./, '');
        if (['name', 'email'].includes(key)) return 1;
        if (key.startsWith('privacy.') || ['password', 'password_confirmation'].includes(key) || key === 'company' || key.startsWith('processing') || ['hosting_provider', 'hosting_country', 'reviewed'].includes(key)) return 3;
        if (['company_name', 'tax_id', 'address', 'country', 'contact_email', 'privacy_email', 'activity', 'commercial_activity', 'registry_required', 'commercial_registry', 'dpo_required', 'dpo_contact'].includes(key)) return 2;
        return 0;
    };
    return errors.length ? Math.min(...errors.map(group)) : 0;
}

export function createInstallationWizard(config = {}) {
    return {
        ...config,
        steps,
        step: config.errors?.length ? installationErrorStep(config.errors) : (config.resumeTab ?? 0),
        issues: [], saveStatus: '', saveFailed: false, dirty: false, saving: false, conflicted: false, timer: null, editVersion: 0,
        submitting: false,
        init() {
            // Native validation remains available without JavaScript. With the
            // wizard active, reveal the invalid panel before focusing its field.
            this.$refs.form.noValidate = true;
            if (this.draftUrl) {
                this.onHide = () => { if (document.visibilityState === 'hidden') this.save(); };
                document.addEventListener('visibilitychange', this.onHide);
            }
        },
        destroy() {
            clearTimeout(this.timer);
            if (this.onHide) document.removeEventListener('visibilitychange', this.onHide);
        },
        changed() {
            if (!this.draftUrl || this.submitting) return;
            this.editVersion++;
            this.dirty = true;
            if (this.conflicted) return;
            this.saveStatus = 'Guardando…';
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.save(), 350);
        },
        async save() {
            if (!this.dirty || this.saving || this.conflicted || this.submitting) return;
            this.saving = true;
            this.saveFailed = false;
            const version = this.editVersion;
            const body = new URLSearchParams(new FormData(this.$refs.form));
            for (const key of ['password', 'password_confirmation', 'company[reviewed]']) body.delete(key);
            body.set('revision', this.revision);
            body.set('tab', this.step);
            try {
                const response = await fetch(this.draftUrl, { method: 'POST', headers: { Accept: 'application/json' }, body, keepalive: true });
                if (!response.ok || response.redirected) {
                    this.conflicted = response.status === 409;
                    throw new Error();
                }
                this.revision = (await response.json()).revision;
                this.dirty = this.editVersion !== version;
                if (!this.dirty) this.saveStatus = 'Guardado';
            } catch {
                this.saveFailed = true;
                this.saveStatus = this.conflicted ? 'El borrador cambió en otra pestaña. Recarga para ver la última versión.' : 'No se ha podido guardar el borrador.';
            } finally {
                this.saving = false;
                if (version !== this.editVersion && this.dirty && !this.conflicted) this.save();
            }
        },
        recipients(owner) {
            void this.editVersion;
            const value = name => this.$refs.form?.elements.namedItem(name)?.value;
            return [value('company[company_name]'), value('company[hosting_provider]'), owner === 'forms' && value('privacy[mail_provider]')].filter(Boolean).join(', ');
        },
        transferText() {
            void this.editVersion;
            return this.transferMode === 'none' ? 'No se prevén transferencias internacionales de estos datos.' : this.$refs.form?.elements.namedItem('privacy[transfer_details]')?.value || 'Indica los destinos y garantías.';
        },
        errorField(key) {
            const parts = key.split('.');
            const fields = this.$refs.form.elements;
            const name = parts[0] + parts.slice(1).map(part => '[' + part + ']').join('');
            return fields.namedItem(name) || fields.namedItem('company[' + key + ']');
        },
        errorLabel(key) {
            const field = this.errorField(key);
            return field?.labels?.[0]?.textContent.trim().split('\n')[0] || steps[installationErrorStep([key])].label;
        },
        jumpToError(key) {
            this.show(installationErrorStep([key]), this.errorField(key));
        },
        focusIssue(issue) {
            this.show(issue.index, this.$refs.form.elements.namedItem(issue.name));
        },
        panel(index) {
            return this.$refs.form.querySelector(`[data-install-step="${steps[index].id}"]`);
        },
        invalid(index) {
            if (index === 3) {
                const transfer = this.$refs.form.elements.namedItem('privacy[transfer_mode]');
                if (transfer?.setCustomValidity) transfer.setCustomValidity(transfer.value === 'unknown' ? 'Confirma las transferencias con tu proveedor.' : '');
                const password = this.$refs.form.elements.namedItem('password');
                const confirmation = this.$refs.form.elements.namedItem('password_confirmation');
                confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'Las contraseñas deben coincidir.' : '');
            }
            return [...this.panel(index).querySelectorAll('input,select,textarea')].find(control => !control.checkValidity());
        },
        show(index, invalid = null) {
            this.step = index;
            this.changed();
            this.$nextTick(() => {
                if (invalid) {
                    for (let parent = invalid.parentElement; parent && parent !== this.panel(index); parent = parent.parentElement) {
                        if (parent.tagName === 'DETAILS') parent.open = true;
                    }
                    invalid.focus();
                    invalid.reportValidity();
                } else {
                    this.panel(index).querySelector('h3').focus();
                }
            });
        },
        next() {
            const invalid = this.invalid(this.step);
            if (invalid) this.show(this.step, invalid);
            else this.show(Math.min(steps.length - 1, this.step + 1));
        },
        go(index) {
            if (index >= 0 && index < steps.length) this.show(index);
        },
        submit(event) {
            if (this.submitting || this.conflicted) { event.preventDefault(); return; }
            if (this.step < steps.length - 1) {
                event.preventDefault();
                this.next();
                return;
            }
            this.issues = [];
            for (let index = 0; index < steps.length; index++) {
                if (!this.invalid(index)) continue;
                for (const control of this.panel(index).querySelectorAll('input,select,textarea')) {
                    if (control.checkValidity()) continue;
                    const label = control.labels?.[0]?.textContent.trim().split('\n')[0] || control.name;
                    this.issues.push({ index, name: control.name, message: steps[index].label + ' · ' + label + ' — revisa este campo.' });
                }
            }
            if (this.issues.length) {
                event.preventDefault();
                const issue = this.issues[0];
                this.show(issue.index, this.invalid(issue.index));
                return;
            }
            this.submitting = true;
        },
    };
}
