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
