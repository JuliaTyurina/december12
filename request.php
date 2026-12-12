<?php
require __DIR__ . '/includes/init.php';
$user = Auth::require('user');
$texts = config('texts');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $errors] = Request::validate($_POST);
    if (!$errors) {
        $data = ['user_id' => $user['id']] + $data;
        $cols = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        Database::get()->prepare("INSERT INTO requests ($cols) VALUES ($marks)")->execute(array_values($data));
        flash('Заявка отправлена');
        redirect('account.php');
    }
}

$old = fn($name) => e($_POST[$name] ?? '');
$title = $texts['request_title'];
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
    <h1 class="auth__title"><?= e($texts['request_title']) ?></h1>
    <form class="form" method="post" novalidate>
        <?php foreach (Request::fields() as $f): ?>
            <?php $name = $f['name']; $error = $errors[$name] ?? null;
            
            ?>

            <?php if ($f['type'] === 'checkbox'): ?>
                <label class="check">
                    <input type="checkbox" name="<?= $name ?>" <?= isset($_POST[$name]) ? 'checked' : '' ?>>
                    <?= e($f['label']) ?>
                </label>
                <?php continue; ?>
            <?php endif ?>

            <label class="field<?= $error ? ' field--error' : '' ?>" id="field-<?= $name ?>">
                <span class="field__label"><?= e($f['label']) ?></span>

                <?php if ($f['type'] === 'select'): ?>
                    <select class="field__input" name="<?= $name ?>" required>
                        <option value="">Выберите</option>
                        <?php foreach (Request::options($f) as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= (string) ($_POST[$name] ?? '') === (string) $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach ?>
                    </select>
                <?php elseif ($f['type'] === 'textarea'): ?>
                    <textarea class="field__input" name="<?= $name ?>" required><?= $old($name) ?></textarea>
                <?php elseif ($f['type'] === 'date'): ?>
                    <input class="field__input" type="date" name="<?= $name ?>" value="<?= $old($name) ?>" required>
                <?php elseif ($f['type'] === 'date_text'): ?>
                    <input class="field__input" type="text" name="<?= $name ?>" value="<?= $old($name) ?>" required
                           placeholder="ДД.ММ.ГГГГ" data-mask="99.99.9999" inputmode="numeric">
                <?php elseif ($f['type'] === 'time'): ?>
                    <input class="field__input" type="time" name="<?= $name ?>" value="<?= $old($name) ?>" required>
                <?php elseif ($f['type'] === 'number'): ?>
                    <input class="field__input" type="number" name="<?= $name ?>" value="<?= $old($name) ?>" required
                           min="<?= $f['min'] ?? 1 ?>" max="<?= $f['max'] ?? 1000 ?>">
                <?php elseif ($f['type'] === 'phone'): ?>
                    <?php $mask = config('register')['phone_mask']; ?>
                    <input class="field__input" type="tel" name="<?= $name ?>" value="<?= $old($name) ?>" required
                           data-mask="<?= e($mask) ?>" placeholder="<?= e(str_replace('9', '_', $mask)) ?>">
                <?php else: ?>
                    <input class="field__input" type="text" name="<?= $name ?>" value="<?= $old($name) ?>" required
                           <?= isset($f['hint']) ? 'placeholder="' . e($f['hint']) . '"' : '' ?>>
                <?php endif ?>

                <?php if ($error): ?><span class="field__error"><?= e($error) ?></span><?php endif ?>
            </label>

            <?php if (isset($f['other'])): ?>
                <?php $on = isset($_POST['other_on']); ?>
                <label class="check">
                    <input type="checkbox" name="other_on" data-other="#field-<?= $name ?>" data-other-text="#field-other" <?= $on ? 'checked' : '' ?>>
                    <?= e($f['other']) ?>
                </label>
                <label class="field<?= isset($errors['category_other']) ? ' field--error' : '' ?>" id="field-other" <?= $on ? '' : 'hidden' ?>>
                    <span class="field__label">Какая услуга нужна</span>
                    <input class="field__input" type="text" name="category_other" value="<?= $old('category_other') ?>">
                    <?php if (isset($errors['category_other'])): ?><span class="field__error"><?= e($errors['category_other']) ?></span><?php endif ?>
                </label>
            <?php endif ?>
        <?php endforeach ?>
        <button class="btn" type="submit"><?= e($texts['request_button']) ?></button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
