document.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar drawer controls with focus management & scroll lock
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('mobile-menu-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');

    const closeSidebar = (restoreFocus = false) => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.body.classList.remove('is-drawer-open');
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus) {
                openBtn.focus();
            }
        }
    };

    const accountMenu = document.querySelector('[data-account-menu]');
    const accountTrigger = accountMenu ? accountMenu.querySelector('.account-trigger') : null;
    const accountPanel = accountMenu ? accountMenu.querySelector('.account-dropdown') : null;

    const closeAccountMenu = (restoreFocus = false) => {
        if (!accountMenu || !accountTrigger || !accountPanel || accountPanel.hidden) return;
        accountPanel.hidden = true;
        accountMenu.classList.remove('is-open');
        accountTrigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus) {
            accountTrigger.focus();
        }
    };

    const toggleAccountMenu = () => {
        if (!accountMenu || !accountTrigger || !accountPanel) return;
        const willOpen = accountPanel.hidden;
        accountPanel.hidden = !willOpen;
        accountMenu.classList.toggle('is-open', willOpen);
        accountTrigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    };

    if (accountTrigger && accountPanel) {
        accountTrigger.addEventListener('click', (event) => {
            event.stopPropagation();
            toggleAccountMenu();
        });

        document.addEventListener('click', (event) => {
            if (!accountMenu.contains(event.target)) {
                closeAccountMenu(false);
            }
        });
    }

    const openSidebar = () => {
        if (!sidebar || !backdrop) return;
        closeAccountMenu(false);
        sidebar.classList.add('is-open');
        backdrop.classList.add('is-open');
        document.body.classList.add('is-drawer-open');
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'true');
        }
        if (closeBtn) {
            closeBtn.focus();
        }
    };

    if (openBtn) {
        openBtn.addEventListener('click', openSidebar);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', () => closeSidebar(true));
    }

    if (backdrop) {
        backdrop.addEventListener('click', () => closeSidebar(true));
    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (accountPanel && !accountPanel.hidden) {
            closeAccountMenu(true);
            return;
        }
        if (sidebar && sidebar.classList.contains('is-open')) {
            closeSidebar(true);
        }
    });

    // Confirmation prompt for guarded destructive actions (delete/cancel)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Password visibility toggle
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        const showLabel = button.getAttribute('data-label-show') || 'Show';
        const hideLabel = button.getAttribute('data-label-hide') || 'Hide';

        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            button.textContent = isHidden ? hideLabel : showLabel;
            button.setAttribute('aria-label', isHidden ? hideLabel : showLabel);
        });
    });

    // Dismissible flash alerts
    document.querySelectorAll('[data-dismiss-alert]').forEach((button) => {
        button.addEventListener('click', () => {
            const alert = button.closest('.alert');
            if (alert) {
                alert.remove();
            }
        });
    });

    // Live receipt discrepancy calculation on Stock Distribution confirm form
    document.querySelectorAll('[data-recv-qty]').forEach((input) => {
        const updateRowDiff = () => {
            const row = input.closest('tr');
            if (!row) return;
            const diffEl = row.querySelector('[data-recv-diff]');
            if (!diffEl) return;

            const sent = Number(input.getAttribute('data-sent') || 0);
            const received = Number(input.value === '' ? 0 : input.value);
            const diff = received - sent;

            diffEl.classList.remove('qty-negative', 'qty-positive', 'diff-zero');
            if (diff === 0) {
                diffEl.textContent = '0';
                diffEl.classList.add('diff-zero');
            } else if (diff < 0) {
                diffEl.textContent = String(diff);
                diffEl.classList.add('qty-negative');
            } else {
                diffEl.textContent = `+${diff}`;
                diffEl.classList.add('qty-positive');
            }
        };

        input.addEventListener('input', updateRowDiff);
        updateRowDiff();
    });

    // Multi-row line item repeater (Stock Receiving, Distribution, Opname)
    document.querySelectorAll('[data-item-repeater]').forEach((wrapper) => {
        const repeaterKey = wrapper.getAttribute('data-item-repeater');
        const tbody = wrapper.querySelector('[data-repeater-body]');
        const template = document.getElementById(`${repeaterKey}-row-template`);
        const form = wrapper.closest('form');
        const addBtn = form ? form.querySelector('[data-repeater-add]') : null;

        if (!tbody || !template) return;

        const readStockMap = (root) => {
            const mapEl = root ? root.querySelector('[data-stock-map]') : null;
            if (!mapEl) return {};
            try {
                return JSON.parse(mapEl.textContent || '{}');
            } catch {
                return {};
            }
        };

        const updateStockHints = () => {
            if (!form) return;

            const isDistribution = form.hasAttribute('data-distribution-form');
            const isOpname = form.hasAttribute('data-opname-form');
            if (!isDistribution && !isOpname) return;

            const sourceSelect = form.querySelector('[data-source-store]');
            if (!sourceSelect) return;

            const stockMap = readStockMap(form);
            const storeId = sourceSelect.value;
            const storeStock = stockMap[storeId] || {};

            tbody.querySelectorAll('[data-repeater-row]').forEach((row) => {
                const variantSelect = row.querySelector('[data-variant-select]');
                if (!variantSelect) return;

                if (isDistribution) {
                    const hint = row.querySelector('[data-stock-hint]');
                    if (!hint) return;

                    hint.classList.remove('is-empty', 'is-available');

                    if (!storeId || !variantSelect.value) {
                        hint.textContent = '—';
                        return;
                    }

                    const available = Number(storeStock[variantSelect.value] ?? 0);
                    hint.textContent = `${available} pairs`;
                    hint.classList.add(available > 0 ? 'is-available' : 'is-empty');
                }

                if (isOpname) {
                    const systemHint = row.querySelector('[data-system-hint]');
                    const diffHint = row.querySelector('[data-diff-hint]');
                    const physicalInput = row.querySelector('[data-physical-input]');
                    if (!systemHint || !diffHint || !physicalInput) return;

                    diffHint.classList.remove('is-empty', 'is-available', 'diff-zero');

                    if (!storeId || !variantSelect.value) {
                        systemHint.textContent = '—';
                        diffHint.textContent = '—';
                        return;
                    }

                    const systemQty = Number(storeStock[variantSelect.value] ?? 0);
                    const physicalQty = Number(physicalInput.value === '' ? 0 : physicalInput.value);
                    const diff = physicalQty - systemQty;

                    systemHint.textContent = `${systemQty}`;
                    diffHint.textContent = diff > 0 ? `+${diff}` : `${diff}`;
                    if (diff > 0) {
                        diffHint.classList.add('is-available');
                    } else if (diff < 0) {
                        diffHint.classList.add('is-empty');
                    } else {
                        diffHint.classList.add('diff-zero');
                    }
                }
            });
        };

        const reindexRows = () => {
            const rows = tbody.querySelectorAll('[data-repeater-row]');
            rows.forEach((row, index) => {
                row.querySelectorAll('[data-field]').forEach((input) => {
                    const field = input.getAttribute('data-field');
                    input.setAttribute('name', `items[${index}][${field}]`);
                });

                const removeBtn = row.querySelector('[data-repeater-remove]');
                if (removeBtn) {
                    removeBtn.disabled = rows.length <= 1;
                }
            });
            updateStockHints();
        };

        if (addBtn) {
            addBtn.addEventListener('click', () => {
                const nextIndex = tbody.querySelectorAll('[data-repeater-row]').length;
                const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
                const temp = document.createElement('tbody');
                temp.innerHTML = html.trim();
                const newRow = temp.firstElementChild;
                if (newRow) {
                    tbody.appendChild(newRow);
                    reindexRows();
                }
            });
        }

        tbody.addEventListener('click', (event) => {
            const removeBtn = event.target.closest('[data-repeater-remove]');
            if (!removeBtn) return;

            const rows = tbody.querySelectorAll('[data-repeater-row]');
            if (rows.length <= 1) return;

            const row = removeBtn.closest('[data-repeater-row]');
            if (row) {
                row.remove();
                reindexRows();
            }
        });

        tbody.addEventListener('change', (event) => {
            if (event.target.matches('[data-variant-select]')) {
                updateStockHints();
            }
        });

        tbody.addEventListener('input', (event) => {
            if (event.target.matches('[data-physical-input]')) {
                updateStockHints();
            }
        });

        if (form && (form.hasAttribute('data-distribution-form') || form.hasAttribute('data-opname-form'))) {
            const sourceSelect = form.querySelector('[data-source-store]');
            if (sourceSelect) {
                sourceSelect.addEventListener('change', updateStockHints);
            }
        }

        reindexRows();
    });

    // Live stock projection for Stock Adjustment form
    document.querySelectorAll('[data-adjustment-form]').forEach((form) => {
        const mapEl = form.querySelector('[data-stock-map]');
        const storeSelect = form.querySelector('[data-source-store]');
        const variantSelect = form.querySelector('[data-variant-select]');
        const directionSelect = form.querySelector('[data-adjustment-direction]');
        const qtyInput = form.querySelector('[data-adjustment-quantity]');
        const currentEl = form.querySelector('[data-preview-current]');
        const afterEl = form.querySelector('[data-preview-after]');

        if (!mapEl || !storeSelect || !variantSelect || !directionSelect || !qtyInput || !currentEl || !afterEl) {
            return;
        }

        let stockMap = {};
        try {
            stockMap = JSON.parse(mapEl.textContent || '{}');
        } catch {
            stockMap = {};
        }

        const updatePreview = () => {
            afterEl.classList.remove('qty-positive', 'qty-negative', 'diff-zero');

            const storeId = storeSelect.value;
            const variantId = variantSelect.value;
            if (!storeId || !variantId) {
                currentEl.textContent = '—';
                afterEl.textContent = '—';
                return;
            }

            const current = Number((stockMap[storeId] || {})[variantId] ?? 0);
            const qty = Math.max(0, Number(qtyInput.value || 0));
            const projected = directionSelect.value === 'decrease' ? current - qty : current + qty;

            currentEl.textContent = `${current} pairs`;
            afterEl.textContent = `${projected} pairs`;

            if (projected < 0) {
                afterEl.classList.add('qty-negative');
                afterEl.textContent = `${projected} pairs (not allowed)`;
            } else if (projected > current) {
                afterEl.classList.add('qty-positive');
            } else if (projected < current) {
                afterEl.classList.add('qty-negative');
            } else {
                afterEl.classList.add('diff-zero');
            }
        };

        storeSelect.addEventListener('change', updatePreview);
        variantSelect.addEventListener('change', updatePreview);
        directionSelect.addEventListener('change', updatePreview);
        qtyInput.addEventListener('input', updatePreview);
        updatePreview();
    });
});
