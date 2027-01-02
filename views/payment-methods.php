<fieldset class="payment-methods">
    <legend>Payment method</legend>
    <?php foreach ($availableMethods ?? PAYMENT_METHODS as $method): ?>
        <label class="payment-option">
            <input type="radio" name="payment_method" value="<?= h($method) ?>" <?= $method === $selectedMethod ? 'checked' : '' ?> required>
            <span class="payment-mark <?= h(str_replace(' ', '-', strtolower($method))) ?>" aria-hidden="true"><?= $method === 'Cash on delivery' ? 'Cash' : h($method) ?></span>
            <span><?= h($method) ?></span>
        </label>
    <?php endforeach; ?>
</fieldset>
