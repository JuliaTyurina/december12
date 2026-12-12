<?php
// Подключается первой строкой каждой страницы

// у каждого проекта на localhost свой вход: имя сессии по папке
session_name('s_' . basename(dirname(__DIR__)));
session_start();

spl_autoload_register(function ($class) {
    require __DIR__ . '/../classes/' . $class . '.php';
});

// config('site_name'), config('texts')['request_button']
function config($key)
{
    static $c = null;
    $c ??= require __DIR__ . '/../config.php';
    return $c[$key] ?? null; // нет в настройках — null
}

// Вывод текста в HTML без XSS
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// Сообщение на следующую страницу: flash('Готово'); чтение — flash()
function flash($text = null)
{
    if ($text !== null) {
        $_SESSION['flash'] = $text;
        return null;
    }
    $text = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $text;
}

// Класс метки статуса: первый — новый, причина или последний-отмена — красный, последний — зеленый
function badge($status)
{
    $statuses = config('statuses');
    if ($status === $statuses[0]) {
        return 'badge';
    }
    if ($status === config('reason_for') || preg_match('/отмен|отклон/ui', $status)) {
        return 'badge badge--cancel';
    }
    if ($status === end($statuses) || preg_match('/выполн|заверш|состоял|подтвержд/ui', $status)) {
        return 'badge badge--done';
    }
    return 'badge badge--work';
}

// Иконка из images/icons.svg: icon('calendar')
function icon($name)
{
    return '<svg class="icon" aria-hidden="true"><use href="images/icons.svg#' . $name . '"></use></svg>';
}
