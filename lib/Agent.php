<?php

namespace Dergunov\ErrorLogger;

/**
 * Агенты модуля
 */
class Agent
{
    /**
     * Агент очистки старых логов
     * Запускается раз в сутки
     */
    public static function cleanOldLogs(): string
    {
        if (!Config::isEnabled()) {
            return __METHOD__ . '();';
        }

        try {
            $handler = ErrorHandler::getInstance();
            $deleted = $handler->cleanOldLogs();

            if ($deleted > 0) {
                // Можно добавить логирование удаления
            }
        } catch (\Exception $e) {
            // Агент не должен падать
        }

        return __METHOD__ . '();';
    }

    /**
     * Агент сбора статистики
     * Запускается раз в час
     */
    public static function collectStats(): string
    {
        if (!Config::isEnabled()) {
            return __METHOD__ . '();';
        }

        try {
            $stats = ErrorLogTable::getStatsBySeverity(1);

            // Можно сохранять статистику или отправлять уведомления
            // при превышении порогов

            $criticalCount = $stats['critical'] ?? 0;

            if ($criticalCount > 100) {
                // Отправить уведомление администратору
                // \CAdminNotify::Add(...);
            }
        } catch (\Exception $e) {
            // Агент не должен падать
        }

        return __METHOD__ . '();';
    }
}
