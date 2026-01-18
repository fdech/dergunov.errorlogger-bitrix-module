<?php

namespace Dergunov\ErrorLogger;

/**
 * Форматирование ошибок для отображения
 */
class ErrorFormatter
{
    /**
     * Цвета для severity
     */
    private const SEVERITY_COLORS = [
        'critical' => '#dc3545',
        'error' => '#dc3545',
        'warning' => '#ffc107',
        'notice' => '#17a2b8',
        'info' => '#6c757d',
    ];

    /**
     * Иконки для severity
     *  TODO: проверить как оно будет на практике - мб обновить на конкретные SVG
     */
    private const SEVERITY_ICONS = [
        'critical' => '🔴',
        'error' => '🔴',
        'warning' => '🟡',
        'notice' => '🔵',
        'info' => '⚪',
    ];

    /**
     * Форматирует severity для отображения
     */
    public static function formatSeverity(string $severity): string
    {
        $color = self::SEVERITY_COLORS[$severity] ?? '#6c757d';
        $icon = self::SEVERITY_ICONS[$severity] ?? '⚪';

        return sprintf(
            '<span style="color: %s; font-weight: bold;">%s %s</span>',
            $color,
            $icon,
            strtoupper($severity)
        );
    }

    /**
     * Форматирует путь к файлу (сокращает длинные пути)
     */
    public static function formatFilePath(string $path, int $maxLength = 60): string
    {
        $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';

        // Убираем DOCUMENT_ROOT для краткости
        if (!empty($docRoot) && substr($path, 0, strlen($docRoot)) === $docRoot) {
            $path = substr($path, strlen($docRoot));
        }

        if (mb_strlen($path) <= $maxLength) {
            return htmlspecialchars($path);
        }

        // Сокращаем середину пути
        $start = mb_substr($path, 0, (int) ($maxLength / 2) - 3);
        $end = mb_substr($path, -(int) ($maxLength / 2));

        return htmlspecialchars($start . '...' . $end);
    }

    /**
     * Форматирует сообщение об ошибке (обрезает и экранирует)
     */
    public static function formatMessage(string $message, int $maxLength = 150): string
    {
        $message = htmlspecialchars($message);

        if (mb_strlen($message) <= $maxLength) {
            return $message;
        }

        return mb_substr($message, 0, $maxLength) . '...';
    }

    /**
     * Форматирует JSON данные для отображения
     */
    public static function formatJsonData(?array $data): string
    {
        if (empty($data)) {
            return '<span style="color: #999;">—</span>';
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return '<pre style="margin: 0; max-height: 200px; overflow: auto; background: #f8f9fa; padding: 8px; border-radius: 4px; font-size: 11px;">'
            . htmlspecialchars($json)
            . '</pre>';
    }

    /**
     * Форматирует stack trace
     */
    public static function formatStackTrace(?string $trace): string
    {
        if (empty($trace)) {
            return '<span style="color: #999;">—</span>';
        }

        return '<pre style="margin: 0; max-height: 300px; overflow: auto; background: #1e1e1e; color: #d4d4d4; padding: 10px; border-radius: 4px; font-size: 11px; line-height: 1.4;">'
            . htmlspecialchars($trace)
            . '</pre>';
    }

    /**
     * Форматирует дату и время
     *
     * @param mixed $datetime
     * @return string
     */
    public static function formatDateTime($datetime): string
    {
        if ($datetime instanceof \Bitrix\Main\Type\DateTime) {
            return $datetime->format('d.m.Y H:i:s');
        }

        if (is_string($datetime)) {
            return $datetime;
        }

        return '—';
    }

    /**
     * Форматирует IP адрес
     */
    public static function formatIp(?string $ip): string
    {
        if (empty($ip)) {
            return '<span style="color: #999;">—</span>';
        }

        return '<code>' . htmlspecialchars($ip) . '</code>';
    }

    /**
     * Форматирует URL
     */
    public static function formatUrl(?string $url, int $maxLength = 80): string
    {
        if (empty($url)) {
            return '<span style="color: #999;">—</span>';
        }

        $displayUrl = htmlspecialchars($url);

        if (mb_strlen($url) > $maxLength) {
            $displayUrl = htmlspecialchars(mb_substr($url, 0, $maxLength)) . '...';
        }

        return sprintf(
            '<a href="%s" target="_blank" style="color: #0d6efd; text-decoration: none;">%s</a>',
            htmlspecialchars($url),
            $displayUrl
        );
    }

    /**
     * Форматирует информацию о пользователе
     */
    public static function formatUser(?int $userId, ?string $login, string $isAdmin): string
    {
        if (empty($userId)) {
            return '<span style="color: #999;">Гость</span>';
        }

        $adminBadge = $isAdmin === 'Y'
            ? ' <span style="background: #dc3545; color: white; padding: 1px 5px; border-radius: 3px; font-size: 10px;">ADMIN</span>'
            : '';

        return sprintf(
            '<a href="/bitrix/admin/user_edit.php?ID=%d" target="_blank" style="color: #0d6efd; text-decoration: none;">[%d] %s</a>%s',
            $userId,
            $userId,
            htmlspecialchars($login ?? ''),
            $adminBadge
        );
    }
}