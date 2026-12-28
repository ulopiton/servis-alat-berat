import 'flowbite';
import * as XLSX from 'xlsx';
import Toast from './toast';
import './theme';

// Confirmation prompts use data-confirm instead of inline onsubmit, which the CSP blocks.
document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = form instanceof HTMLFormElement ? form.dataset.confirm : undefined;

    if (!message) {
        return;
    }

    if (form.dataset.confirmed) {
        delete form.dataset.confirmed;

        return;
    }

    event.preventDefault();

    const { submitter } = event;
    const dialog = document.getElementById('confirm-dialog');
    dialog.querySelector('[data-confirm-message]').textContent = message;
    dialog.returnValue = '';
    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'confirm') {
            form.dataset.confirmed = 'true';
            form.requestSubmit(submitter);
        }
    }, { once: true });
    dialog.showModal();
});

// Shared cancellation dialog (components/cancel-modal.blade.php).
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-cancel-open]');

    if (opener) {
        const dialog = document.getElementById(opener.dataset.cancelOpen);
        dialog.querySelector('[data-cancel-form]').action = opener.dataset.cancelAction;
        dialog.querySelector('[data-cancel-label]').textContent = opener.dataset.cancelLabel;
        dialog.querySelector('textarea').value = '';
        dialog.showModal();

        return;
    }

    if (event.target.closest('[data-cancel-close]')) {
        event.target.closest('dialog').close();
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form instanceof HTMLFormElement && form.hasAttribute('data-cancel-form') && !event.defaultPrevented) {
        form.querySelector('[type="submit"]').disabled = true;
    }
});

