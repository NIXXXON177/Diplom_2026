class FormGuard {
    constructor(form) {
        this.form = typeof form === 'string' ? document.querySelector(form) : form;
        this.originalData = {};
        this.hasChanges = false;
        this.init();
    }

    init() {
        if (!this.form) return;

        this.saveOriginalData();
        
        const inputs = this.form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('input', () => this.checkChanges());
            input.addEventListener('change', () => this.checkChanges());
        });

        window.addEventListener('beforeunload', (e) => {
            if (this.hasChanges) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        });

        this.form.addEventListener('submit', () => {
            this.hasChanges = false;
        });
    }

    saveOriginalData() {
        const inputs = this.form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            if (input.name) {
                this.originalData[input.name] = input.value;
            }
        });
    }

    checkChanges() {
        let changed = false;
        const inputs = this.form.querySelectorAll('input, textarea, select');
        
        inputs.forEach(input => {
            if (input.name) {
                const original = this.originalData[input.name] || '';
                if (input.value !== original) {
                    changed = true;
                }
            }
        });

        this.hasChanges = changed;
    }

    reset() {
        this.hasChanges = false;
        this.saveOriginalData();
    }
}

window.FormGuard = FormGuard;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-guard]').forEach(form => {
        new FormGuard(form);
    });
});
