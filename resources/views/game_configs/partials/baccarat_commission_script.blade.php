<script>
    window.syncBaccaratCommissionRules = function () {
        const modeSelect = document.getElementById('baccarat_6_commission');
        if (!modeSelect) return;

        const bacSettings = document.getElementById('baccarat_settings');
        if (bacSettings && bacSettings.classList.contains('d-none')) return;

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
    };

    document.addEventListener('DOMContentLoaded', function () {
        const modeSelect = document.getElementById('baccarat_6_commission');
        if (!modeSelect) return;

        modeSelect.addEventListener('change', function () {
            window.syncBaccaratCommissionRules();
        });

        window.syncBaccaratCommissionRules();
    });
</script>
