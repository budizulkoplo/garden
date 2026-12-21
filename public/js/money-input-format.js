(function () {
    const numberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const integerFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const valueProperty = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    const disabledProperty = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'disabled');
    const customValidityMethod = HTMLInputElement.prototype.setCustomValidity;
    const moneyFieldNames = new Set([
        'amount', 'amount_received', 'cash_received', 'discount', 'material_talangan',
        'down_payment', 'estimated_price', 'selling_price', 'cost_price', 'latest_purchase_price',
        'unit_price', 'base_salary', 'tenure_allowance', 'communication_allowance',
        'transport_allowance', 'meal_allowance', 'insurance_allowance', 'position_allowance',
        'insurance_deduction', 'overtime_amount', 'other_additions', 'loan_deduction',
        'zakat_deduction', 'other_deductions', 'nominal', 'ppn', 'diskon', 'nilai_residu',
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

    function parseEditableNumber(value, groupingHint) {
        const text = String(value ?? '').trim().replace(/[^\d,.\-+]/g, '');
        if (!text || text === '-' || text === '+') {
            return {
                value: '',
                formattedValue: text,
                decimalIndex: -1,
            };
        }

        const sign = text.startsWith('-') ? '-' : '';
        const signOffset = sign || text.startsWith('+') ? 1 : 0;
        const unsigned = text.replace(/[+-]/g, '');
        let decimalIndex = -1;

        if (unsigned.includes(',')) {
            decimalIndex = unsigned.lastIndexOf(',');
        } else {
            const lastDot = unsigned.lastIndexOf('.');
            if (lastDot >= 0) {
                const fractionLength = unsigned.length - lastDot - 1;
                const grouped = /^\d{1,3}(?:\.\d{3})+$/.test(unsigned)
                    || fractionLength > 3
                    || (groupingHint && !unsigned.includes(','));
                if (!grouped) {
                    decimalIndex = lastDot;
                }
            }
        }

        const inputDecimalIndex = decimalIndex < 0 ? -1 : decimalIndex + signOffset;
        const integerText = decimalIndex < 0 ? unsigned : unsigned.slice(0, decimalIndex);
        const integerDigits = integerText.replace(/\D/g, '');
        const fractionDigits = decimalIndex < 0 ? '' : unsigned.slice(decimalIndex + 1).replace(/\D/g, '');
        const normalizedInteger = integerDigits || (decimalIndex >= 0 ? '0' : '');

        if (!normalizedInteger && !fractionDigits) {
            return {
                value: '',
                formattedValue: sign,
                decimalIndex: inputDecimalIndex,
            };
        }

        const integerValue = Number(`${sign}${normalizedInteger || '0'}`);
        const formattedInteger = Number.isFinite(integerValue)
            ? integerFormatter.format(integerValue)
            : `${sign}${integerDigits}`;

        return {
            value: `${sign}${normalizedInteger || '0'}${fractionDigits ? `.${fractionDigits}` : ''}`,
            formattedValue: `${formattedInteger}${decimalIndex >= 0 ? `,${fractionDigits}` : ''}`,
            decimalIndex: inputDecimalIndex,
        };
    }

    function formatNumber(value) {
        if (value === '' || value === null || value === undefined) {
            return '';
        }
        const number = Number(value);
        return Number.isFinite(number) ? numberFormatter.format(number) : '';
    }

    function digitsBefore(value, position) {
        return (value.slice(0, position).match(/\d/g) || []).length;
    }

    function positionAfterDigits(value, digitCount) {
        if (digitCount <= 0) {
            return 0;
        }

        let seen = 0;
        for (let index = 0; index < value.length; index += 1) {
            if (/\d/.test(value[index]) && ++seen === digitCount) {
                return index + 1;
            }
        }
        return value.length;
    }

    function mapCaret(value, position, parsed) {
        if (parsed.decimalIndex >= 0 && position > parsed.decimalIndex) {
            const decimalPosition = parsed.formattedValue.indexOf(',');
            if (decimalPosition >= 0) {
                return decimalPosition + 1 + digitsBefore(value.slice(parsed.decimalIndex + 1), position - parsed.decimalIndex - 1);
            }
        }

        return positionAfterDigits(parsed.formattedValue, digitsBefore(value, position));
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
        display.value = formatNumber(rawValue);
        display._lastFormattedValue = display.value;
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
        display._lastFormattedValue = display.value;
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

        function syncDisplayValue(event) {
            const inputValue = display.value;
            const selectionStart = display.selectionStart ?? inputValue.length;
            const selectionEnd = display.selectionEnd ?? selectionStart;
            const previousValue = display._lastFormattedValue || '';
            const groupingHint = /^\d{1,3}(?:\.\d{3})+$/.test(previousValue.replace(/^-/, ''));
            const parsed = parseEditableNumber(inputValue, groupingHint);
            valueProperty.set.call(field, parsed.value);
            display.value = parsed.formattedValue;
            display._lastFormattedValue = display.value;
            display.setSelectionRange(
                mapCaret(inputValue, selectionStart, parsed),
                mapCaret(inputValue, selectionEnd, parsed)
            );
            updateValidity(field);
            event.stopPropagation();
            field.dispatchEvent(new Event(event.type, { bubbles: true }));
        }

        display.addEventListener('input', syncDisplayValue);
        display.addEventListener('change', (event) => {
            syncDisplayValue(event);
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
