<?php

namespace Dergunov\ErrorLogger;

use Bitrix\Main\Context;

/**
 * Класс для сбора контекста ошибки
 */
class ErrorContext
{
    /**
     * Чувствительные ключи для фильтрации
     */
    private const SENSITIVE_KEYS = [
        'password',
        'passwd',
        'pass',
        'pwd',
        'secret',
        'token',
        'api_key',
        'apikey',
        'auth',
        'authorization',
        'credit_card',
        'card_number',
        'cvv',
        'cvc',
        'expiry',
        'session',
        'cookie',
        'sessid',
    ];

    /**
     * Максимальная длина значения
     */
    private const MAX_VALUE_LENGTH = 1000;

    /**
     * Собирает полный контекст ошибки
     */
    public static function collect(array $extraData = []): array
    {
        return [
            'request' => self::getRequestContext(),
            'user' => self::getUserContext(),
            'bitrix' => self::getBitrixContext(),
            'memory' => self::getMemoryContext(),
            'extra' => $extraData,
        ];
    }

    /**
     * Собирает контекст запроса
     */
    public static function getRequestContext(): array
    {
        $request = Context::getCurrent()->getRequest();
        $server = Context::getCurrent()->getServer();

        $url = $request->getRequestUri();
        $host = $server->getHttpHost();
        $scheme = $request->isHttps() ? 'https' : 'http';

        return [
            'url' => $scheme . '://' . $host . $url,
            'method' => $request->getRequestMethod(),
            'ip' => self::getClientIp(),
            'user_agent' => self::truncate($server->get('HTTP_USER_AGENT') ?? ''),
            'is_ajax' => $request->isAjaxRequest() ? 'Y' : 'N',
            'referer' => self::truncate($server->get('HTTP_REFERER') ?? ''),
            'get' => self::filterSensitiveData($request->getQueryList()->toArray()),
            'post' => self::filterSensitiveData($request->getPostList()->toArray()),
        ];
    }

    /**
     * Собирает контекст пользователя
     */
    public static function getUserContext(): array
    {
        global $USER;

        if (!isset($USER) || !is_object($USER) || !method_exists($USER, 'IsAuthorized')) {
            return [
                'id' => null,
                'login' => null,
                'is_authorized' => false,
                'is_admin' => false,
                'groups' => [],
            ];
        }

        $isAuthorized = $USER->IsAuthorized();

        return [
            'id' => $isAuthorized ? (int) $USER->GetID() : null,
            'login' => $isAuthorized ? $USER->GetLogin() : null,
            'is_authorized' => $isAuthorized,
            'is_admin' => $USER->IsAdmin(),
            'groups' => $isAuthorized ? $USER->GetUserGroupArray() : [],
        ];
    }

    /**
     * Собирает контекст Битрикс
     */
    public static function getBitrixContext(): array
    {
        $context = [];

        if (defined('SITE_ID')) {
            $context['site_id'] = SITE_ID;
        }

        if (defined('LANGUAGE_ID')) {
            $context['language_id'] = LANGUAGE_ID;
        }

        // Версия ядра
        if (defined('SM_VERSION')) {
            $context['version'] = SM_VERSION;
        }

        return $context;
    }

    /**
     * Собирает информацию о памяти
     */
    public static function getMemoryContext(): array
    {
        return [
            'current' => self::formatBytes(memory_get_usage()),
            'current_real' => self::formatBytes(memory_get_usage(true)),
            'peak' => self::formatBytes(memory_get_peak_usage()),
            'peak_real' => self::formatBytes(memory_get_peak_usage(true)),
            'limit' => ini_get('memory_limit'),
        ];
    }

    /**
     * Генерирует stack trace
     */
    public static function getStackTrace(?\Throwable $exception = null): string
    {
        if ($exception) {
            return $exception->getTraceAsString();
        }

        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

        // Удаляем записи, связанные с нашим модулем
        $filtered = array_filter($trace, function ($item) {
            $file = $item['file'] ?? '';
            return strpos($file, 'dergunov.errorlogger') === false;
        });

        $output = [];
        $i = 0;

        foreach ($filtered as $item) {
            $file = $item['file'] ?? '[internal]';
            $line = $item['line'] ?? 0;
            $class = $item['class'] ?? '';
            $type = $item['type'] ?? '';
            $function = $item['function'] ?? '';

            $call = $class . $type . $function . '()';
            $output[] = "#{$i} {$file}:{$line} {$call}";
            $i++;

            if ($i >= 20) {
                $output[] = '... (truncated)';
                break;
            }
        }

        return implode("\n", $output);
    }

    /**
     * Получает IP-адрес клиента
     */
    private static function getClientIp(): string
    {
        $server = Context::getCurrent()->getServer();

        $headers = [
            'HTTP_CF_CONNECTING_IP',      // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        ];

        foreach ($headers as $header) {
            $ip = $server->get($header);
            if (!empty($ip)) {
                // Берём первый IP, если их несколько
                $ip = explode(',', $ip)[0];
                $ip = trim($ip);

                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return 'unknown';
    }

    /**
     * Фильтрует чувствительные данные
     */
    public static function filterSensitiveData(array $data, int $depth = 0): array
    {
        if ($depth > 5) {
            return ['[MAX DEPTH EXCEEDED]'];
        }

        $filtered = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);

            // Проверяем на чувствительный ключ
            $isSensitive = false;
            foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
                if (strpos($lowerKey, $sensitiveKey) !== false) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $filtered[$key] = '[FILTERED]';
            } elseif (is_array($value)) {
                $filtered[$key] = self::filterSensitiveData($value, $depth + 1);
            } elseif (is_string($value)) {
                $filtered[$key] = self::truncate($value);
            } elseif (is_scalar($value)) {
                $filtered[$key] = $value;
            } else {
                $filtered[$key] = '[' . gettype($value) . ']';
            }
        }

        return $filtered;
    }

    /**
     * Обрезает длинную строку
     */
    private static function truncate(string $value): string
    {
        if (mb_strlen($value) > self::MAX_VALUE_LENGTH) {
            return mb_substr($value, 0, self::MAX_VALUE_LENGTH) . '... [truncated]';
        }

        return $value;
    }

    /**
     * Форматирует байты в читаемый формат
     */
    private static function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
