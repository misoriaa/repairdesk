-- Схема базы данных «Ремонт техники колледжа».
-- MySQL 8.0.16+ или MariaDB 10.5+. Запускать только в новой пустой базе.
-- Использование: mysql -u USER -p repair_desk < db/schema.sql

SET NAMES utf8mb4;
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login         VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,              -- только хеш, пароль не хранится
    full_name     VARCHAR(100) NOT NULL,
    role          ENUM('requester','executor','admin') NOT NULL DEFAULT 'requester',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rooms (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name     VARCHAR(50)  NOT NULL,
    building VARCHAR(50)  NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY uq_rooms_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE devices (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name             VARCHAR(100) NOT NULL,
    inventory_number VARCHAR(30)  NOT NULL,
    room_id          INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_devices_inv (inventory_number),
    CONSTRAINT fk_devices_room FOREIGN KEY (room_id) REFERENCES rooms (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE requests (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    requester_id INT UNSIGNED NOT NULL,               -- заявитель
    executor_id  INT UNSIGNED NOT NULL,               -- исполнитель, назначается при создании
    device_id    INT UNSIGNED NOT NULL,
    description  TEXT         NOT NULL,
    status       ENUM('new','in_progress','closed','cancelled') NOT NULL DEFAULT 'new',
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    closed_at    DATETIME     NULL,
    result       TEXT         NULL,                   -- итог ремонта, обязателен при закрытии
    PRIMARY KEY (id),
    KEY idx_requests_status (status),
    KEY idx_requests_requester (requester_id),
    KEY idx_requests_executor (executor_id),
    CONSTRAINT fk_requests_requester FOREIGN KEY (requester_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_requests_executor  FOREIGN KEY (executor_id)  REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_requests_device    FOREIGN KEY (device_id)    REFERENCES devices (id) ON DELETE RESTRICT,
    CONSTRAINT chk_requests_diff   CHECK (requester_id <> executor_id),
    CONSTRAINT chk_requests_desc   CHECK (CHAR_LENGTH(TRIM(description)) >= 10),
    CONSTRAINT chk_requests_closed CHECK (status <> 'closed' OR (closed_at IS NOT NULL AND result IS NOT NULL AND CHAR_LENGTH(TRIM(result)) > 0 AND closed_at >= created_at))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE request_history (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id  INT UNSIGNED NOT NULL,
    old_status  ENUM('new','in_progress','closed','cancelled') NULL,
    new_status  ENUM('new','in_progress','closed','cancelled') NOT NULL,
    changed_by  INT UNSIGNED NOT NULL,
    changed_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_request (request_id),
    CONSTRAINT fk_history_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user    FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
