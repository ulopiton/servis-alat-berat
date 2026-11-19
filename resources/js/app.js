import 'flowbite';

document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-toggle-password]');

        if (!button) {
            return;
        }

        const field = document.getElementById(button.dataset.togglePassword);

        if (!field) {
            return;
        }

        const showPassword = field.type === 'password';
        field.type = showPassword ? 'text' : 'password';
        button.textContent = showPassword ? 'Sembunyikan' : 'Tampilkan';
        button.setAttribute('aria-pressed', String(showPassword));
    });

    document.querySelectorAll('[data-modal-reset-form]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modal = document.getElementById(trigger.dataset.modalResetForm);
            const form = modal?.querySelector('form[data-reset-on-open]');

            if (!form) {
                return;
            }

            form.reset();
            form.querySelectorAll('input:not([type="hidden"]), textarea').forEach((field) => {
                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = false;
                } else {
                    field.value = '';
                }
            });
            form.querySelectorAll('select').forEach((field) => {
                field.selectedIndex = 0;
            });
            form.querySelectorAll('.text-red-600').forEach((error) => error.remove());
            form.querySelector('[data-serial-entries]')?.replaceChildren();
            form.querySelector('[data-serialized-toggle]')?.dispatchEvent(new Event('change', { bubbles: true }));
        }, true);
    });

    const formatLicensePlate = (value) => {
        const plate = value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 9);
        const match = plate.match(/^([A-Z]{1,2})(\d{0,4})([A-Z]{0,3})$/);

        if (!match) {
            return plate;
        }

        return [match[1], match[2], match[3]].filter(Boolean).join(' ');
    };

    document.querySelectorAll('[data-license-plate]').forEach((input) => {
        input.addEventListener('input', () => {
            const cursor = input.selectionStart ?? input.value.length;
            const charactersBeforeCursor = input.value.slice(0, cursor).replace(/[^A-Z0-9]/gi, '').length;

            input.value = formatLicensePlate(input.value);

            let nextCursor = 0;
            let charactersFound = 0;

            while (nextCursor < input.value.length && charactersFound < charactersBeforeCursor) {
                if (/[A-Z0-9]/i.test(input.value[nextCursor])) {
                    charactersFound++;
                }

                nextCursor++;
            }

            if (input.value[nextCursor] === ' ') {
                nextCursor++;
            }

            input.setSelectionRange(nextCursor, nextCursor);
        });
    });

    document.querySelectorAll('[data-item-form], [data-serial-form]').forEach((form) => {
        const entries = form.querySelector('[data-serial-entries]');
        const template = form.querySelector('[data-serial-row-template]');
        const addButton = form.querySelector('[data-add-serial-row]');
        const serializedToggle = form.querySelector('[data-serialized-toggle]');
        const serialEntrySection = form.querySelector('[data-serial-entry-section]');
        const updateSerialEntryVisibility = () => {
            const enabled = Boolean(serializedToggle?.checked);
            serialEntrySection?.classList.toggle('hidden', !enabled);
            serialEntrySection?.querySelectorAll('input').forEach((input) => {
                input.disabled = !enabled;
            });
        };

        serializedToggle?.addEventListener('change', updateSerialEntryVisibility);
        updateSerialEntryVisibility();

        if (!entries || !template || !addButton) {
            return;
        }

        addButton.addEventListener('click', () => {
            const currentEntries = entries.querySelectorAll('[data-serial-entry]');
            if (currentEntries.length >= 100) {
                return;
            }

            const index = Math.max(
                0,
                ...Array.from(currentEntries, (entry) => {
                    const match = entry.querySelector('[name]')?.name.match(/serials\[(\d+)\]/);
                    return match ? Number(match[1]) + 1 : 0;
                }),
            );
            const fragment = template.content.cloneNode(true);
            fragment.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replaceAll('__INDEX__', String(index));
                const field = input.name.endsWith('[serial_number]') ? 'serial-number' : 'serial-year';
                input.id = `${field}-${index}`;
                input.required = true;
            });
            fragment.querySelector('[data-serial-label]')?.setAttribute('for', `serial-number-${index}`);
            fragment.querySelector('[data-year-label]')?.setAttribute('for', `serial-year-${index}`);
            entries.append(fragment);
        });

        entries.addEventListener('click', (event) => {
            if (event.target.closest('[data-remove-serial-row]')) {
                event.target.closest('[data-serial-entry]').remove();
            }
        });
    });

    const movementItem = document.querySelector('[data-movement-item]');
    const movementType = document.querySelector('[data-movement-type]');
    const movementWorkOrder = document.querySelector('[data-movement-work-order]');
    const workOrderFields = document.querySelector('[data-work-order-fields]');
    const serializedIncomingHelp = document.querySelector('[data-serialized-incoming-help]');
    const serializedItem = document.querySelector('[data-item-serialized]');

    document.querySelectorAll('[data-movement-type-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (!movementType) {
                return;
            }

            movementType.value = trigger.dataset.movementTypeTrigger;
            movementType.dispatchEvent(new Event('change', { bubbles: true }));
        }, true);
    });

    if (movementType) {
        const updateMovementFields = () => {
            const requiresWorkOrder = movementType.value === 'out' || movementType.value === 'returned';
            const isSerialized = movementItem
                ? movementItem.selectedOptions[0]?.dataset.serialized === '1'
                : serializedItem?.value === '1';
            const isSerializedIncoming = isSerialized && movementType.value === 'in';

            workOrderFields?.classList.toggle('hidden', !requiresWorkOrder);
            if (movementWorkOrder) {
                movementWorkOrder.required = requiresWorkOrder;
                if (!requiresWorkOrder) {
                    movementWorkOrder.value = '';
                }
            }
            serializedIncomingHelp?.classList.toggle('hidden', !isSerializedIncoming);
        };

        movementItem?.addEventListener('change', updateMovementFields);
        movementType.addEventListener('change', updateMovementFields);
        updateMovementFields();
    }

    document.querySelectorAll('[data-add-request-job]').forEach((button) => {
        const form = button.closest('form');
        const rows = form?.querySelector('[data-request-job-rows]');
        const template = form?.querySelector('[data-request-job-template]');

        if (!rows || !template) {
            return;
        }

        button.addEventListener('click', () => {
            const row = template.content.cloneNode(true);
            rows.append(row);
            rows.lastElementChild?.querySelector('input')?.focus();
        });
    });

    document.querySelectorAll('[data-add-request-item]').forEach((button) => {
        const form = button.closest('form');
        const rows = form?.querySelector('[data-request-item-rows]');
        const template = form?.querySelector('[data-request-item-template]');

        if (!rows || !template) {
            return;
        }

        let nextIndex = Math.max(0, ...Array.from(rows.querySelectorAll('[name]'), (field) => {
            const match = field.name.match(/^items\[(\d+)\]/);
            return match ? Number(match[1]) + 1 : 0;
        }));

        button.addEventListener('click', () => {
            const row = template.content.cloneNode(true);
            const index = nextIndex++;
            row.querySelector('[data-item-code]').name = `items[${index}][code_item]`;
            row.querySelector('[data-item-qty]').name = `items[${index}][qty]`;
            rows.append(row);
            rows.lastElementChild?.querySelector('select')?.focus();
        });
    });

    document.querySelectorAll('[data-request-job-rows], [data-request-item-rows]').forEach((rows) => {
        rows.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const removeButton = event.target.closest('[data-remove-request-row]');
            removeButton?.closest('[data-request-row]')?.remove();
        });
    });
});
