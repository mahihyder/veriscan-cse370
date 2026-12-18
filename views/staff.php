<?php $staff = query($pdo, 'SELECT staff_id, name, email, role FROM staff ORDER BY staff_id')->fetchAll(); ?>
<h1>Staff management</h1>
<?php foreach ($staff as $member): ?>
    <article class="panel">
        <h2><?= h($member['name']) ?></h2>
        <form method="post" action="index.php">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="staff_save">
            <input type="hidden" name="staff_id" value="<?= h($member['staff_id']) ?>">
            <div class="fields">
                <label>Name <input name="name" maxlength="100" value="<?= h($member['name']) ?>" required></label>
                <label>Email <input type="email" name="email" maxlength="254" value="<?= h($member['email']) ?>" required></label>
                <label>Role <input name="role" maxlength="80" value="<?= h($member['role']) ?>" required></label>
            </div>
            <button type="submit">Save staff information</button>
        </form>
    </article>
<?php endforeach; ?>
