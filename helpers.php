<?php

/**
 * Вспомогательные функции для логирования
 *
 * Использование:
 *   logError('Сообщение', 'error', ['key' => 'value']);
 *   logException($exception);
 *   logCritical('Критическая ошибка');
 *   logWarning('Предупреждение');
 *   logNotice('Уведомление');
 *   logInfo('Информация');
 */

use Dergunov\ErrorLogger\ErrorLogger;
use Dergunov\ErrorLogger\ErrorContext;

/**
 * Логирует сообщение с указанным уровнем серьёзности
 *
 * @param string $message Сообщение
 * @param string $severity Уровень: critical, error, warning, notice, info
 * @param array $extraData Дополнительные данные
 * @return int|null ID записи в БД или null
 */
function logError(string $message, string $severity = 'error', array $extraData = []): ?int
{
    // Получаем информацию о вызывающем коде
    $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
    $caller = $backtrace[0] ?? [];

    return ErrorLogger::log(
        $message,
        $severity,
        null,
        $caller['file'] ?? null,
        $caller['line'] ?? null,
        ErrorContext::getStackTrace(),
        $extraData
    );
}

/**
 * Логирует исключение
 *
 * @param Throwable $exception Исключение
 * @param array $extraData Дополнительные данные
 * @return int|null ID записи в БД или null
 */
function logException(\Throwable $exception, array $extraData = []): ?int
{
    return ErrorLogger::logException($exception, $extraData);
}

/**
 * Логирует критическую ошибку
 *
 * @param string $message Сообщение
 * @param array $extraData Дополнительные данные
 * @return int|null ID записи в БД или null
 */
function logCritical(string $message, array $extraData = []): ?int
{
    return logError($message, 'critical', $extraData);
}

/**
 * Логирует предупреждение
 *
 * @param string $message Сообщение
 * @param array $extraData Дополнительные данные
 * @return int|null ID записи в БД или null
 */
function logWarning(string $message, array $extraData = []): ?int
{
    return logError($message, 'warning', $extraData);
}

/**
 * Логирует уведомление
 *
 * @param string $message Сообщение
 * @param array $extraData Дополнительные данные
 * @return int|null ID записи в БД или null
 */
function logNotice(string $message, array $extraData = []): ?int
{
    return logError($message, 'notice', $extraData);
}

/**
 * Логирует информационное сообщение
 *
 * @param string $message Сообщение
 * @param array $extraData Дополнительные данные
 * @return int|null ID записи в БД или null
 */
function logInfo(string $message, array $extraData = []): ?int
{
    return logError($message, 'info', $extraData);
}
