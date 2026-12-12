<?php
// Вошедший пользователь хранится в сессии
class Auth
{
    public static function user()
    {
        return $_SESSION['user'] ?? null;
    }

    public static function isAdmin()
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function login($user)
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $user['id'],
            'login' => $user['login'],
            'role' => $user['role'],
        ];
    }

    public static function logout()
    {
        $_SESSION = [];
        session_destroy();
    }

    // Страница только для вошедших; Auth::require('admin') — только для админа
    public static function require($role = null)
    {
        $user = self::user();
        if (!$user) {
            redirect('login.php');
        }
        if ($role && $user['role'] !== $role) {
            http_response_code(403);
            exit('Доступ запрещен');
        }
        return $user;
    }
}
