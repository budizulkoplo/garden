(function () {
    const numberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const valueProperty = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    const disabledProperty = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'disabled');
    const customValidityMethod = HTMLInputElement.prototype.setCustomValidity;
    const moneyFieldNames = new Set([
        'amount', 'amount_received', 'cash_received', 'discount', 'material_talangan',
        'down_payment', 'estimated_price', 'selling_price', 'cost_price', 'latest_purchase_price',
        'unit_price', 'base_salary', 'tenure_allowance', 'communication_allowance',
        'transport_allowance', 'meal_allowance', 'insurance_allowance', 'position_allowance',
        'insurance_deduction', 'overtime_amount', 'other_additions', 'loan_deduction',
        'zakat_deduction', 'other_deductions',
    ]);

    function isMoneyField(field) {
        if (field.hasAttribute('data-format-money')) {
            return true;
        }
        const name = field.name || '';
        const lastName = name.match(/\[([^\]]+)\]$/)?.[1] || name;
        const identifier = (field.id || '').replace(/([a-z\d])([A-Z])/g, '$1_$2').toLowerCase();
        return moneyFieldNames.has(name)
            || moneyFieldNames.has(lastName)
            || moneyFieldNames.has(identifier)
            || /(?:^|_)(?:amount|price|salary|allowance|deduction)$/.test(lastName)
            || /(?:^|_)(?:amount|price|salary|allowance|deduction)$/.test(identifier);
    }

    function parseNumber(value) {
        let text = String(value ?? '').trim().replace(/[^\d,.\-+]/g, '');
        if (!text || text === '-' || text === '+') {
            return '';
        }

        const sign = text.startsWith('-') ? '-' : '';
        text = text.replace(/[+-]/g, '');

        if (text.includes(',')) {
            const decimalIndex = text.lastIndexOf(',');
            const integer = text.slice(0, decimalIndex).replace(/[.,]/g, '');
            const fraction = text.slice(decimalIndex + 1).replace(/\D/g, '');
            text = `${integer || '0'}${fraction ? `.${fraction}` : ''}`;
        } else if (/^\d{1,3}(?:\.\d{3})+$/.test(text)) {
            text = text.replace(/\./g, '');
        } else if ((text.match(/\./g) || []).length > 1) {
            const decimalIndex = text.lastIndexOf('.');
            const integer = text.slice(0, decimalIndex).replace(/\./g, '');
            const fraction = text.slice(decimalIndex + 1);
            text = fraction.length <= 2 ? `${integer}.${fraction}` : text.replace(/\./g, '');
        }

        const number = Number(`${sign}${text}`);
        return Number.isFinite(number) ? String(number) : '';
    }

    function formatNumber(value) {
        if (value === '' || value === null || value === undefined) {
            return '';
        }
        const number = Number(value);
        return Number.isFinite(number) ? numberFormatter.format(number) : '';
    }

    function editableNumber(value) {
        const number = Number(value);
        return value === '' || !Number.isFinite(number) ? '' : String(number);
    }

    function rangeMessage(field) {
        if (field.value === '') {
            return '';
        }

        const value = Number(field.value);
        const min = field.min === '' ? null : Number(field.min);
        const max = field.max === '' ? null : Number(field.max);
        if (min !== null && value < min) {
            return `Nilai minimal ${formatNumber(min)}.`;
        }
        if (max !== null && value > max) {
            return `Nilai maksimal ${formatNumber(max)}.`;
        }

        const step = field.step === '' || field.step === 'any' ? null : Number(field.step);
        const base = min ?? 0;
        if (step && Number.isFinite(step) && Math.abs((value - base) / step - Math.round((value - base) / step)) > 1e-8) {
            return `Nilai harus mengikuti kelipatan ${formatNumber(step)}.`;
        }
        return '';
    }

    function updateValidity(field) {
        const display = field._moneyDisplay;
        if (!display) {
            return;
        }
        display.setCustomValidity(field._moneyCustomValidity || rangeMessage(field));
    }

    function updateDisplay(field) {
        const display = field._moneyDisplay;
        if (!display) {
            return;
        }
        const rawValue = valueProperty.get.call(field);
        display.value = document.activeElement === display
            ? editableNumber(rawValue)
            : formatNumber(rawValue);
        display.disabled = disabledProperty.get.call(field);
        updateValidity(field);
    }

    function mirrorProperty(field, property, descriptor, onSet) {
        if (!descriptor || !descriptor.get || !descriptor.set) {
            return;
        }
        Object.defineProperty(field, property, {
            configurable: true,
            get() {
                return descriptor.get.call(this);
            },
            set(value) {
                descriptor.set.call(this, value);
                onSet(value);
            },
        });
    }

    function initializeField(field) {
        if (!(field instanceof HTMLInputElement) || field.type !== 'number' || field.dataset.moneyInitialized === 'true') {
            return;
        }

        const originalId = field.id;
        const initialCustomValidity = field.validity.customError ? field.validationMessage : '';
        const display = field.cloneNode(false);
        display.type = 'text';
        display.removeAttribute('name');
        display.removeAttribute('data-format-money');
        display.dataset.moneyDisplayFor = originalId || field.name || 'amount';
        display.inputMode = 'decimal';
        display.autocomplete = 'off';
        display.tabIndex = field.tabIndex;
        display.required = field.required;
        display.disabled = field.disabled;
        display.value = formatNumber(valueProperty.get.call(field));
        display.setAttribute('value', display.value);

        if (originalId) {
            let displayId = `${originalId}Formatted`;
            let suffix = 2;
            while (document.getElementById(displayId)) {
                displayId = `${originalId}Formatted${suffix}`;
                suffix += 1;
            }
            display.id = displayId;
            document.querySelectorAll('label[for]').forEach((label) => {
                if (label.htmlFor === originalId) {
                    label.htmlFor = displayId;
                }
            });
        }

        Array.from(display.attributes).forEach((attribute) => {
            if (attribute.name.startsWith('data-') && attribute.name !== 'data-money-display-for') {
                display.removeAttribute(attribute.name);
            }
        });

        field.dataset.moneyInitialized = 'true';
        field.removeAttribute('data-format-money');
        field.removeAttribute('required');
        field.type = 'hidden';
        field.tabIndex = -1;
        field.setAttribute('aria-hidden', 'true');
        field._moneyDisplay = display;
        field._moneyCustomValidity = initialCustomValidity;
        field.parentNode.insertBefore(display, field);

        Object.defineProperty(field, 'value', {
            configurable: true,
            get() {
                return valueProperty.get.call(this);
            },
            set(value) {
                valueProperty.set.call(this, value);
                updateDisplay(this);
            },
        });
        mirrorProperty(field, 'disabled', disabledProperty, (value) => {
            display.disabled = Boolean(value);
        });
        Object.defineProperty(field, 'required', {
            configurable: true,
            get() {
                return display.required;
            },
            set(value) {
                display.required = Boolean(value);
            },
        });

        ['min', 'max', 'step'].forEach((property) => {
            const descriptor = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, property);
            mirrorProperty(field, property, descriptor, () => updateValidity(field));
        });

        Object.defineProperty(field, 'setCustomValidity', {
            configurable: true,
            value(message) {
                this._moneyCustomValidity = String(message || '');
                customValidityMethod.call(this, '');
                updateValidity(this);
            },
        });
        Object.defineProperty(field, 'focus', {
            configurable: true,
            value(options) {
                display.focus(options);
            },
        });
        Object.defineProperty(field, 'select', {
            configurable: true,
            value() {
                display.select();
            },
        });
        Object.defineProperty(field, 'reportValidity', {
            configurable: true,
            value() {
                return display.reportValidity();
            },
        });
        Object.defineProperty(field, 'checkValidity', {
            configurable: true,
            value() {
                return display.checkValidity();
            },
        });
        updateValidity(field);

        display.addEventListener('focus', () => {
            display.value = editableNumber(valueProperty.get.call(field));
        });
        display.addEventListener('input', (event) => {
            valueProperty.set.call(field, parseNumber(display.value));
            updateValidity(field);
            event.stopPropagation();
            field.dispatchEvent(new Event('input', { bubbles: true }));
        });
        display.addEventListener('change', (event) => {
            valueProperty.set.call(field, parseNumber(display.value));
            updateValidity(field);
            event.stopPropagation();
            field.dispatchEvent(new Event('change', { bubbles: true }));
        });
        display.addEventListener('blur', () => updateDisplay(field));

        const form = field.form;
        if (form && form.dataset.moneyResetBound !== 'true') {
            form.dataset.moneyResetBound = 'true';
            form.addEventListener('reset', () => {
                window.setTimeout(() => {
                    form.querySelectorAll('[data-money-initialized="true"]').forEach(updateDisplay);
                }, 0);
            });
        }
    }

    function scan(node) {
        if (!(node instanceof Element)) {
            return;
        }
        if (node.matches('input[type="number"]') && isMoneyField(node)) {
            initializeField(node);
        }
        node.querySelectorAll('input[type="number"]').forEach((field) => {
            if (isMoneyField(field)) {
                initializeField(field);
            }
        });
    }

    scan(document.documentElement);
    new MutationObserver((records) => {
        records.forEach((record) => {
            record.addedNodes.forEach(scan);
        });
    }).observe(document.body, { childList: true, subtree: true });
}());
