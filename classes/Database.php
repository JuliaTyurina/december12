<?php
// Одно подключение к базе на запрос: Database::get()
class Database
{
    private static $pdo = null;

    public static function get()
    {
        if (self::$pdo === null) {
            $db = config('db');
            try {
                self::$pdo = new PDO(
                    "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",
                    $db['user'],
                    $db['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                );
            } catch (PDOException $e) {
                exit("<p>Нет базы «{$db['name']}»: запущен ли MAMP, открыт ли setup.php?</p>");
            }
        }
        return self::$pdo;
    }
}
