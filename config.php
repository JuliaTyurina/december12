<?php
// Заполнено по заданию «АвтоЗаказ» 

return [
    'site_name' => 'АвтоЗаказ',

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'december12',
        'user'     => 'root',
        'password' => 'root',
    ],

    'admin' => [
        'login'    => 'Auto2027',
        'password' => 'Demo27',
    ],

    'register' => [
        'login_chars'  => 'latin',
        'login_min'    => 6,
        'password_min' => 8,
        'name_fields'  => 'fio',
        'fio_cyrillic' => true,
        'phone_mask'   => '8(999)999-99-99',
    ],

    'texts' => [
        'hero_title'      => 'Твой сервис аренды машин',
        'hero_text'       => 'Тут будет описание Тут будет описание Тут будет описание Тут будет описание',
        'to_register'     => 'Ещё не зарегистрированы? Регистрация',
        'to_login'        => 'Уже зарегистрированы? Войти',
        'register_button' => 'Зарегистрироваться',
        'request_button'  => 'Отправить',
        'review_button'   => 'Оставить отзыв',
        'requests_title'  => 'Мои заявки',
        'request_title'   => 'Новая заявка',
    ],

    'request_fields' => [
        // машины — таблица cars: название, класс, кузов, занятость
        ['name' => 'category_id', 'label' => 'Автомобиль', 'type' => 'select',
         'table'   => 'cars',
         'title'   => 'Автомобили',                 // заголовок витрины на главной
         'columns' => ['car_class' => 'Класс', 'body' => 'Тип кузова'],
         'busy_on' => ['Машина назначена'],         // при этом статусе машина занята
         'options' => [
             ['Lada Vesta', 'Эконом', 'Седан'],
             ['Kia Rio', 'Эконом', 'Хэтчбек'],
             ['Hyundai Creta', 'Комфорт', 'Кроссовер'],
             ['Kia Carnival', 'Комфорт', 'Минивэн'],
             ['Toyota Camry', 'Бизнес', 'Седан'],
             ['BMW X5', 'Бизнес', 'Кроссовер'],
         ]],
        ['name' => 'car_class', 'label' => 'Класс', 'type' => 'select',
         'options' => ['Эконом', 'Комфорт', 'Бизнес']],
        ['name' => 'body', 'label' => 'Тип кузова', 'type' => 'select',
         'options' => ['Седан', 'Хэтчбек', 'Кроссовер', 'Минивэн']],
        ['name' => 'start_date', 'label' => 'Дата начала аренды', 'type' => 'date_text'],
        ['name' => 'start_time', 'label' => 'Время начала аренды', 'type' => 'time'],
        ['name' => 'delivery', 'label' => 'Способ получения', 'type' => 'select',
         'options' => ['Самовывоз из пункта выдачи', 'Доставка по адресу']],
        ['name' => 'payment', 'label' => 'Способ оплаты', 'type' => 'select',
         'options' => ['При получении', 'Переводом по СБП']],
    ],

    // Первый — статус новой заявки
    'statuses' => ['Новая', 'Машина назначена', 'Завершено'],

    'review_after'    => ['Завершено'],
    'reason_for'      => null,
    'change_only_new' => false,

    // Админка: фильтры по полям заявки и карточки вместо таблицы
    'admin_filters' => ['car_class', 'start_date'],
    'admin_view'    => 'cards',

    'slider' => [
        'images'   => ['slide-1.jpg', 'slide-2.jpg', 'slide-3.jpg', 'slide-4.jpg'],
        'interval' => 3000,
    ],
    'ribbon' => 'gradient',

    'per_page' => 6,

];
