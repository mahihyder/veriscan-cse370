<fieldset class="payment-methods">
    <legend>Payment method</legend>
    <?php foreach (PAYMENT_METHODS as $method): ?>
        <label class="payment-option">
            <input type="radio" name="payment_method" value="<?= h($method) ?>" <?= $method === $selectedMethod ? 'checked' : '' ?> required>
            <span class="payment-mark <?= strtolower($method) ?>" aria-hidden="true"><?= h($method) ?></span>
            <span><?= h($method) ?></span>
        </label>
    <?php endforeach; ?>
</fieldset>
