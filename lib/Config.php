<?php

namespace Dergunov\ErrorLogger;

use Bitrix\Main\Config\Option;

/**
 * Класс для работы с настройками модуля
 */
class Config
{
    public const MODULE_ID = 'dergunov.errorlogger';

    /**
     * Настройки по умолчанию
     */
    private static array $defaults = [
        'enabled' => 'Y',
        'log_bitrix_core' => 'Y',
        'split_by_severity' => 'Y',
        'retention_days' => 30,
        'duplicate_limit' => 10,
        'duplicate_interval' => 60,
        'ignore_patterns' => '',
        'error_types' => E_ALL,
    ];

    /**
     * Кэш настроек
     */
    private static array $cache = [];

    /**
     * Проверяет, включено ли логирование
     */
    public static function isEnabled(): bool
    {
        return self::get('enabled') === 'Y';
    }

    //С PHP 8+ можно использовать mixed и str_starts_with, но пока поддерживается совместимость с PHP 7.4


    /**
     * Получает значение настройки
     *
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $name, $default = null)
    {
        if (!isset(self::$cache[$name])) {
            self::$cache[$name] = Option::get(
                self::MODULE_ID,
                $name,
                $default ?? (self::$defaults[$name] ?? null)
            );
        }

        return self::$cache[$name];
    }

    /**
     * Устанавливает значение передаваемой настройки
     *
     * @param string $name
     * @param mixed $value
     * @return void
     */
    public static function set(string $name, $value): void
    {
        Option::set(self::MODULE_ID, $name, $value);
        self::$cache[$name] = $value;
    }

    /**
     * Очищает кэш настроек
     */
    public static function clearCache(): void
    {
        self::$cache = [];
    }

    /**
     * Возвращает срок хранения логов в днях
     */
    public static function getRetentionDays(): int
    {
        return (int) self::get('retention_days', 30);
    }

    /**
     * Возвращает лимит дубликатов
     */
    public static function getDuplicateLimit(): int
    {
        return (int) self::get('duplicate_limit', 10);
    }

    /**
     * Возвращает интервал для подсчёта дубликатов (в секундах)
     */
    public static function getDuplicateInterval(): int
    {
        return (int) self::get('duplicate_interval', 60);
    }

    /**
     * Нужно ли логировать ошибки из ядра Битрикс
     */
    public static function shouldLogBitrixCore(): bool
    {
        return self::get('log_bitrix_core') === 'Y';
    }

    /**
     * Возвращает маску типов ошибок для логирования
     */
    public static function getErrorTypes(): int
    {
        return (int) self::get('error_types', E_ALL);
    }

    /**
     * Возвращает паттерны для игнорирования
     */
    public static function getIgnorePatterns(): array
    {
        $patterns = self::get('ignore_patterns', '');

        if (empty($patterns)) {
            return [];
        }

        $lines = array_filter(
            array_map('trim', explode("\n", $patterns)),
            fn($line) => !empty($line) && $line[0] !== '#'
        );

        $result = [
            'message' => [],
            'file' => [],
        ];

        foreach ($lines as $line) {
            if (substr($line, 0, 8) === 'message:') {
                $result['message'][] = substr($line, 8);
            } elseif (substr($line, 0, 5) === 'file:') {
                $result['file'][] = substr($line, 5);
            }
        }

        return $result;
    }

    /**
     * Возвращает все настройки по умолчанию
     */
    public static function getDefaults(): array
    {
        return self::$defaults;
    }
}