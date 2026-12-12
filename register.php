<?php
require __DIR__ . '/includes/init.php';
if (Auth::user()) {
    redirect('index.php');
}
$r = config('register');
$texts = config('texts');

// ФИО одним полем или имя и фамилия — по настройке name_fields
$names = $r['name_fields'] === 'name'
    ? ['first_name' => 'Имя', 'last_name' => 'Фамилия']
    : ['fio' => 'ФИО'];
$fields = array_merge(['login', 'password'], array_keys($names), ['phone', 'email']);
$data = array_fill_keys($fields, '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $f) {
        $data[$f] = trim($_POST[$f] ?? '');
    }
    $errors = Validator::register($data);

    $db = Database::get();
    if (!isset($errors['login'])) {
        $stmt = $db->prepare('SELECT id FROM users WHERE login = ?');
        $stmt->execute([$data['login']]);
        if ($stmt->fetch()) {
            $errors['login'] = 'Такой логин уже занят';
        }
    }

    if (!$errors) {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $cols = implode(', ', $fields);
        $marks = implode(', ', array_fill(0, count($fields), '?'));
        $db->prepare("INSERT INTO users ($cols) VALUES ($marks)")->execute(array_values($data));
        flash('Регистрация прошла успешно. Войдите');
        redirect('login.php');
    }
    $data['password'] = '';
}

$title = 'Регистрация';
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
    <h1 class="auth__title">Регистрация</h1>
    <form class="form" method="post" novalidate>
        <label class="field<?= isset($errors['login']) ? ' field--error' : '' ?>">
            <span class="field__label">Логин</span>
            <input class="field__input" type="text" name="login" value="<?= e($data['login']) ?>" required autocomplete="username">
            <span class="<?= isset($errors['login']) ? 'field__error' : 'field__hint' ?>"><?= e($errors['login'] ?? Validator::loginHint()) ?></span>
        </label>

        <label class="field<?= isset($errors['password']) ? ' field--error' : '' ?>">
            <span class="field__label">Пароль</span>
            <input class="field__input" type="password" name="password" required minlength="<?= $r['password_min'] ?>" autocomplete="new-password">
            <span class="<?= isset($errors['password']) ? 'field__error' : 'field__hint' ?>"><?= e($errors['password'] ?? "Не менее {$r['password_min']} символов") ?></span>
        </label>

        <?php foreach ($names as $name => $label): ?>
            <label class="field<?= isset($errors[$name]) ? ' field--error' : '' ?>">
                <span class="field__label"><?= $label ?></span>
                <input class="field__input" type="text" name="<?= $name ?>" value="<?= e($data[$name]) ?>" required>
                <?php if (isset($errors[$name])): ?><span class="field__error"><?= e($errors[$name]) ?></span><?php endif ?>
            </label>
        <?php endforeach ?>

        <label class="field<?= isset($errors['phone']) ? ' field--error' : '' ?>">
            <span class="field__label">Телефон</span>
            <input class="field__input" type="tel" name="phone" value="<?= e($data['phone']) ?>" required
                   data-mask="<?= e($r['phone_mask']) ?>" placeholder="<?= e(str_replace('9', '_', $r['phone_mask'])) ?>">
            <?php if (isset($errors['phone'])): ?><span class="field__error"><?= e($errors['phone']) ?></span><?php endif ?>
        </label>

        <label class="field<?= isset($errors['email']) ? ' field--error' : '' ?>">
            <span class="field__label">Электронная почта</span>
            <input class="field__input" type="email" name="email" value="<?= e($data['email']) ?>" required autocomplete="email">
            <?php if (isset($errors['email'])): ?><span class="field__error"><?= e($errors['email']) ?></span><?php endif ?>
        </label>

        <button class="btn" type="submit"><?= e($texts['register_button']) ?></button>
    </form>
    <p class="auth__switch"><a href="login.php"><?= e($texts['to_login']) ?></a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
