class FormValidator {
    constructor(form) {
        this.form = typeof form === 'string' ? document.querySelector(form) : form;
        this.fields = {};
        this.init();
    }

    init() {
        if (!this.form) return;

        const inputs = this.form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            if (input.name) {
                this.fields[input.name] = {
                    element: input,
                    rules: this.parseRules(input),
                    isValid: null,
                    message: null
                };

                input.addEventListener('blur', () => this.validateField(input.name));
                input.addEventListener('input', () => {
                    if (this.fields[input.name].isValid === false) {
                        this.validateField(input.name);
                    }
                });
            }
        });

        this.form.addEventListener('submit', (e) => {
            if (!this.validateAll()) {
                e.preventDefault();
                const firstError = Object.values(this.fields).find(f => !f.isValid);
                if (firstError) {
                    firstError.element.focus();
                    firstError.element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    }

    parseRules(input) {
        const rules = {};
        
        if (input.required) rules.required = true;
        if (input.type === 'email') rules.email = true;
        if (input.type === 'url') rules.url = true;
        if (input.minLength) rules.minLength = parseInt(input.minLength);
        if (input.maxLength) rules.maxLength = parseInt(input.maxLength);
        if (input.pattern) rules.pattern = new RegExp(input.pattern);
        if (input.dataset.min) rules.min = parseFloat(input.dataset.min);
        if (input.dataset.max) rules.max = parseFloat(input.dataset.max);

        return rules;
    }

    validateField(name) {
        const field = this.fields[name];
        if (!field) return true;

        const value = field.element.value.trim();
        const rules = field.rules;

        if (rules.required && !value) {
            field.isValid = false;
            field.message = 'Это поле обязательно для заполнения';
            this.showError(field.element, field.message);
            return false;
        }

        if (!value && !rules.required) {
            field.isValid = true;
            this.hideError(field.element);
            return true;
        }

        if (rules.email && !this.isValidEmail(value)) {
            field.isValid = false;
            field.message = 'Введите корректный email адрес';
            this.showError(field.element, field.message);
            return false;
        }

        if (rules.url && !this.isValidUrl(value)) {
            field.isValid = false;
            field.message = 'Введите корректный URL';
            this.showError(field.element, field.message);
            return false;
        }

        if (rules.minLength && value.length < rules.minLength) {
            field.isValid = false;
            field.message = `Минимальная длина: ${rules.minLength} символов`;
            this.showError(field.element, field.message);
            return false;
        }

        if (rules.maxLength && value.length > rules.maxLength) {
            field.isValid = false;
            field.message = `Максимальная длина: ${rules.maxLength} символов`;
            this.showError(field.element, field.message);
            return false;
        }

        if (rules.pattern && !rules.pattern.test(value)) {
            field.isValid = false;
            field.message = 'Неверный формат данных';
            this.showError(field.element, field.message);
            return false;
        }

        if (rules.min !== undefined && parseFloat(value) < rules.min) {
            field.isValid = false;
            field.message = `Минимальное значение: ${rules.min}`;
            this.showError(field.element, field.message);
            return false;
        }

        if (rules.max !== undefined && parseFloat(value) > rules.max) {
            field.isValid = false;
            field.message = `Максимальное значение: ${rules.max}`;
            this.showError(field.element, field.message);
            return false;
        }

        field.isValid = true;
        this.hideError(field.element);
        return true;
    }

    validateAll() {
        let isValid = true;
        Object.keys(this.fields).forEach(name => {
            if (!this.validateField(name)) {
                isValid = false;
            }
        });
        return isValid;
    }

    showError(input, message) {
        input.classList.add('border-danger');
        input.classList.remove('border-input-border');

        let errorEl = input.parentElement.querySelector('.field-error');
        if (!errorEl) {
            errorEl = document.createElement('p');
            errorEl.className = 'field-error mt-1 text-sm text-danger';
            input.parentElement.appendChild(errorEl);
        }
        errorEl.textContent = message;
    }

    hideError(input) {
        input.classList.remove('border-danger');
        input.classList.add('border-input-border');

        const errorEl = input.parentElement.querySelector('.field-error');
        if (errorEl) {
            errorEl.remove();
        }
    }

    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    isValidUrl(url) {
        try {
            new URL(url);
            return true;
        } catch {
            return false;
        }
    }
}

window.FormValidator = FormValidator;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-validate]').forEach(form => {
        new FormValidator(form);
    });
});
