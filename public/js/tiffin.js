document.addEventListener('DOMContentLoaded', () => {
    const packageSelect = document.querySelector('#package_id');
    const zoneSelect = document.querySelector('#delivery_zone_id');
    const estimateBox = document.querySelector('#orderEstimate');
    const estimateTotal = document.querySelector('#estimateTotal');
    const estimateBreakdown = document.querySelector('#estimateBreakdown');

    if (!packageSelect || !zoneSelect || !estimateBox) {
        return;
    }

    const money = (cents) => `RM${(cents / 100).toFixed(2)}`;

    const updateEstimate = () => {
        const packageOption = packageSelect.selectedOptions[0];
        const zoneOption = zoneSelect.selectedOptions[0];
        const packagePrice = Number(packageOption?.dataset.price || 0);
        const deliveryFee = Number(zoneOption?.dataset.fee || 0);

        if (!packagePrice || !deliveryFee) {
            estimateBox.hidden = true;
            return;
        }

        const deliveryTotal = deliveryFee * 5;
        const total = packagePrice + deliveryTotal;

        estimateTotal.textContent = money(total);
        estimateBreakdown.textContent = `${money(packagePrice)} pakej + ${money(deliveryTotal)} delivery`;
        estimateBox.hidden = false;
    };

    packageSelect.addEventListener('change', updateEstimate);
    zoneSelect.addEventListener('change', updateEstimate);
    updateEstimate();
});
