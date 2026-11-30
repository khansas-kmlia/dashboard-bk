<style>
    .print-editor-active [data-editable="true"] {
        outline: 1px dashed rgba(14, 165, 233, 0.45);
        outline-offset: 2px;
        border-radius: 3px;
        transition: outline-color 0.15s ease, background-color 0.15s ease;
    }

    .print-editor-active [data-editable="true"]:hover {
        background-color: rgba(224, 242, 254, 0.35);
    }

    .print-editor-active [data-editable="true"]:focus {
        outline: 2px solid #0284c7;
        background-color: rgba(224, 242, 254, 0.45);
    }

    @media print {
        .print-editor-active [data-editable="true"],
        .print-editor-active [data-editable="true"]:hover,
        .print-editor-active [data-editable="true"]:focus {
            outline: none !important;
            background-color: transparent !important;
        }
    }
</style>

<script>
    (function () {
        function getPrintSheetRoot() {
            return document.getElementById('official-print-sheet-root');
        }

        function setEditableState(enabled) {
            const root = getPrintSheetRoot();
            if (!root) {
                return;
            }

            root.classList.toggle('print-editor-active', enabled);

            root.querySelectorAll('[data-editable="true"]').forEach((el) => {
                if (enabled) {
                    el.setAttribute('contenteditable', 'true');
                    el.setAttribute('spellcheck', 'false');
                } else {
                    el.removeAttribute('contenteditable');
                }
            });

            const toggleBtn = document.getElementById('btn-toggle-print-editor');
            if (toggleBtn) {
                toggleBtn.setAttribute('data-editor-enabled', enabled ? '1' : '0');
                const label = toggleBtn.querySelector('[data-editor-toggle-label]');
                if (label) {
                    label.textContent = enabled ? 'Mode Edit: Aktif' : 'Mode Edit: Nonaktif';
                }
                toggleBtn.className = enabled
                    ? 'inline-flex items-center gap-1.5 rounded-xl bg-amber-50 border border-amber-300 px-3.5 py-2 text-xs font-bold text-amber-800 hover:bg-amber-100 transition-colors cursor-pointer'
                    : 'inline-flex items-center gap-1.5 rounded-xl bg-slate-100 border border-slate-300 px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer';
            }
        }

        window.togglePrintEditMode = function () {
            const toggleBtn = document.getElementById('btn-toggle-print-editor');
            const isEnabled = toggleBtn?.getAttribute('data-editor-enabled') === '1';
            setEditableState(!isEnabled);
        };

        window.collectEditedPrintFields = function () {
            const root = getPrintSheetRoot();
            const overrides = {};
            if (!root) {
                return overrides;
            }

            root.querySelectorAll('[data-doc-field]').forEach((el) => {
                const key = el.getAttribute('data-doc-field');
                if (key) {
                    overrides[key] = (el.innerText || el.textContent || '').trim();
                }
            });

            return overrides;
        };

        window.submitOfficialDocumentDownload = function (actionUrl, format, extraParams, csrfToken) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = actionUrl;
            form.style.display = 'none';

            const now = new Date();
            const payload = Object.assign({}, extraParams || {}, {
                _token: csrfToken,
                format: format,
                client_year: now.getFullYear(),
                client_month: now.getMonth() + 1,
                client_day: now.getDate(),
                overrides: JSON.stringify(window.collectEditedPrintFields()),
            });

            Object.entries(payload).forEach(([name, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value === null || value === undefined ? '' : String(value);
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
            setTimeout(() => form.remove(), 1000);
        };

        document.addEventListener('input', (event) => {
            const target = event.target;
            if (target && target.matches && target.matches('[data-editable="true"]')) {
                target.setAttribute('data-user-edited', 'true');
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            setEditableState(true);
        });
    })();
</script>
