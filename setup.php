<?php
// Установка базы по config.php: создает базу, таблицы, список и администратора,
// сохраняет структуру в database/schema.sql.
// Открыть в браузере один раз: http://localhost/<папка проекта>/setup.php
// Пересоздать базу с нуля (данные удалятся): setup.php?reset=1

$c = require __DIR__ . '/config.php';
$db = $c['db'];

// Колонки заявки по типам полей
$types = [
    'select'    => 'VARCHAR(100) NOT NULL',
    'date'      => 'DATE NOT NULL',
    'date_text' => 'DATE NOT NULL',
    'time'      => 'TIME NOT NULL',
    'number'    => 'INT NOT NULL',
    'phone'     => 'VARCHAR(20) NOT NULL',
    'text'      => 'VARCHAR(255) NOT NULL',
    'textarea'  => 'TEXT NOT NULL',
    'checkbox'  => 'TINYINT(1) NOT NULL DEFAULT 0',
];

$q = fn($s) => str_replace("'", "''", $s);
$list = null; 
$cols = [];
foreach ($c['request_fields'] as $f) {
    if (!preg_match('/^[a-z_]+$/', $f['name'])) {
        exit("Имя поля «{$f['name']}»: только латиница и _");
    }
    if (!isset($types[$f['type']])) {
        exit("Поле {$f['name']}: неизвестный тип {$f['type']}");
    }
    if ($f['name'] === 'category_id') {
        $list = $f;
        $table = $f['table'] ?? 'categories';
        $null = isset($f['other']) ? 'NULL' : 'NOT NULL';
        $cols[] = "category_id INT UNSIGNED $null COMMENT '{$q($f['label'])}'";
        if (isset($f['other'])) {
            $cols[] = "category_other VARCHAR(255) NULL COMMENT '{$q($f['other'])}'";
        }
        continue;
    }
    $cols[] = "{$f['name']} {$types[$f['type']]} COMMENT '{$q($f['label'])}'";
}

$names = $c['register']['name_fields'] === 'name'
    ? "first_name VARCHAR(100) NOT NULL COMMENT 'Имя',\n    last_name VARCHAR(100) NOT NULL COMMENT 'Фамилия',"
    : "fio VARCHAR(150) NOT NULL COMMENT 'ФИО',";

$status = $c['statuses'][0];

$sql = [];
$sql[] = "CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'хеш password_hash',
    $names
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) COMMENT 'Пользователи'";

if ($list) {
    $more = '';
    foreach ($list['columns'] ?? [] as $col => $label) {
        $more .= ",\n    $col VARCHAR(100) NOT NULL COMMENT '{$q($label)}'";
    }
    if (isset($list['busy_on'])) {
        $more .= ",\n    busy TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Занят'";
    }
    $sql[] = "CREATE TABLE IF NOT EXISTS $table (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE$more
) COMMENT '{$q($list['label'])}'";
}

$reqCols = implode(",\n    ", $cols);
$reason = $c['reason_for'] ? "\n    reason VARCHAR(255) NULL COMMENT 'Причина: {$q($c['reason_for'])}'," : '';
$fk = $list ? ",\n    FOREIGN KEY (category_id) REFERENCES $table(id)" : '';
$sql[] = "CREATE TABLE IF NOT EXISTS requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    $reqCols,
    status VARCHAR(50) NOT NULL DEFAULT '{$q($status)}',$reason
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE$fk
) COMMENT 'Заявки'";

if ($c['review_after']) {
    $sql[] = "CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL UNIQUE,
    text TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE
) COMMENT 'Отзывы'";
}

$pdo = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

if (isset($_GET['reset'])) {
    $pdo->exec("DROP DATABASE IF EXISTS `{$db['name']}`");
}
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$db['name']}`");

foreach ($sql as $q) {
    $pdo->exec($q);
}

if ($list) {
    // строка списка: 'Название' или ['Название', колонка, колонка...]
    $listCols = array_merge(['name'], array_keys($list['columns'] ?? []));
    $add = $pdo->prepare("INSERT IGNORE INTO $table (" . implode(', ', $listCols) . ') VALUES ('
        . implode(', ', array_fill(0, count($listCols), '?')) . ')');
    foreach ($list['options'] as $row) {
        $add->execute((array) $row);
    }
}

// Администратор: логин и пароль из config.php, роль admin
$admin = $pdo->prepare("INSERT IGNORE INTO users (login, password, " .
    ($c['register']['name_fields'] === 'name' ? 'first_name, last_name' : 'fio') .
    ", phone, email, role) VALUES (?, ?, " .
    ($c['register']['name_fields'] === 'name' ? "'Админ', 'Админ'" : "'Администратор'") .
    ", '', '', 'admin')");
$admin->execute([$c['admin']['login'], password_hash($c['admin']['password'], PASSWORD_DEFAULT)]);

// Структура для коммита
$dump = "-- База «{$c['site_name']}». Создано setup.php по config.php\n\n"
    . "CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
    . "USE `{$db['name']}`;\n\n"
    . implode(";\n\n", $sql) . ";\n";
@mkdir(__DIR__ . '/database');
$saved = @file_put_contents(__DIR__ . '/database/schema.sql', $dump);

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="utf-8"><title>Установка базы</title></head>
<body>
<h1>База <?= htmlspecialchars($db['name']) ?> готова</h1>
<p>Таблицы: <?= htmlspecialchars(implode(', ', $tables)) ?></p>
<p>Администратор: <?= htmlspecialchars($c['admin']['login']) ?></p>
<?php if ($saved): ?>
<p>Структура сохранена в database/schema.sql</p>
<?php else: ?>
<p>Не удалось записать database/schema.sql. Скопируйте текст ниже в этот файл:</p>
<?php endif ?>
<pre><?= htmlspecialchars($dump) ?></pre>
</body>
</html>