// Accounting approval bell (layouts/navhead.blade.php): polls the pending approvals summary.
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-approval-notifications]');

    if (!root) {
        return;
    }

    const badge = root.querySelector('[data-notification-count]');
    const list = root.querySelector('[data-notification-list]');
    const empty = root.querySelector('[data-notification-empty]');

    const render = ({ count, items, url }) => {
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.classList.toggle('hidden', count === 0);
        empty.classList.toggle('hidden', count > 0);
        list.replaceChildren(...items.map((item) => {
            const li = document.createElement('li');
            const link = document.createElement('a');
            const title = document.createElement('p');
            const meta = document.createElement('p');

            link.href = url;
            link.className = 'block px-4 py-3 hover:bg-gray-50';
            title.className = 'text-sm font-medium text-gray-900';
            title.textContent = `${item.wo_number} menunggu approval`;
            meta.className = 'text-xs text-gray-500';
            meta.textContent = `${item.vehicle} · ${item.submitted_at}`;
            link.append(title, meta);
            li.append(link);

            return li;
        }));
    };

    const refresh = async () => {
        try {
            const response = await fetch(root.dataset.endpoint, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (response.ok) {
                render(await response.json());
            }
        } catch {
            // Keep the last known count when the network is unavailable.
        }
    };

    refresh();
    setInterval(() => {
        if (!document.hidden) {
            refresh();
        }
    }, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            refresh();
        }
    });
});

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
        const appendSerialRow = () => {
            if (!entries || !template) return;
            const currentEntries = entries.querySelectorAll('[data-serial-entry]');
            if (currentEntries.length >= 100) return;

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
        };
        const updateSerialEntryVisibility = () => {
            const enabled = Boolean(serializedToggle?.checked);
            serialEntrySection?.classList.toggle('hidden', !enabled);
            serialEntrySection?.querySelectorAll('input').forEach((input) => {
                input.disabled = !enabled;
            });
            if (enabled && entries && entries.querySelectorAll('[data-serial-entry]').length === 0) {
                appendSerialRow();
            }
        };

        serializedToggle?.addEventListener('change', updateSerialEntryVisibility);
        updateSerialEntryVisibility();

        if (!entries || !template || !addButton) {
            return;
        }

        addButton.addEventListener('click', appendSerialRow);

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

    document.querySelectorAll('[data-masterdata-import]').forEach((modal) => {
        const columns = JSON.parse(modal.dataset.columns || '[]');
        const fileInput = modal.querySelector('[data-import-file]');
        const dropzone = modal.querySelector('[data-import-dropzone]');
        const fileInfo = modal.querySelector('[data-import-file-info]');
        const previewSection = modal.querySelector('[data-import-preview-section]');
        const previewHead = modal.querySelector('[data-import-preview-head]');
        const previewBody = modal.querySelector('[data-import-preview-body]');
        const headerStatus = modal.querySelector('[data-import-header-status]');
        const summary = modal.querySelector('[data-import-summary]');
        const errorsBox = modal.querySelector('[data-import-errors]');
        const submitButton = modal.querySelector('[data-import-submit]');
        const submitLabel = modal.querySelector('[data-import-submit-label]');
        const spinner = modal.querySelector('[data-import-spinner]');
        const status = modal.querySelector('[data-import-status]');
        const result = modal.querySelector('[data-import-result]');
        const badges = modal.querySelector('[data-import-badges]');
        let selectedFile = null;
        let parsedRows = [];
        let parsedRowNumbers = [];
        let fileRows = [];
        let fileErrors = [];
        let headersValid = false;
        let importing = false;

        const normalize = (value) => String(value ?? '').trim().toLocaleLowerCase();
        const escapeText = (value) => String(value ?? '');
        const resetPreview = () => {
            previewSection.classList.add('hidden');
            previewHead.replaceChildren();
            previewBody.replaceChildren();
            summary.replaceChildren();
            errorsBox.replaceChildren();
            headerStatus.textContent = '';
            fileRows = [];
            parsedRows = [];
            parsedRowNumbers = [];
            fileErrors = [];
            headersValid = false;
            submitButton.disabled = true;
            submitLabel.textContent = 'Import 0 Data';
        };
        const updateBadges = () => {
            badges.replaceChildren();
            for (const column of columns) {
                const badge = document.createElement('span');
                badge.className = `rounded-full px-2.5 py-1 text-xs font-medium ${column.required ? 'bg-red-50 text-red-700' : 'bg-gray-100 text-gray-700'}`;
                badge.textContent = `${column.required ? 'Wajib' : 'Opsional'} · ${column.label || column.key}`;
                badges.append(badge);
            }
        };
        const cellValue = (value, column) => {
            if (value === null || value === undefined) return '';
            if ((column.emptyValues || []).some((emptyValue) => normalize(emptyValue) === normalize(value))) return '';
            if (column.type === 'string') return String(value).trim();
            if (column.type === 'number') {
                if (String(value).trim() === '') return '';
                const parsed = Number(value);
                if (!Number.isFinite(parsed)) throw new Error(`${column.label} harus berupa angka.`);
                return parsed;
            }
            if (column.type === 'date') {
                if (String(value).trim() === '') return '';
                const date = value instanceof Date ? value : new Date(value);
                if (Number.isNaN(date.getTime())) throw new Error(`${column.label} harus berupa tanggal yang valid.`);
                return date.toISOString().slice(0, 10);
            }
            if (column.type === 'boolean') {
                if (String(value).trim() === '') return '';
                if (typeof value === 'boolean') return value;
                const normalized = normalize(value);
                if (['true', '1', 'yes', 'ya', 'aktif'].includes(normalized)) return true;
                if (['false', '0', 'no', 'tidak', 'nonaktif'].includes(normalized)) return false;
                throw new Error(`${column.label} harus bernilai true/false, ya/tidak, atau 1/0.`);
            }
            return String(value).trim();
        };
        const updatePreview = () => {
            const rows = fileRows;
            resetPreview();
            fileRows = rows;
            if (!selectedFile || !fileRows.length) return;
            previewSection.classList.remove('hidden');
            const columnCandidates = (column) => [column.key, column.label, ...(column.aliases || [])]
                .map(normalize)
                .filter(Boolean);
            const headerRowIndex = fileRows.slice(0, 15).reduce((bestIndex, row, index, candidates) => {
                const normalizedHeaders = new Set(row.map(normalize).filter(Boolean));
                const matches = columns.reduce((count, column) => count + Number(
                    columnCandidates(column).some((candidate) => normalizedHeaders.has(candidate)),
                ), 0);
                const bestHeaders = new Set((candidates[bestIndex] || []).map(normalize).filter(Boolean));
                const bestMatches = columns.reduce((count, column) => count + Number(
                    columnCandidates(column).some((candidate) => bestHeaders.has(candidate)),
                ), 0);
                return matches > bestMatches ? index : bestIndex;
            }, 0);
            const headers = fileRows[headerRowIndex].map((header) => String(header ?? '').trim());
            const headerMap = new Map();
            headers.forEach((header, index) => {
                const key = normalize(header);
                if (!headerMap.has(key)) headerMap.set(key, []);
                headerMap.get(key).push(index);
            });
            const mapping = new Map();
            const missing = [];
            const duplicates = [];
            for (const column of columns) {
                const candidates = columnCandidates(column);
                const candidateIndices = [...new Set(candidates.flatMap((candidate) => headerMap.get(candidate) || []))];
                if (candidateIndices.length > 1) {
                    duplicates.push(column.label || column.key);
                } else if (candidateIndices.length === 0) {
                    if (column.required) missing.push(column);
                } else {
                    mapping.set(column.key, candidateIndices[0]);
                }
            }
            headersValid = missing.length === 0 && duplicates.length === 0;
            const warnings = [];
            if (missing.length) warnings.push(`Kolom wajib hilang: ${missing.map((column) => column.label || column.key).join(', ')}.`);
            if (duplicates.length) warnings.push(`Header kolom ambigu: ${duplicates.join(', ')}.`);
            const matchedCount = mapping.size;
            headerStatus.className = `text-xs ${headersValid ? 'text-teal-700' : 'font-semibold text-red-700'}`;
            headerStatus.textContent = headersValid
                ? `${matchedCount}/${columns.length} kolom dikenali.`
                : warnings.join(' ');
            status.textContent = `Header ditemukan pada baris ${headerRowIndex + 1}. File berisi ${Math.max(0, fileRows.length - headerRowIndex - 1)} baris setelah header.`;

            const dataRows = fileRows.slice(headerRowIndex + 1)
                .map((cells, index) => ({ cells, excelRow: headerRowIndex + index + 2 }))
                .filter(({ cells }) => cells.some((value) => String(value ?? '').trim() !== ''));
            const normalizedRows = [];
            const rowMessages = [];
            dataRows.forEach(({ cells, excelRow }) => {
                const record = {};
                const messages = [];
                for (const column of columns) {
                    const sourceIndex = mapping.get(column.key);
                    const rawValue = sourceIndex === undefined ? '' : cells[sourceIndex];
                    try {
                        const value = cellValue(rawValue, column);
                        record[column.key] = value;
                    } catch (error) {
                        record[column.key] = '';
                        messages.push(error.message);
                    }
                }
                for (const column of columns) {
                    const required = column.required || (
                        column.requiredWhen && record[column.requiredWhen.key] === column.requiredWhen.value
                    );
                    const value = record[column.key];
                    if (required && (value === '' || value === null || value === undefined)) {
                        messages.push(`${column.label || column.key} wajib diisi.`);
                    }
                }
                normalizedRows.push(record);
                rowMessages.push(messages);
                parsedRowNumbers.push(excelRow);
                if (messages.length) fileErrors.push({ row: excelRow, messages });
            });
            parsedRows = normalizedRows;

            const headerRow = document.createElement('tr');
            for (const column of columns) {
                const th = document.createElement('th');
                th.className = 'whitespace-nowrap px-3 py-2';
                th.textContent = column.label || column.key;
                headerRow.append(th);
            }
            const errorTh = document.createElement('th');
            errorTh.className = 'whitespace-nowrap px-3 py-2';
            errorTh.textContent = 'Status baris';
            headerRow.append(errorTh);
            previewHead.append(headerRow);

            const previewLimit = 15;
            normalizedRows.slice(0, previewLimit).forEach((record, index) => {
                const tr = document.createElement('tr');
                if (rowMessages[index].length) tr.className = 'bg-red-50';
                for (const column of columns) {
                    const td = document.createElement('td');
                    td.className = 'max-w-64 whitespace-nowrap px-3 py-2';
                    td.textContent = escapeText(record[column.key]);
                    tr.append(td);
                }
                const statusCell = document.createElement('td');
                statusCell.className = `min-w-56 px-3 py-2 ${rowMessages[index].length ? 'text-red-700' : 'text-teal-700'}`;
                statusCell.textContent = rowMessages[index].length ? rowMessages[index].join(' ') : 'Valid';
                tr.append(statusCell);
                previewBody.append(tr);
            });
            if (normalizedRows.length > previewLimit) {
                modal.querySelector('[data-import-preview-note]').textContent = `Menampilkan ${previewLimit} dari ${normalizedRows.length} baris. Validasi diterapkan ke seluruh baris.`;
            } else {
                modal.querySelector('[data-import-preview-note]').textContent = `Seluruh ${normalizedRows.length} baris ditampilkan.`;
            }
            summary.innerHTML = `<span>Total baris: <strong>${normalizedRows.length}</strong></span><span>Valid: <strong class="text-teal-700">${normalizedRows.length - fileErrors.length}</strong></span><span>Error: <strong class="text-red-700">${fileErrors.length + (headersValid ? 0 : 1)}</strong></span>`;
            warnings.forEach((message) => {
                const p = document.createElement('p');
                p.textContent = message;
                errorsBox.append(p);
            });
            fileErrors.slice(0, 25).forEach((error) => {
                const p = document.createElement('p');
                p.textContent = `Baris ${error.row}: ${error.messages.join(' ')}`;
                errorsBox.append(p);
            });
            if (fileErrors.length > 25) {
                const p = document.createElement('p');
                p.textContent = `Dan ${fileErrors.length - 25} error lainnya.`;
                errorsBox.append(p);
            }
            const valid = headersValid && normalizedRows.length > 0 && fileErrors.length === 0;
            submitButton.disabled = !valid;
            submitLabel.textContent = `Import ${valid ? normalizedRows.length : 0} Data`;
        };
        const readFile = async (file) => {
            resetPreview();
            result.textContent = '';
            if (!file) return;
            const extension = file.name.split('.').pop()?.toLowerCase();
            if (!['xlsx', 'xls', 'csv'].includes(extension) || file.size > 10 * 1024 * 1024) {
                selectedFile = null;
                status.textContent = '';
                Toast.error(file.size > 10 * 1024 * 1024 ? 'Ukuran file maksimal 10 MB.' : 'Format file harus .xlsx, .xls, atau .csv.');
                fileInfo.classList.add('hidden');
                return;
            }
            selectedFile = file;
            fileInfo.textContent = `${file.name} · ${(file.size / 1024).toFixed(1)} KB`;
            fileInfo.classList.remove('hidden');
            modal.querySelector('[data-import-change]').classList.remove('hidden');
            modal.querySelector('[data-import-remove]').classList.remove('hidden');
            status.textContent = 'Membaca file…';
            try {
                const bytes = await file.arrayBuffer();
                const workbook = XLSX.read(bytes, {
                    type: 'array',
                    cellDates: true,
                    dense: true,
                    sheets: 0,
                    sheetStubs: true,
                    cellText: true,
                    bookVBA: false,
                    bookImages: false,
                    props: false,
                    thrift: 0,
                });
                const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                if (!firstSheet) throw new Error('File tidak memiliki lembar kerja.');
                fileRows = XLSX.utils.sheet_to_json(firstSheet, { header: 1, raw: false, defval: '' });
                if (fileRows.length < 2) throw new Error('File harus memiliki header dan minimal satu baris data.');
                status.textContent = `File terbaca: ${fileRows.length} baris. Mencari header...`;
                updatePreview();
            } catch (error) {
                resetPreview();
                status.textContent = '';
                Toast.error(error.message || 'File tidak dapat dibaca.');
            }
        };
        const resetModal = () => {
            selectedFile = null;
            fileInput.value = '';
            fileInfo.textContent = '';
            fileInfo.classList.add('hidden');
            modal.querySelector('[data-import-change]').classList.add('hidden');
            modal.querySelector('[data-import-remove]').classList.add('hidden');
            status.textContent = '';
            result.textContent = '';
            resetPreview();
        };

        updateBadges();
        modal.addEventListener('cancel', (event) => event.preventDefault());
        modal.addEventListener('click', (event) => {
            if (event.target === modal) event.preventDefault();
        });
        modal.querySelectorAll('[data-import-close], [data-import-cancel]').forEach((button) => {
            button.addEventListener('click', () => { if (!importing) modal.close(); });
        });
        modal.addEventListener('close', resetModal);
        document.querySelectorAll(`[data-import-open="${modal.id}"]`).forEach((button) => button.addEventListener('click', () => modal.showModal()));
        modal.querySelector('[data-import-template]').addEventListener('click', () => {
            window.location.assign(modal.dataset.endpoint.replace(/\/import$/, '/template'));
        });
        dropzone.addEventListener('click', () => fileInput.click());
        dropzone.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); fileInput.click(); }
        });
        fileInput.addEventListener('change', () => readFile(fileInput.files?.[0]));
        modal.querySelector('[data-import-change]').addEventListener('click', () => fileInput.click());
        modal.querySelector('[data-import-remove]').addEventListener('click', resetModal);
        ['dragenter', 'dragover'].forEach((eventName) => dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropzone.classList.add('border-teal-600', 'bg-teal-50');
        }));
        ['dragleave', 'drop'].forEach((eventName) => dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropzone.classList.remove('border-teal-600', 'bg-teal-50');
        }));
        dropzone.addEventListener('drop', (event) => readFile(event.dataTransfer?.files?.[0]));
        submitButton.addEventListener('click', async () => {
            if (submitButton.disabled || importing) return;
            importing = true;
            submitButton.disabled = true;
            spinner.classList.remove('hidden');
            submitLabel.textContent = 'Mengimpor…';
            result.className = 'text-sm text-gray-600';
            result.textContent = 'Mengirim data…';
            try {
                const response = await fetch(modal.dataset.endpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ columns: columns.map((column) => column.key), rows: parsedRows, row_numbers: parsedRowNumbers }),
                });
                const payload = await response.json();
                if (!response.ok) {
                    const messages = payload.errors ? Object.values(payload.errors).flat() : [payload.message || 'Impor gagal.'];
                    throw new Error(messages.join(' '));
                }
                result.textContent = '';
                Toast.success(payload.message || `${payload.imported} data berhasil diimpor.`);
                setTimeout(() => window.location.reload(), Toast.settings().duration);
            } catch (error) {
                result.textContent = '';
                Toast.error(error.message || 'Impor gagal. Periksa data dan coba lagi.');
                submitButton.disabled = false;
                submitLabel.textContent = `Import ${parsedRows.length} Data`;
            } finally {
                importing = false;
                spinner.classList.add('hidden');
            }
        });
    });
});
