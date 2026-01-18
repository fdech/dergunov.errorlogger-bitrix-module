<?php

namespace Dergunov\ErrorLogger;

/**
 * Обработчики событий Битрикс
 */
class EventHandlers
{
    /**
     * Обработчик события OnPageStart
     * Инициализирует обработчик ошибок
     */
    public static function onPageStart(): void
    {
        if (Config::isEnabled()) {
            ErrorHandler::getInstance()->init();
        }
    }

    /**
     * Обработчик события OnAfterEpilog
     * Может использоваться для финальной обработки
     */
    public static function onAfterEpilog(): void
    {
        // Здесь можно добавить логику финальной обработки
    }
}
