<?php
require __DIR__ . '/includes/init.php';
if (Auth::user()) {
    redirect('index.php');
}
$texts = config('texts');
$login = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '') {
        $errors['login'] = 'Введите логин';
    }
    if ($password === '') {
        $errors['password'] = 'Введите пароль';
    }

    if (!$errors) {
        $stmt = Database::get()->prepare('SELECT * FROM users WHERE login = ?');
        $stmt->execute([$login]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            Auth::login($user);
            flash('Вы вошли как ' . $user['login']);
            redirect('index.php');
        }
        $errors['form'] = 'Неверный логин или пароль';
    }
}

$title = 'Вход';
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
    <h1 class="auth__title">Вход</h1>
    <form class="form" method="post" novalidate>
        <?php if (isset($errors['form'])): ?>
            <p class="alert animate__animated animate__headShake"><?= e($errors['form']) ?></p>
        <?php endif ?>

        <label class="field<?= isset($errors['login']) ? ' field--error' : '' ?>">
            <span class="field__label">Логин</span>
            <input class="field__input" type="text" name="login" value="<?= e($login) ?>" required autocomplete="username">
            <?php if (isset($errors['login'])): ?><span class="field__error"><?= e($errors['login']) ?></span><?php endif ?>
        </label>

        <label class="field<?= isset($errors['password']) ? ' field--error' : '' ?>">
            <span class="field__label">Пароль</span>
            <input class="field__input" type="password" name="password" required autocomplete="current-password">
            <?php if (isset($errors['password'])): ?><span class="field__error"><?= e($errors['password']) ?></span><?php endif ?>
        </label>

        <button class="btn" type="submit">Войти</button>
    </form>
    <p class="auth__switch"><a href="register.php"><?= e($texts['to_register']) ?></a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
