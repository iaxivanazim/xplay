<script>
    (function () {
        const MAX_BOARD_GAMES = {
            BAC: {
                containerId: 'baccarat_settings',
                useFormula: false,
                ruleMap: {},
            },
            ROULETTE: {
                containerId: 'roulette_settings',
                useFormula: true,
                ruleMap: {
                    'STRAIGHT': 'line_straightup_max',
                    'SPLIT': 'limit_split_max',
                    'STREET': 'limit_trio_max',
                    'TRIO': 'limit_trio_max',
                    'CORNER': 'limit_corner_max',
                    'LINE': 'limit_6_numbers_max',
                    'COLUMN': 'limit_dozen_max',
                    'DOZEN': 'limit_dozen_max',
                    'RED': 'limit_18_numbers_max',
                    'BLACK': 'limit_18_numbers_max',
                    'EVEN': 'limit_18_numbers_max',
                    'ODD': 'limit_18_numbers_max',
                    'LOW': 'limit_18_numbers_max',
                    'HIGH': 'limit_18_numbers_max',
                },
            },
        };

        function getSectionElements(containerId) {
            const container = document.getElementById(containerId);
            if (!container || container.classList.contains('d-none')) return null;

            return {
                container,
                boardInput: container.querySelector('[data-max-board-input]'),
                totalDisplay: container.querySelector('[data-total-max-display]'),
                errorBox: container.querySelector('[data-max-board-error]'),
            };
        }

        function clearMaxBoardValidationUI(container) {
            if (!container) return;
            const boardInput = container.querySelector('[data-max-board-input]');
            const errorBox = container.querySelector('[data-max-board-error]');

            if (boardInput) {
                boardInput.classList.remove('is-invalid');
                boardInput.setCustomValidity('');
            }
            if (errorBox) {
                errorBox.classList.add('d-none');
                errorBox.classList.remove('d-block');
                errorBox.textContent = '';
            }
        }

        window.isBaccaratSettingsActive = function () {
            return getSectionElements(MAX_BOARD_GAMES.BAC.containerId) !== null;
        };

        window.getActiveMaxBoardConfig = function () {
            for (const [key, cfg] of Object.entries(MAX_BOARD_GAMES)) {
                const els = getSectionElements(cfg.containerId);
                if (els) {
                    return { key, ...cfg, ...els };
                }
            }
            return null;
        };

        window.getActiveFormulaConfig = window.getActiveMaxBoardConfig;

        window.highestLimitMaxForContainer = function (container) {
            if (!container || container.classList.contains('d-none')) return 0;

            let highest = 0;
            container.querySelectorAll('input[type="number"][name$="_max"]').forEach(input => {
                if (input.disabled) return;
                const val = parseFloat(input.value || '');
                if (!Number.isNaN(val)) {
                    highest = Math.max(highest, val);
                }
            });

            return Math.round(highest * 100) / 100;
        };

        window.calculateTotalMaximum80ForContainer = function (container, ruleMap) {
            if (!container || container.classList.contains('d-none') || !ruleMap || Object.keys(ruleMap).length === 0) {
                return 0;
            }

            let sum = 0;
            document.querySelectorAll('input[type="checkbox"][data-rule-position]').forEach(cb => {
                if (!cb.checked || cb.disabled) return;
                const pos = String(cb.getAttribute('data-rule-position') || '').toUpperCase();
                const limitInputName = ruleMap[pos];
                if (!limitInputName) return;

                const multInput = document.querySelector(`input[type="number"][data-bet-position="${pos}"]`);
                const maxInput = container.querySelector(`input[name="${limitInputName}"]`);

                const payout = parseFloat(multInput?.value || '0') || 0;
                const maxVal = parseFloat(maxInput?.value || '0') || 0;

                sum += (payout * maxVal);
            });

            return Math.round(sum * 0.8 * 100) / 100;
        };

        window.calculateRouletteTotalMaximum80 = function () {
            const rol = getSectionElements(MAX_BOARD_GAMES.ROULETTE.containerId);
            return rol ? window.calculateTotalMaximum80ForContainer(rol.container, MAX_BOARD_GAMES.ROULETTE.ruleMap) : 0;
        };

        window.validateMaxBoardBet = function () {
            // Reset inactive game sections so hidden inputs never retain stale validity state
            Object.values(MAX_BOARD_GAMES).forEach(cfg => {
                const container = document.getElementById(cfg.containerId);
                if (container && container.classList.contains('d-none')) {
                    clearMaxBoardValidationUI(container);
                }
            });

            const active = window.getActiveMaxBoardConfig();
            if (!active || !active.boardInput) {
                return true;
            }

            const formulaMin = active.useFormula
                ? window.calculateTotalMaximum80ForContainer(active.container, active.ruleMap)
                : 0;
            const limitMax = window.highestLimitMaxForContainer(active.container);
            const minRequired = Math.max(formulaMin, limitMax);

            if (active.totalDisplay) {
                active.totalDisplay.textContent = formulaMin.toFixed(2);
            }

            const raw = String(active.boardInput.value ?? '').trim();
            if (raw === '') {
                clearMaxBoardValidationUI(active.container);
                return true;
            }

            const entered = parseFloat(raw);
            if (Number.isNaN(entered) || entered + 0.0001 < minRequired) {
                const enteredText = Number.isNaN(entered) ? raw : entered.toFixed(2);
                const msg = active.useFormula && formulaMin >= limitMax
                    ? `Max Board Bet (${enteredText}) cannot be less than Total Maximum (80%) (${minRequired.toFixed(2)}).`
                    : `Max Board Bet (${enteredText}) cannot be less than any configured limit max value (${minRequired.toFixed(2)}).`;

                active.boardInput.classList.add('is-invalid');
                active.boardInput.setCustomValidity(msg);
                if (active.errorBox) {
                    active.errorBox.textContent = msg;
                    active.errorBox.classList.remove('d-none');
                    active.errorBox.classList.add('d-block');
                }
                return false;
            }

            clearMaxBoardValidationUI(active.container);
            return true;
        };

        // Preserve alias for compatibility
        window.validateBaccaratMaxBoardBet = window.validateMaxBoardBet;

        window.syncBaccaratCommissionRules = function () {
            const modeSelect = document.getElementById('baccarat_6_commission');
            if (!modeSelect) return;

            if (!window.isBaccaratSettingsActive()) {
                window.validateMaxBoardBet();
                return;
            }

            const isNoCommission = String(modeSelect.value) === '1';
            const targetMap = isNoCommission
                ? { B: '1.000', B6: '0.50' }
                : { B: '0.950', B6: '0.950' };

            Object.entries(targetMap).forEach(([position, multiplier]) => {
                document
                    .querySelectorAll(`input[data-bet-position="${position}"]`)
                    .forEach(input => {
                        input.value = multiplier;
                    });
            });

            window.validateMaxBoardBet();
        };

        document.addEventListener('DOMContentLoaded', function () {
            const modeSelect = document.getElementById('baccarat_6_commission');
            const anyTarget = document.querySelector('[data-max-board-input]') || modeSelect || document.getElementById('baccarat_settings') || document.getElementById('roulette_settings');
            const form = anyTarget?.closest('form');

            if (modeSelect) {
                modeSelect.addEventListener('change', function () {
                    window.syncBaccaratCommissionRules();
                });
            }

            Object.values(MAX_BOARD_GAMES).forEach(cfg => {
                const container = document.getElementById(cfg.containerId);
                if (!container) return;

                const onLimitOrBoardChange = function (e) {
                    if (e.target && (e.target.matches('[data-max-board-input]') || (e.target.name && e.target.name.endsWith('_max')))) {
                        window.validateMaxBoardBet();
                    }
                };
                container.addEventListener('input', onLimitOrBoardChange);
                container.addEventListener('change', onLimitOrBoardChange);
            });

            if (form) {
                form.addEventListener('input', function (e) {
                    if (e.target && e.target.matches('input[data-bet-position]')) {
                        window.validateMaxBoardBet();
                    }
                });
                form.addEventListener('change', function (e) {
                    if (e.target && e.target.matches('input[data-rule-position], input[data-bet-position]')) {
                        window.validateMaxBoardBet();
                    }
                });
                form.addEventListener('submit', function (e) {
                    if (!window.validateMaxBoardBet()) {
                        e.preventDefault();
                        window.getActiveMaxBoardConfig()?.boardInput?.reportValidity();
                    }
                });
            }

            window.syncBaccaratCommissionRules();
            window.validateMaxBoardBet();
        });
    })();
</script>
