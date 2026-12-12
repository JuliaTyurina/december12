<?php
// Проверка полей по правилам из config.php
class Validator
{
    // Шаблон логина: latin | cyrillic | any
    public static function loginPattern()
    {
        return match (config('register')['login_chars']) {
            'latin'    => '[A-Za-z0-9]+',
            'cyrillic' => '[А-Яа-яЁё]+',
            default    => '\S+',
        };
    }

    // Подсказка под полем логина
    public static function loginHint()
    {
        $r = config('register');
        $chars = match ($r['login_chars']) {
            'latin'    => 'Латинские буквы и цифры',
            'cyrillic' => 'Русские буквы',
            default    => 'Без пробелов',
        };
        return $r['login_min'] > 1 ? "$chars, не менее {$r['login_min']} символов" : $chars;
    }

    // Телефон по маске: 9 — любая цифра, остальное как есть
    public static function phonePattern()
    {
        $out = '';
        foreach (mb_str_split(config('register')['phone_mask']) as $ch) {
            $out .= $ch === '9' ? '\d' : preg_quote($ch, '/');
        }
        return $out;
    }

    public static function matches($pattern, $value)
    {
        return (bool) preg_match('/^(?:' . $pattern . ')$/u', $value);
    }

    // Форма регистрации; возвращает [поле => текст ошибки]
    public static function register($d)
    {
        $r = config('register');
        $errors = [];

        if (mb_strlen($d['login']) < $r['login_min'] || !self::matches(self::loginPattern(), $d['login'])) {
            $errors['login'] = self::loginHint();
        }
        if (mb_strlen($d['password']) < $r['password_min']) {
            $errors['password'] = "Не менее {$r['password_min']} символов";
        }
        // ФИО одним полем или имя и фамилия
        foreach (['fio', 'first_name', 'last_name'] as $name) {
            if (!array_key_exists($name, $d)) {
                continue;
            }
            if ($d[$name] === '') {
                $errors[$name] = 'Заполните поле';
            } elseif ($r['fio_cyrillic'] && !self::matches('[А-Яа-яЁё\s-]+', $d[$name])) {
                $errors[$name] = 'Только русские буквы и пробелы';
            }
        }
        if (!self::matches(self::phonePattern(), $d['phone'])) {
            $errors['phone'] = 'Формат ' . str_replace('9', 'X', $r['phone_mask']);
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Например name@mail.ru';
        }
        return $errors;
    }
}
