// Show the proposed line total while a cart quantity is being edited.
const taka = new Intl.NumberFormat('en-BD', { style: 'currency', currency: 'BDT' });

document.querySelectorAll('[data-cart-line]').forEach((row) => {
    const quantity = row.querySelector('input[name="quantity"]');
    const total = row.querySelector('output');

    quantity.addEventListener('input', () => {
        total.textContent = quantity.validity.valid
            ? taka.format(Number(row.dataset.price) * quantity.valueAsNumber)
            : '—';
    });
});

// Keep the confirmation action consistent with the selected payment method.
document.querySelectorAll('[data-payment-form]').forEach((form) => {
    const confirm = form.querySelector('[data-payment-confirm]');
    const label = form.querySelector('[data-payment-label]');
    const decline = form.querySelector('[data-payment-decline]');
    const note = form.querySelector('[data-payment-note]');

    function updatePaymentChoice() {
        const cash = form.querySelector('[name="payment_method"]:checked')?.value === 'Cash on delivery';
        confirm.value = cash ? 'Cash' : 'Paid';
        label.textContent = cash ? 'Confirm cash on delivery' : 'Complete demo payment';
        decline.hidden = cash;
        decline.disabled = cash;
        note.textContent = cash
            ? 'Pay cash when your order arrives. Payment stays Pending; no online payment is recorded.'
            : 'Classroom simulation. This records a demo result without charging money or asking for card details.';
    }

    form.addEventListener('change', updatePaymentChoice);
    updatePaymentChoice();
});
