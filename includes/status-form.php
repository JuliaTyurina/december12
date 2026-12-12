<?php // Смена статуса одной заявки $r; подключается в admin.php ?>
<?php if (config('change_only_new') && $r['status'] !== $statuses[0]): ?>
    <span class="muted">—</span>
<?php else: ?>
    <form class="status-form" method="post" data-confirm="Сменить статус заявки №<?= $r['id'] ?>?">
        <input type="hidden" name="id" value="<?= $r['id'] ?>">
        <input type="hidden" name="back" value="<?= e(http_build_query($query)) ?>">
        <select class="field__input" name="status" data-reason="<?= e((string) $reasonFor) ?>">
            <?php foreach ($statuses as $s): ?>
                <option <?= $s === $r['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach ?>
        </select>
        <?php if ($reasonFor): ?>
            <input class="field__input" type="text" name="reason" placeholder="Причина" <?= $r['status'] === $reasonFor ? '' : 'hidden' ?>>
        <?php endif ?>
        <button class="btn btn--small" type="submit">Сменить</button>
    </form>
<?php endif ?>
