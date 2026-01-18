<?php

namespace Dergunov\ErrorLogger;

use Bitrix\Main\Type\DateTime;

/**
 * Класс для записи ошибок в базу данных
 */
class ErrorLogger
{
    /**
     * Кэш хэшей для дедупликации
     */
    private static array $hashCache = [];

    /**
     * Карта типов ошибок PHP в severity
     */
    private const SEVERITY_MAP = [
        E_ERROR             => 'critical',
        E_PARSE             => 'critical',
        E_CORE_ERROR        => 'critical',
        E_COMPILE_ERROR     => 'critical',
        E_USER_ERROR        => 'critical',
        E_RECOVERABLE_ERROR => 'critical',

        E_WARNING           => 'warning',
        E_CORE_WARNING      => 'warning',
        E_COMPILE_WARNING   => 'warning',
        E_USER_WARNING      => 'warning',

        E_NOTICE            => 'notice',
        E_USER_NOTICE       => 'notice',

        E_DEPRECATED        => 'info',
        E_USER_DEPRECATED   => 'info',
        E_STRICT            => 'info',
    ];

    /**
     * Карта названий типов ошибок
     */
    private const ERROR_TYPE_NAMES = [
        E_ERROR             => 'E_ERROR',
        E_WARNING           => 'E_WARNING',
        E_PARSE             => 'E_PARSE',
        E_NOTICE            => 'E_NOTICE',
        E_CORE_ERROR        => 'E_CORE_ERROR',
        E_CORE_WARNING      => 'E_CORE_WARNING',
        E_COMPILE_ERROR     => 'E_COMPILE_ERROR',
        E_COMPILE_WARNING   => 'E_COMPILE_WARNING',
        E_USER_ERROR        => 'E_USER_ERROR',
        E_USER_WARNING      => 'E_USER_WARNING',
        E_USER_NOTICE       => 'E_USER_NOTICE',
        E_STRICT            => 'E_STRICT',
        E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
        E_DEPRECATED        => 'E_DEPRECATED',
        E_USER_DEPRECATED   => 'E_USER_DEPRECATED',
    ];

    /**
     * Записывает ошибку в БД
     */
    public static function log(
        string $message,
        string $severity = 'error',
        ?int $errorType = null,
        ?string $file = null,
        ?int $line = null,
        ?string $stackTrace = null,
        array $extraData = []
    ): ?int {
        if (!Config::isEnabled()) {
            return null;
        }

        // Генерируем хэш для дедупликации
        $hash = self::generateHash($message, $file, $line);

        // Проверяем лимит дубликатов
        if (!self::checkDuplicateLimit($hash)) {
            return null;
        }

        // Собираем контекст
        $context = ErrorContext::collect($extraData);
        $request = $context['request'];
        $user = $context['user'];
        $bitrix = $context['bitrix'];
        $memory = $context['memory'];

        // Готовим данные для записи
        $data = [
            'CREATED_AT' => new DateTime(),
            'SEVERITY' => $severity,
            'ERROR_TYPE' => $errorType,
            'ERROR_TYPE_NAME' => $errorType ? (self::ERROR_TYPE_NAMES[$errorType] ?? 'UNKNOWN') : null,
            'MESSAGE' => $message,
            'FILE' => $file,
            'LINE' => $line,
            'URL' => mb_substr($request['url'] ?? '', 0, 2000),
            'REQUEST_METHOD' => $request['method'] ?? null,
            'IP' => $request['ip'] ?? null,
            'USER_AGENT' => mb_substr($request['user_agent'] ?? '', 0, 500),
            'IS_AJAX' => $request['is_ajax'] ?? 'N',
            'GET_PARAMS' => !empty($request['get']) ? $request['get'] : null,
            'POST_PARAMS' => !empty($request['post']) ? $request['post'] : null,
            'USER_ID' => $user['id'] ?? null,
            'USER_LOGIN' => $user['login'] ?? null,
            'IS_ADMIN' => ($user['is_admin'] ?? false) ? 'Y' : 'N',
            'USER_GROUPS' => !empty($user['groups']) ? implode(',', $user['groups']) : null,
            'SITE_ID' => $bitrix['site_id'] ?? null,
            'LANGUAGE_ID' => $bitrix['language_id'] ?? null,
            'STACK_TRACE' => $stackTrace ?? ErrorContext::getStackTrace(),
            'MEMORY_CURRENT' => $memory['current'] ?? null,
            'MEMORY_PEAK' => $memory['peak'] ?? null,
            'EXTRA_DATA' => !empty($context['extra']) ? $context['extra'] : null,
            'HASH' => $hash,
        ];

        try {
            $result = ErrorLogTable::add($data);

            if ($result->isSuccess()) {
                return $result->getId();
            }
        } catch (\Exception $e) {
            // Не бросаем исключение, чтобы не создавать бесконечный цикл
            error_log('ErrorLogger: Failed to write to DB: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Записывает исключение
     */
    public static function logException(\Throwable $exception, array $extraData = []): ?int
    {
        $severity = $exception instanceof \Error ? 'critical' : 'error';

        return self::log(
            $exception->getMessage(),
            $severity,
            null,
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString(),
            array_merge($extraData, [
                'exception_class' => get_class($exception),
                'exception_code' => $exception->getCode(),
            ])
        );
    }

    /**
     * Записывает PHP ошибку
     */
    public static function logPhpError(int $errno, string $errstr, string $errfile, int $errline): ?int
    {
        $severity = self::SEVERITY_MAP[$errno] ?? 'error';

        return self::log(
            $errstr,
            $severity,
            $errno,
            $errfile,
            $errline
        );
    }

    /**
     * Определяет severity по типу ошибки PHP
     */
    public static function getSeverityByErrorType(int $errorType): string
    {
        return self::SEVERITY_MAP[$errorType] ?? 'error';
    }

    /**
     * Возвращает название типа ошибки
     */
    public static function getErrorTypeName(int $errorType): string
    {
        return self::ERROR_TYPE_NAMES[$errorType] ?? 'UNKNOWN';
    }

    /**
     * Генерирует хэш ошибки для дедупликации
     */
    private static function generateHash(string $message, ?string $file, ?int $line): string
    {
        return md5($message . '|' . $file . '|' . $line);
    }

    /**
     * Проверяет лимит дубликатов
     */
    private static function checkDuplicateLimit(string $hash): bool
    {
        $limit = Config::getDuplicateLimit();

        if ($limit <= 0) {
            return true;
        }

        $interval = Config::getDuplicateInterval();
        $now = time();

        // Очищаем устаревшие записи
        foreach (self::$hashCache as $h => $data) {
            if ($now - $data['time'] > $interval) {
                unset(self::$hashCache[$h]);
            }
        }

        // Проверяем текущий хэш
        if (!isset(self::$hashCache[$hash])) {
            self::$hashCache[$hash] = [
                'count' => 1,
                'time' => $now,
            ];
            return true;
        }

        self::$hashCache[$hash]['count']++;

        return self::$hashCache[$hash]['count'] <= $limit;
    }
}
