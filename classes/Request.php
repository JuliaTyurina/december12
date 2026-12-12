<?php
// Заявка: поля из config.php → форма, проверка, вывод
class Request
{
    public static function fields()
    {
        return config('request_fields');
    }

    public static function listField()
    {
        foreach (self::fields() as $f) {
            if ($f['name'] === 'category_id') {
                return $f;
            }
        }
        return null;
    }

    public static function hasList()
    {
        return self::listField() !== null;
    }

    // Таблица списка: categories или своя из 'table'
    public static function listTable()
    {
        return self::listField()['table'] ?? 'categories';
    }

    // Запрос заявок с клиентом, названием из списка и отзывом
    public static function select($where = '', $tail = '')
    {
        $client = config('register')['name_fields'] === 'name'
            ? "CONCAT(u.last_name, ' ', u.first_name)"
            : 'u.fio';
        $sql = "SELECT r.*, $client AS client, u.phone AS client_phone, u.email AS client_email";
        $from = ' FROM requests r JOIN users u ON u.id = r.user_id';
        if (self::hasList()) {
            $sql .= ', c.name AS category';
            $from .= ' LEFT JOIN ' . self::listTable() . ' c ON c.id = r.category_id';
        }
        if (config('review_after')) {
            $sql .= ', v.text AS review';
            $from .= ' LEFT JOIN reviews v ON v.request_id = r.id';
        }
        return "$sql$from $where $tail";
    }

    // Варианты списка: [значение => подпись]
    public static function options($field)
    {
        if ($field['name'] === 'category_id') {
            // занятые ('busy_on') в форму не попадают
            $free = isset($field['busy_on']) ? 'WHERE busy = 0' : '';
            return Database::get()->query('SELECT id, name FROM ' . self::listTable() . " $free ORDER BY id")
                ->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        return array_combine($field['options'], $field['options']);
    }

    // ДД.ММ.ГГГГ или ГГГГ-ММ-ДД → ГГГГ-ММ-ДД; null, если даты нет
    public static function date($value, $format)
    {
        $d = DateTime::createFromFormat('!' . $format, $value);
        return $d && $d->format($format) === $value ? $d->format('Y-m-d') : null;
    }

    // Проверка формы; возвращает [данные для базы, ошибки]
    public static function validate($post)
    {
        $data = [];
        $errors = [];
        foreach (self::fields() as $f) {
            $name = $f['name'];
            $value = trim($post[$name] ?? '');

            if ($f['type'] === 'checkbox') {
                $data[$name] = isset($post[$name]) ? 1 : 0;
                continue;
            }
            
            $data[$name] = $value;
            if ($value === '') {
                $errors[$name] = 'Заполните поле';
                continue;
            }

            switch ($f['type']) {
                case 'select':
                    if (!array_key_exists($value, self::options($f))) {
                        $errors[$name] = 'Выберите из списка';
                    }
                    break;
                case 'date':
                case 'date_text':
                    $data[$name] = self::date($value, $f['type'] === 'date' ? 'Y-m-d' : 'd.m.Y');
                    if (!$data[$name]) {
                        $errors[$name] = 'Дата в формате ДД.ММ.ГГГГ';
                    }
                    break;
                case 'time':
                    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
                        $errors[$name] = 'Время в формате ЧЧ:ММ';
                    }
                    break;
                case 'number':
                    $min = $f['min'] ?? 1;
                    $max = $f['max'] ?? 1000;
                    if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) === false) {
                        $errors[$name] = "Число от $min до $max";
                    }
                    break;
                case 'phone':
                    if (!Validator::matches(Validator::phonePattern(), $value)) {
                        $errors[$name] = 'Формат ' . str_replace('9', 'X', config('register')['phone_mask']);
                    }
                    break;
            }
            // Свой формат из настроек: 'pattern' => '...', 'hint' => 'Например ...'
            if (!isset($errors[$name]) && isset($f['pattern']) && !Validator::matches($f['pattern'], $value)) {
                $errors[$name] = $f['hint'] ?? 'Неверный формат';
            }
        }
        return [$data, $errors];
    }

    // Значение поля для показа
    public static function show($row, $f)
    {
        $value = $row[$f['name']];
        if ($f['name'] === 'category_id') {
            return $row['category'] ?? $row['category_other'] ?? '';
        }
        return match ($f['type']) {
            'date', 'date_text' => date('d.m.Y', strtotime($value)),
            'time'              => substr($value, 0, 5),
            'checkbox'          => $value ? 'Да' : 'Нет',
            default             => $value,
        };
    }

    // Иконка поля в карточке
    public static function icon($f)
    {
        return match ($f['type']) {
            'date', 'date_text' => 'calendar',
            'time'              => 'clock',
            'phone'             => 'phone',
            'select'            => 'list',
            default             => 'check',
        };
    }
}
