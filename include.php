<?php

/**
 * Подключение модуля dergunov.errorlogger
 *
 * Автоматически инициализирует обработчик ошибок
 */

use Bitrix\Main\Loader;
use Dergunov\ErrorLogger\Config;
use Dergunov\ErrorLogger\ErrorHandler;

// Подключаем вспомогательные функции
require_once __DIR__ . '/helpers.php';

// Инициализируем обработчик, если модуль включён
if (Config::isEnabled()) {
    ErrorHandler::getInstance()->init();
}
