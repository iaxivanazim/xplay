<script>
    window.TabConfigManager = window.TabConfigManager || (function () {
        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function showAlert(alertEl, message, isSuccess = true) {
            if (!alertEl) return;
            alertEl.className = 'alert border-0 py-2 px-3 small mb-3';
            alertEl.style.background = isSuccess ? '#0f2e1a' : '#2e1010';
            alertEl.style.color = isSuccess ? '#6fcf97' : '#eb5757';
            alertEl.innerHTML = `<i class="bi ${isSuccess ? 'bi-check-circle' : 'bi-exclamation-triangle-fill'} me-1"></i>${escapeHtml(message)}`;
        }

        function hideAlert(alertEl) {
            if (alertEl) alertEl.classList.add('d-none');
        }

        function renderConfigs(opts) {
            const {
                listEl,
                countBadge,
                selectEl,
                headerEl,
                assignedConfigs,
                primaryConfigId,
                primaryConfigName,
                itemBg = '#09131d',
                borderColor = '#1a2f47',
                showLimits = true,
                readOnly = false,
            } = opts;

            if (headerEl && primaryConfigName !== undefined) {
                headerEl.innerText = `Config: ${primaryConfigName || 'None'}`;
            }

            const configs = Array.isArray(assignedConfigs) ? assignedConfigs : [];
            if (countBadge) {
                countBadge.textContent = configs.length;
            }

            if (selectEl) {
                const assignedMap = new Map(configs.map(c => [String(c.id), c]));
                let firstUnassignedValue = '';
                Array.from(selectEl.options).forEach(opt => {
                    if (!opt.value) return;
                    const baseLabel = opt.dataset.baseLabel || opt.textContent;
                    const match = assignedMap.get(String(opt.value));
                    if (match) {
                        const tag = (match.is_primary || String(match.id) === String(primaryConfigId)) ? '[Primary]' : '[Assigned]';
                        opt.textContent = `${baseLabel} ${tag}`;
                    } else {
                        opt.textContent = baseLabel;
                        if (!firstUnassignedValue) {
                            firstUnassignedValue = opt.value;
                        }
                    }
                });
                selectEl.value = firstUnassignedValue || '';
            }

            if (!listEl) return;
            if (configs.length === 0) {
                listEl.innerHTML = '<div class="text-secondary small fst-italic p-2">No game configurations assigned to this tab.</div>';
                return;
            }

            listEl.innerHTML = configs.map(cfg => {
                const isPrimary = Boolean(cfg.is_primary) || (primaryConfigId && String(cfg.id) === String(primaryConfigId));
                const limitsText = (showLimits && (cfg.min_bet || cfg.max_bet))
                    ? ` &bull; Limits: ${escapeHtml(cfg.min_bet ?? '—')} to ${escapeHtml(cfg.max_bet ?? '—')}`
                    : '';
                const inactiveBadge = cfg.is_active === false
                    ? '<span class="badge bg-secondary ms-1" style="font-size:10px;">Inactive</span>'
                    : '';

                const actionButtons = isPrimary
                    ? `<button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Primary game config cannot be unassigned. At least one game config must remain assigned.">
                           <i class="bi bi-lock-fill me-1"></i>Primary (Locked)
                       </button>`
                    : (readOnly
                        ? ''
                        : `<div class="d-flex align-items-center gap-1 flex-shrink-0">
                               <button type="button" class="btn btn-sm btn-outline-warning set-primary-config-btn" data-config-id="${cfg.id}" title="Set as Primary Game Config">
                                   <i class="bi bi-star me-1"></i>Set Primary
                               </button>
                               <button type="button" class="btn btn-sm btn-outline-danger unassign-config-btn" data-config-id="${cfg.id}" title="Unassign this game config from tab">
                                   <i class="bi bi-trash me-1"></i>Unassign
                               </button>
                           </div>`);

                return `
                    <div class="d-flex justify-content-between align-items-center gap-2 p-2 rounded"
                         style="background:${itemBg}; border:1px solid ${isPrimary ? '#f59e0b' : borderColor};">
                        <div class="min-w-0">
                            <div class="text-white fw-semibold small text-truncate">
                                ${escapeHtml(cfg.name)}
                                ${isPrimary ? '<span class="badge bg-warning text-dark ms-1" style="font-size:10px;">Primary</span>' : ''}
                                ${inactiveBadge}
                            </div>
                            <div class="text-secondary" style="font-size:11px;">
                                ${escapeHtml(cfg.game || 'Game')}${limitsText}
                            </div>
                        </div>
                        ${actionButtons}
                    </div>
                `;
            }).join('');
        }

        function postAction({ url, payload, triggerBtn = null, alertEl = null, onUpdate = null }) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            if (triggerBtn) triggerBtn.disabled = true;

            return fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            })
            .then(async res => ({ ok: res.ok, data: await res.json().catch(() => ({})) }))
            .then(({ ok, data }) => {
                if (data.assigned_configs && typeof onUpdate === 'function') {
                    onUpdate(data);
                }
                showAlert(alertEl, data.message || (ok ? 'Updated successfully.' : 'Action failed.'), ok && data.success !== false);
                return { ok, data };
            })
            .catch(() => {
                showAlert(alertEl, 'Network error while updating tab configuration.', false);
            })
            .finally(() => {
                if (triggerBtn) triggerBtn.disabled = false;
            });
        }

        return {
            escapeHtml,
            showAlert,
            hideAlert,
            renderConfigs,
            postAction,
        };
    })();
</script>
