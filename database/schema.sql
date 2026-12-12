-- База «АвтоЗаказ». Создано setup.php по config.php

CREATE DATABASE IF NOT EXISTS `december12` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `december12`;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'хеш password_hash',
    fio VARCHAR(150) NOT NULL COMMENT 'ФИО',
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) COMMENT 'Пользователи';

CREATE TABLE IF NOT EXISTS cars (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    car_class VARCHAR(100) NOT NULL COMMENT 'Класс',
    body VARCHAR(100) NOT NULL COMMENT 'Тип кузова',
    busy TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Занят'
) COMMENT 'Автомобиль';

CREATE TABLE IF NOT EXISTS requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL COMMENT 'Автомобиль',
    car_class VARCHAR(100) NOT NULL COMMENT 'Класс',
    body VARCHAR(100) NOT NULL COMMENT 'Тип кузова',
    start_date DATE NOT NULL COMMENT 'Дата начала аренды',
    start_time TIME NOT NULL COMMENT 'Время начала аренды',
    delivery VARCHAR(100) NOT NULL COMMENT 'Способ получения',
    payment VARCHAR(100) NOT NULL COMMENT 'Способ оплаты',
    status VARCHAR(50) NOT NULL DEFAULT 'Новая',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES cars(id)
) COMMENT 'Заявки';

CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL UNIQUE,
    text TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE
) COMMENT 'Отзывы';
