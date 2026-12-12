<?php
// Шапка всех страниц. Перед подключением страница задает $title
$user = Auth::user();
$texts = config('texts');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? '') ?> — <?= e(config('site_name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Unbounded:wght@400&display=swap">
    <link rel="stylesheet" href="css/animate.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="header">
    <div class="container header__inner">
        <a class="logo" href="index.php">
            <svg class="logo__icon" width="22" height="22" viewBox="0 0 22 22" aria-hidden="true">
                <path d="M8 2 2 20M20 2l-6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span class="logo__text"><?= e(config('site_name')) ?></span>
        </a>
        <!-- popover: открытие, закрытие щелчком мимо и Esc делает браузер -->
        <button class="burger" type="button" popovertarget="menu" aria-label="Меню">
            <span></span><span></span><span></span>
        </button>
        <nav class="nav" id="menu" popover>
            <button class="nav__close" type="button" popovertarget="menu" popovertargetaction="hide" aria-label="Закрыть"><?= icon('x') ?></button>
            <?php if (!$user): ?>
                <a class="nav__link" href="login.php"><?= icon('log-in') ?> Вход</a>
                <a class="nav__link" href="register.php"><?= icon('user-plus') ?> Регистрация</a>
            <?php elseif (Auth::isAdmin()): ?>
                <a class="nav__link" href="admin.php"><?= icon('list') ?> Панель администратора</a>
                <a class="nav__link" href="logout.php"><?= icon('log-out') ?> Выход</a>
            <?php else: ?>
                <a class="nav__link" href="account.php"><?= icon('list') ?> <?= e($texts['requests_title']) ?></a>
                <a class="nav__link" href="request.php"><?= icon('plus') ?> <?= e($texts['request_title']) ?></a>
                <a class="nav__link" href="logout.php"><?= icon('log-out') ?> Выход</a>
            <?php endif ?>
        </nav>
    </div>
</header>
<main class="main animate__animated animate__fadeIn">
